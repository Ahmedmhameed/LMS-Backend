<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Topic;
use Illuminate\Database\Seeder;

class TopicSeeder extends Seeder
{
    public function run(): void
    {
        Course::all()->each(function (Course $course) {
            $animalTopics = [
                [
                    'title' => 'Farm Animals',
                    'curriculum_text' => 'Farm animals are animals that are raised on farms for food, work, or other purposes. Common farm animals include cows, pigs, chickens, sheep, and horses. Each animal has unique characteristics: cows give us milk, pigs are intelligent and curious, chickens lay eggs, sheep provide wool, and horses help with farm work. Understanding farm animals helps us appreciate where our food comes from and how to care for animals responsibly.',
                ],
                [
                    'title' => 'Wild Animals of the Forest',
                    'curriculum_text' => 'Forests are home to many amazing wild animals. Bears, deer, foxes, squirrels, and owls are just a few examples. Forest animals have special adaptations to survive: bears hibernate in winter, deer have strong legs for running, foxes have excellent hearing, squirrels climb trees easily, and owls can see in the dark. Forests provide food, shelter, and space for these animals to live and raise their young.',
                ],
                [
                    'title' => 'Ocean Creatures',
                    'curriculum_text' => 'The ocean is full of fascinating creatures ranging from tiny fish to huge whales. Dolphins are intelligent mammals that live in groups called pods. Octopuses have eight arms and can change color to hide. Sharks are powerful hunters with many sharp teeth. Jellyfish drift through the water with their long tentacles. Sea turtles swim great distances to lay their eggs on beaches. Ocean animals come in all shapes, sizes, and colors.',
                ],
                [
                    'title' => 'Animal Babies',
                    'curriculum_text' => 'Many baby animals have special names. A baby cow is called a calf, a baby cat is a kitten, a baby dog is a puppy, a baby horse is a foal, a baby sheep is a lamb, and a baby pig is a piglet. Baby animals often look different from adult animals - they may be smaller, fluffier, or have different colors. Parents teach their babies important skills like finding food and staying safe from danger.',
                ],
                [
                    'title' => 'What Animals Eat',
                    'curriculum_text' => 'Animals eat different types of food based on their bodies and where they live. Herbivores eat only plants, like cows, rabbits, and deer. Carnivores eat other animals, like lions, wolves, and eagles. Omnivores eat both plants and animals, like bears, pigs, and humans. Some animals have special eating habits: pandas mostly eat bamboo, koalas eat eucalyptus leaves, and hummingbirds drink sweet nectar from flowers.',
                ],
                [
                    'title' => 'Animal Homes',
                    'curriculum_text' => 'Animals build or find homes to stay safe and comfortable. Birds build nests in trees using twigs and leaves. Rabbits dig burrows underground. Beavers build dams and lodges using branches and mud. Ants create large underground colonies with many rooms. Bears sleep in caves during winter. Some animals, like turtles, carry their homes on their backs. Animal homes protect them from weather and predators.',
                ],
            ];

            Topic::create([
                'course_id' => $course->id,
                'title' => fake()->randomElement($animalTopics)['title'],
                'curriculum_text' => fake()->randomElement($animalTopics)['curriculum_text'],
            ]);
        });
    }
}
