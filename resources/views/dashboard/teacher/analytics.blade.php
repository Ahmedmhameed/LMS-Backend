<x-layouts.dashboard role="teacher" title="Teacher Analytics | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="bg-secondary/10 text-secondary border border-secondary/20 px-2 py-0.5 rounded text-label-sm font-label-sm flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">auto_awesome</span> AI INSIGHTS
                </span>
                @if ($analytics['course'])
                    <span class="text-on-surface-variant text-label-sm font-label-sm">• {{ $analytics['course']->name }}</span>
                @endif
            </div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface mb-2">
                @if ($analytics['course'])
                    {{ $analytics['course']->name }}
                @else
                    Teacher Analytics
                @endif
            </h1>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">Visualizing class trajectories and scoring discrepancies to optimize rubric accuracy and student outcomes.</p>
        </div>
        <div class="flex gap-3">
            @if ($courses->count() > 1)
                <x-ui.select
                    :options="$courses->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()"
                    :value="$analytics['course']?->id"
                    onchange="if(this.value) window.location.href='?course_id='+this.value"
                />
            @endif
        </div>
    </div>

    {{-- KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card
            label="Avg Final Score"
            :value="($analytics['avg_final_score'] ?? 0) . '%'"
            icon="trending_up"
        />
        <x-ui.stat-card
            label="AI Discrepancy"
            :value="($analytics['ai_discrepancy'] ?? 0) . '%'"
            icon="warning"
            :trend="($analytics['ai_discrepancy'] ?? 0) > 10 ? 'High Deviation' : 'Normal'"
            :trendDirection="($analytics['ai_discrepancy'] ?? 0) > 10 ? 'down' : 'up'"
        />
        <x-ui.stat-card
            label="Active Students"
            :value="$analytics['active_students'] ?? 0"
            icon="groups"
        />
        <x-ui.stat-card
            label="Submission Rate"
            :value="($analytics['submission_rate'] ?? 0) . '%'"
            icon="check_circle"
        />
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter mb-8">
        {{-- Weekly Trends --}}
        <x-ui.card variant="default" padding="lg" class="lg:col-span-8">
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-1">Class Performance Trends</h3>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">Aggregate final score distribution across the semester</p>
                </div>
            </div>
            @if ($analytics['weekly_trends']->isNotEmpty())
                @php $maxValue = max(1, ...$analytics['weekly_trends']->pluck('value')->all()); @endphp
                <div class="h-64 flex items-end justify-between gap-4">
                    @foreach ($analytics['weekly_trends'] as $point)
                        <div class="flex flex-col items-center flex-1 group">
                            <div class="w-full bg-primary-fixed-dim/10 rounded-t-lg relative h-64 flex items-end">
                                <div class="w-full bg-primary/20 rounded-t-lg absolute bottom-0 opacity-40" style="height: {{ ($point['value'] / $maxValue) * 100 }}%"></div>
                                <div class="w-full bg-primary rounded-t-lg relative group-hover:brightness-110 transition-all" style="height: {{ ($point['value'] / $maxValue) * 100 }}%"></div>
                            </div>
                            <span class="text-label-sm font-label-sm mt-3 text-on-surface-variant">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="h-64 flex items-center justify-center text-on-surface-variant border border-dashed border-outline-variant/20 rounded-lg">
                    <p class="text-body-md">No submission data available yet.</p>
                </div>
            @endif
        </x-ui.card>

        {{-- Rubric Hotspots --}}
        <x-ui.card variant="default" padding="lg" class="lg:col-span-4">
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-1">Rubric Hotspots</h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant mb-6">Questions with largest AI-vs-Human scoring gap</p>
            @if ($analytics['rubric_hotspots']->isNotEmpty())
                <div class="flex flex-col gap-4">
                    @foreach ($analytics['rubric_hotspots'] as $hotspot)
                        <div class="p-4 rounded-lg bg-surface-container-high border border-outline-variant/10">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-label-md font-label-md text-on-surface">{{ $hotspot['question']->prompt ?? 'Question #'.$hotspot['question_id'] }}</span>
                                <span class="text-error font-bold text-label-md">{{ $hotspot['delta'] }}% Delta</span>
                            </div>
                            <div class="w-full bg-surface-container-lowest h-1.5 rounded-full overflow-hidden mb-3">
                                <div class="bg-error h-full rounded-full" style="width: {{ min(100, $hotspot['delta'] * 5) }}%"></div>
                            </div>
                            <p class="text-label-sm font-label-sm text-on-surface-variant italic">
                                @if ($hotspot['delta'] > 5)
                                    AI struggled with multi-step nuance on this item.
                                @elseif ($hotspot['delta'] > 2)
                                    Minor rubric ambiguity flagged.
                                @else
                                    Stable scoring. Rubric is well-defined.
                                @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-body-sm text-on-surface-variant">No AI overrides recorded yet for this course.</p>
            @endif
        </x-ui.card>
    </div>

    {{-- Student Matrix --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="p-6 border-b border-outline-variant/10">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Student Performance Matrix</h3>
            <p class="font-body-sm text-body-sm text-on-surface-variant">Deep-dive into individual grading metrics and AI alignment</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low/50">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Student</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-center">AI Score</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-center">Final Score</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant text-center">Discrepancy</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($analytics['student_matrix'] as $row)
                        @php
                            $student = $row['student'];
                            $initials = collect(preg_split('/\s+/', trim($student->name)))
                                ->filter()
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                        @endphp
                        <tr class="hover:bg-surface-variant/20 transition-colors">
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-tertiary-container/20 flex items-center justify-center text-tertiary font-bold">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <div class="font-label-md text-label-md text-on-surface">{{ $student->name }}</div>
                                        <div class="font-body-sm text-body-sm text-on-surface-variant">{{ $student->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-5 text-center font-body-md">{{ $row['ai_score'] !== null ? $row['ai_score'].'%' : '—' }}</td>
                            <td class="px-6 py-5 text-center font-bold text-on-surface">{{ $row['final_score'] !== null ? $row['final_score'].'%' : '—' }}</td>
                            <td class="px-6 py-5 text-center">
                                @if ($row['discrepancy'] !== null)
                                    <span class="px-3 py-1 rounded-full {{ $row['discrepancy'] > 5 ? 'bg-error/10 text-error border border-error/20' : 'bg-secondary/10 text-secondary border border-secondary/20' }} text-label-sm font-label-sm border">
                                        {{ $row['discrepancy'] }}% {{ $row['discrepancy'] > 5 ? 'High' : 'Low' }}
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full bg-on-surface-variant/10 text-on-surface-variant text-label-sm font-label-sm border border-outline-variant/20">Pending</span>
                                @endif
                            </td>
                            <td class="px-6 py-5">
                                <span class="flex items-center gap-2 text-label-md font-label-md">
                                    @if ($row['status'] === 'Reviewed')
                                        <span class="w-2 h-2 rounded-full bg-secondary"></span> Reviewed
                                    @elseif ($row['status'] === 'Draft')
                                        <span class="w-2 h-2 rounded-full bg-error"></span> Draft
                                    @else
                                        <span class="w-2 h-2 rounded-full bg-on-surface-variant"></span> Pending
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-[40px] opacity-40">group_off</span>
                                <p class="text-body-md mt-2">No students enrolled yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 bg-surface-container-high flex justify-center border-t border-outline-variant/10">
            <span class="text-primary font-label-md text-label-md">{{ $analytics['student_matrix']->count() }} Students</span>
        </div>
    </x-ui.card>

</x-layouts.dashboard>
