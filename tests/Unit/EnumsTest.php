<?php

namespace Tests\Unit;

use App\Enums\AssignmentStatus;
use App\Enums\Difficulty;
use App\Enums\QuestionSource;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Enums\SubmissionStatus;

it('has correct question types', function () {
    expect(QuestionType::cases())->toHaveCount(4);
    expect(QuestionType::MultipleChoice->value)->toBe('mcq');
    expect(QuestionType::TrueFalse->value)->toBe('true_false');
    expect(QuestionType::ShortAnswer->value)->toBe('short_answer');
    expect(QuestionType::Essay->value)->toBe('essay');
});

it('has correct submission statuses', function () {
    expect(SubmissionStatus::cases())->toHaveCount(4);
    expect(SubmissionStatus::InProgress->value)->toBe('in_progress');
    expect(SubmissionStatus::Submitted->value)->toBe('submitted');
    expect(SubmissionStatus::Graded->value)->toBe('graded');
    expect(SubmissionStatus::Released->value)->toBe('released');
});

it('has correct assignment statuses', function () {
    expect(AssignmentStatus::cases())->toHaveCount(3);
    expect(AssignmentStatus::Draft->value)->toBe('draft');
    expect(AssignmentStatus::Published->value)->toBe('published');
    expect(AssignmentStatus::Closed->value)->toBe('closed');
});

it('has correct difficulty levels', function () {
    expect(Difficulty::cases())->toHaveCount(3);
    expect(Difficulty::Easy->value)->toBe('easy');
    expect(Difficulty::Medium->value)->toBe('medium');
    expect(Difficulty::Hard->value)->toBe('hard');
});

it('has correct question sources', function () {
    expect(QuestionSource::cases())->toHaveCount(3);
    expect(QuestionSource::Manual->value)->toBe('manual');
    expect(QuestionSource::AiGenerated->value)->toBe('ai_generated');
    expect(QuestionSource::Import->value)->toBe('import');
});

it('has correct question statuses', function () {
    expect(QuestionStatus::cases())->toHaveCount(3);
    expect(QuestionStatus::Draft->value)->toBe('draft');
    expect(QuestionStatus::Approved->value)->toBe('approved');
    expect(QuestionStatus::Archived->value)->toBe('archived');
});
