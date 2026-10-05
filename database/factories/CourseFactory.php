<?php

namespace Database\Factories;

use App\Enums\AiGradingMode;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Introduction to Data Structures',
                'Modern Philosophy',
                'Introduction to Astronomy',
                'Calculus III',
                'World History',
                'Macroeconomics',
                'Quantum Mechanics',
                'Creative Writing',
                'Advanced Algorithms',
                'Cellular Biology',
            ]),
            'description' => fake()->sentence(),
            'ai_grading_mode' => fake()->randomElement(AiGradingMode::cases())->value,
            'teacher_id' => User::factory(),
        ];
    }

    public function forTeacher(User $teacher): static
    {
        return $this->state(fn () => ['teacher_id' => $teacher->id]);
    }
}
