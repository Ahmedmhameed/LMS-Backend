<?php

namespace App\Services\Grading;

use App\Enums\SubmissionStatus;
use App\Events\GradeReleased;
use App\Models\Submission;

class GradeReleaseService
{
    public function __construct(protected \App\Services\Gradebook\GradebookService $gradebookService) {}

    public function release(Submission $submission): void
    {
        $answers = $submission->answers;

        foreach ($answers as $answer) {
            if ($answer->final_score === null) {
                throw new \RuntimeException('Cannot release submission: one or more answers are missing a final score.');
            }
        }

        $submission->update([
            'status' => SubmissionStatus::Released->value,
        ]);

        $this->gradebookService->syncAssignmentGrade($submission);

        $submission->student->notify(new \App\Notifications\AssignmentGradedNotification($submission));

        event(new GradeReleased($submission));
    }
}
