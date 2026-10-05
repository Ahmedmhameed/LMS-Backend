<?php

namespace Database\Seeders;

use App\Enums\GradedBy;
use App\Enums\SubmissionStatus;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class AnswerSeeder extends Seeder
{
    /**
     * Build the answer rows for a submission across its attached questions.
     *
     * @param  Collection<int, Question>  $questions
     */
    public function createAnswers(Submission $submission, Collection $questions, bool $isTeacherOverride, int $teacherId): void
    {
        // A student who started but hasn't submitted has no answers yet.
        if ($submission->status === SubmissionStatus::InProgress) {
            return;
        }

        $status = $submission->status->value;

        foreach ($questions as $question) {
            if (! $question->type->requiresAiGrading()) {
                // Objective (MCQ / True-False): auto-graded by the system,
                // final_score computed against correct_option — never null.
                Answer::create(array_merge(
                    ['submission_id' => $submission->id, 'question_id' => $question->id],
                    $this->gradeObjective($question)
                ));

                continue;
            }

            // AI-graded (essay / short answer).
            if ($status === 'submitted') {
                // Student submitted but the AI job hasn't run yet.
                Answer::factory()->forSubmission($submission)->forQuestion($question)
                    ->create(['answer_text' => fake()->paragraph()]);
            } elseif ($status === 'graded') {
                // AI graded, awaiting teacher review (final_score not finalized).
                Answer::factory()->forSubmission($submission)->forQuestion($question)
                    ->pendingAiReview()->create();
            } elseif ($status === 'released' && $isTeacherOverride) {
                // Released with a teacher override.
                Answer::factory()->forSubmission($submission)->forQuestion($question)
                    ->teacherOverridden()->create(['reviewed_by' => $teacherId]);
            } else {
                // Released, AI score accepted as-is.
                Answer::factory()->forSubmission($submission)->forQuestion($question)
                    ->released()->create();
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function gradeObjective(Question $question): array
    {
        $keys = array_keys($question->options ?? []);
        $selected = fake()->randomElement($keys);
        $isCorrect = $selected === $question->correct_option;

        return [
            'selected_option' => $selected,
            'answer_text' => null,
            'ai_score' => null,
            'ai_feedback' => null,
            'ai_confidence' => null,
            'teacher_score' => null,
            'teacher_feedback' => null,
            'final_score' => $isCorrect ? $question->points : 0,
            'graded_by' => GradedBy::System->value,
            'reviewed_by' => null,
        ];
    }
}
