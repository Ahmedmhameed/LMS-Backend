<?php

namespace Database\Factories;

use App\Enums\AiGradingMode;
use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement([
                'Midterm Examination',
                'Final Project',
                'Problem Set 3',
                'Take-Home Essay',
                'Lab Report',
                'Reading Response',
                'Cumulative Final',
                'Group Presentation',
            ]),
            'description' => fake()->sentence(),
            'due_at' => fake()->dateTimeBetween('+1 week', '+6 weeks'),
            'ai_grading_mode' => fake()->randomElement(AiGradingMode::cases())->value,
            'status' => fake()->randomElement(AssignmentStatus::cases())->value,
            'course_id' => Course::factory(),
            'teacher_id' => User::factory(),
        ];
    }

    public function forCourse(Course $course): static
    {
        return $this->state(fn () => ['course_id' => $course->id]);
    }

    public function forTeacher(User $teacher): static
    {
        return $this->state(fn () => ['teacher_id' => $teacher->id]);
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => AssignmentStatus::Published->value]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => AssignmentStatus::Draft->value]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => AssignmentStatus::Closed->value]);
    }

    public function withoutDueDate(): static
    {
        return $this->state(fn () => ['due_at' => null]);
    }
}
