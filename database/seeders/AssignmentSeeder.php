<?php

namespace Database\Seeders;

use App\Enums\AssignmentStatus;
use App\Enums\QuestionStatus;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Database\Seeder;

class AssignmentSeeder extends Seeder
{
    public function run(): void
    {
        Course::all()->each(function (Course $course) {
            $approvedQuestions = $course->topics()
                ->with('questions')
                ->get()
                ->flatMap(fn ($topic) => $topic->questions)
                ->where('status', QuestionStatus::Approved->value);

            for ($i = 0; $i < DatabaseSeeder::ASSIGNMENTS_PER_COURSE; $i++) {
                $status = AssignmentStatus::Published;

                $assignment = Assignment::factory()->forCourse($course)->forTeacher($course->teacher)->create([
                    'title' => $course->name.' — Assignment '.($i + 1),
                    'status' => $status->value,
                    'due_at' => now()->addWeeks($i)->addDays(rand(1, 5)),
                ]);

                // Attach a subset of this course's approved questions in order.
                $picks = $approvedQuestions->shuffle()->take(5);
                $order = 1;
                foreach ($picks as $question) {
                    $assignment->questions()->attach($question->id, [
                        'order' => $order++,
                        'points_override' => null,
                    ]);
                }
            }
        });
    }
}
