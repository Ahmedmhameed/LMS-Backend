<?php

namespace App\Services\Curriculum;

use App\Exceptions\CurriculumExtractionException;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;

class CurriculumExtractionService
{
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;

    private const MAX_PAGES = 100;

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

        try {
            $parser = new Parser;
            $pdf = $parser->parseFile($path);
        } catch (\Throwable $e) {
            throw new CurriculumExtractionException('Unable to parse the curriculum PDF.', previous: $e);
        }

        $pages = $pdf->getPages();

        if (count($pages) > self::MAX_PAGES) {
            throw new CurriculumExtractionException('PDF exceeds the maximum allowed page count of '.self::MAX_PAGES.'.');
        }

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

    private function extractFromDocx(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        $zip = new \ZipArchive;

        if ($zip->open($path) === true) {
            $content = $zip->getFromName('word/document.xml');
            $zip->close();

            if ($content !== false) {
                $xml = simplexml_load_string($content);
                if ($xml !== false) {
                    $xml->registerXPathNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
                    $textElements = $xml->xpath('//w:t');
                    if (! empty($textElements)) {
                        $strings = array_map(fn ($el) => (string) $el, $textElements);

                        return trim(implode(' ', $strings));
                    }

                    $body = $xml->xpath('//w:body')[0] ?? null;
                    if ($body !== null) {
                        return $this->extractTextFromXml($body);
                    }
                }
            }
        }

        return '';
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
