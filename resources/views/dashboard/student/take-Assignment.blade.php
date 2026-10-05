<x-layouts.dashboard role="student" :title="$assignment->title . ' | Nocturnal Scholar'">

    @php
        $questions = $assignment->questions;
        $total = $questions->count();
        $answered = isset($submission) ? $submission->answers->count() : 0;

        if (! isset($submission)) {
            $submission = (object) [
                'id' => null,
                'status' => \App\Enums\SubmissionStatus::InProgress,
                'answers' => collect(),
            ];
        }
    @endphp

    {{-- Header --}}
    <div class="mb-8">
        <div class="flex items-center gap-2 text-primary mb-2">
            <span class="font-label-md text-label-md uppercase tracking-widest">{{ $assignment->course->name }}</span>
        </div>
        <h1 class="font-headline-md text-headline-md mb-2">{{ $assignment->title }}</h1>
        <div class="flex flex-wrap items-center gap-4 text-on-surface-variant font-body-sm text-body-sm">
            <span class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">quiz</span>
                {{ $answered }} of {{ $total }} {{ \Illuminate\Support\Str::plural('question', $total) }} answered
            </span>
            <span class="flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                Due {{ $assignment->due_at ? $assignment->due_at->format('M j, Y \a\t g:i A') : 'No due date' }}
            </span>
            @if ($assignment->due_at && $assignment->due_at->isPast())
                <x-ui.badge status="rejected">Overdue</x-ui.badge>
            @elseif ($assignment->due_at && $assignment->due_at->isBetween(now(), now()->addDay()))
                <x-ui.badge status="graded">Due Soon</x-ui.badge>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('assignments.submissions.store', $assignment) }}" id="assignment-form">
        @csrf
        <div class="space-y-8">
            @foreach ($questions as $i => $question)
                @php
                    $answer = $submission->answers->firstWhere('question_id', $question->id);
                    $options = $question->options ?? [];
                @endphp
                <x-ui.card variant="default" padding="lg">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-widest">
                            Question {{ $i + 1 }} of {{ $total }}
                        </span>
                        <span class="bg-primary/10 text-primary-fixed-dim px-2 py-0.5 rounded text-[10px] font-bold">
                            {{ $question->points }} PTS
                        </span>
                        <span class="text-on-surface-variant text-[10px] uppercase tracking-wider">
                            {{ $question->type->label() }}
                        </span>
                    </div>

                    <h2 class="font-headline-sm text-headline-sm mb-6 leading-tight text-on-surface">
                        {{ $question->prompt }}
                    </h2>

                    @if ($question->rubric)
                        <div class="p-6 bg-surface-container-low rounded-xl border border-outline-variant/10 mb-6">
                            <h3 class="font-label-md text-label-md text-on-surface mb-3 flex items-center gap-2">
                                <span class="material-symbols-outlined text-secondary text-[18px]">info</span>
                                Evaluation Criteria
                            </h3>
                            <ul class="text-body-sm font-body-sm space-y-2 list-disc pl-4 text-on-surface-variant">
                                @foreach ($question->rubric as $criterion)
                                    <li>{{ $criterion }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <input type="hidden" name="answers[{{ $i }}][question_id]" value="{{ $question->id }}" />

                    @if (in_array($question->type, [\App\Enums\QuestionType::Essay, \App\Enums\QuestionType::ShortAnswer]))
                        <x-ui.textarea
                            name="answers[{{ $i }}][answer_text]"
                            label="Your Answer"
                            :value="$answer?->answer_text"
                            placeholder="Type your answer here..."
                            rows="6"
                        />

                    @elseif ($question->type === \App\Enums\QuestionType::TrueFalse)
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 p-4 rounded-xl border border-outline-variant/20 cursor-pointer hover:border-primary/40 transition-colors {{ ($answer?->selected_option) === 'True' ? 'border-primary/50 bg-primary/5' : '' }}">
                                <input type="radio" name="answers[{{ $i }}][selected_option]" value="True" class="accent-primary" {{ ($answer?->selected_option) === 'True' ? 'checked' : '' }} />
                                <span class="font-body-md text-on-surface">True</span>
                            </label>
                            <label class="flex items-center gap-3 p-4 rounded-xl border border-outline-variant/20 cursor-pointer hover:border-primary/40 transition-colors {{ ($answer?->selected_option) === 'False' ? 'border-primary/50 bg-primary/5' : '' }}">
                                <input type="radio" name="answers[{{ $i }}][selected_option]" value="False" class="accent-primary" {{ ($answer?->selected_option) === 'False' ? 'checked' : '' }} />
                                <span class="font-body-md text-on-surface">False</span>
                            </label>
                        </div>

                    @elseif ($question->type === \App\Enums\QuestionType::MultipleChoice)
                        <div class="space-y-3">
                            @foreach ($options as $key => $text)
                                <label class="flex items-center gap-3 p-4 rounded-xl border border-outline-variant/20 cursor-pointer hover:border-primary/40 transition-colors {{ ($answer?->selected_option) === (string) $key ? 'border-primary/50 bg-primary/5' : '' }}">
                                    <input type="radio" name="answers[{{ $i }}][selected_option]" value="{{ $key }}" class="accent-primary" {{ ($answer?->selected_option) === (string) $key ? 'checked' : '' }} />
                                    <span class="font-body-md text-on-surface">
                                        <span class="font-bold mr-2">{{ $key }}.</span>{{ $text }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                    @else
                        <x-ui.textarea
                            name="answers[{{ $i }}][answer_text]"
                            label="Your Answer"
                            :value="$answer?->answer_text"
                            placeholder="Type your answer here..."
                            rows="4"
                        />
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-between mt-8">
            <x-ui.button variant="ghost" :href="route('student.assignments.index')">
                <span class="material-symbols-outlined">arrow_back</span>
                Exit
            </x-ui.button>

            <div class="flex items-center gap-4">
                <button type="submit" form="assignment-form" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-outline-variant/20 text-on-surface font-label-md hover:bg-surface-variant/30 transition-all">
                    Save Draft
                </button>
                <button type="submit" form="assignment-form" formaction="{{ route('assignments.submissions.submit', $assignment) }}" class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary text-on-primary rounded-lg font-bold font-label-md hover:brightness-110 transition-all shadow-lg shadow-primary/10">
                    Submit Assignment
                    <span class="material-symbols-outlined">send</span>
                </button>
            </div>
        </div>
    </form>

</x-layouts.dashboard>
