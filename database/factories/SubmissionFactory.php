<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'student_id' => User::factory(),
            'status' => fake()->randomElement(SubmissionStatus::cases())->value,
            'submitted_at' => null,
        ];
    }

    public function forAssignment(Assignment $assignment): static
    {
        return $this->state(fn () => ['assignment_id' => $assignment->id]);
    }

    public function forStudent(User $student): static
    {
        return $this->state(fn () => ['student_id' => $student->id]);
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => SubmissionStatus::InProgress->value,
            'submitted_at' => null,
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => [
            'status' => SubmissionStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
    }

    public function graded(): static
    {
        return $this->state(fn () => [
            'status' => SubmissionStatus::Graded->value,
            'submitted_at' => now(),
        ]);
    }

    public function released(): static
    {
        return $this->state(fn () => [
            'status' => SubmissionStatus::Released->value,
            'submitted_at' => now(),
        ]);
    }
}
