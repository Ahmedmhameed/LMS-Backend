<x-layouts.dashboard role="student" title="My Grades & Progress | Nocturnal Scholar">

    @php
        $scoreFor = fn ($submission) => $submission->answers->sum('final_score');
        $totalFor = fn ($submission) => $submission->assignment->questions->sum('points');

        $statusBadge = [
            'released' => ['text' => 'Graded', 'class' => 'bg-secondary/10 text-secondary border border-secondary/20'],
            'graded' => ['text' => 'Pending Review', 'class' => 'bg-status-warning/10 text-status-warning border border-status-warning/20'],
            'submitted' => ['text' => 'Awaiting Grade', 'class' => 'bg-primary/10 text-primary border border-primary/20'],
            'in_progress' => ['text' => 'In Progress', 'class' => 'bg-tertiary/10 text-tertiary border border-tertiary/20'],
        ];

        $trend = $submissions
            ->filter(fn ($s) => $s->answers->sum('final_score') > 0)
            ->sortBy('submitted_at')
            ->groupBy(fn ($s) => $s->submitted_at->format('Y-m'))
            ->map(fn ($group) => round($group->avg(function ($s) {
                $earned = (float) $s->answers->sum('final_score');
                $total = $s->answers->sum(fn ($a) => $a->question->points ?? 0);
                return $total > 0 ? ($earned / $total * 100) : 0;
            }), 1));
        $trendLabels = $trend->keys()->map(fn ($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y'))->values();
        $trendValues = $trend->values();
    @endphp

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">Academic Performance</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">Detailed overview of your current semester progress and historical trends.</p>
    </div>

    {{-- KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card
            label="Average Score"
            :value="($metrics['average'] ?? '—') . '%'"
            icon="insights"
        />
        <x-ui.stat-card
            label="Submissions Completed"
            :value="$metrics['completed']"
            icon="assignment"
        />
        <x-ui.stat-card
            label="Released & Graded"
            :value="$metrics['released']"
            icon="grading"
        />
        <x-ui.stat-card
            label="Completion Rate"
            :value="$metrics['completed'] > 0 ? round($metrics['released'] / $metrics['completed'] * 100) . '%' : '0%'"
            icon="trending_up"
        />
    </div>

    {{-- Grade Trend Chart --}}
    <x-ui.card variant="default" padding="lg" class="mb-8">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Grade Trend</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Month-over-month performance visualization</p>
            </div>
        </div>

        @if ($trend->isNotEmpty())
            <div class="relative h-64 w-full">
                <svg class="w-full h-full" viewBox="0 0 1000 300" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="chartGradient" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#bcc2ff" stop-opacity="0.3" />
                            <stop offset="100%" stop-color="#bcc2ff" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    @php
                        $points = $trendValues->map(fn ($v) => 250 - round($v / 100 * 200))->values();
                        $step = 1000 / max(1, $points->count() - 1);
                        $pathD = $points->map(fn ($y, $i) => ($i === 0 ? 'M' : 'L') . ($i * $step) . ',' . $y)->join(' ');
                        $areaD = $pathD . ' L' . (($points->count() - 1) * $step) . ',300 L0,300 Z';
                    @endphp
                    <path d="{{ $areaD }}" fill="url(#chartGradient)" />
                    <path d="{{ $pathD }}" fill="none" stroke="#bcc2ff" stroke-linecap="round" stroke-width="4" />
                    @foreach ($points as $i => $y)
                        <circle cx="{{ $i * $step }}" cy="{{ $y }}" fill="#10131a" r="6" stroke="#bcc2ff" stroke-width="2" />
                    @endforeach
                </svg>
                <div class="absolute bottom-0 w-full flex justify-between font-label-sm text-label-sm text-on-surface-variant pt-4">
                    @foreach ($trendLabels as $label)
                        <span>{{ $label }}</span>
                    @endforeach
                </div>
            </div>
        @else
            <div class="flex flex-col items-center justify-center gap-3 h-64 border-b border-l border-outline-variant/30 px-4 pb-4 text-center">
                <span class="material-symbols-outlined text-on-surface-variant text-[40px]">query_stats</span>
                <p class="text-body-md text-on-surface">No graded submissions yet.</p>
                <p class="text-body-sm text-on-surface-variant max-w-sm">Once your teacher releases grades, your performance trend will appear here.</p>
            </div>
        @endif
    </x-ui.card>

    {{-- Assignment History Table --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="p-6 border-b border-outline-variant/10">
            <h2 class="font-headline-sm text-headline-sm text-on-surface">Assignment History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-high/50">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Course</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Assignment Name</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Grade</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Date</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($submissions as $submission)
                        @php
                            $assignment = $submission->assignment;
                            $score = $scoreFor($submission);
                            $total = $totalFor($submission);
                            $badge = $statusBadge[$submission->status->value] ?? $statusBadge['submitted'];
                        @endphp
                        <tr class="hover:bg-surface-container-highest/20 cursor-pointer transition-colors group" onclick="window.location='{{ route('submissions.results', $submission) }}'">
                            <td class="px-6 py-5 font-body-md text-body-md text-primary">{{ $assignment->course->name }}</td>
                            <td class="px-6 py-5 font-headline-sm text-[16px] text-on-surface">{{ $assignment->title }}</td>
                            <td class="px-6 py-5 font-headline-sm text-[18px] text-secondary">
                                {{ $score > 0 ? $score : '—' }}/{{ $total ?: '—' }}
                            </td>
                            <td class="px-6 py-5 font-body-sm text-body-sm text-on-surface-variant">
                                {{ $submission->submitted_at?->format('M j, Y') ?? '—' }}
                            </td>
                            <td class="px-6 py-5">
                                <span class="px-3 py-1 rounded-full text-label-sm border {{ $badge['class'] }}">{{ $badge['text'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-[40px] opacity-40" data-icon="history">history</span>
                                <p class="text-body-md mt-2">No submission history yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

</x-layouts.dashboard>
