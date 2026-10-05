<x-layouts.dashboard role="student" title="Assignment Results | Nocturnal Scholar">

    @php
        $answers = $submission->answers->sortBy(fn ($a) => $a->question?->pivot?->order ?? 0);
        $totalPossible = $answers->sum(fn ($a) => $a->question?->points ?? 0);
        $earned = $answers->sum(fn ($a) => $a->final_score ?? $a->ai_score ?? $a->teacher_score ?? 0);
    @endphp

    {{-- Result Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-6 mb-8">
        <div>
            <nav class="flex items-center gap-2 text-on-surface-variant mb-2">
                <span class="font-label-md text-label-md">{{ $submission->assignment->course->name }}</span>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                <span class="font-label-md text-label-md text-primary">{{ $submission->assignment->title }}</span>
            </nav>
            <h1 class="font-headline-lg text-headline-lg mb-2">Assignment Results</h1>
            <p class="text-on-surface-variant font-body-sm max-w-xl">
                A detailed breakdown of your submission
                @if ($submission->submitted_at)
                    submitted on {{ $submission->submitted_at->format('M j, Y') }}.
                @endif
            </p>
        </div>
        <div class="flex flex-col items-center md:items-end">
            <div class="bg-primary-container/10 p-6 rounded-2xl border border-primary/20 flex flex-col items-center">
                <span class="text-on-surface-variant font-label-md mb-1">TOTAL SCORE</span>
                <div class="flex items-baseline gap-1">
                    <span class="font-headline-lg text-headline-lg text-primary">{{ $earned }}</span>
                    <span class="text-on-surface-variant font-headline-sm">/ {{ $totalPossible ?: '—' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Question Breakdown --}}
    <div class="space-y-6">
        @forelse ($answers as $i => $answer)
            @php
                $question = $answer->question;
                $score = $answer->final_score ?? $answer->ai_score ?? $answer->teacher_score;
                $points = $question?->points ?? 0;
                $isCorrect = $question && in_array($question->type, [\App\Enums\QuestionType::MultipleChoice, \App\Enums\QuestionType::TrueFalse]) && $answer->selected_option === $question->correct_option;
                $hasFeedback = $answer->ai_feedback || $answer->teacher_feedback;
            @endphp
            <x-ui.card variant="default" padding="none" class="overflow-hidden">
                <div class="p-6 border-b border-outline-variant/10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-4">
                        <span class="w-8 h-8 rounded bg-surface-container-highest flex items-center justify-center font-bold text-primary">
                            {{ $i + 1 }}
                        </span>
                        <div>
                            <h4 class="font-headline-sm text-headline-sm text-on-surface">{{ $question?->prompt ?? 'Question' }}</h4>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="font-label-sm text-on-surface-variant">
                                    {{ $question ? $question->type->label() : 'Question' }} • {{ $points }} Points
                                </span>
                                @if ($isCorrect)
                                    <x-ui.badge status="released">Correct</x-ui.badge>
                                @elseif ($question && in_array($question->type, [\App\Enums\QuestionType::MultipleChoice, \App\Enums\QuestionType::TrueFalse]))
                                    <x-ui.badge status="rejected">Incorrect</x-ui.badge>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-headline-md text-headline-md text-on-surface">{{ $score !== null ? $score : '—' }}</span>
                        <span class="text-on-surface-variant font-label-sm">/ {{ $points }}</span>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    {{-- Your Answer --}}
                    <div>
                        <span class="font-label-md text-primary mb-2 block uppercase tracking-wider">Your Answer</span>
                        <div class="p-4 rounded-lg bg-surface-container-lowest border border-outline-variant/10 font-body-md text-on-surface leading-relaxed">
                            @if ($answer->answer_text)
                                {{ $answer->answer_text }}
                            @elseif ($answer->selected_option)
                                <span class="font-bold mr-2">{{ $answer->selected_option }}.</span>
                                {{ $question?->options[$answer->selected_option] ?? '' }}
                            @else
                                <span class="text-on-surface-variant italic">No answer recorded.</span>
                            @endif
                        </div>
                    </div>

                    {{-- Model Answer (if available) --}}
                    @if ($question?->model_answer)
                        <div>
                            <span class="font-label-md text-on-surface-variant mb-2 block uppercase tracking-wider">Model Answer</span>
                            <div class="p-4 rounded-lg bg-surface/40 border border-outline-variant/10 font-body-md text-on-surface-variant leading-relaxed italic">
                                {{ $question->model_answer }}
                            </div>
                        </div>
                    @endif

                    {{-- Feedback --}}
                    @if ($hasFeedback)
                        <div class="p-4 bg-tertiary-container/5 border border-tertiary-container/20 rounded-lg">
                            <span class="text-tertiary font-label-sm block mb-1">Feedback</span>
                            <p class="font-body-sm text-on-surface">{{ $answer->teacher_feedback ?? $answer->ai_feedback }}</p>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.card variant="default" padding="md">
                <div class="text-center py-12 text-on-surface-variant">
                    <span class="material-symbols-outlined text-[48px] opacity-40" data-icon="quiz">quiz</span>
                    <p class="text-body-md mt-3">No answers have been recorded for this submission yet.</p>
                </div>
            </x-ui.card>
        @endforelse
    </div>

</x-layouts.dashboard>
