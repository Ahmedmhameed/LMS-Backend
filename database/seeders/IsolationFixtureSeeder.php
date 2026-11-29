<?php

namespace Database\Seeders;

use App\Enums\CourseEnrollmentMode;
use App\Models\AiQuestionDraft;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

class IsolationFixtureSeeder extends Seeder
{
    private const ACCOUNTS = [
        'isolation-teacher@example.test' => 'teacher',
        'isolation-student3@example.test' => 'student',
        'isolation-student4@example.test' => 'student',
    ];

    public function run(string $passwordFile): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Isolation fixtures cannot run in production.');
        }

        if (User::whereIn('email', array_keys(self::ACCOUNTS))->exists()) {
            throw new RuntimeException('Isolation accounts already exist. Use a fresh database.');
        }

        if ($passwordFile === '' || str_contains($passwordFile, '://')) {
            throw new RuntimeException('Provide a new local password file.');
        }
        $mask = umask(0077);
        try {
            $stream = @fopen($passwordFile, 'xb');
        } finally {
            umask($mask);
        }
        if ($stream === false) {
            throw new RuntimeException('Could not create the private password file.');
        }

        $path = 'submissions/isolation-fixtures/'.Str::uuid().'.txt';
        $completed = false;
        $stored = false;
        try {
            if ((fstat($stream)['mode'] & 0777) !== 0600) {
                throw new RuntimeException('Isolation password file must have mode 0600.');
            }

            DB::transaction(function () use ($path, $stream, &$stored): void {
                $accounts = [];
                foreach (self::ACCOUNTS as $email => $role) {
                    $password = Str::password(24);
                    $user = User::factory()->create(['email' => $email, 'password' => Hash::make($password)]);
                    $user->assignRole(Role::findOrCreate($role, 'web'));
                    $accounts[] = $user;
                    $line = $email."\t".$password.PHP_EOL;
                    if (fwrite($stream, $line) !== strlen($line)) {
                        throw new RuntimeException('Could not write isolation credentials.');
                    }
                }
                if (! fflush($stream)) {
                    throw new RuntimeException('Could not flush isolation credentials.');
                }

                [$teacher, $owner, $suspended] = $accounts;
                $course = Course::factory()->forTeacher($teacher)->create([
                    'name' => 'Isolation Course B',
                    'status' => 'published',
                    'visibility' => 'public',
                    'enrollment_mode' => CourseEnrollmentMode::AUTO_ACCEPT,
                ]);
                $course->students()->attach([
                    $owner->id => ['status' => 'active', 'enrolled_at' => now()],
                    $suspended->id => ['status' => 'suspended', 'enrolled_at' => now()],
                ]);
                $module = $course->modules()->create(['title' => 'Fixture module', 'status' => 'published', 'is_visible' => true]);
                $module->lessons()->create([
                    'title' => 'Fixture lesson', 'content' => 'Isolation fixture text.',
                    'type' => 'text', 'status' => 'published', 'is_visible' => true,
                ]);

                $topic = Topic::factory()->forCourse($course)->create(['title' => 'Isolation topic']);
                $question = Question::factory()->forTopic($topic)->by($teacher)->shortAnswer()->approved()->create();
                AiQuestionDraft::factory()->forTopic($topic)->pending()->create([
                    'generated_payload' => ['prompt' => 'Fixture draft', 'correct_answer' => 'ISOLATION-ANSWER-KEY'],
                ]);

                $assignment = Assignment::factory()->forCourse($course)->forTeacher($teacher)->published()->create();
                $assignment->questions()->attach($question);
                $submission = Submission::factory()->forAssignment($assignment)->forStudent($owner)->released()->create();
                $version = $submission->versions()->create([
                    'version_number' => 1, 'submitted_at' => now(), 'status' => 'submitted',
                ]);
                $submission->update(['active_version_id' => $version->id]);
                $attachment = "Isolation fixture attachment.\n";
                $stored = Storage::disk('local')->put($path, $attachment);
                if (! $stored) {
                    throw new RuntimeException('Could not store the isolation attachment.');
                }
                $version->files()->create([
                    'original_name' => 'isolation-fixture.txt', 'stored_name' => basename($path),
                    'disk' => 'local', 'path' => $path, 'mime_type' => 'text/plain', 'size' => strlen($attachment),
                ]);

                $quiz = $course->quizzes()->create([
                    'teacher_id' => $teacher->id, 'title' => 'Isolation quiz', 'status' => 'published',
                    'duration_minutes' => 30,
                ]);
                $quiz->questions()->attach($question);
                foreach ([$owner, $suspended] as $student) {
                    $attempt = $quiz->attempts()->create([
                        'student_id' => $student->id, 'status' => 'in_progress',
                        'started_at' => now(), 'expires_at' => now()->addMinutes(30),
                        'question_order' => [$question->id],
                    ]);
                    if ($student->is($owner)) {
                        $attempt->answers()->create(['question_id' => $question->id, 'answer_text' => 'Synthetic answer']);
                    }
                }

                $completion = $course->courseCompletions()->create([
                    'student_id' => $owner->id, 'completed_at' => now(),
                    'final_grade_percent' => 100, 'requirements_snapshot' => ['fixture' => true],
                ]);
                $certificate = $course->certificates()->create([
                    'student_id' => $owner->id, 'completion_id' => $completion->id,
                    'certificate_number' => 'ISOLATION-001', 'student_name_snapshot' => $owner->name,
                    'course_name_snapshot' => $course->name, 'issued_at' => now(), 'status' => 'active',
                ]);
                $completion->update(['certificate_id' => $certificate->id]);
            });
            $completed = true;
        } finally {
            fclose($stream);
            if (! $completed) {
                unlink($passwordFile);
                if ($stored) {
                    Storage::disk('local')->delete($path);
                }
            }
        }
    }
}
