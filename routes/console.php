<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:seed', function () {
    if (! config('demo.enabled') || (app()->isProduction() && ! config('demo.allow_production'))) {
        $this->error('Enable DEMO_MODE=1 for an isolated demo. Production also requires DEMO_ALLOW=1.');

        return 1;
    }

    if (strlen((string) config('demo.password')) < 12 || config('mail.default') !== 'log') {
        $this->error('Set DEMO_PASSWORD to at least 12 characters and use the log mailer.');

        return 1;
    }

    $result = $this->call('db:seed', ['--class' => \Database\Seeders\ShowcaseSeeder::class, '--force' => true]);
    if ($result !== 0) {
        return $result;
    }
    $this->info('Demo Academy seeded: 1 admin, 2 teachers, 5 students, 2 courses, 1 quiz, 1 assignment, 1 certificate.');

    return 0;
})->purpose('Seed the Demo Academy showcase');

Artisan::command('demo:reset', function () {
    $database = config('database.connections.sqlite.database');
    if (! config('demo.enabled') || (app()->isProduction() && ! config('demo.allow_production'))
        || config('database.default') !== 'sqlite' || config('database.connections.sqlite.url')
        || ! is_string($database)
        || basename($database) !== 'moodls-demo.sqlite' || ! is_file($database) || is_link($database)
        || strlen((string) config('demo.password')) < 12 || config('mail.default') !== 'log') {
        $this->error('Reset requires demo mode, valid demo credentials, log mail, and a dedicated moodls-demo.sqlite file.');

        return 1;
    }

    $result = $this->call('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);

    return $result === 0 ? $this->call('demo:seed') : $result;
})->purpose('Reset the dedicated Demo Academy SQLite database');
