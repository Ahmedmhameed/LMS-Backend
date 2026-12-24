<?php

use Database\Seeders\IsolationFixtureSeeder;
use Database\Seeders\ShowcaseSeeder;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\OutputInterface;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$seedShowcase = function (ClosureCommand $command, bool $reset, bool $interactive): int {
    if (! config('demo.enabled') || (app()->isProduction() && ! config('demo.allow_production'))) {
        $command->error('Enable DEMO_MODE=1 for an isolated demo. Production also requires DEMO_ALLOW=1.');

        return 1;
    }

    if (config('mail.default') !== 'log') {
        $command->error('Use the log mailer for the demo.');

        return 1;
    }

    if ($reset) {
        $database = config('database.connections.sqlite.database');
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.url')
            || ! is_string($database) || basename($database) !== 'moodls-demo.sqlite'
            || ! is_file($database) || is_link($database)) {
            $command->error('Reset requires a dedicated moodls-demo.sqlite file.');

            return 1;
        }
    }

    $path = $command->option('password-file');
    $file = null;
    if ($path !== null) {
        if (str_contains($path, '://')) {
            $command->error('The password file must be a local filesystem path.');

            return 1;
        }

        $previousMask = umask(0077);
        try {
            $file = @fopen($path, 'xb');
        } finally {
            umask($previousMask);
        }
        if ($file === false) {
            $command->error('Could not create the password file. Use a new path in a private directory.');

            return 1;
        }
        if ((fstat($file)['mode'] & 0777) !== 0600) {
            fclose($file);
            unlink($path);
            $command->error('The password file must have mode 0600.');

            return 1;
        }
    }

    $showCredentials = $file === null && $interactive && stream_isatty(STDIN) && stream_isatty(STDOUT);

    $completed = false;
    try {
        if ($reset && ($result = $command->call('migrate:fresh', ['--database' => 'sqlite', '--force' => true])) !== 0) {
            return $result;
        }

        $lines = DB::transaction(function () use ($file): array {
            $credentials = app(ShowcaseSeeder::class)->setContainer(app())->run();
            $lines = [];
            foreach ($credentials as $email => $password) {
                $lines[] = $email."\t".$password;
            }
            if ($file !== null) {
                $content = implode(PHP_EOL, $lines).PHP_EOL;
                if (fwrite($file, $content) !== strlen($content) || ! fflush($file)) {
                    throw new RuntimeException('Could not write the demo password file.');
                }
            }

            return $lines;
        });

        $completed = true;
        $command->info('Demo Academy seeded: 1 admin, 2 teachers, 5 students, 2 courses, 1 quiz, 1 assignment, 1 certificate.');
        if ($showCredentials) {
            $command->info('Demo credentials are shown once:');
            $command->getOutput()->writeln($lines, OutputInterface::OUTPUT_RAW);
        } elseif ($file !== null) {
            $command->info('Demo credentials are written once to the private password file.');
        } else {
            $command->info('Credentials were generated without output. Rerun interactively or use --password-file to capture new credentials.');
        }

        return 0;
    } finally {
        if ($file !== null) {
            fclose($file);
            if (! $completed) {
                unlink($path);
            }
        }
    }
};

Artisan::command('demo:seed {--password-file= : New private TSV file for the generated credentials}', function () use ($seedShowcase) {
    return $seedShowcase($this, false, $this->input instanceof ArgvInput && $this->input->isInteractive());
})->purpose('Seed the Demo Academy showcase');

Artisan::command('demo:reset {--password-file= : New private TSV file for the generated credentials}', function () use ($seedShowcase) {
    return $seedShowcase($this, true, $this->input instanceof ArgvInput && $this->input->isInteractive());
})->purpose('Reset the dedicated Demo Academy SQLite database');

Artisan::command('isolation:seed {--password-file= : New private TSV file for generated credentials}', function () {
    app(IsolationFixtureSeeder::class)->run((string) $this->option('password-file'));
    $this->info('Isolation fixtures created. Credentials were written to the private password file.');
})->purpose('Create cross-course authorization fixtures separately from Demo Academy');
