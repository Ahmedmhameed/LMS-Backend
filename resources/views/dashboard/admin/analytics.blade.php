<x-layouts.dashboard role="admin" title="System Analytics | Nocturnal Scholar">

    @php
        $range = request('range', '7');
        $filterQuery = fn (string $r) => http_build_query(array_merge(request()->except(['page']), ['range' => $r]));
    @endphp

    {{-- Filters --}}
    <x-ui.card variant="default" padding="md" class="mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <input type="hidden" name="range" value="{{ $range }}">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.analytics').'?'.$filterQuery('7') }}" class="px-4 py-2 rounded-full font-label-md text-label-md {{ $range === '7' ? 'bg-primary text-on-primary' : 'bg-surface-container border border-outline-variant/20 text-on-surface-variant hover:bg-surface-container-highest transition-colors' }}">Last 7 Days</a>
                <a href="{{ route('admin.analytics').'?'.$filterQuery('30') }}" class="px-4 py-2 rounded-full font-label-md text-label-md {{ $range === '30' ? 'bg-primary text-on-primary' : 'bg-surface-container border border-outline-variant/20 text-on-surface-variant hover:bg-surface-container-highest transition-colors' }}">30 Days</a>
                <details class="relative {{ $range === 'custom' ? 'open' : '' }}">
                    <summary class="px-4 py-2 rounded-full font-label-md text-label-md list-none cursor-pointer {{ $range === 'custom' ? 'bg-primary text-on-primary' : 'bg-surface-container border border-outline-variant/20 text-on-surface-variant hover:bg-surface-container-highest transition-colors' }}">Custom Range</summary>
                    <div class="absolute left-0 mt-2 z-20 flex flex-wrap items-end gap-2 p-3 bg-surface-container border border-outline-variant/20 rounded-xl shadow-lg">
                        <div class="flex flex-col gap-1">
                            <label class="text-label-sm text-on-surface-variant">From</label>
                            <input type="date" name="from" value="{{ request('from') }}" class="bg-surface-container border border-outline-variant/20 rounded-lg px-3 py-2 text-body-sm text-on-surface" />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-label-sm text-on-surface-variant">To</label>
                            <input type="date" name="to" value="{{ request('to') }}" class="bg-surface-container border border-outline-variant/20 rounded-lg px-3 py-2 text-body-sm text-on-surface" />
                        </div>
                        <button type="submit" name="range" value="custom" class="px-3 py-2 rounded-lg bg-primary text-on-primary font-label-md text-sm hover:opacity-90 transition-all">Apply</button>
                    </div>
                </details>
            </div>
            <div class="flex items-center gap-3">
                <x-ui.select name="course" :value="request('course')" :options="['' => 'All Courses'] + $courses->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" onchange="this.form.submit()" />
                <a href="{{ route('admin.analytics.export', request()->query()) }}" class="flex items-center gap-2 px-4 py-2 bg-surface-container-highest border border-outline-variant/20 rounded-lg text-on-surface font-label-md hover:bg-surface-container-high transition-all">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    Export Report
                </a>
            </div>
        </form>
    </x-ui.card>

    {{-- KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card label="Total Users" :value="number_format($stats['users'])" icon="group" />
        <x-ui.stat-card label="Total Courses" :value="number_format($stats['courses'])" icon="school" />
        <x-ui.stat-card label="AI-Graded Answers" :value="number_format($aiMetrics['ai_graded'])" icon="auto_awesome" />
        <x-ui.stat-card label="Override Rate" :value="$aiMetrics['override_rate'].'%'" icon="rule" />
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter mb-8">
        {{-- AI Calls Over Time --}}
        <x-ui.card variant="default" padding="lg" class="lg:col-span-8">
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">AI Calls over Time</h3>
                    <p class="font-body-sm text-body-sm text-on-surface-variant">Aggregated call volume across all models</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-primary"></span>
                    <span class="text-label-sm text-on-surface-variant">Calls</span>
                </div>
            </div>
            @php
                $maxCalls = max(1, ...array_map(fn ($p) => $p['count'], $timeSeries));
                $hasCalls = collect($timeSeries)->max('count') > 0;
            @endphp
            @if ($hasCalls)
                <div class="h-64 flex items-end justify-between gap-2 border-b border-l border-outline-variant/30 px-4 pb-4">
                    @foreach ($timeSeries as $point)
                        @php $height = $point['count'] > 0 ? max(4, round($point['count'] / $maxCalls * 100)) : 1; @endphp
                        <div class="flex-1 flex flex-col items-center justify-end gap-1 group">
                            <span class="text-[10px] text-on-surface-variant opacity-0 group-hover:opacity-100">{{ $point['count'] }}</span>
                            <div class="w-full bg-primary/30 hover:bg-primary/50 rounded-t-sm transition-colors" style="height: {{ $height }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-between mt-3 text-[10px] text-on-surface-variant/50 font-label-md uppercase tracking-widest px-2">
                    @foreach ($timeSeries as $point)
                        <span>{{ $point['label'] }}</span>
                    @endforeach
                </div>
            @else
                <div class="h-64 flex flex-col items-center justify-center gap-3 border-b border-l border-outline-variant/30 px-4 pb-4 text-center">
                    <span class="material-symbols-outlined text-on-surface-variant text-[40px]">query_stats</span>
                    <p class="text-body-md text-on-surface">AI call time-series is not being recorded yet.</p>
                    <p class="text-body-sm text-on-surface-variant max-w-sm">Per-call telemetry (volume, latency, failures) is captured in ai_grading_logs once the AI gateway logs requests.</p>
                </div>
            @endif
        </x-ui.card>

        {{-- Grading Override Rate --}}
        <x-ui.card variant="default" padding="lg" class="lg:col-span-4">
            <div class="mb-8">
                <h4 class="font-headline-sm text-headline-sm text-on-surface">Grading Override</h4>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Rate by Course</p>
            </div>
            <div class="space-y-6">
                @forelse ($courseOverrideRates as $i => $row)
                    @php $barColor = ['bg-secondary', 'bg-primary', 'bg-tertiary'][$i % 3]; @endphp
                    <div class="space-y-2">
                        <div class="flex justify-between text-label-md">
                            <span class="text-on-surface truncate pr-2">{{ $row['name'] }}</span>
                            <span class="text-on-surface-variant">{{ $row['rate'] }}%</span>
                        </div>
                        <div class="w-full h-2 bg-surface-container-highest rounded-full overflow-hidden">
                            <div class="h-full {{ $barColor }} rounded-full" style="width: {{ $row['rate'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-body-sm text-on-surface-variant">No AI-graded answers yet, so there is nothing to override.</p>
                @endforelse
            </div>
            <div class="mt-8 pt-6 border-t border-outline-variant/10">
                <div class="flex items-center gap-3 p-3 rounded-xl bg-surface-variant/20 border border-outline-variant/20">
                    <span class="material-symbols-outlined text-tertiary">info</span>
                    <p class="text-label-sm text-on-surface-variant">Override rate reflects AI scores a teacher manually adjusted, out of all AI-graded answers.</p>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Recent System Events --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="p-6 border-b border-outline-variant/10 flex items-center justify-between">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Recent System Events</h3>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Latest AI grading log entries</p>
            </div>
            <a href="{{ route('admin.activity-log') }}" class="text-primary font-label-md text-label-md hover:underline">View All Logs</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-high/50">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Timestamp</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Event Type</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Model</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Duration</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($recentAiLogs as $log)
                        <tr class="hover:bg-surface-container-highest transition-colors">
                            <td class="px-6 py-5 text-body-sm text-on-surface">{{ \Illuminate\Support\Carbon::parse($log->created_at)->format('M j, H:i:s') }}</td>
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-primary text-[18px]">auto_awesome</span>
                                    <span class="font-label-md text-label-md text-on-surface">AI Grading</span>
                                </div>
                            </td>
                            <td class="px-6 py-5 text-body-sm text-on-surface-variant">{{ $log->model_used ?? '—' }}</td>
                            <td class="px-6 py-5 text-body-sm text-on-surface-variant">{{ $log->latency_ms !== null ? $log->latency_ms.'ms' : '—' }}</td>
                            <td class="px-6 py-5">
                                <span class="px-3 py-1 rounded-full bg-secondary/10 text-secondary text-label-sm font-label-md border border-secondary/20">LOGGED</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-body-md text-on-surface-variant">
                                No AI grading events have been logged yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

</x-layouts.dashboard>
