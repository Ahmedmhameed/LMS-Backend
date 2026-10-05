<x-layouts.dashboard role="admin" title="Activity Log | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface">Activity Log</h1>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">Monitor system integrity, AI interventions, and user role updates across the entire Nocturnal Scholar ecosystem.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('admin.activity-log') }}" class="contents">
                <input type="hidden" name="range" value="{{ request('range', '24h') }}">
                <button type="submit" name="range" value="24h" class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-outline-variant/20 bg-surface-container text-label-md hover:bg-surface-container-high transition-colors {{ request('range', '24h') === '24h' ? 'ring-2 ring-primary' : '' }}">
                    <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                    <span>Last 24 Hours</span>
                </button>
                <button type="submit" name="range" value="7d" class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-outline-variant/20 bg-surface-container text-label-md hover:bg-surface-container-high transition-colors {{ request('range') === '7d' ? 'ring-2 ring-primary' : '' }}">
                    <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                    <span>Last 7 Days</span>
                </button>
                <button type="submit" name="range" value="30d" class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-outline-variant/20 bg-surface-container text-label-md hover:bg-surface-container-high transition-colors {{ request('range') === '30d' ? 'ring-2 ring-primary' : '' }}">
                    <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                    <span>Last 30 Days</span>
                </button>
                <button type="submit" name="range" value="custom" class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-outline-variant/20 bg-surface-container text-label-md hover:bg-surface-container-high transition-colors {{ request('range') === 'custom' ? 'ring-2 ring-primary' : '' }}">
                    <span class="material-symbols-outlined text-[20px]">filter_list</span>
                    <span>Filters</span>
                </button>
            </form>
            <a href="{{ route('admin.activity-log.export', request()->query()) }}" class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary text-on-primary font-bold text-label-md hover:opacity-90 active:scale-95 transition-all">
                <span class="material-symbols-outlined text-[20px]">download</span>
                Export CSV
            </a>
        </div>
    </div>

    {{-- Custom Range Form --}}
    @if (request('range') === 'custom' || request('from') || request('to'))
        <x-ui.card variant="default" padding="md" class="mb-6">
            <form method="GET" action="{{ route('admin.activity-log') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="range" value="custom">
                <div class="flex flex-col gap-2">
                    <label for="from" class="font-label-sm text-label-sm text-on-surface-variant">From</label>
                    <input type="date" name="from" id="from" value="{{ request('from') }}" class="bg-surface-container border border-outline-variant/20 rounded-lg px-4 py-2 text-body-sm text-on-surface focus:ring-2 focus:ring-primary" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="to" class="font-label-sm text-label-sm text-on-surface-variant">To</label>
                    <input type="date" name="to" id="to" value="{{ request('to') }}" class="bg-surface-container border border-outline-variant/20 rounded-lg px-4 py-2 text-body-sm text-on-surface focus:ring-2 focus:ring-primary" />
                </div>
                <div class="flex flex-col gap-2">
                    <label for="category" class="font-label-sm text-label-sm text-on-surface-variant">Category</label>
                    <x-ui.select name="category" id="category" :value="request('category')" :options="['' => 'All Categories'] + collect($categories)->mapWithKeys(fn ($c) => [$c => $c])->all()" />
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-sm hover:brightness-110 transition-all">Apply</button>
                <a href="{{ route('admin.activity-log') }}" class="px-4 py-2 rounded-lg border border-outline-variant/20 text-on-surface-variant font-label-md text-sm hover:bg-surface-container-highest transition-colors">Clear</a>
            </form>
        </x-ui.card>
    @endif

    {{-- Stats Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card label="Total Actions" :value="number_format($stats['total'] ?? 0)" icon="list_alt" />
        <x-ui.stat-card label="AI Overrides" :value="number_format($stats['ai_overrides'] ?? 0)" icon="auto_awesome" />
        <x-ui.stat-card label="Security Alerts" :value="number_format($stats['security_alerts'] ?? 0)" icon="warning" :trend="($stats['security_alerts'] ?? 0) > 0 ? 'Review needed' : null" :trendDirection="($stats['security_alerts'] ?? 0) > 0 ? 'down' : 'up'" />
        <x-ui.stat-card label="Active Admins" :value="$stats['active_admins'] ?? 0" icon="admin_panel_settings" />
    </div>

    {{-- Activity Table --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-high/50 border-b border-outline-variant/10">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Timestamp</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Actor</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Action</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Category</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Target</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($logs as $log)
                        @php
                            $actorName = $log->causer?->name ?? 'System';
                            $actorInitials = collect(preg_split('/\s+/', trim($actorName)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
                            $categoryColors = [
                                'AI' => 'bg-tertiary/10 text-tertiary border-tertiary/20',
                                'USER' => 'bg-secondary/10 text-secondary border-secondary/20',
                                'SECURITY' => 'bg-primary/10 text-primary border-primary/20',
                                'CONTENT' => 'bg-on-surface-variant/10 text-on-surface-variant border-outline-variant/20',
                            ];
                            $categoryClass = $categoryColors[$log->log_name] ?? $categoryColors['CONTENT'];
                            $subjectModel = class_basename($log->subject_type ?? '');
                            $subjectId = $log->subject_id ?? '';
                        @endphp
                        <tr class="hover:bg-surface-container-highest/30 transition-colors group">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <p class="text-body-sm text-on-surface">{{ $log->created_at->format('M d, Y') }}</p>
                                <p class="text-label-sm text-on-surface-variant">{{ $log->created_at->format('H:i:s') }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-surface-container-highest flex items-center justify-center text-xs font-bold text-on-surface-variant">
                                        {{ $actorInitials ?: '?' }}
                                    </div>
                                    <span class="text-body-sm font-semibold text-on-surface">{{ $actorName }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-body-sm text-on-surface">{{ $log->description }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-label-sm font-bold border {{ $categoryClass }}">{{ $log->log_name }}</span>
                            </td>
                            <td class="px-6 py-4 text-body-sm font-mono text-on-surface-variant">
                                {{ $subjectModel ? $subjectModel.' #'.$subjectId : '—' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if ($log->id)
                                    <a href="{{ route('admin.activity-log', ['view' => $log->id] + request()->query()) }}" class="p-2 rounded-lg hover:bg-surface-container-highest text-on-surface-variant group-hover:text-primary transition-all">
                                        <span class="material-symbols-outlined">visibility</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-[40px] opacity-40">inbox</span>
                                <p class="text-body-md mt-2">No activity logs found for the selected filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 bg-surface-container-high/30 border-t border-outline-variant/10">
            {{ $logs->links('vendor.pagination.admin') }}
        </div>
    </x-ui.card>

    {{-- Detail Modal --}}
    @if ($detail)
        <div class="fixed inset-0 z-[100] flex items-center justify-center px-4 bg-background/80 backdrop-blur-sm" id="details-modal">
            <x-ui.card variant="default" padding="none" class="w-full max-w-2xl">
                <div class="px-6 py-5 border-b border-outline-variant/10 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-tertiary">info</span>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Log Details</h3>
                    </div>
                    <a href="{{ route('admin.activity-log') }}" class="p-2 hover:bg-surface-container-highest rounded-full text-on-surface-variant">
                        <span class="material-symbols-outlined">close</span>
                    </a>
                </div>
                <div class="p-8">
                    <div class="grid grid-cols-2 gap-6 mb-8">
                        <div>
                            <p class="text-label-sm text-on-surface-variant uppercase mb-1">Timestamp</p>
                            <p class="text-body-md font-medium text-on-surface">{{ $detail->created_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                        <div>
                            <p class="text-label-sm text-on-surface-variant uppercase mb-1">Log ID</p>
                            <p class="text-body-md font-mono text-on-surface">ACT_{{ $detail->id }}</p>
                        </div>
                        <div>
                            <p class="text-label-sm text-on-surface-variant uppercase mb-1">Actor</p>
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary text-[20px]">person</span>
                                <span class="text-body-md font-semibold text-primary">{{ $detail->causer?->name ?? 'System' }}</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-label-sm text-on-surface-variant uppercase mb-1">Action Type</p>
                            <span class="px-2 py-0.5 rounded bg-tertiary/10 text-tertiary border border-tertiary/20 text-label-sm font-bold uppercase">{{ $detail->log_name }}</span>
                        </div>
                    </div>
                    <div class="p-4 rounded-lg bg-surface-container-lowest border border-outline-variant/5">
                        <p class="text-label-sm text-on-surface-variant uppercase mb-3">Description</p>
                        <p class="text-body-md text-on-surface">{{ $detail->description }}</p>
                        @if ($detail->properties && $detail->properties->isNotEmpty())
                            <p class="text-label-sm text-on-surface-variant uppercase mb-3 mt-4">Properties</p>
                            <pre class="text-xs font-mono text-on-surface leading-relaxed overflow-x-auto">{{ json_encode($detail->properties->all(), JSON_PRETTY_PRINT) }}</pre>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        </div>
    @endif

</x-layouts.dashboard>
