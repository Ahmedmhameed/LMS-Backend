<x-layouts.dashboard role="student" title="My Assignments | Nocturnal Scholar">

    @php
        $scoreOf = fn ($submission) => $submission?->answers->sum('final_score') ?? 0;
        $totalOf = fn ($assignment) => $assignment->questions->sum('points');
        $dueSoon = fn ($assignment) => $assignment->due_at && $assignment->due_at->isPast() === false && $assignment->due_at->diffInDays(now()) <= 2;
    @endphp

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">My Assignments</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">Keep track of your academic milestones and deadlines.</p>
    </div>

    {{-- Upcoming --}}
    <section class="mb-10">
        <div class="flex items-center gap-3 mb-6">
            <span class="w-2 h-2 rounded-full bg-primary"></span>
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Upcoming</h2>
            <span class="text-on-surface-variant font-body-sm text-body-sm ml-auto">{{ count($groups['upcoming']) }} items</span>
        </div>
        <div class="space-y-4">
            @forelse ($groups['upcoming'] as $item)
                @php($assignment = $item['assignment'])
                <x-ui.card variant="default" padding="md" class="hover:border-primary/30 transition-all group">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                @if ($dueSoon($assignment))
                                    <x-ui.badge status="graded">Due Soon</x-ui.badge>
                                @else
                                    <x-ui.badge status="in_progress">Upcoming</x-ui.badge>
                                @endif
                                <span class="text-on-surface-variant font-label-sm text-label-sm">• {{ $assignment->course->name }}</span>
                            </div>
                            <h4 class="font-headline-sm text-headline-sm group-hover:text-primary transition-colors">
                                {{ $assignment->title }}
                            </h4>
                            <div class="flex items-center gap-4 mt-2 text-on-surface-variant">
                                @if ($assignment->due_at)
                                    <div class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                                        <span class="font-body-sm text-body-sm">{{ $assignment->due_at->format('M j, Y') }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[18px]">schedule</span>
                                        <span class="font-body-sm text-body-sm">{{ $assignment->due_at->format('g:i A') }}</span>
                                    </div>
                                @else
                                    <span class="font-body-sm text-body-sm">No due date set</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <x-ui.button variant="primary" size="md" :href="route('assignments.submissions.create', $assignment)">
                                Start Assignment
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <p class="text-on-surface-variant font-body-sm">No upcoming assignments right now.</p>
            @endforelse
        </div>
    </section>

    {{-- In Progress --}}
    <section class="mb-10">
        <div class="flex items-center gap-3 mb-6">
            <span class="w-2 h-2 rounded-full bg-tertiary"></span>
            <h2 class="font-headline-sm text-headline-sm text-on-surface">In Progress</h2>
            <span class="text-on-surface-variant font-body-sm text-body-sm ml-auto">{{ count($groups['in_progress']) }} item</span>
        </div>
        <div class="space-y-4">
            @forelse ($groups['in_progress'] as $item)
                @php($assignment = $item['assignment'])
                @php($submission = $item['submission'])
                <x-ui.card variant="default" padding="md" class="border border-outline-variant/5">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <x-ui.badge status="in_progress">Drafting</x-ui.badge>
                                <span class="text-on-surface-variant font-label-sm text-label-sm">• {{ $assignment->course->name }}</span>
                            </div>
                            <h4 class="font-headline-sm text-headline-sm">{{ $assignment->title }}</h4>
                            <p class="text-on-surface-variant font-label-sm text-label-sm mt-2">
                                {{ $submission->answers->count() }} of {{ $assignment->questions->count() }} questions answered
                            </p>
                        </div>
                        <x-ui.button variant="secondary" size="md" :href="route('assignments.submissions.create', $assignment)">
                            Continue
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <p class="text-on-surface-variant font-body-sm">No assignments in progress.</p>
            @endforelse
        </div>
    </section>

    {{-- Submitted --}}
    <section class="mb-10">
        <div class="flex items-center gap-3 mb-6">
            <span class="w-2 h-2 rounded-full bg-outline"></span>
            <h2 class="font-headline-sm text-headline-sm text-on-surface-variant">Submitted</h2>
        </div>
        <div class="space-y-4">
            @forelse ($groups['submitted'] as $item)
                @php($assignment = $item['assignment'])
                @php($submission = $item['submission'])
                <x-ui.card variant="default" padding="md" class="border border-outline-variant/5">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <x-ui.badge status="submitted">Submitted</x-ui.badge>
                                <span class="text-on-surface-variant font-label-sm text-label-sm">• {{ $assignment->course->name }}</span>
                            </div>
                            <h4 class="font-headline-sm text-headline-sm">{{ $assignment->title }}</h4>
                            <p class="text-on-surface-variant font-body-sm text-body-sm mt-1">
                                Submitted {{ $submission->submitted_at?->format('M j, Y \a\t g:i A') ?? '—' }}
                            </p>
                        </div>
                        <span class="material-symbols-outlined text-secondary text-[32px]">check_circle</span>
                    </div>
                </x-ui.card>
            @empty
                <p class="text-on-surface-variant font-body-sm">No submitted assignments awaiting grading.</p>
            @endforelse
        </div>
    </section>

    {{-- Graded --}}
    <section>
        <div class="flex items-center gap-3 mb-6">
            <span class="w-2 h-2 rounded-full bg-secondary"></span>
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Graded</h2>
        </div>
        <div class="space-y-4">
            @forelse ($groups['graded'] as $item)
                @php($assignment = $item['assignment'])
                @php($submission = $item['submission'])
                @php($score = $scoreOf($submission))
                @php($total = $totalOf($assignment))
                <x-ui.card variant="default" padding="md" class="border border-outline-variant/5 hover:border-secondary/30 transition-all">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 mb-2">
                                <x-ui.badge status="released">Graded</x-ui.badge>
                                <span class="text-on-surface-variant font-label-sm text-label-sm">• {{ $assignment->course->name }}</span>
                            </div>
                            <h4 class="font-headline-sm text-headline-sm">{{ $assignment->title }}</h4>
                            <div class="flex items-center gap-4 mt-3">
                                <div class="flex flex-col">
                                    <span class="text-outline font-label-sm text-label-sm uppercase">Score</span>
                                    <span class="text-secondary font-headline-md text-headline-md">{{ $score }} / {{ $total ?: '—' }}</span>
                                </div>
                            </div>
                        </div>
                        <x-ui.button variant="ghost" size="md" :href="route('submissions.results', $submission)">
                            Review Results
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <p class="text-on-surface-variant font-body-sm">No graded assignments yet.</p>
            @endforelse
        </div>
    </section>

</x-layouts.dashboard>
