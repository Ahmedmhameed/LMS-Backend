<?php
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('app'));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $newContent = str_replace('LegacyAnswer', 'Answer', $content);
        if ($content !== $newContent) {
            file_put_contents($file->getPathname(), $newContent);
            echo "Updated {$file->getPathname()}\n";
        }
    }
}
echo "Done.\n";
