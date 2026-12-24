<?php

use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

it('reserves jobs longer than every declared job or listener timeout', function () {
    $timeouts = [];
    foreach (['Jobs', 'Listeners'] as $directory) {
        foreach (File::allFiles(app_path($directory)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relativeClass = str_replace('/', '\\', substr($file->getRelativePathname(), 0, -4));
            $class = "App\\{$directory}\\{$relativeClass}";
            $reflection = new ReflectionClass($class);
            if ($reflection->hasProperty('timeout')) {
                $timeout = $reflection->getProperty('timeout')->getDefaultValue();
                expect($timeout)->toBeInt()->toBeGreaterThan(0);
                $timeouts[$class] = $timeout;
            }
        }
    }

    expect($timeouts)->not->toBeEmpty();
    $connections = array_filter(config('queue.connections'), fn (array $connection) => array_key_exists('retry_after', $connection));
    expect($connections)->not->toBeEmpty();

    foreach ($connections as $connection => $settings) {
        foreach ($timeouts as $class => $timeout) {
            $this->assertGreaterThan($timeout, $settings['retry_after'], "{$connection}.retry_after must exceed {$class}::\$timeout.");
        }
    }
});
