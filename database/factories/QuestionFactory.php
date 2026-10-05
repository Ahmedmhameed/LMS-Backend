<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(QuestionType::cases());
        $options = null;
        $correct = null;

        if ($type === QuestionType::MultipleChoice) {
            $keys = ['A', 'B', 'C', 'D'];
            $options = array_combine($keys, [
                fake()->sentence(3),
                fake()->sentence(3),
                fake()->sentence(3),
                fake()->sentence(3),
            ]);
            $correct = fake()->randomElement($keys);
        } elseif ($type === QuestionType::TrueFalse) {
            $options = ['true' => 'True', 'false' => 'False'];
            $correct = fake()->randomElement(['true', 'false']);
        }

        return [
            'topic_id' => Topic::factory(),
            'created_by' => User::factory(),
            'type' => $type->value,
            'prompt' => rtrim(fake()->sentence(fake()->numberBetween(6, 12)), '.').'?',
            'options' => $options,
            'correct_option' => $correct,
            'model_answer' => $type === QuestionType::MultipleChoice ? null : fake()->paragraph(),
            'rubric' => $type === QuestionType::MultipleChoice ? null : [fake()->sentence(4)],
            'points' => fake()->numberBetween(2, 20),
            'difficulty' => fake()->randomElement(Difficulty::cases())->value,
            'source' => fake()->randomElement(QuestionSource::cases())->value,
            'status' => fake()->randomElement(QuestionStatus::cases())->value,
        ];
    }

    public function forTopic(Topic $topic): static
    {
        return $this->state(fn () => ['topic_id' => $topic->id]);
    }

    public function by(User $user): static
    {
        return $this->state(fn () => ['created_by' => $user->id]);
    }

    public function mcq(): static
    {
        return $this->state(function () {
            $keys = ['A', 'B', 'C', 'D'];
            $options = array_combine($keys, [
                fake()->sentence(3),
                fake()->sentence(3),
                fake()->sentence(3),
                fake()->sentence(3),
            ]);

            return [
                'type' => QuestionType::MultipleChoice->value,
                'options' => $options,
                'correct_option' => fake()->randomElement($keys),
                'model_answer' => null,
                'rubric' => null,
            ];
        });
    }

    public function trueFalse(): static
    {
        return $this->state(fn () => [
            'type' => QuestionType::TrueFalse->value,
            'options' => ['true' => 'True', 'false' => 'False'],
            'correct_option' => fake()->randomElement(['true', 'false']),
            'model_answer' => null,
            'rubric' => null,
        ]);
    }

    public function shortAnswer(): static
    {
        return $this->state(fn () => [
            'type' => QuestionType::ShortAnswer->value,
            'options' => null,
            'correct_option' => null,
            'model_answer' => fake()->sentence(),
            'rubric' => [fake()->sentence(4)],
        ]);
    }

    public function essay(): static
    {
        return $this->state(fn () => [
            'type' => QuestionType::Essay->value,
            'options' => null,
            'correct_option' => null,
            'model_answer' => fake()->paragraph(),
            'rubric' => [fake()->sentence(4)],
        ]);
    }

    public function aiGenerated(): static
    {
        return $this->state(fn () => [
            'source' => QuestionSource::AiGenerated->value,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => QuestionStatus::Approved->value,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => QuestionStatus::Draft->value,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => QuestionStatus::Archived->value,
        ]);
    }
}
