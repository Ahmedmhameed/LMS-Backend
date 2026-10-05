<x-layouts.dashboard role="teacher" title="My Courses | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface">My Courses</h1>
            <p class="font-body-md text-body-md text-on-surface-variant mt-2">Manage your curriculum, topics, and assignments.</p>
        </div>
        <x-ui.button variant="primary" size="md" :href="route('courses.create')">
            <span class="material-symbols-outlined" data-icon="add">add</span>
            Create New Course
        </x-ui.button>
    </div>

    {{-- Course Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter">
        @forelse ($courses as $course)
            <x-ui.card variant="tonal" padding="md" class="flex flex-col justify-between group hover:border-primary/30 transition-all">
                <div>
                    <div class="flex justify-between items-start mb-4">
                        <div class="w-12 h-12 rounded-lg bg-primary-container/20 flex items-center justify-center text-primary border border-primary/20">
                            <span class="material-symbols-outlined text-3xl">auto_stories</span>
                        </div>
                        @if ($course->ai_grading_mode === \App\Enums\AiGradingMode::AutoRelease)
                            <x-ui.badge status="released" class="text-[10px]">Auto-Release</x-ui.badge>
                        @else
                            <x-ui.badge status="graded" class="text-[10px]">Review Required</x-ui.badge>
                        @endif
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">{{ $course->name }}</h3>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mb-6 line-clamp-2">{{ $course->description ?? 'No description provided.' }}</p>
                </div>
                <div class="space-y-4">
                    <div class="flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm">
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">group</span>
                            {{ $course->students_count }} students
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">list</span>
                            {{ $course->topics_count }} topics
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">task</span>
                            {{ $course->assignments_count }}
                        </span>
                    </div>
                    <div class="flex gap-2">
                        <x-ui.button variant="ghost" size="sm" class="flex-1" :href="route('courses.assignments.index', $course)">Assignments</x-ui.button>
                        <x-ui.button variant="primary" size="sm" class="flex-1" :href="route('courses.show', $course)">Open Course</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <div class="lg:col-span-3">
                <x-ui.empty-state
                    icon="school"
                    title="No courses yet"
                    description="Create your first course to start building topics, question banks and assignments."
                    actionText="Create New Course"
                    :actionHref="route('courses.create')"
                />
            </div>
        @endforelse
    </div>

</x-layouts.dashboard>
