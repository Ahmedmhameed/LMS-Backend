<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ShowcaseSeeder extends Seeder
{
    /** @return array<string, string> Email to newly generated password. */
    public function run(): array
    {
        return DB::transaction(function (): array {
            $credentials = [];
            $this->call(RoleAndPermissionSeeder::class);
            $teachers = [$this->account('teacher', 1, $credentials), $this->account('teacher', 2, $credentials)];
            $this->account('admin', 1, $credentials);

            $students = [];
            for ($number = 1; $number <= 5; $number++) {
                $students[] = $this->account('student', $number, $credentials);
            }

            foreach (['Web Foundations', 'Database Foundations'] as $index => $title) {
                $course = Course::firstOrCreate(
                    ['teacher_id' => $teachers[$index]->id, 'name' => $title],
                    ['description' => 'A sample course from Demo Academy.', 'status' => 'published',
                        'visibility' => 'public', 'enrollment_mode' => 'auto_accept',
                        'ai_grading_mode' => 'review_required', 'certificate_enabled' => true],
                );
                $module = $course->modules()->firstOrCreate(['title' => 'Getting Started'], [
                    'order' => 1, 'status' => 'published', 'is_visible' => true,
                ]);
                $module->lessons()->firstOrCreate(['title' => 'Course Orientation'], [
                    'content' => '<p>Welcome to this sample course at Demo Academy.</p>',
                    'type' => 'text', 'order' => 1, 'status' => 'published', 'is_visible' => true,
                ]);

                foreach ($students as $student) {
                    if (! $course->students()->whereKey($student->id)->exists()) {
                        $course->students()->attach($student->id, ['status' => 'active', 'enrolled_at' => now()]);
                    }
                }

                if ($index === 0) {
                    $this->seedAssessment($course);
                    $this->seedCertificate($course, $students[0]);
                }
            }

            return $credentials;
        });
    }

    private function account(string $role, int $number, array &$credentials): User
    {
        $email = "{$role}{$number}@example.test";
        $password = Str::password(16);
        $user = User::updateOrCreate(['email' => $email], [
            'name' => 'Demo '.ucfirst($role).' '.$number,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
        $credentials[$email] = $password;
        $user->syncRoles([$role]);
        $user->profile()->updateOrCreate([], ['institution' => 'Demo Academy']);

        return $user;
    }

    private function seedAssessment(Course $course): void
    {
        $topic = $course->topics()->firstOrCreate(['title' => 'Foundations']);
        $question = $topic->questions()->firstOrCreate(['prompt' => 'What does HTML stand for?'], [
            'created_by' => $course->teacher_id, 'type' => 'short_answer', 'status' => 'approved',
            'points' => 10, 'source' => 'manual',
        ]);
        $assessment = ['teacher_id' => $course->teacher_id, 'description' => 'Demo Academy practice activity.',
            'status' => 'published', 'ai_grading_mode' => 'review_required'];
        $quiz = Quiz::firstOrCreate(['course_id' => $course->id, 'title' => 'Foundations Quiz'],
            $assessment + ['duration_minutes' => 15, 'max_attempts' => 2]);
        $assignment = Assignment::firstOrCreate(['course_id' => $course->id, 'title' => 'Foundations Assignment'],
            $assessment + ['due_at' => now()->addWeeks(2)]);

        $quiz->questions()->syncWithoutDetaching([$question->id => ['order' => 1, 'points_override' => 10]]);
        $assignment->questions()->syncWithoutDetaching([$question->id => ['order' => 1]]);
    }

    private function seedCertificate(Course $course, User $student): void
    {
        $completion = CourseCompletion::firstOrCreate(
            ['course_id' => $course->id, 'student_id' => $student->id],
            ['completed_at' => now(), 'final_grade_percent' => 100, 'requirements_snapshot' => ['demo' => true]],
        );
        $certificate = Certificate::firstOrCreate(['certificate_number' => 'DEMO-ACADEMY-001'], [
            'course_id' => $course->id, 'student_id' => $student->id, 'completion_id' => $completion->id,
            'student_name_snapshot' => $student->name, 'course_name_snapshot' => $course->name,
            'issued_at' => now(), 'status' => 'active',
        ]);
        $completion->update(['certificate_id' => $certificate->id]);
    }
}
