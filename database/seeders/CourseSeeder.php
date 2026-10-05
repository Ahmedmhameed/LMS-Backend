<?php

namespace Database\Seeders;

use App\Enums\AiGradingMode;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $demoTeacher = User::where('email', 'teacher@example.com')->firstOrFail();

        // The demo teacher owns a deliberate, predictable set of courses so
        // logging in as teacher@example.com always shows the same content.
        $demoCourses = [
            ['name' => 'Introduction to Animals', 'mode' => AiGradingMode::ReviewRequired],
            ['name' => 'Wildlife and Nature', 'mode' => AiGradingMode::AutoRelease],
        ];

        foreach ($demoCourses as $data) {
            Course::factory()->forTeacher($demoTeacher)->create([
                'name' => $data['name'],
                'ai_grading_mode' => $data['mode']->value,
            ]);
        }

        // Every other teacher owns one course of their own.
        $otherTeachers = User::role('teacher')
            ->where('email', '!=', 'teacher@example.com')
            ->get();

        $otherTeachers->each(function (User $teacher) {
            for ($i = 0; $i < DatabaseSeeder::DEMO_TEACHER_COURSE_COUNT; $i++) {
                Course::factory()->forTeacher($teacher)->create();
            }
        });
    }
}
