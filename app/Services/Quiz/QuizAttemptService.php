<?php

namespace App\Services\Quiz;

use App\Enums\GradedBy;

use App\Jobs\GradeAnswerJob;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\User;
use App\Services\Grading\ObjectiveGraderService;
use App\Services\Gradebook\GradebookService;
use App\Services\Progress\ActivityCompletionService;
use Illuminate\Support\Facades\DB;
use ValidationException;

class QuizAttemptService
{
    public function __construct(
        protected ObjectiveGraderService $objectiveGrader,
        protected GradebookService $gradebookService,
        protected ActivityCompletionService $completionService
    ) {}

    public function startAttempt(Quiz $quiz, User $student): QuizAttempt
    {
        return DB::transaction(function () use ($quiz, $student) {
            // Lock active attempts check to prevent race conditions
            $activeAttempt = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->first();

            if ($activeAttempt) {
                if ($activeAttempt->isExpired()) {
                    $this->finalizeExpiredAttempt($activeAttempt);
                } else {
                    return $activeAttempt;
                }
            }

            if (! $quiz->isAvailable()) {
                abort(422, 'Quiz is not currently available for attempts.');
            }

            $attemptCount = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->count();

            if ($quiz->max_attempts && $attemptCount >= $quiz->max_attempts) {
                abort(422, "Maximum attempt limit ({$quiz->max_attempts}) reached for this quiz.");
            }

            $questions = $quiz->questions()->get();
            if ($questions->isEmpty()) {
                abort(422, 'Cannot start a quiz with no questions.');
            }

            $questionIds = $questions->pluck('id')->toArray();
            if ($quiz->shuffle_questions) {
                shuffle($questionIds);
            }

            $duration = $quiz->duration_minutes ?: 30;
            $now = now();
            $expiresAt = $now->copy()->addMinutes($duration);

            if ($quiz->available_until && $expiresAt->isAfter($quiz->available_until)) {
                $expiresAt = $quiz->available_until;
            }

            return QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $student->id,
                'attempt_number' => $attemptCount + 1,
                'status' => 'in_progress',
                'started_at' => $now,
                'expires_at' => $expiresAt,
                'question_order' => $questionIds,
            ]);
        });
    }

    public function getOrRestoreActiveAttempt(Quiz $quiz, User $student): ?QuizAttempt
    {
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->latest()
            ->first();

        if (! $attempt) {
            return null;
        }

        if ($attempt->status === 'in_progress' && $attempt->isExpired()) {
            $this->finalizeExpiredAttempt($attempt);
            $attempt->refresh();
        }

        return $attempt;
    }

    public function saveAnswer(QuizAttempt $attempt, Question $question, ?string $answerText, ?string $selectedOption): QuizAttemptAnswer
    {
        if ($attempt->status !== 'in_progress') {
            abort(422, 'Cannot update answers on a non-active quiz attempt.');
        }

        if ($attempt->isExpired()) {
            $this->finalizeExpiredAttempt($attempt);
            abort(422, 'Quiz attempt time has expired.');
        }

        return QuizAttemptAnswer::updateOrCreate(
            [
                'quiz_attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'answer_text' => $answerText,
                'selected_option' => $selectedOption,
            ]
        );
    }

    public function submitAttempt(QuizAttempt $attempt): QuizAttempt
    {
        return DB::transaction(function () use ($attempt) {
            $attempt = QuizAttempt::where('id', $attempt->id)->lockForUpdate()->firstOrFail();

            if (in_array($attempt->status, ['submitted', 'graded', 'released'])) {
                return $attempt;
            }

            $isExpired = $attempt->isExpired();
            $attempt->status = $isExpired ? 'expired' : 'submitted';
            $attempt->submitted_at = now();

            $totalScore = 0;
            $pendingAi = 0;

            $quizQuestions = $attempt->quiz->questions()->get()->keyBy('id');

            foreach ($quizQuestions as $question) {
                $answer = QuizAttemptAnswer::firstOrNew([
                    'quiz_attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                ]);

                $maxPoints = $question->pivot->points_override ?? $question->points;
                $typeValue = $question->type instanceof \BackedEnum ? $question->type->value : (string) $question->type;

                if (in_array($typeValue, ['mcq', 'true_false'])) {
                    $isCorrect = $answer->selected_option !== null ? $this->objectiveGrader->gradeOption($question, $answer->selected_option) : false;
                    $score = $isCorrect ? (float) $maxPoints : 0.0;
                    $answer->final_score = $score;
                    $answer->graded_by = GradedBy::System;
                    $answer->save();
                    $totalScore += $score;
                } else {
                    if (empty($answer->answer_text)) {
                        $answer->final_score = 0.0;
                        $answer->graded_by = GradedBy::System;
                        $answer->save();
                    } else {
                        $pendingAi++;
                        $answer->graded_by = GradedBy::Ai;
                        $answer->save();
                    }
                }
            }

            $attempt->total_score = $totalScore;
            $attempt->answers_pending_ai = $pendingAi;
            if ($pendingAi === 0) {
                $attempt->status = $attempt->quiz->ai_grading_mode === 'auto_release' ? 'released' : 'graded';
            }
            $attempt->save();

            // Sync score with Centralized Gradebook
            $this->gradebookService->syncQuizGrade($attempt);

            // Record Activity Completion for Student
            $this->completionService->markCompleted($attempt->student, $attempt->quiz);

            return $attempt;
        });
    }

    public function finalizeExpiredAttempt(QuizAttempt $attempt): void
    {
        if ($attempt->status === 'in_progress') {
            $this->submitAttempt($attempt);
        }
    }

    public function overrideAnswerGrade(QuizAttemptAnswer $answer, float $teacherScore, ?string $feedback, User $teacher): QuizAttemptAnswer
    {
        return DB::transaction(function () use ($answer, $teacherScore, $feedback, $teacher) {
            $answer->update([
                'teacher_score' => $teacherScore,
                'teacher_feedback' => $feedback,
                'final_score' => $teacherScore,
                'graded_by' => GradedBy::Teacher,
                'reviewed_by' => $teacher->id,
            ]);

            $attempt = $answer->attempt;

            // Recalculate total score from answers
            $totalScore = (float) $attempt->answers()->sum('final_score');

            // Count answers pending AI grading
            $pendingAi = $attempt->answers()
                ->where('graded_by', GradedBy::Ai)
                ->whereNull('ai_score')
                ->whereNull('teacher_score')
                ->count();

            $attempt->total_score = $totalScore;
            $attempt->answers_pending_ai = $pendingAi;

            if ($pendingAi === 0 && in_array($attempt->status, ['submitted', 'in_progress'])) {
                $attempt->status = $attempt->quiz->ai_grading_mode === 'auto_release' ? 'released' : 'graded';
            }

            $attempt->save();

            // Sync with Gradebook
            $this->gradebookService->syncQuizGrade($attempt);

            return $answer;
        });
    }
}
