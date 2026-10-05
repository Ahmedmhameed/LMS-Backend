@php
    $isEdit = isset($question);
    $topic = $isEdit ? $question->topic : $topic;
    $action = $isEdit ? route('questions.update', $question) : route('topics.questions.store', $topic);
    $q = $question ?? null;
@endphp

<x-layouts.dashboard role="teacher" :title="($isEdit ? 'Edit' : 'Create') . ' Question | Nocturnal Scholar'">

    <div class="max-w-[1000px] mx-auto">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-8">
            <div class="flex flex-col gap-1">
                <a href="{{ route('topics.questions.index', $topic) }}" class="flex items-center gap-2 text-primary hover:underline">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    <span class="font-label-md text-label-md uppercase tracking-wider">Back to Question Bank</span>
                </a>
                <h1 class="font-headline-lg text-headline-lg text-on-surface mt-2">{{ $isEdit ? 'Edit Question' : 'Create New Question' }}</h1>
                <p class="font-body-md text-body-md text-on-surface-variant">Configure your question parameters and define success criteria for {{ $topic->title }}.</p>
            </div>
            <x-ui.button variant="primary" size="md" type="submit" form="question-form">
                {{ $isEdit ? 'Save Changes' : 'Create Question' }}
            </x-ui.button>
        </div>

        <form method="POST" action="{{ $action }}" id="question-form">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter">
                {{-- Main Form --}}
                <div class="lg:col-span-8 flex flex-col gap-gutter">
                    <x-ui.card variant="default" padding="md">
                        <label class="font-label-md text-label-md text-on-surface-variant flex items-center gap-2 mb-4">
                            <span class="material-symbols-outlined text-primary">edit_note</span>
                            Question Content
                        </label>
                        <x-ui.textarea
                            name="prompt"
                            label=""
                            value="{{ old('prompt', $q?->prompt) }}"
                            placeholder="Enter the question stem here..."
                            rows="5"
                            required
                        />
                    </x-ui.card>

                    <x-ui.card variant="default" padding="md">
                        <div class="flex flex-col gap-6">
                            <div class="flex flex-col gap-4">
                                <label class="font-label-md text-label-md text-on-surface-variant">Question Type</label>
                                <x-ui.select
                                    name="type"
                                    :options="\App\Enums\QuestionType::cases()->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()"
                                    :value="old('type', $q?->type?->value)"
                                />
                            </div>

                            {{-- MCQ Options --}}
                            <div class="flex flex-col gap-4">
                                <label class="font-label-md text-label-md text-on-surface-variant">Options (Multiple Choice)</label>
                                <p class="text-body-sm text-on-surface-variant -mt-2">Fill option labels and pick the correct one. Leave blank for non-MCQ types.</p>
                                @php $options = old('options', $q?->options ?? []); $correct = old('correct_option', $q?->correct_option); @endphp
                                @foreach (['A', 'B', 'C', 'D'] as $key)
                                    <div class="flex items-center gap-3 p-3 bg-surface-container rounded-lg border border-outline-variant/20">
                                        <input type="radio" name="correct_option" value="{{ $key }}" {{ $correct === $key ? 'checked' : '' }} class="w-5 h-5 text-secondary border-outline focus:ring-secondary bg-surface-container" />
                                        <span class="font-bold text-on-surface-variant w-4">{{ $key }}</span>
                                        <input type="text" name="options[{{ $key }}]" value="{{ data_get($options, $key) }}"
                                            class="flex-1 bg-transparent border-none focus:ring-0 text-on-surface font-body-md text-body-md"
                                            placeholder="Option {{ $key }} text..." />
                                    </div>
                                @endforeach
                            </div>

                            {{-- Model Answer --}}
                            <div class="flex flex-col gap-3">
                                <label class="font-label-md text-label-md text-on-surface-variant">Model Answer (Short Answer / Essay)</label>
                                <x-ui.textarea
                                    name="model_answer"
                                    value="{{ old('model_answer', $q?->model_answer) }}"
                                    placeholder="Provide the ideal answer for AI-grading reference..."
                                    rows="4"
                                />
                            </div>
                        </div>
                    </x-ui.card>
                </div>

                {{-- Sidebar --}}
                <div class="lg:col-span-4 flex flex-col gap-gutter">
                    <x-ui.card variant="default" padding="md" class="flex flex-col gap-8">
                        <div class="flex flex-col gap-4">
                            <label class="font-label-md text-label-md text-on-surface-variant uppercase">Difficulty</label>
                            <x-ui.select
                                name="difficulty"
                                :options="['' => '— None —'] + \App\Enums\Difficulty::cases()->mapWithKeys(fn ($d) => [$d->value => ucfirst($d->value)])->all()"
                                :value="old('difficulty', $q?->difficulty?->value)"
                            />
                        </div>

                        <div class="flex flex-col gap-4">
                            <label class="font-label-md text-label-md text-on-surface-variant uppercase">Base Points</label>
                            <div class="relative">
                                <input name="points" type="number" min="1" required value="{{ old('points', $q?->points ?? 10) }}"
                                    class="w-full bg-surface-container border border-outline-variant/30 rounded-lg px-4 py-3 text-on-surface focus:ring-2 focus:ring-primary pl-12 font-headline-sm text-headline-sm font-bold" />
                                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-primary">stars</span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <label class="font-label-md text-label-md text-on-surface-variant uppercase">Topic</label>
                            <div class="px-3 py-2 rounded-lg bg-surface-variant/50 border border-outline-variant/40 text-on-surface text-sm">
                                {{ $topic->title }}
                            </div>
                        </div>
                    </x-ui.card>

                    @if ($isEdit)
                        <div class="px-4 py-3 bg-surface-container-low rounded-lg border border-outline-variant/10">
                            <div class="flex items-center gap-1 text-[11px] text-on-surface-variant font-medium">
                                <span class="material-symbols-outlined text-xs">history</span>
                                Last edited {{ $q->updated_at?->diffForHumans() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>

</x-layouts.dashboard>
