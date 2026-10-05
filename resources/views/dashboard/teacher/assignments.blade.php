<x-layouts.dashboard role="teacher" :title="$course->name . ' — Assignments | Nocturnal Scholar'">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <a href="{{ route('courses.show', $course) }}" class="inline-flex items-center gap-1 text-on-surface-variant hover:text-primary text-label-md mb-2 transition-colors">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Back to {{ $course->name }}
            </a>
            <h2 class="font-headline-md text-headline-md text-on-surface">Assignments</h2>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1">{{ $assignments->count() }} {{ \Illuminate\Support\Str::plural('assignment', $assignments->count()) }} in this course</p>
        </div>
        @can('create', [\App\Models\Assignment::class, $course])
            <x-ui.button variant="primary" size="md" :href="route('courses.assignments.create', $course)">
                <span class="material-symbols-outlined text-[20px]">add</span>
                Create Assignment
            </x-ui.button>
        @endcan
    </div>

    {{-- Assignments Table --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low/50">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Assignment</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Status</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Questions</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Submissions</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Due Date</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($assignments as $assignment)
                        <tr class="hover:bg-surface-variant/20 transition-colors group">
                            <td class="px-6 py-5">
                                <p class="font-label-md text-label-md text-on-surface font-bold">{{ $assignment->title }}</p>
                                <p class="text-body-sm text-body-sm text-on-surface-variant mt-1">{{ $assignment->description ?? 'No description' }}</p>
                            </td>
                            <td class="px-6 py-5">
                                @php
                                    $statusStyles = match ($assignment->status) {
                                        \App\Enums\AssignmentStatus::Published => ['bg' => 'bg-secondary/10', 'text' => 'text-secondary', 'border' => 'border-secondary/20'],
                                        \App\Enums\AssignmentStatus::Draft => ['bg' => 'bg-surface-container-highest/50', 'text' => 'text-on-surface-variant', 'border' => 'border-outline-variant/20'],
                                        \App\Enums\AssignmentStatus::Closed => ['bg' => 'bg-error/10', 'text' => 'text-error', 'border' => 'border-error/20'],
                                    };
                                @endphp
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-label-sm font-bold border {{ $statusStyles[$assignment->status->value]['bg'] }} {{ $statusStyles[$assignment->status->value]['text'] }} {{ $statusStyles[$assignment->status->value]['border'] }}">
                                    {{ ucfirst($assignment->status->value) }}
                                </span>
                            </td>
                            <td class="px-6 py-5 font-body-md text-body-md text-on-surface">{{ $assignment->questions_count }}</td>
                            <td class="px-6 py-5 font-body-md text-body-md text-on-surface">{{ $assignment->submissions_count }}</td>
                            <td class="px-6 py-5 font-body-sm text-body-sm text-on-surface-variant">
                                {{ $assignment->due_at ? $assignment->due_at->format('M j, Y') : '—' }}
                            </td>
                            <td class="px-6 py-5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    @can('update', $assignment)
                                        <a href="{{ route('assignments.edit', $assignment) }}" class="text-on-surface-variant p-2 hover:bg-primary/10 rounded-full transition-colors">
                                            <span class="material-symbols-outlined">edit</span>
                                        </a>
                                    @endcan
                                    @can('view', $assignment)
                                        <a href="{{ route('assignments.gradebook', $assignment) }}" class="text-primary p-2 hover:bg-primary/10 rounded-full transition-colors">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state
                                    icon="task_alt"
                                    title="No assignments yet"
                                    description="Create your first assignment for this course."
                                    actionText="Create Assignment"
                                    :actionHref="route('courses.assignments.create', $course)"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

</x-layouts.dashboard>
