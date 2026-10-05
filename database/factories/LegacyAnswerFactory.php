<?php

namespace Database\Factories;

use App\Enums\GradedBy;
use App\Models\LegacyAnswer;
use App\Models\Question;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegacyAnswer>
 */
class LegacyAnswerFactory extends Factory
{
    protected $model = LegacyAnswer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'question_id' => Question::factory(),
            'answer_text' => null,
            'selected_option' => null,
            'ai_score' => null,
            'ai_feedback' => null,
            'ai_confidence' => null,
            'teacher_score' => null,
            'teacher_feedback' => null,
            'final_score' => null,
            'graded_by' => GradedBy::System->value,
            'reviewed_by' => null,
        ];
    }

    public function forSubmission(Submission $submission): static
    {
        return $this->state(fn () => ['submission_id' => $submission->id]);
    }

    public function forQuestion(Question $question): static
    {
        return $this->state(fn () => ['question_id' => $question->id]);
    }

    public function pendingAiReview(): static
    {
        return $this->state(function () {
            $score = fake()->numberBetween(0, 20);

            return [
                'answer_text' => fake()->paragraph(),
                'selected_option' => null,
                'ai_score' => $score,
                'ai_feedback' => fake()->sentence(),
                'ai_confidence' => fake()->randomFloat(3, 0.6, 1),
                'teacher_score' => null,
                'teacher_feedback' => null,
                'final_score' => null,
                'graded_by' => GradedBy::Ai->value,
                'reviewed_by' => null,
            ];
        });
    }

    public function released(): static
    {
        return $this->state(function () {
            $score = fake()->numberBetween(0, 20);

            return [
                'answer_text' => fake()->paragraph(),
                'selected_option' => null,
                'ai_score' => $score,
                'ai_feedback' => fake()->sentence(),
                'ai_confidence' => fake()->randomFloat(3, 0.6, 1),
                'teacher_score' => null,
                'teacher_feedback' => null,
                'final_score' => $score,
                'graded_by' => GradedBy::Ai->value,
                'reviewed_by' => null,
            ];
        });
    }

    public function teacherOverridden(): static
    {
        return $this->state(function () {
            $aiScore = fake()->numberBetween(0, 20);
            $teacherScore = fake()->numberBetween(0, 20);

            return [
                'answer_text' => fake()->paragraph(),
                'selected_option' => null,
                'ai_score' => $aiScore,
                'ai_feedback' => fake()->sentence(),
                'ai_confidence' => fake()->randomFloat(3, 0.6, 1),
                'teacher_score' => $teacherScore,
                'teacher_feedback' => fake()->sentence(),
                'final_score' => $teacherScore,
                'graded_by' => GradedBy::Teacher->value,
                'reviewed_by' => null,
            ];
        });
    }
}
