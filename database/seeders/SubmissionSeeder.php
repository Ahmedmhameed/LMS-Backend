<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;

class SubmissionSeeder extends Seeder
{
    public function run(): void
    {
        $answerSeeder = new AnswerSeeder;
        $demoStudentId = User::where('email', 'student@example.com')->firstOrFail()->id;

        // Deliberate status pattern so every dashboard view has data.
        // The 5th entry is the teacher-override release that powers the
        // AI-vs-teacher analytics.
        $pattern = [
            ['state' => 'inProgress', 'override' => false],
            ['state' => 'submitted', 'override' => false],
            ['state' => 'graded', 'override' => false],
            ['state' => 'released', 'override' => false],
            ['state' => 'released', 'override' => true],
        ];

        $assignmentIndex = 0;
        Assignment::query()->published()->get()
            ->each(function (Assignment $assignment) use ($answerSeeder, $demoStudentId, $pattern, &$assignmentIndex) {
                $teacherId = $assignment->course->teacher_id;
                $students = $assignment->course->students;

                $i = 0;
                foreach ($students as $student) {
                    $case = $pattern[$i % count($pattern)];

                    // Give the demo student a deliberate, varied mix across assignments
                    // so every student-facing view has data: a released teacher-override
                    // on the first published assignment (results page + override analytics),
                    // an in_progress on the second (take-assignment editor), and the natural
                    // pattern elsewhere.
                    if ($student->id === $demoStudentId) {
                        if ($assignmentIndex === 0) {
                            $case = ['state' => 'released', 'override' => true];
                        } elseif ($assignmentIndex === 1) {
                            $case = ['state' => 'inProgress', 'override' => false];
                        }
                    }

                    $submission = Submission::factory()
                        ->forAssignment($assignment)
                        ->forStudent($student)
                        ->{$case['state']}()
                        ->create();

                    $answerSeeder->createAnswers(
                        $submission,
                        $assignment->questions,
                        $case['override'],
                        $teacherId
                    );

                    $i++;
                }

                $assignmentIndex++;
            });
    }
}
