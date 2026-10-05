<?php

namespace Database\Seeders;

use App\Enums\Difficulty;
use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        Topic::all()->each(function (Topic $topic) {
            $teacher = $topic->course->teacher;

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::MultipleChoice->value,
                'prompt' => 'Which of the following animals gives us milk?',
                'options' => [
                    'A' => 'Cow',
                    'B' => 'Cat',
                    'C' => 'Rabbit',
                    'D' => 'Bird',
                ],
                'correct_option' => 'A',
                'model_answer' => null,
                'rubric' => null,
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Approved->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::MultipleChoice->value,
                'prompt' => 'What is a baby sheep called?',
                'options' => [
                    'A' => 'Calf',
                    'B' => 'Lamb',
                    'C' => 'Puppy',
                    'D' => 'Kitten',
                ],
                'correct_option' => 'B',
                'model_answer' => null,
                'rubric' => null,
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Approved->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::TrueFalse->value,
                'prompt' => 'Fish can breathe air through gills underwater.',
                'options' => ['true' => 'True', 'false' => 'False'],
                'correct_option' => 'true',
                'model_answer' => null,
                'rubric' => null,
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Approved->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::ShortAnswer->value,
                'prompt' => 'Name one animal that lives in the ocean.',
                'options' => null,
                'correct_option' => null,
                'model_answer' => 'A dolphin (or any other ocean animal like a whale, shark, octopus, or fish).',
                'rubric' => ['Answer must name one ocean animal.'],
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Approved->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::Essay->value,
                'prompt' => 'Describe your favorite animal. Tell us where it lives, what it eats, and one interesting fact about it.',
                'options' => null,
                'correct_option' => null,
                'model_answer' => 'Students should describe one animal, mention its habitat, diet, and share an interesting fact. For example: "My favorite animal is the elephant. Elephants live in Africa and Asia. They eat grass, leaves, and fruit. An interesting fact is that elephants use their trunks to drink water and spray themselves to stay cool."',
                'rubric' => ['Animal is named.', 'Habitat is described.', 'Diet is mentioned.', 'One interesting fact is included.'],
                'points' => 10,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Approved->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::MultipleChoice->value,
                'prompt' => 'Which animal is known as the king of the jungle?',
                'options' => [
                    'A' => 'Tiger',
                    'B' => 'Elephant',
                    'C' => 'Lion',
                    'D' => 'Giraffe',
                ],
                'correct_option' => 'C',
                'model_answer' => null,
                'rubric' => null,
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::AiGenerated->value,
                'status' => QuestionStatus::Draft->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::ShortAnswer->value,
                'prompt' => 'What do pandas mostly eat?',
                'options' => null,
                'correct_option' => null,
                'model_answer' => 'Bamboo.',
                'rubric' => ['Answer must mention bamboo.'],
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::AiGenerated->value,
                'status' => QuestionStatus::Draft->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::MultipleChoice->value,
                'prompt' => 'How many legs does a spider have?',
                'options' => [
                    'A' => 'Six',
                    'B' => 'Eight',
                    'C' => 'Ten',
                    'D' => 'Four',
                ],
                'correct_option' => 'B',
                'model_answer' => null,
                'rubric' => null,
                'points' => 5,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Archived->value,
            ]);

            Question::create([
                'topic_id' => $topic->id,
                'created_by' => $teacher->id,
                'type' => QuestionType::Essay->value,
                'prompt' => 'Why is it important to protect animals and their habitats? Give at least two reasons.',
                'options' => null,
                'correct_option' => null,
                'model_answer' => 'Protecting animals and habitats is important because animals are part of our ecosystem, they help maintain nature\'s balance, and many species provide benefits like pollination, pest control, and companionship. Additionally, future generations deserve to enjoy the same wildlife we have today.',
                'rubric' => ['At least two reasons are provided.', 'Reasons are clearly explained.'],
                'points' => 10,
                'difficulty' => Difficulty::Easy->value,
                'source' => QuestionSource::Manual->value,
                'status' => QuestionStatus::Archived->value,
            ]);
        });
    }
}
