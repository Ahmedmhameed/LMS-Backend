<?php

namespace Database\Factories;

use App\Models\AiQuestionDraft;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiQuestionDraft>
 */
class AiQuestionDraftFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'generated_payload' => [
                'type' => fake()->randomElement(['mcq', 'short_answer', 'essay']),
                'prompt' => fake()->sentence(),
                'options' => ['A' => fake()->word(), 'B' => fake()->word()],
                'model_answer' => fake()->paragraph(),
                'rubric' => [fake()->sentence(4)],
            ],
            'review_status' => fake()->randomElement(['pending', 'approved', 'rejected']),
            'reviewed_by' => null,
        ];
    }

    public function forTopic(Topic $topic): static
    {
        return $this->state(fn () => ['topic_id' => $topic->id]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['review_status' => 'pending', 'reviewed_by' => null]);
    }

    public function approved(): static
    {
        return $this->state(fn () => ['review_status' => 'approved', 'reviewed_by' => User::factory()]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['review_status' => 'rejected', 'reviewed_by' => User::factory()]);
    }
}
