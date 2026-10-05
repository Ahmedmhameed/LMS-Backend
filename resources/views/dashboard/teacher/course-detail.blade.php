<x-layouts.dashboard role="teacher" :title="$course->name . ' | Nocturnal Scholar'">

    {{-- Header --}}
    <div class="mb-8">
        <div class="flex items-center gap-2 mb-2">
            @if ($course->ai_grading_mode === \App\Enums\AiGradingMode::AutoRelease)
                <x-ui.badge status="released">Auto-Release</x-ui.badge>
            @else
                <x-ui.badge status="graded">Review Required</x-ui.badge>
            @endif
        </div>
        <h1 class="font-headline-lg text-headline-lg text-on-surface mb-2">{{ $course->name }}</h1>
        <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">{{ $course->description ?? 'No description has been added for this course yet.' }}</p>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter mb-8">
        <x-ui.stat-card label="Students" :value="$course->students_count" icon="group" />
        <x-ui.stat-card label="Topics" :value="$course->topics_count" icon="list" />
        <x-ui.stat-card label="Assignments" :value="$course->assignments_count" icon="task" />
    </div>

    {{-- Tabs --}}
    <div class="flex gap-1 mb-8 overflow-x-auto custom-scrollbar whitespace-nowrap pb-2">
        <button class="px-6 py-2.5 bg-primary text-on-primary rounded-lg font-label-md flex items-center gap-2 shadow-lg shadow-primary/10">
            <span class="material-symbols-outlined text-[20px]">list</span>
            Topics
        </button>
        <a href="{{ route('courses.assignments.index', $course) }}"
           class="px-6 py-2.5 text-on-surface-variant hover:bg-surface-container-high rounded-lg font-label-md flex items-center gap-2 transition-all">
            <span class="material-symbols-outlined text-[20px]">task</span>
            Assignments
        </a>
        <button class="px-6 py-2.5 text-on-surface-variant hover:bg-surface-container-high rounded-lg font-label-md flex items-center gap-2 transition-all">
            <span class="material-symbols-outlined text-[20px]">group</span>
            Students
        </button>
        @can('update', $course)
            <a href="{{ route('courses.edit', $course) }}"
               class="px-6 py-2.5 text-on-surface-variant hover:bg-surface-container-high rounded-lg font-label-md flex items-center gap-2 transition-all">
                <span class="material-symbols-outlined text-[20px]">settings</span>
                Settings
            </a>
        @endcan
    </div>

    {{-- Topics List --}}
    <x-ui.card variant="default" padding="lg">
        <div class="flex items-center justify-between mb-6">
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Curriculum Structure</h2>
            @can('create', [\App\Models\Topic::class, $course])
                <form method="POST" action="{{ route('courses.topics.store', $course) }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="title" required placeholder="New topic title..."
                           class="flex-1 bg-surface-container border border-outline-variant/20 rounded-lg px-4 py-2 text-body-md focus:ring-primary focus:border-primary" />
                    <x-ui.button variant="primary" size="md" type="submit">
                        <span class="material-symbols-outlined text-[18px]" data-icon="add_circle">add_circle</span>
                        Add Topic
                    </x-ui.button>
                </form>
            @endcan
        </div>

        <div class="space-y-4">
            @forelse ($course->topics as $topic)
                <a href="{{ route('topics.show', $topic) }}"
                   class="block p-5 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-label-lg text-label-lg text-on-surface group-hover:text-primary transition-colors">{{ $topic->title }}</h4>
                        <span class="text-label-sm bg-surface-variant/50 px-2 py-1 rounded text-on-surface-variant flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">quiz</span>
                            {{ $topic->questions_count }} {{ \Illuminate\Support\Str::plural('question', $topic->questions_count) }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5 text-on-surface-variant text-label-sm">
                        <span class="material-symbols-outlined text-[16px]">description</span>
                        {{ $topic->curriculum_text ? 'Curriculum uploaded' : 'No curriculum yet' }}
                    </div>
                </a>
            @empty
                <x-ui.empty-state
                    icon="menu_book"
                    title="No topics yet"
                    description="Add your first topic above to start building the curriculum and question bank."
                />
            @endforelse
        </div>
    </x-ui.card>

</x-layouts.dashboard>
