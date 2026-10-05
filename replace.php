<?php
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('tests'));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $newContent = str_replace(['LegacyAnswer', 'legacy_answers'], ['Answer', 'answers'], $content);
        if ($content !== $newContent) {
            file_put_contents($file->getPathname(), $newContent);
            echo "Updated {$file->getPathname()}\n";
        }
    }
}
echo "Done.\n";
