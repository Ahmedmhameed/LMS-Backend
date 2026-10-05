<?php

namespace App\Providers;

use App\Events\AiQuestionDraftReviewed;
use App\Events\AnswerSubmitted;
use App\Events\CurriculumUploaded;
use App\Events\GradeReleased;
use App\Listeners\ExtractCurriculumText;
use App\Listeners\LogAiGrading;
use App\Listeners\NotifyStudentOfGradeRelease;
use App\Listeners\NotifyTeacherOfSubmission;
use App\Listeners\TriggerAiGrading;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        AnswerSubmitted::class => [
            NotifyTeacherOfSubmission::class,
            TriggerAiGrading::class,
        ],
        CurriculumUploaded::class => [
            ExtractCurriculumText::class,
        ],
        GradeReleased::class => [
            NotifyStudentOfGradeRelease::class,
        ],
        AiQuestionDraftReviewed::class => [
            LogAiGrading::class,
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
