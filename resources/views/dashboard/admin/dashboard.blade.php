<x-layouts.dashboard role="admin" title="Dashboard | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8">
        <h1 class="font-headline-lg text-headline-lg text-on-surface">System Dashboard</h1>
        <p class="font-body-md text-body-md text-on-surface-variant mt-2">Platform-wide overview and quick actions.</p>
    </div>

    {{-- KPI Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card label="Total Users" :value="$stats['users']" icon="group" />
        <x-ui.stat-card label="Total Courses" :value="$stats['courses']" icon="school" />
        <x-ui.stat-card label="Assignments" :value="$stats['assignments']" icon="task" />
        <x-ui.stat-card label="Submissions" :value="$stats['submissions']" icon="assignment" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-8">
        <x-ui.stat-card label="Active Admins" :value="$stats['active_admins']" icon="admin_panel_settings" />
        <x-ui.stat-card label="Pending Reviews" :value="$stats['pending_reviews']" icon="pending" :trend="$stats['pending_reviews'] > 0 ? 'Action needed' : null" :trendDirection="$stats['pending_reviews'] > 0 ? 'down' : 'up'" />
        <x-ui.stat-card label="AI Drafts" :value="$stats['pending_drafts']" icon="auto_awesome" :trend="$stats['pending_drafts'] > 0 ? 'Awaiting review' : null" :trendDirection="$stats['pending_drafts'] > 0 ? 'down' : 'up'" />
        <x-ui.stat-card label="Released Grades" :value="$stats['released_grades']" icon="grading" />
    </div>

    {{-- Quick Links --}}
    <x-ui.card variant="tonal" padding="lg" class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Quick Actions</h2>
                <p class="font-body-sm text-body-sm text-on-surface-variant">Navigate to common admin tasks.</p>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-4 p-4 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                <div class="w-12 h-12 rounded-lg bg-primary-container/20 flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-2xl">group</span>
                </div>
                <div>
                    <h3 class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors">User Management</h3>
                    <p class="text-label-sm text-on-surface-variant">Manage users & roles</p>
                </div>
            </a>
            <a href="{{ route('admin.analytics') }}" class="flex items-center gap-4 p-4 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                <div class="w-12 h-12 rounded-lg bg-secondary-container/20 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-2xl">monitoring</span>
                </div>
                <div>
                    <h3 class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors">Analytics</h3>
                    <p class="text-label-sm text-on-surface-variant">AI & platform metrics</p>
                </div>
            </a>
            <a href="{{ route('admin.activity-log') }}" class="flex items-center gap-4 p-4 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                <div class="w-12 h-12 rounded-lg bg-tertiary-container/20 flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-2xl">history</span>
                </div>
                <div>
                    <h3 class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors">Activity Log</h3>
                    <p class="text-label-sm text-on-surface-variant">System events & audit</p>
                </div>
            </a>
            <a href="{{ route('admin.ai-settings.edit') }}" class="flex items-center gap-4 p-4 rounded-xl bg-surface-container border border-outline-variant/10 hover:border-primary/30 transition-all group">
                <div class="w-12 h-12 rounded-lg bg-error-container/20 flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-2xl">smart_toy</span>
                </div>
                <div>
                    <h3 class="font-label-md text-label-md text-on-surface group-hover:text-primary transition-colors">AI Settings</h3>
                    <p class="text-label-sm text-on-surface-variant">Providers & config</p>
                </div>
            </a>
        </div>
    </x-ui.card>

    {{-- Two Column Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter">
        {{-- Recent Users --}}
        <x-ui.card variant="default" padding="lg">
            <div class="flex items-center justify-between mb-6">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Recent Users</h2>
                <x-ui.button variant="ghost" size="sm" :href="route('admin.users.index')">View All</x-ui.button>
            </div>
            <div class="space-y-4">
                @forelse ($recentUsers as $user)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-surface-container border border-outline-variant/10">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-surface-container-highest flex items-center justify-center text-on-surface-variant font-bold text-sm">
                                {{ collect(preg_split('/\s+/', trim($user->name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('') }}
                            </div>
                            <div>
                                <p class="font-label-md text-label-md text-on-surface">{{ $user->name }}</p>
                                <p class="text-label-sm text-on-surface-variant">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            @foreach ($user->roles as $role)
                                <x-ui.badge :status="match($role->name) { 'admin' => 'released', 'teacher' => 'published', 'student' => 'submitted', default => 'draft' }" class="text-[10px]">
                                    {{ ucfirst($role->name) }}
                                </x-ui.badge>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state icon="group_off" title="No users yet" description="Users will appear here once registered." />
                @endforelse
            </div>
        </x-ui.card>

        {{-- Recent Courses --}}
        <x-ui.card variant="default" padding="lg">
            <div class="flex items-center justify-between mb-6">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Recent Courses</h2>
                <x-ui.button variant="ghost" size="sm" :href="route('admin.analytics')">View All</x-ui.button>
            </div>
            <div class="space-y-4">
                @forelse ($recentCourses as $course)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-surface-container border border-outline-variant/10">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-primary-container/20 flex items-center justify-center text-primary">
                                <span class="material-symbols-outlined">school</span>
                            </div>
                            <div>
                                <p class="font-label-md text-label-md text-on-surface">{{ $course->name }}</p>
                                <p class="text-label-sm text-on-surface-variant">by {{ $course->teacher->name ?? 'Unknown' }}</p>
                            </div>
                        </div>
                        <x-ui.badge status="in_progress" class="text-[10px]">{{ $course->assignments_count ?? 0 }} assignments</x-ui.badge>
                    </div>
                @empty
                    <x-ui.empty-state icon="menu_book" title="No courses yet" description="Courses will appear here once created." />
                @endforelse
            </div>
        </x-ui.card>
    </div>

    {{-- Activity Trend --}}
    <x-ui.card variant="default" padding="lg" class="mt-gutter">
        <h2 class="font-headline-sm text-headline-sm text-on-surface mb-6">Activity Trend (Last 7 Days)</h2>
        <div class="h-48 flex items-end justify-between gap-2">
            @php $maxCount = max(1, collect($activityTrend)->max('count')); @endphp
            @foreach ($activityTrend as $point)
                <div class="flex-1 flex flex-col items-center gap-2">
                    <span class="text-[10px] text-on-surface-variant">{{ $point['count'] }}</span>
                    <div class="w-full bg-primary/20 rounded-t-lg relative h-48 flex items-end">
                        <div class="w-full bg-primary rounded-t-lg transition-all" style="height: {{ max(4, ($point['count'] / $maxCount) * 100) }}%"></div>
                    </div>
                    <span class="text-[10px] text-on-surface-variant">{{ $point['label'] }}</span>
                </div>
            @endforeach
        </div>
    </x-ui.card>

</x-layouts.dashboard>
