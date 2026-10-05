<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Assessment;
use Illuminate\Support\Str;

class AssessmentFactory extends Factory
{
    protected $model = Assessment::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'course_id' => \App\Models\Course::factory(),
            'title' => $this->faker->sentence,
            'assessment_type' => 'assignment',
            'status' => 'draft',
        ];
    }
}
