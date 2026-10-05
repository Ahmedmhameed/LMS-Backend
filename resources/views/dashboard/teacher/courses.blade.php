<x-layouts.dashboard role="teacher" title="Dashboard | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">Welcome back, {{ auth()->user()->name }}.</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">
            You have {{ $courses->count() }} {{ \Illuminate\Support\Str::plural('course', $courses->count()) }} with {{ $pendingReviewCount }} {{ \Illuminate\Support\Str::plural('submission', $pendingReviewCount) }} awaiting review.
        </p>
    </div>

    {{-- KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card
            label="My Courses"
            :value="$courses->count()"
            icon="school"
        />
        <x-ui.stat-card
            label="Pending Review"
            :value="$pendingReviewCount"
            icon="grading"
            :trend="$pendingReviewCount > 0 ? 'Action needed' : null"
            :trendDirection="$pendingReviewCount > 0 ? 'down' : 'up'"
        />
        <x-ui.stat-card
            label="AI Drafts"
            :value="$pendingDraftsCount"
            icon="auto_awesome"
            :trend="$pendingDraftsCount > 0 ? 'Awaiting review' : null"
            :trendDirection="$pendingDraftsCount > 0 ? 'down' : 'up'"
        />
        <x-ui.stat-card
            label="Upcoming Deadlines"
            :value="$upcomingDueDates->count()"
            icon="calendar_today"
        />
    </div>

    {{-- Course Grid --}}
    <x-ui.card variant="tonal" padding="lg" class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">My Courses</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Active curriculum modules you're teaching.</p>
            </div>
            <x-ui.button variant="primary" size="md" :href="route('courses.create')">
                <span class="material-symbols-outlined" data-icon="add">add</span>
                Create New Course
            </x-ui.button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-gutter">
            @forelse ($courses as $course)
                <x-ui.card variant="default" padding="md" class="flex flex-col justify-between group hover:border-primary/30 transition-all">
                    <div>
                        <div class="flex justify-between items-start mb-4">
                            <div class="w-10 h-10 rounded-lg bg-primary-container/20 flex items-center justify-center text-primary">
                                <span class="material-symbols-outlined">auto_stories</span>
                            </div>
                            @if ($course->ai_grading_mode === \App\Enums\AiGradingMode::AutoRelease)
                                <x-ui.badge status="released" class="text-[10px]">Auto-Release</x-ui.badge>
                            @else
                                <x-ui.badge status="graded" class="text-[10px]">Review Required</x-ui.badge>
                            @endif
                        </div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-1">{{ $course->name }}</h3>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mb-4 line-clamp-2">{{ $course->description ?? 'No description provided.' }}</p>
                        <div class="flex items-center gap-4 text-on-surface-variant font-label-sm text-label-sm">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">group</span>
                                {{ $course->students_count }}
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">list</span>
                                {{ $course->topics_count }} topics
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">task</span>
                                {{ $course->assignments_count }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 flex gap-2">
                        <x-ui.button variant="ghost" size="sm" class="flex-1" :href="route('courses.show', $course)">
                            Open Course
                        </x-ui.button>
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
    </x-ui.card>

    {{-- Upcoming Due Dates --}}
    @if ($upcomingDueDates->isNotEmpty())
        <x-ui.card variant="default" padding="lg">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Upcoming Deadlines</h2>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">Assignments with approaching due dates.</p>
                </div>
            </div>
            <div class="space-y-3">
                @foreach ($upcomingDueDates as $assignment)
                    <a href="{{ route('assignments.show', $assignment) }}"
                       class="flex items-center justify-between p-4 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                        <div>
                            <h4 class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors">{{ $assignment->title }}</h4>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">Due {{ $assignment->due_at->format('M j, Y g:i A') }}</p>
                        </div>
                        <span class="material-symbols-outlined text-on-surface-variant">chevron_right</span>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif

</x-layouts.dashboard>
