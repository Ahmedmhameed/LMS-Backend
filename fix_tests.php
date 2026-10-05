<?php
$dir = new RecursiveDirectoryIterator('tests');
$iterator = new RecursiveIteratorIterator($dir);

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $original = $content;
        
        $content = str_replace("App\Models\Answer", "App\Models\LegacyAnswer", $content);
        $content = preg_replace('/\bAnswer::/', 'LegacyAnswer::', $content);
        $content = preg_replace('/Answer \$answer/', 'LegacyAnswer $answer', $content);
        
        if ($content !== $original) {
            file_put_contents($file->getPathname(), $content);
        }
    }
}
echo "Done fixing tests.\n";
