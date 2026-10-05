<?php

namespace Database\Seeders;

use App\Models\AiQuestionDraft;
use App\Models\Topic;
use Illuminate\Database\Seeder;

class AiQuestionDraftSeeder extends Seeder
{
    public function run(): void
    {
        // A handful of pending AI drafts per topic so the review queue has
        // real rows to display.
        Topic::all()->each(function (Topic $topic) {
            AiQuestionDraft::factory()
                ->forTopic($topic)
                ->pending()
                ->count(fake()->numberBetween(1, 2))
                ->create();
        });
    }
}
