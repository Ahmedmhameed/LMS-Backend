<x-layouts.dashboard role="teacher" :title="$assignment->title . ' — Gradebook | Nocturnal Scholar'">

    @php
        $submissions = $assignment->submissions;
        $totalPossible = $assignment->questions->sum('points');
        $scored = $submissions->filter(fn ($s) => $s->answers->sum('final_score') > 0);
        $classAverage = $scored->count() ? round($scored->avg(fn ($s) => $s->answers->sum('final_score')), 1) : 0;
        $highest = $scored->count() ? $scored->max(fn ($s) => $s->answers->sum('final_score')) : 0;
        $pendingReview = $submissions->whereIn('status', ['submitted', 'graded'])->count();
        $released = $submissions->where('status', 'released')->count();

        $statusMeta = [
            'released' => ['label' => 'Released', 'class' => 'bg-secondary/10 text-secondary border border-secondary/20'],
            'graded' => ['label' => 'Pending Review', 'class' => 'bg-status-warning/10 text-status-warning border border-status-warning/20'],
            'submitted' => ['label' => 'Submitted', 'class' => 'bg-primary/10 text-primary border border-primary/20'],
            'in_progress' => ['label' => 'In Progress', 'class' => 'bg-tertiary/10 text-tertiary border border-tertiary/20'],
        ];
    @endphp

    {{-- Header --}}
    <section class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="bg-tertiary/10 text-tertiary px-3 py-0.5 rounded-full font-label-sm text-label-sm border border-tertiary/20 flex items-center gap-1">
                    <span class="material-symbols-outlined text-xs">auto_awesome</span>
                    AI Enhanced
                </span>
                <span class="text-on-surface-variant font-label-sm text-label-sm uppercase tracking-widest">{{ $assignment->course->name }}</span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-on-surface mb-2">{{ $assignment->title }}</h2>
            <div class="flex items-center gap-4 text-on-surface-variant">
                <div class="flex items-center gap-1.5 font-body-sm text-body-sm">
                    <span class="material-symbols-outlined text-base">calendar_today</span>
                    <span>Due: {{ $assignment->due_at ? $assignment->due_at->format('M j, Y') : 'No due date' }}</span>
                </div>
                <div class="flex items-center gap-1.5 font-body-sm text-body-sm">
                    <span class="material-symbols-outlined text-base">group</span>
                    <span>{{ $submissions->count() }} {{ \Illuminate\Support\Str::plural('Submission', $submissions->count()) }}</span>
                </div>
            </div>
        </div>
        <div class="flex gap-3">
            <button class="flex items-center gap-2 px-5 py-2.5 bg-surface-container-high border border-outline-variant/20 rounded-lg text-on-surface font-label-md hover:bg-surface-variant/30 transition-all">
                <span class="material-symbols-outlined">download</span>
                Export CSV
            </button>
            <button class="flex items-center gap-2 px-6 py-2.5 bg-primary text-on-primary rounded-lg font-bold font-label-md hover:brightness-110 transition-all shadow-lg shadow-primary/10">
                <span class="material-symbols-outlined">check_circle</span>
                Release All Approved Grades
            </button>
        </div>
    </section>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card label="Class Average" :value="$classAverage . '/' . ($totalPossible ?: '—')" icon="trending_up" />
        <x-ui.stat-card label="Released" :value="$released . '/' . $submissions->count()" icon="grading" />
        <x-ui.stat-card label="Pending Review" :value="$pendingReview" icon="pending" :trend="$pendingReview > 0 ? 'Action needed' : null" :trendDirection="$pendingReview > 0 ? 'down' : 'up'" />
        <x-ui.stat-card label="Highest Score" :value="$highest . '/' . ($totalPossible ?: '—')" icon="emoji_events" />
    </div>

    {{-- Submissions Table --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="p-6 border-b border-outline-variant/10 flex items-center justify-between">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Student Submissions</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low/50">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Student</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Submitted</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Status</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Score</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($submissions as $submission)
                        @php
                            $student = $submission->student;
                            $initials = \Illuminate\Support\Str::upper(collect(explode(' ', $student->name ?? ''))->map(fn ($w) => substr($w, 0, 1))->join(''));
                            $score = $submission->answers->sum('final_score');
                            $meta = $statusMeta[$submission->status->value] ?? $statusMeta['submitted'];
                        @endphp
                        <tr class="hover:bg-surface-variant/20 transition-colors group">
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-secondary-container/20 text-secondary flex items-center justify-center font-bold">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <div class="font-label-md text-label-md text-on-surface">{{ $student->name }}</div>
                                        <div class="font-body-sm text-body-sm text-on-surface-variant">{{ $student->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-5 font-body-sm text-body-sm text-on-surface-variant">
                                {{ $submission->submitted_at ? $submission->submitted_at->format('M j, Y') : '—' }}
                                @if ($submission->submitted_at)
                                    <span class="text-[10px] ml-1 opacity-60">{{ $submission->submitted_at->format('g:i A') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-5">
                                <span class="px-3 py-1 rounded-full font-label-sm text-label-sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                            </td>
                            <td class="px-6 py-5 text-right font-headline-sm text-headline-sm text-on-surface">
                                {{ $score > 0 ? $score : '--' }}<span class="text-on-surface-variant font-label-sm ml-1">/ {{ $totalPossible ?: '—' }}</span>
                            </td>
                            <td class="px-6 py-5 text-right">
                                <a href="{{ route('submissions.grade', $submission) }}" class="text-primary p-2 hover:bg-primary/10 rounded-full transition-colors">
                                    <span class="material-symbols-outlined">visibility</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-[40px] opacity-40">inbox</span>
                                <p class="text-body-md mt-2">No submissions for this assignment yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-6 border-t border-outline-variant/10 flex justify-between items-center bg-surface-container-low">
            <span class="font-body-sm text-body-sm text-on-surface-variant">Showing {{ $submissions->count() }} {{ \Illuminate\Support\Str::plural('student', $submissions->count()) }}</span>
        </div>
    </x-ui.card>

</x-layouts.dashboard>
