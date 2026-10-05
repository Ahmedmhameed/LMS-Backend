<x-layouts.dashboard role="teacher" title="AI Grading Review | Nocturnal Scholar">

    @php
        $answers = $submission->answers->sortBy(fn ($a) => $a->question?->pivot?->order ?? 0);
        $graded = $answers->filter(fn ($a) => $a->final_score !== null)->count();
    @endphp

    {{-- Header Toolbar --}}
    <section class="mb-8 h-14 border-b border-outline-variant/10 flex items-center justify-between px-6 bg-surface-container-low">
        <div class="flex items-center gap-4">
            <a href="{{ route('assignments.gradebook', $submission->assignment) }}" class="text-on-surface-variant hover:text-on-surface">
                <span class="material-symbols-outlined">arrow_back</span>
            </a>
            <div class="flex flex-col">
                <span class="font-label-sm text-label-sm text-on-surface-variant">{{ $submission->assignment->course->name }}</span>
                <h2 class="font-label-md text-label-md font-bold">Review: {{ $submission->student->name }} — Submission #{{ $submission->id }}</h2>
            </div>
        </div>
        <div class="flex items-center gap-6">
            <div class="flex items-center gap-2">
                <span class="font-label-sm text-label-sm text-on-surface-variant">Progress</span>
                <div class="w-32 h-2 bg-surface-container-highest rounded-full overflow-hidden">
                    <div class="bg-primary h-full" style="width: {{ $answers->count() ? round($graded / $answers->count() * 100) : 0 }}%"></div>
                </div>
                <span class="font-label-sm text-label-sm font-bold">{{ $graded }}/{{ $answers->count() }}</span>
            </div>
            @if ($submission->status !== \App\Enums\SubmissionStatus::Released->value)
                <form method="POST" action="{{ route('submissions.release', $submission) }}" class="m-0">
                    @csrf
                    <x-ui.button variant="primary" size="sm" type="submit">
                        Release Grades
                    </x-ui.button>
                </form>
            @endif
        </div>
    </section>

    {{-- Answer Review Loop --}}
    <div class="space-y-8">
        @forelse ($answers as $index => $answer)
            @php
                $question = $answer->question;
                $score = $answer->final_score ?? $answer->ai_score ?? $answer->teacher_score;
                $max = $question?->points ?? 0;
                $needsReview = $answer->graded_by === \App\Enums\GradedBy::Ai;
            @endphp
            <x-ui.card variant="default" padding="none" class="overflow-hidden">
                {{-- Top: Question info --}}
                <div class="p-6 border-b border-outline-variant/10 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-4">
                        <span class="w-8 h-8 rounded bg-surface-container-highest flex items-center justify-center font-bold text-primary">
                            {{ $index + 1 }}
                        </span>
                        <div>
                            <h4 class="font-headline-sm text-headline-sm text-on-surface">{{ $question?->prompt ?? 'Question' }}</h4>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="font-label-sm text-on-surface-variant">
                                    {{ $question ? $question->type->label() : 'Question' }} • {{ $max }} Points
                                </span>
                                @if ($needsReview)
                                    <x-ui.badge :ai="true" status="graded" class="text-[10px]">Needs Review</x-ui.badge>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-headline-md text-headline-md text-on-surface">{{ $score !== null ? $score : '—' }}</span>
                        <span class="text-on-surface-variant font-label-sm">/ {{ $max }}</span>
                    </div>
                </div>

                {{-- Split View --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-outline-variant/10">
                    {{-- Left: Question & Rubric --}}
                    <div class="p-6 space-y-6 bg-surface">
                        @if ($question?->rubric)
                            <div class="space-y-4">
                                <h4 class="font-label-md text-label-md text-on-surface-variant flex items-center gap-2">
                                    <span class="material-symbols-outlined text-primary">rule</span>
                                    Grading Rubric
                                </h4>
                                <div class="space-y-3">
                                    @foreach ($question->rubric as $criterion)
                                        <div class="flex gap-4">
                                            <div class="w-10 h-10 flex-shrink-0 flex items-center justify-center rounded-lg bg-primary/10 text-primary font-bold text-[10px] text-center px-1">
                                                Rubric
                                            </div>
                                            <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $criterion }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if ($question?->model_answer)
                            <div class="space-y-4">
                                <h4 class="font-label-md text-label-md text-on-surface-variant flex items-center gap-2">
                                    <span class="material-symbols-outlined text-secondary">verified</span>
                                    Model Answer
                                </h4>
                                <div class="p-6 bg-surface-container-low rounded-xl border border-outline-variant/10 font-body-md text-body-md text-on-surface-variant leading-relaxed">
                                    {{ $question->model_answer }}
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Right: Student Answer & AI Grading --}}
                    <div class="p-6 space-y-6 bg-surface-container-low">
                        <div class="space-y-4">
                            <h4 class="font-label-md text-label-md text-on-surface-variant">Student Response</h4>
                            <div class="bg-surface p-6 rounded-xl border border-outline-variant/20 font-body-md text-body-md text-on-surface leading-relaxed">
                                @if ($answer->answer_text)
                                    {{ $answer->answer_text }}
                                @elseif ($answer->selected_option)
                                    <strong>{{ $answer->selected_option }}.</strong>
                                    {{ $question?->options[$answer->selected_option] ?? '' }}
                                @else
                                    <span class="text-on-surface-variant italic">No answer recorded.</span>
                                @endif
                            </div>
                        </div>

                        <x-ui.ai-review-panel
                            :ai-score="$score ?? 0"
                            :ai-max-score="$max"
                            ai-label="AI Grading Summary"
                            ai-badge-variant="{{ $needsReview ? 'pending' : 'graded' }}"
                            human-label="Student Answer"
                            :show-divider="true"
                        >
                            @if ($answer->ai_feedback || $answer->teacher_feedback)
                                <div class="space-y-3">
                                    <div class="flex gap-4">
                                        <div class="flex-shrink-0">
                                            <span class="material-symbols-outlined {{ $answer->teacher_feedback ? 'text-secondary' : 'text-tertiary' }}">
                                                {{ $answer->teacher_feedback ? 'person' : 'auto_awesome' }}
                                            </span>
                                        </div>
                                        <div class="space-y-1">
                                            <p class="font-label-md text-label-md">
                                                {{ $answer->teacher_feedback ? 'Teacher Feedback' : 'AI Feedback' }}
                                            </p>
                                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                                {{ $answer->teacher_feedback ?? $answer->ai_feedback }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </x-ui.ai-review-panel>

                        {{-- Override Form --}}
                        <form method="POST" action="{{ route('submissions.override', $submission) }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="answer_id" value="{{ $answer->id }}">
                            <div class="flex flex-col gap-2">
                                <label class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Override Score</label>
                                <div class="flex items-center gap-3">
                                    <input type="number" name="teacher_score" value="{{ $answer->final_score ?? $answer->ai_score ?? '' }}"
                                        class="w-24 bg-surface-container-highest border border-outline-variant/30 rounded-lg px-3 py-2 text-body-md text-on-surface focus:ring-2 focus:ring-primary focus:border-transparent outline-none"
                                        min="0" max="{{ $max }}" step="1" required>
                                    <span class="font-label-sm text-label-sm text-on-surface-variant">/ {{ $max }}</span>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Teacher Comments</label>
                                <x-ui.textarea name="teacher_feedback" :value="$answer->teacher_feedback ?? ''" placeholder="Add your notes or adjustment reasoning here..." rows="3" />
                            </div>
                            <x-ui.button variant="primary" size="sm" type="submit">
                                Save Override
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card variant="default" padding="lg">
                <div class="text-center py-12 text-on-surface-variant">
                    <span class="material-symbols-outlined text-[48px] opacity-40">inbox</span>
                    <p class="text-body-md mt-2">This submission has no answers to review.</p>
                </div>
            </x-ui.card>
        @endforelse
    </div>

</x-layouts.dashboard>
