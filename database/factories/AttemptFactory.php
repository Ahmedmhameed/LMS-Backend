<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Attempt;
use Illuminate\Support\Str;

class AttemptFactory extends Factory
{
    protected $model = Attempt::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'assessment_id' => \App\Models\Assessment::factory(),
            'student_id' => \App\Models\User::factory(),
            'attempt_number' => 1,
            'status' => 'submitted',
            'is_released' => false,
            'submitted_at' => now(),
        ];
    }
}
