<?php

namespace App\Services\Curriculum;

use App\Exceptions\CurriculumExtractionException;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class CurriculumExtractionService
{
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    private const MAX_DOCX_XML_BYTES = 5 * 1024 * 1024;

    public function extractText(UploadedFile $file): string
    {
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new CurriculumExtractionException('File exceeds the maximum allowed size of 10MB.');
        }

        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'pdf') {
            return $this->extractFromPdf($file);
        }

        if ($extension === 'doc') {
            throw new CurriculumExtractionException('Legacy .doc files are not supported.');
        }

        if ($extension === 'docx') {
            return $this->extractFromDocx($file);
        }

        return $file->getContent();
    }

    private function extractFromPdf(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        $maxPages = max(1, (int) config('curriculum.max_pdf_pages'));
        $pageCount = $this->pdfMetadataPageCount($path);
        if ($pageCount !== null) {
            $this->checkPdfPageLimit($pageCount, $maxPages);
        }

        try {
            $config = new Config;
            $config->setRetainImageContent(false);
            $config->setDecodeMemoryLimit(self::MAX_FILE_SIZE);
            $pages = (new Parser(config: $config))->parseFile($path)->getPages();
        } catch (\Throwable $e) {
            throw new CurriculumExtractionException('Unable to parse the curriculum PDF.', previous: $e);
        }

        $this->checkPdfPageLimit(count($pages), $maxPages);

        $text = '';

        foreach ($pages as $page) {
            $text .= $page->getText()."\n";
        }

        $text = trim($text);

        if ($text === '') {
            throw new CurriculumExtractionException('PDF contains no extractable text. It may be a scanned/image-only document.');
        }

        return $text;
    }

    private function pdfMetadataPageCount(string $path): ?int
    {
        $pdfinfo = (new ExecutableFinder)->find('pdfinfo');
        if ($pdfinfo === null) {
            return null;
        }

        try {
            $process = new Process([$pdfinfo, $path], env: ['LC_ALL' => 'C'], timeout: 10);
            $process->run();
        } catch (\RuntimeException $e) {
            throw new CurriculumExtractionException('Unable to parse the curriculum PDF.', previous: $e);
        }

        return $process->isSuccessful() && preg_match('/^Pages:\s+(\d+)$/m', $process->getOutput(), $matches)
            ? (int) $matches[1]
            : null;
    }

    private function checkPdfPageLimit(int $pages, int $maxPages): void
    {
        if ($pages > $maxPages) {
            throw new CurriculumExtractionException('PDF exceeds the maximum allowed page count of '.$maxPages.'.');
        }
    }

    private function extractFromDocx(UploadedFile $file): string
    {
        $zip = new \ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            return '';
        }

        try {
            $documentIndex = $zip->locateName('word/document.xml');
            if ($documentIndex === false) {
                return '';
            }

            $xmlLimit = max(1, (int) config('curriculum.max_docx_xml_bytes', self::MAX_DOCX_XML_BYTES));
            $archiveLimit = max(1, (int) config('curriculum.max_docx_uncompressed_bytes'));
            $totalBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                if ($entry === false) {
                    throw new CurriculumExtractionException('Unable to inspect the curriculum DOCX.');
                }
                if ($index === $documentIndex && $entry['size'] > $xmlLimit) {
                    throw new CurriculumExtractionException('DOCX document XML exceeds the maximum allowed size.');
                }
                if ($entry['size'] > $archiveLimit - $totalBytes) {
                    throw new CurriculumExtractionException('DOCX exceeds the maximum allowed uncompressed size.');
                }
                $totalBytes += $entry['size'];
            }

            $stream = $zip->getStreamIndex($documentIndex);
            if ($stream === false) {
                return '';
            }
            try {
                $content = stream_get_contents($stream, $xmlLimit + 1);
            } finally {
                fclose($stream);
            }
        } finally {
            $zip->close();
        }

        if ($content === false) {
            return '';
        }
        if (strlen($content) > $xmlLimit) {
            throw new CurriculumExtractionException('DOCX document XML exceeds the maximum allowed size.');
        }

        // Never load external DTDs, substitute entities, or relax libxml's parser limits.
        $document = new \DOMDocument;
        if (! @$document->loadXML($content, LIBXML_NONET) || $document->doctype !== null) {
            throw new CurriculumExtractionException('Unable to parse the curriculum DOCX.');
        }

        $xml = simplexml_import_dom($document);
        if ($xml === null) {
            return '';
        }
        $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $textElements = $xml->xpath('//w:t');
        if (! empty($textElements)) {
            return trim(implode(' ', array_map(fn ($el) => (string) $el, $textElements)));
        }

        $body = ($xml->xpath('//w:body') ?: [])[0] ?? null;

        return $body === null ? '' : $this->extractTextFromXml($body);
    }

    private function extractTextFromXml(\SimpleXMLElement $element): string
    {
        if (count($element->children()) === 0) {
            return (string) $element;
        }

        $text = '';

        foreach ($element->children() as $child) {
            $text .= $this->extractTextFromXml($child).' ';
        }

        return trim($text);
    }
}
