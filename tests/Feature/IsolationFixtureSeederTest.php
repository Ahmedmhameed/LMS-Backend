<?php

use App\Models\AiQuestionDraft;
use App\Models\Assignment;
use App\Models\AssignmentSubmissionFile;
use App\Models\AssignmentSubmissionVersion;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\IsolationFixtureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('refuses to create isolation fixtures in production', function () {
    $path = sys_get_temp_dir().'/isolation-'.Str::uuid();
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(IsolationFixtureSeeder::class)->run($path))
        ->toThrow(RuntimeException::class, 'Isolation fixtures cannot run in production.');
    expect(file_exists($path))->toBeFalse();
    expect(User::count())->toBe(0);
});

it('creates separate isolation fixtures and refuses a second run', function () {
    Storage::fake('local');
    $path = sys_get_temp_dir().'/isolation-'.Str::uuid();
    $secondPath = $path.'-second';

    try {
        $this->artisan('isolation:seed', ['--password-file' => $path])->assertSuccessful();
        foreach ([
            User::class => 3, Course::class => 1, Module::class => 1, Lesson::class => 1,
            Topic::class => 1, Assignment::class => 1, Question::class => 1,
            Submission::class => 1, AssignmentSubmissionVersion::class => 1,
            AssignmentSubmissionFile::class => 1, Quiz::class => 1, QuizAttempt::class => 2,
            QuizAttemptAnswer::class => 1, CourseCompletion::class => 1, Certificate::class => 1,
            AiQuestionDraft::class => 1,
        ] as $model => $count) {
            expect($model::count())->toBe($count);
        }

        $course = Course::sole();
        expect($course->students()->pluck('course_user.status', 'users.email')->all())->toEqual([
            'isolation-student3@example.test' => 'active',
            'isolation-student4@example.test' => 'suspended',
        ]);
        expect(AiQuestionDraft::sole()->generated_payload['correct_answer'])->toBe('ISOLATION-ANSWER-KEY');
        Storage::disk('local')->assertExists(AssignmentSubmissionFile::sole()->path);
        expect(fileperms($path) & 0777)->toBe(0600);
        $rows = file($path, FILE_IGNORE_NEW_LINES);
        expect($rows)->toHaveCount(3);
        foreach ($rows as $row) {
            [$email, $password] = explode("\t", $row, 2);
            expect(Hash::check($password, User::whereEmail($email)->sole()->password))->toBeTrue();
        }

        expect(fn () => app(IsolationFixtureSeeder::class)->run($secondPath))
            ->toThrow(RuntimeException::class, 'Isolation accounts already exist.');
        expect(file_exists($secondPath))->toBeFalse();
    } finally {
        foreach ([$path, $secondPath] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
});
