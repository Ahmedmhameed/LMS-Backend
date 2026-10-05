<x-layouts.dashboard role="teacher" :title="$topic->title . ' — Question Bank | Nocturnal Scholar'">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <a href="{{ route('topics.show', $topic) }}" class="text-primary font-label-sm text-label-sm uppercase tracking-wider hover:underline">{{ $topic->course->name ?? 'Topic' }}</a>
            <h1 class="font-headline-lg text-headline-lg text-on-surface">{{ $topic->title }} — Question Bank</h1>
            <p class="font-body-md text-body-md text-on-surface-variant">Manage and curate questions for this topic.</p>
        </div>
        <x-ui.button variant="primary" size="md" :href="route('topics.questions.create', $topic)">
            <span class="material-symbols-outlined">post_add</span>
            New Question
        </x-ui.button>
    </div>

    {{-- Filters --}}
    <x-ui.card variant="default" padding="md" class="mb-6">
        <form method="GET" action="{{ route('topics.questions.index', $topic) }}" class="flex flex-wrap items-end gap-4">
            <div class="flex items-center gap-2 text-on-surface-variant">
                <span class="material-symbols-outlined">filter_list</span>
                <span class="font-label-md text-label-md uppercase tracking-wider">Filters</span>
            </div>
            <div class="flex-1 min-w-[180px]">
                <x-ui.select name="type" :options="['' => 'Question Type'] + \App\Enums\QuestionType::cases()->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()" :value="request('type')" />
            </div>
            <div class="flex-1 min-w-[180px]">
                <x-ui.select name="difficulty" :options="['' => 'Difficulty'] + \App\Enums\Difficulty::cases()->mapWithKeys(fn ($d) => [$d->value => ucfirst($d->value)])->all()" :value="request('difficulty')" />
            </div>
            <div class="flex-1 min-w-[180px]">
                <x-ui.select name="status" :options="['' => 'Status'] + \App\Enums\QuestionStatus::cases()->mapWithKeys(fn ($s) => [$s->value => ucfirst($s->value)])->all()" :value="request('status')" />
            </div>
            <div class="flex-1 min-w-[180px]">
                <x-ui.select name="source" :options="['' => 'Source'] + \App\Enums\QuestionSource::cases()->mapWithKeys(fn ($s) => [$s->value => $s === \App\Enums\QuestionSource::AiGenerated ? 'AI Generated' : 'Manual'])->all()" :value="request('source')" />
            </div>
            <x-ui.button variant="primary" size="sm" type="submit">Apply</x-ui.button>
            <a href="{{ route('topics.questions.index', $topic) }}" class="text-label-md text-on-surface-variant hover:underline">Reset</a>
        </form>
    </x-ui.card>

    {{-- Question Table --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low/50">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Question</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Type</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Difficulty</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Source</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Status</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($questions as $question)
                        <tr class="hover:bg-surface-variant/20 transition-colors group">
                            <td class="px-6 py-5 max-w-md">
                                <p class="font-label-md text-on-surface truncate">{{ $question->prompt }}</p>
                                <span class="text-label-sm text-on-surface-variant">{{ $question->points }} pts</span>
                            </td>
                            <td class="px-6 py-5">
                                <span class="text-label-sm bg-surface-container-high px-2 py-1 rounded border border-outline-variant/10">{{ $question->type->label() }}</span>
                            </td>
                            <td class="px-6 py-5">
                                <span class="text-label-md text-on-surface">{{ $question->difficulty ? ucfirst($question->difficulty->value) : '—' }}</span>
                            </td>
                            <td class="px-6 py-5">
                                @if ($question->source === \App\Enums\QuestionSource::AiGenerated)
                                    <div class="flex items-center gap-1.5 text-tertiary text-label-sm font-bold">
                                        <span class="material-symbols-outlined text-[16px]">auto_awesome</span>
                                        AI Generated
                                    </div>
                                @else
                                    <div class="flex items-center gap-1.5 text-on-surface-variant text-label-sm">
                                        <span class="material-symbols-outlined text-[16px]">person</span>
                                        Manual
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-5">
                                @php
                                    $statusStyles = match ($question->status) {
                                        \App\Enums\QuestionStatus::Approved => ['bg' => 'bg-secondary/10', 'text' => 'text-secondary', 'border' => 'border-secondary/20'],
                                        \App\Enums\QuestionStatus::Draft => ['bg' => 'bg-surface-container-highest/50', 'text' => 'text-on-surface-variant', 'border' => 'border-outline-variant/20'],
                                        \App\Enums\QuestionStatus::Archived => ['bg' => 'bg-error/10', 'text' => 'text-error', 'border' => 'border-error/20'],
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-label-sm font-bold border {{ $statusStyles[$question->status->value]['bg'] }} {{ $statusStyles[$question->status->value]['text'] }} {{ $statusStyles[$question->status->value]['border'] }}">
                                    {{ ucfirst($question->status->value) }}
                                </span>
                            </td>
                            <td class="px-6 py-5 text-right">
                                <a href="{{ route('questions.edit', $question) }}" class="text-on-surface-variant hover:text-primary transition-colors">
                                    <span class="material-symbols-outlined">edit</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state
                                    icon="quiz"
                                    title="No questions found"
                                    description="No questions match your filters. Create a new question to get started."
                                    actionText="New Question"
                                    :actionHref="route('topics.questions.create', $topic)"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($questions->hasPages())
            <div class="px-6 py-4 bg-surface-container-low border-t border-outline-variant/10">
                {{ $questions->links() }}
            </div>
        @endif
    </x-ui.card>

</x-layouts.dashboard>
