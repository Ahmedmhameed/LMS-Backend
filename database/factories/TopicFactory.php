<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Topic>
 */
class TopicFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => fake()->randomElement([
                'Binary Search Trees',
                'Cellular Respiration',
                'Existentialism',
                'Stellar Evolution',
                'Keynesian Economics',
                'The French Revolution',
                'Graph Theory',
                'Genetic Inheritance',
                'Formal Logic',
                'Thermodynamics',
            ]),
            'curriculum_text' => fake()->paragraphs(2, true),
            'curriculum_file_path' => null,
        ];
    }

    public function forCourse(Course $course): static
    {
        return $this->state(fn () => ['course_id' => $course->id]);
    }
}
