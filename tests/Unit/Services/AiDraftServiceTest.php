<?php

namespace Tests\Unit\Services;

use App\Enums\AiDraftReviewStatus;
use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\AiQuestionDraft;
use App\Models\Course;
use App\Models\Topic;
use App\Models\User;
use App\Services\AiDraftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiDraftServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'teacher', 'guard_name' => 'web']);
    }

    public function test_approve_creates_real_question_in_database(): void
    {
        $teacher = User::factory()->create()->syncRoles('teacher');
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $topic = Topic::factory()->for($course)->create();

        $draft = AiQuestionDraft::create([
            'topic_id' => $topic->id,
            'generated_payload' => [
                'type' => 'mcq',
                'prompt' => 'What is the capital of France?',
                'options' => ['Paris', 'London', 'Rome'],
                'correct_option' => 'Paris',
                'model_answer' => 'Paris',
                'rubric' => ['Must mention Paris'],
                'points' => 5,
                'difficulty' => 'easy',
            ],
            'review_status' => 'pending',
        ]);

        $service = new AiDraftService;
        $question = $service->approve($topic, $draft, $teacher->id);

        $this->assertNotNull($question->id);
        $this->assertEquals($topic->id, $question->topic_id);
        $this->assertEquals('What is the capital of France?', $question->prompt);
        $this->assertEquals(QuestionSource::AiGenerated, $question->source);
        $this->assertEquals(QuestionStatus::Approved, $question->status);
        $this->assertEquals($teacher->id, $question->created_by);
        $this->assertEquals(QuestionType::MultipleChoice, $question->type);
        $this->assertEquals(['Paris', 'London', 'Rome'], $question->options);
        $this->assertEquals('Paris', $question->correct_option);

        $draft->refresh();
        $this->assertEquals(AiDraftReviewStatus::Approved, $draft->review_status);
        $this->assertEquals($teacher->id, $draft->reviewed_by);
        $this->assertEquals($teacher->id, $draft->approved_by);
        $this->assertNotNull($draft->approved_at);
    }

    public function test_model_exists(): void
    {
        $this->assertTrue(class_exists(AiQuestionDraft::class));
    }
}
