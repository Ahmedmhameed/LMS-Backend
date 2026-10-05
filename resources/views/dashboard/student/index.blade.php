<x-layouts.dashboard role="student" title="Dashboard | Nocturnal Scholar">

    @php
        $scored = $releasedSubmissions->map(fn ($s) => [
            'earned' => (float) $s->answers->sum('final_score'),
            'max' => $s->answers->sum(fn ($a) => $a->question->points ?? 0),
        ])->filter(fn ($v) => $v['max'] > 0);
        $avgScore = $scored->isNotEmpty() ? (int) round($scored->avg(fn ($v) => ($v['earned'] / $v['max']) * 100)) : 0;
    @endphp

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">Welcome back, {{ auth()->user()->name }}.</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">
            You have {{ $upcomingAssignments->count() }} {{ \Illuminate\Support\Str::plural('assignment', $upcomingAssignments->count()) }} awaiting submission across {{ $enrolledCourses->count() }} {{ \Illuminate\Support\Str::plural('course', $enrolledCourses->count()) }}.
        </p>
    </div>

    {{-- KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card
            label="Enrolled Courses"
            :value="$enrolledCourses->count()"
            icon="school"
        />
        <x-ui.stat-card
            label="Upcoming Assignments"
            :value="$upcomingAssignments->count()"
            icon="assignment"
        />
        <x-ui.stat-card
            label="Released Grades"
            :value="$releasedSubmissions->count()"
            icon="grading"
        />
        <x-ui.stat-card
            label="Average Score"
            :value="$avgScore . '%'"
            :trend="$avgScore >= 70 ? 'Good' : ($avgScore > 0 ? 'Keep going' : null)"
            :trendDirection="$avgScore >= 70 ? 'up' : 'down'"
            icon="insights"
        />
    </div>

    {{-- Upcoming Assignments --}}
    <x-ui.card variant="tonal" padding="lg" class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Upcoming Assignments</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Assignments that need your attention.</p>
            </div>
        </div>

        <div class="space-y-4">
            @forelse ($upcomingAssignments as $assignment)
                @php
                    $due = $assignment->due_at;
                    $isUrgent = $due && $due->isBetween(now(), now()->addDay());
                    $isOverdue = $due && $due->isPast();
                @endphp
                <a href="{{ route('assignments.submissions.create', $assignment) }}"
                   class="flex flex-col sm:flex-row sm:items-center justify-between p-5 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 flex items-center justify-center rounded-lg {{ $isOverdue || $isUrgent ? 'bg-status-danger/10 text-status-danger' : 'bg-primary-container/20 text-primary' }}">
                            <span class="material-symbols-outlined" data-icon="history_edu">history_edu</span>
                        </div>
                        <div>
                            <h3 class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors">
                                {{ $assignment->title }}
                            </h3>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $assignment->course->name }}</p>
                        </div>
                    </div>
                    <div class="mt-4 sm:mt-0 flex items-center gap-4">
                        <div class="text-right">
                            <p class="font-label-sm text-label-sm text-on-surface-variant">Due Date</p>
                            <p class="font-label-md text-label-md {{ $isOverdue || $isUrgent ? 'text-status-danger' : 'text-on-surface' }}">
                                {{ $due ? $due->format('M j, Y g:i A') : 'No due date' }}
                            </p>
                        </div>
                        @if ($isOverdue)
                            <x-ui.badge status="rejected">Overdue</x-ui.badge>
                        @elseif ($isUrgent)
                            <x-ui.badge status="graded">Due Soon</x-ui.badge>
                        @else
                            <x-ui.badge status="in_progress">Upcoming</x-ui.badge>
                        @endif
                    </div>
                </a>
            @empty
                <x-ui.empty-state
                    icon="task_alt"
                    title="All caught up"
                    description="You have no assignments awaiting submission right now."
                />
            @endforelse
        </div>
    </x-ui.card>

    {{-- Recently Released Grades --}}
    <x-ui.card variant="tonal" padding="lg">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center mb-6 gap-4">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Recently Released Grades</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Quick overview of your latest assessment performance.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse ($releasedSubmissions as $submission)
                @php
                    $max = $submission->answers->sum(fn ($a) => $a->question->points ?? 0);
                    $earned = (float) $submission->answers->sum('final_score');
                    $pct = $max > 0 ? round($earned / $max * 100) : 0;
                    $grade = match (true) {
                        $pct >= 93 => 'A',
                        $pct >= 90 => 'A-',
                        $pct >= 87 => 'B+',
                        $pct >= 83 => 'B',
                        $pct >= 80 => 'B-',
                        $pct >= 70 => 'C',
                        $pct >= 60 => 'D',
                        default => 'F',
                    };
                    $aiGraded = $submission->answers->contains(fn ($a) => $a->graded_by === \App\Enums\GradedBy::Ai);
                @endphp
                <a href="{{ route('submissions.results', $submission) }}"
                   class="p-5 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-colors block">
                    <div class="flex justify-between items-start mb-4">
                        <span class="font-headline-lg text-headline-lg text-on-surface">{{ $grade }}</span>
                        <div class="p-1.5 rounded-md {{ $aiGraded ? 'bg-secondary/10' : 'bg-surface-variant/40' }}">
                            <span class="material-symbols-outlined {{ $aiGraded ? 'text-secondary' : 'text-on-surface-variant' }} text-[20px]"
                                  data-icon="{{ $aiGraded ? 'auto_awesome' : 'person_check' }}">
                                {{ $aiGraded ? 'auto_awesome' : 'person_check' }}
                            </span>
                        </div>
                    </div>
                    <h4 class="font-label-md text-label-md text-on-surface mb-1">{{ $submission->assignment->title }}</h4>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">Score: {{ (int) $earned }}/{{ (int) $max }}</p>
                </a>
            @empty
                <div class="sm:col-span-2 lg:col-span-4">
                    <x-ui.empty-state
                        icon="grading"
                        title="No grades released yet"
                        description="Once your teacher releases grades, they will appear here."
                    />
                </div>
            @endforelse
        </div>
    </x-ui.card>

</x-layouts.dashboard>
