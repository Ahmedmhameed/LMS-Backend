<?php

namespace App\Services\Grading;

use App\Events\AnswerSubmitted;
use App\Models\Submission;
use App\Models\User;

class AnswerPersistenceService
{
    public function __construct(protected ObjectiveGraderService $objectiveGraderService) {}

    public function saveAnswers(Submission $submission, array $answers, User $user): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($submission, $answers) {
            $assignment = $submission->assignment;
            $attachedIds = $assignment->questions()->pluck('questions.id')->toArray();
            $topicIds = \App\Models\Question::whereIn('topic_id', $assignment->course->topics()->pluck('id'))->pluck('id')->toArray();
            $validQuestionIds = array_unique(array_merge($attachedIds, $topicIds));

            $pointsOverrideMap = $assignment->questions()
                ->pluck('assignment_question.points_override', 'questions.id')
                ->toArray();

            foreach ($answers as $answerData) {
                if (! in_array($answerData['question_id'], $validQuestionIds)) {
                    throw new \Illuminate\Auth\Access\AuthorizationException("Question ID {$answerData['question_id']} does not belong to this assignment.");
                }

                $answer = $submission->answers()->updateOrCreate(
                    ['question_id' => $answerData['question_id']],
                    [
                        'answer_text' => $answerData['answer_text'] ?? null,
                        'selected_option' => $answerData['selected_option'] ?? null,
                    ]
                );

                $question = $answer->question;

                if (! $question->type->requiresAiGrading()) {
                    $overridePoints = isset($pointsOverrideMap[$question->id]) && $pointsOverrideMap[$question->id] !== null
                        ? (float) $pointsOverrideMap[$question->id]
                        : null;
                    $this->objectiveGraderService->grade($answer, $overridePoints);
                } else {
                    event(new AnswerSubmitted($answer));
                }
            }

            // Recalculate total score from answers
            $totalScore = (float) $submission->answers()->sum('final_score');
            $submission->update(['total_score' => $totalScore]);
        });
    }

}
