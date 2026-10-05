<x-layouts.dashboard role="student" title="My Courses | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">Welcome back, {{ auth()->user()->name }}.</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">
            You are enrolled in {{ $courses->count() }} {{ \Illuminate\Support\Str::plural('course', $courses->count()) }}.
        </p>
    </div>

    {{-- Course Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter">
        @forelse ($courses as $course)
            <x-ui.card variant="tonal" padding="md" class="flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-start mb-6">
                        <div class="w-12 h-12 rounded-lg bg-tertiary-container/20 flex items-center justify-center text-tertiary">
                            <span class="material-symbols-outlined text-3xl">auto_stories</span>
                        </div>
                        <span class="bg-secondary/10 text-secondary px-3 py-1 rounded-full font-label-sm text-label-sm border border-secondary/20">
                            Active
                        </span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-2">{{ $course->name }}</h3>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mb-6 line-clamp-2">
                        {{ $course->description ?? 'No description provided.' }}
                    </p>
                </div>
                <div class="space-y-4">
                    <div class="flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm">
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">person</span>
                            {{ $course->teacher->name ?? 'Instructor' }}
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">task</span>
                            {{ $course->assignments_count }} {{ \Illuminate\Support\Str::plural('task', $course->assignments_count) }}
                        </span>
                    </div>
                    <x-ui.button variant="primary" size="md" class="w-full" :href="route('courses.show', $course)">
                        Open Course
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </x-ui.button>
                </div>
            </x-ui.card>
        @empty
            <div class="md:col-span-2 lg:col-span-3">
                <x-ui.empty-state
                    icon="school"
                    title="You are not enrolled in any courses yet"
                    description="Once a teacher enrolls you, your courses will appear here."
                />
            </div>
        @endforelse
    </div>

</x-layouts.dashboard>
