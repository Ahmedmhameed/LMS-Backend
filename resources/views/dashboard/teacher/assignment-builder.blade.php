@php
    $isEdit = ! is_null($assignment);
    $selectedIds = ($selectedQuestions ?? collect())->pluck('id')->all();
@endphp

<x-layouts.dashboard role="teacher" :title="($isEdit ? 'Edit' : 'Create') . ' Assignment | Nocturnal Scholar'">

    <div class="max-w-[1400px] mx-auto">
        <form method="POST"
            action="{{ $isEdit ? route('assignments.update', $assignment) : route('courses.assignments.store', $course) }}"
            class="contents">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            {{-- Header --}}
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="font-headline-lg text-headline-lg text-on-surface">{{ $isEdit ? 'Edit Assignment' : 'Create New Assignment' }}</h1>
                    <p class="font-body-md text-body-md text-on-surface-variant">{{ $course->name }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <x-ui.button variant="ghost" size="md" type="submit">
                        Save Draft
                    </x-ui.button>
                    <x-ui.button variant="primary" size="md" type="submit" name="publish" value="1">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        {{ $isEdit ? 'Update' : 'Publish' }} Assignment
                    </x-ui.button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter">
                {{-- Left Panel: Question Bank --}}
                <div class="lg:col-span-5 flex flex-col rounded-xl overflow-hidden bg-surface-container border border-outline-variant/10">
                    <div class="p-5 border-b border-outline-variant/10">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-headline-sm text-headline-sm text-on-surface">Question Bank</h3>
                            <span class="text-label-sm px-2 py-1 bg-tertiary-container/20 text-tertiary border border-tertiary/20 rounded">
                                {{ $questionBank->count() }} Items
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="text-label-sm px-3 py-1 bg-surface-variant text-on-surface-variant rounded-full cursor-pointer hover:bg-primary/20 hover:text-primary transition-all">All</span>
                            <span class="text-label-sm px-3 py-1 bg-surface-variant text-on-surface-variant rounded-full cursor-pointer hover:bg-primary/20 hover:text-primary transition-all">AI-Generated</span>
                            <span class="text-label-sm px-3 py-1 bg-surface-variant text-on-surface-variant rounded-full cursor-pointer hover:bg-primary/20 hover:text-primary transition-all">Manual</span>
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto custom-scrollbar p-4 flex flex-col gap-3 max-h-[600px]">
                        @forelse ($questionBank as $question)
                            @php $checked = in_array($question->id, $selectedIds); @endphp
                            <label class="p-4 bg-surface-container-high border rounded-lg group hover:border-primary/40 transition-all cursor-pointer flex gap-3 {{ $checked ? 'border-primary/40' : 'border-outline-variant/5' }}">
                                <input type="checkbox" name="questions[]" value="{{ $question->id }}"
                                    data-points="{{ $question->points }}" class="mt-1 accent-primary question-check"
                                    {{ $checked ? 'checked' : '' }} />
                                <div class="min-w-0 flex-1">
                                    <div class="flex justify-between items-start mb-2">
                                        <span class="text-label-sm font-bold flex items-center gap-1 {{ $question->source === \App\Enums\QuestionSource::AiGenerated ? 'text-tertiary' : 'text-on-surface-variant' }}">
                                            @if ($question->source === \App\Enums\QuestionSource::AiGenerated)
                                                <span class="material-symbols-outlined text-xs">auto_awesome</span> AI-ASSISTED
                                            @else
                                                MANUAL
                                            @endif
                                        </span>
                                    </div>
                                    <p class="font-body-sm text-body-sm text-on-surface mb-3 line-clamp-3">{{ $question->prompt }}</p>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="text-[10px] uppercase tracking-wider text-on-surface-variant/60 font-bold px-1.5 py-0.5 border border-outline-variant/20 rounded">{{ $question->type->label() }}</span>
                                        <span class="text-[10px] uppercase tracking-wider text-on-surface-variant/60 font-bold px-1.5 py-0.5 border border-outline-variant/20 rounded">{{ $question->points }} PTS</span>
                                        @if ($question->difficulty)
                                            <span class="text-[10px] uppercase tracking-wider text-on-surface-variant/60 font-bold px-1.5 py-0.5 border border-outline-variant/20 rounded">{{ \Illuminate\Support\Str::headline((string) $question->difficulty->value) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </label>
                        @empty
                            <div class="text-center py-10 text-on-surface-variant">
                                <span class="material-symbols-outlined text-[40px] opacity-40">quiz</span>
                                <p class="text-body-sm mt-2">No questions in this course's question bank yet.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Right Panel: Assignment Settings --}}
                <div class="lg:col-span-7 flex flex-col gap-gutter">
                    <x-ui.card variant="default" padding="lg">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="p-2 bg-primary/10 rounded-lg">
                                <span class="material-symbols-outlined text-primary">edit_document</span>
                            </div>
                            <div>
                                <input name="title" value="{{ old('title', $assignment->title ?? '') }}"
                                    class="bg-transparent border-none focus:ring-0 font-headline-sm text-headline-sm text-on-surface p-0 w-full"
                                    type="text" placeholder="Untitled Assignment" required />
                                <p class="text-label-sm text-on-surface-variant">
                                    <span id="selected-count">{{ count($selectedIds) }}</span> {{ \Illuminate\Support\Str::plural('Question', count($selectedIds)) }} Selected •
                                    <span id="selected-points">{{ ($selectedQuestions ?? collect())->sum('points') }}</span> Points Total
                                </p>
                            </div>
                        </div>

                        <div class="flex-1 flex gap-6 overflow-hidden">
                            {{-- Selected Questions --}}
                            <div class="flex-1 bg-surface-container rounded-xl p-6 overflow-y-auto custom-scrollbar flex flex-col gap-4">
                                <div class="flex items-center justify-between border-b border-outline-variant/10 pb-4 mb-2">
                                    <h4 class="font-label-md text-label-md text-on-surface uppercase tracking-widest opacity-60">Sequence & Structure</h4>
                                </div>
                                @forelse (($selectedQuestions ?? collect()) as $index => $question)
                                    <div class="flex items-center gap-4 p-4 bg-surface-container-high/40 border border-primary/20 rounded-xl relative group">
                                        <div class="flex flex-col items-center gap-1 text-on-surface-variant">
                                            <span class="text-label-sm font-bold">{{ $index + 1 }}</span>
                                            <span class="material-symbols-outlined text-lg">drag_handle</span>
                                        </div>
                                        <div class="flex-1">
                                            <h5 class="font-label-md text-label-md text-on-surface mb-1">{{ $question->prompt }}</h5>
                                            <div class="flex items-center gap-4 text-body-sm text-on-surface-variant">
                                                <span class="flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-xs">quiz</span> {{ $question->type->label() }}
                                                </span>
                                                <span class="flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-xs">grade</span> {{ $question->points }} Pts
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="border-2 border-dashed border-outline-variant/20 rounded-xl p-8 flex flex-col items-center justify-center text-center group hover:border-primary/40 transition-all">
                                        <div class="w-12 h-12 rounded-full bg-surface-container-highest flex items-center justify-center text-on-surface-variant group-hover:text-primary mb-3">
                                            <span class="material-symbols-outlined">add_circle</span>
                                        </div>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant">Select questions from the bank to build this assignment.</p>
                                    </div>
                                @endforelse
                            </div>

                            {{-- Settings --}}
                            <div class="w-72 flex flex-col gap-4">
                                <x-ui.card variant="default" padding="md">
                                    <h4 class="font-label-md text-label-md text-primary uppercase tracking-widest mb-4">Scheduling</h4>
                                    <div class="flex flex-col gap-4">
                                        <div>
                                            <label class="block text-label-sm text-on-surface-variant mb-1.5">Due Date</label>
                                            <input name="due_at" type="datetime-local"
                                                value="{{ old('due_at', isset($assignment->due_at) ? $assignment->due_at->format('Y-m-d\TH:i') : '') }}"
                                                class="w-full bg-surface-container-highest border border-outline-variant/20 rounded-lg px-4 py-2 text-body-sm focus:border-primary focus:ring-0" />
                                        </div>
                                        <div>
                                            <label class="block text-label-sm text-on-surface-variant mb-1.5">Description</label>
                                            <x-ui.textarea name="description" :value="old('description', $assignment->description ?? '')" placeholder="Instructions shown to students..." rows="3" />
                                        </div>
                                    </div>
                                </x-ui.card>
                                <x-ui.card variant="default" padding="md">
                                    <h4 class="font-label-md text-label-md text-secondary uppercase tracking-widest mb-4">AI Grading</h4>
                                    <div class="flex flex-col gap-4">
                                        <label class="block text-label-sm text-on-surface-variant mb-1.5">Grading Mode</label>
                                        <x-ui.select name="ai_grading_mode" :options="['review_required' => 'Review Required', 'auto_release' => 'Auto-Release']" :value="old('ai_grading_mode', $assignment->ai_grading_mode ?? 'review_required')" />
                                        <p class="text-[11px] text-on-surface-variant leading-relaxed">AI grades submissions and either waits for teacher review or releases results automatically.</p>
                                    </div>
                                </x-ui.card>
                            </div>
                        </div>
                    </x-ui.card>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const checks = document.querySelectorAll('.question-check');
            const countEl = document.getElementById('selected-count');
            const pointsEl = document.getElementById('selected-points');

            const update = () => {
                let count = 0;
                let points = 0;
                checks.forEach(c => {
                    if (c.checked) {
                        count++;
                        points += Number(c.closest('label').querySelector('[data-points]')?.dataset.points ?? 0);
                    }
                });
                if (countEl) countEl.textContent = count;
                if (pointsEl) pointsEl.textContent = points;
            };

            checks.forEach(c => c.addEventListener('change', update));
        });
    </script>

</x-layouts.dashboard>
