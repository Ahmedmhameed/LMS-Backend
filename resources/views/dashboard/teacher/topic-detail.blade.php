<x-layouts.dashboard role="teacher" :title="$topic->title . ' | Nocturnal Scholar'">

    {{-- Breadcrumb --}}
    <div class="mb-6">
        <a href="{{ route('courses.show', $topic->course) }}" class="text-primary font-label-sm text-label-sm uppercase tracking-wider hover:underline">
            {{ $topic->course->name }}
        </a>
        <h1 class="font-headline-lg text-headline-lg text-on-surface mt-2">{{ $topic->title }}</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter">
        {{-- Left: Curriculum --}}
        <div class="lg:col-span-7 space-y-gutter">
            <x-ui.card variant="default" padding="lg">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Curriculum</h2>
                    <form method="POST" action="{{ route('topics.update', $topic) }}" class="flex gap-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="title" value="{{ $topic->title }}" />
                        <input type="hidden" name="curriculum_text" value="{{ $topic->curriculum_text }}" />
                        <x-ui.button variant="ghost" size="sm" type="submit">
                            <span class="material-symbols-outlined text-sm">save</span>
                            Save
                        </x-ui.button>
                    </form>
                </div>

                @if ($topic->curriculum_file_path && $topic->extraction_status?->value !== 'completed')
                    <div class="mb-4 p-3 rounded-lg border {{ $topic->extraction_status?->value === 'failed' ? 'bg-red-500/10 border-red-500/30 text-red-400' : 'bg-secondary/10 border-secondary/30 text-secondary' }} flex items-center gap-3">
                        <span class="material-symbols-outlined text-[18px]">
                            {{ $topic->extraction_status?->value === 'failed' ? 'error' : ($topic->extraction_status?->value === 'processing' ? 'sync' : 'hourglass_top') }}
                        </span>
                        <div>
                            <p class="font-label-md text-label-md">
                                {{ $topic->extraction_status?->value === 'failed' ? 'Extraction failed' : 'Extracting curriculum...' }}
                            </p>
                            @if ($topic->extraction_error)
                                <p class="font-body-sm text-body-sm opacity-80">{{ $topic->extraction_error }}</p>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="prose prose-invert max-w-none">
                    @if ($topic->curriculum_text)
                        <p class="font-body-md text-body-md text-on-surface whitespace-pre-wrap leading-relaxed">{{ $topic->curriculum_text }}</p>
                    @else
                        <x-ui.empty-state
                            icon="description"
                            title="No curriculum yet"
                            description="Upload a document or paste your lecture notes to generate questions with AI."
                        />
                    @endif
                </div>
            </x-ui.card>

            <div class="border-t border-outline-variant/10 mt-6 pt-6">
                <h3 class="font-headline-sm text-headline-sm text-on-surface mb-4">Upload Curriculum</h3>
                <form method="POST" action="{{ route('topics.curriculum.store', $topic) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-3">
                    @csrf
                    <input type="file" name="curriculum_file" accept=".pdf,.docx,.doc,.txt" required
                           class="flex-1 bg-surface-container border border-outline-variant/20 rounded-lg px-4 py-2 text-body-sm text-on-surface file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary file:text-on-primary file:font-label-sm hover:file:opacity-90" />
                    <x-ui.button variant="secondary" size="md" type="submit">
                        <span class="material-symbols-outlined text-[18px]">upload</span>
                        Upload
                    </x-ui.button>
                </form>
                <p class="text-label-sm text-on-surface-variant mt-2">Supports PDF, DOCX, and plain text files up to 10MB.</p>
            </div>

            {{-- AI Generation --}}
            <x-ui.card variant="tonal" padding="md">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Generate Questions with AI</h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Create assessment items from this topic's curriculum.</p>
                    </div>
                    <x-ui.button variant="secondary" size="md" :href="route('topics.ai-questions.review', $topic)">
                        <span class="material-symbols-outlined text-[18px]">auto_awesome</span>
                        Generate
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>

        {{-- Right: Question Bank --}}
        <div class="lg:col-span-5 space-y-gutter">
            <x-ui.card variant="default" padding="md">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Question Bank</h3>
                    <span class="text-label-sm px-2 py-1 bg-surface-variant text-on-surface-variant rounded-full">
                        {{ $topic->questions->count() }} {{ \Illuminate\Support\Str::plural('question', $topic->questions->count()) }}
                    </span>
                </div>
                <div class="space-y-3 max-h-[600px] overflow-y-auto custom-scrollbar pr-2">
                    @forelse ($topic->questions as $question)
                        @php $isAi = $question->source === \App\Enums\QuestionSource::AiGenerated; @endphp
                        <div class="p-4 rounded-xl border {{ $isAi ? 'border-tertiary/20 bg-tertiary/5' : 'border-outline-variant/10 bg-surface-container' }} transition-all">
                            <div class="flex items-center gap-2 mb-2 flex-wrap">
                                @if ($isAi)
                                    <x-ui.badge :ai="true" status="released" class="text-[10px]">AI {{ strtoupper($question->status->value) }}</x-ui.badge>
                                @endif
                                <span class="text-[10px] uppercase tracking-wider text-on-surface-variant font-bold px-1.5 py-0.5 border border-outline-variant/20 rounded">{{ $question->type->label() }}</span>
                                <span class="text-[10px] uppercase tracking-wider text-on-surface-variant font-bold px-1.5 py-0.5 border border-outline-variant/20 rounded">{{ $question->points }} pts</span>
                            </div>
                            <p class="font-body-sm text-body-sm text-on-surface mb-2">{{ $question->prompt }}</p>
                            @if ($question->type === \App\Enums\QuestionType::MultipleChoice && $question->correct_option)
                                <p class="text-label-sm text-on-surface-variant">Correct: {{ data_get($question->options, $question->correct_option, $question->correct_option) }}</p>
                            @elseif ($question->type === \App\Enums\QuestionType::TrueFalse)
                                <p class="text-label-sm text-on-surface-variant">Answer: {{ ucfirst($question->correct_option ?? 'n/a') }}</p>
                            @elseif ($question->model_answer)
                                <p class="text-label-sm text-on-surface-variant line-clamp-2">{{ $question->model_answer }}</p>
                            @endif
                        </div>
                    @empty
                        <x-ui.empty-state
                            icon="quiz"
                            title="No questions yet"
                            description="Add a question manually or generate a set with AI."
                        />
                    @endforelse
                </div>
                <div class="mt-4">
                    <x-ui.button variant="primary" size="md" class="w-full" :href="route('topics.questions.create', $topic)">
                        <span class="material-symbols-outlined text-[18px]">add_circle</span>
                        Add Question
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    </div>

</x-layouts.dashboard>
