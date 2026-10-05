<x-layouts.dashboard role="admin" title="User Management | Nocturnal Scholar">

    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface">User Management</h1>
            <p class="font-body-md text-body-md text-on-surface-variant mt-2">Oversee your academic community and permissions.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-4 px-4 py-2 bg-surface-container border border-outline-variant/10 rounded-xl">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-secondary"></span>
                    <span class="text-label-sm text-on-surface-variant">{{ number_format($activeUsers) }} Active</span>
                </div>
                <div class="w-px h-4 bg-outline-variant/30"></div>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                    <span class="text-label-sm text-on-surface-variant">{{ number_format($teacherCount) }} Faculty</span>
                </div>
            </div>
            <a href="{{ route('admin.users.export', request()->query()) }}" class="flex items-center gap-2 px-4 py-2.5 bg-surface-container border border-outline-variant/20 rounded-lg text-on-surface font-label-md hover:bg-surface-container-high transition-all">
                <span class="material-symbols-outlined text-[20px]">export_notes</span>
                Export CSV
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <x-ui.card variant="default" padding="md" class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap gap-2">
                @php
                    $tabs = [
                        ['label' => 'All Users', 'role' => null],
                        ['label' => 'Admins', 'role' => 'admin'],
                        ['label' => 'Teachers', 'role' => 'teacher'],
                        ['label' => 'Students', 'role' => 'student'],
                    ];
                    $activeRole = request('role');
                @endphp
                @foreach ($tabs as $tab)
                    @php
                        $isActive = $activeRole === $tab['role'];
                        $href = $tab['role']
                            ? route('admin.users.index', ['role' => $tab['role']])
                            : route('admin.users.index');
                    @endphp
                    <a href="{{ $href }}" class="px-4 py-2 rounded-full font-label-md text-label-md transition-colors {{ $isActive ? 'bg-primary/10 text-primary border border-primary/20' : 'text-on-surface-variant hover:bg-surface-container-highest border border-transparent' }}">
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>
            <details class="relative">
                <summary class="flex items-center gap-2 px-4 py-2 rounded-lg border border-outline-variant/20 text-on-surface-variant hover:bg-surface-container-highest transition-colors cursor-pointer list-none">
                    <span class="material-symbols-outlined text-[20px]">filter_list</span>
                    <span class="font-label-md text-label-md">More Filters</span>
                </summary>
                <form method="GET" action="{{ route('admin.users.index') }}" class="absolute right-0 mt-2 w-80 bg-surface-container border border-outline-variant/20 rounded-xl p-4 z-20 flex flex-col gap-4 shadow-lg">
                    <x-ui.select name="role" label="Role" :value="request('role')" :options="['' => 'Any Role', 'admin' => 'Admin', 'teacher' => 'Teacher', 'student' => 'Student']" />
                    <x-ui.select name="status" label="Status" :value="request('status')" :options="['' => 'Any Status', 'verified' => 'Verified', 'unverified' => 'Unverified']" />
                    <div class="flex flex-col gap-2">
                        <label class="font-label-sm text-label-sm text-on-surface-variant">Joined From</label>
                        <input type="date" name="from" value="{{ request('from') }}" class="w-full bg-surface-container border border-outline-variant/20 rounded-lg px-4 py-2 text-body-sm text-on-surface focus:ring-2 focus:ring-primary" />
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="font-label-sm text-label-sm text-on-surface-variant">Joined To</label>
                        <input type="date" name="to" value="{{ request('to') }}" class="w-full bg-surface-container border border-outline-variant/20 rounded-lg px-4 py-2 text-body-sm text-on-surface focus:ring-2 focus:ring-primary" />
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md hover:brightness-110 transition-all">Apply</button>
                        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-lg border border-outline-variant/20 text-on-surface-variant font-label-md hover:bg-surface-container-highest transition-colors">Clear</a>
                    </div>
                </form>
            </details>
        </div>
    </x-ui.card>

    {{-- Users Table --}}
    <x-ui.card variant="default" padding="none" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-high/50 border-b border-outline-variant/10">
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Name & Identity</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Role</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Join Date</th>
                        <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/5">
                    @forelse ($users as $user)
                        @php
                            $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
                        @endphp
                        <tr class="hover:bg-surface-container-highest/30 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-surface-container-highest flex items-center justify-center border border-outline-variant/30 text-on-surface-variant font-label-md">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <p class="font-label-md text-label-md text-on-surface">{{ $user->name }}</p>
                                        <p class="text-label-sm text-on-surface-variant">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($user->roles as $role)
                                        <x-ui.badge class="{{ $roleStyles[$role->name] ?? 'bg-surface-container-highest text-on-surface-variant border-outline-variant/20' }}">
                                            {{ ucfirst($role->name) }}
                                        </x-ui.badge>
                                    @empty
                                        <x-ui.badge class="bg-surface-container-highest text-on-surface-variant border-outline-variant/20">No role</x-ui.badge>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if ($user->email_verified_at)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary/10 text-secondary text-label-sm font-label-md border border-secondary/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-variant/50 text-on-surface-variant text-label-sm font-label-md border border-outline-variant/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-on-surface-variant"></span>
                                        Unverified
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-on-surface-variant text-label-md">{{ $user->created_at->format('M d, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button class="p-2 hover:bg-primary/10 hover:text-primary rounded-lg transition-all" title="View Activity">
                                        <span class="material-symbols-outlined text-[18px]">history</span>
                                    </button>
                                    <button class="p-2 hover:bg-primary/10 hover:text-primary rounded-lg transition-all" title="Edit Role">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <button class="p-2 hover:bg-error/10 hover:text-error rounded-lg transition-all" title="Deactivate">
                                        <span class="material-symbols-outlined text-[18px]">block</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state icon="group_off" title="No users found" description="No users match the current filters. Try clearing them." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 bg-surface-container-high/50 border-t border-outline-variant/10">
            {{ $users->links('vendor.pagination.admin') }}
        </div>
    </x-ui.card>

    {{-- User Growth Trends --}}
    <div class="mt-gutter">
        <x-ui.card variant="default" padding="lg">
            <div class="flex items-center gap-2 mb-6">
                <span class="material-symbols-outlined text-secondary">trending_up</span>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">User Growth Trends</h3>
            </div>
            @php $maxGrowth = max(1, ...array_column($growth, 'count')); @endphp
            <div class="h-48 flex items-end justify-between gap-4">
                @foreach ($growth as $point)
                    @php
                        $height = $point['count'] > 0 ? max(4, round($point['count'] / $maxGrowth * 100)) : 2;
                        $isCurrent = $loop->last;
                    @endphp
                    <div class="flex-1 {{ $isCurrent ? 'bg-primary' : 'bg-primary/20' }} rounded-t-lg transition-all hover:bg-primary/40 group relative" style="height: {{ $height }}%">
                        <div class="absolute -top-8 left-1/2 -translate-x-1/2 opacity-0 group-hover:opacity-100 bg-surface-container-highest px-2 py-1 rounded text-[10px] text-primary whitespace-nowrap">
                            {{ $point['count'] }}
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex justify-between mt-4 text-[10px] text-on-surface-variant/50 font-label-md uppercase tracking-widest">
                @foreach ($growth as $point)
                    <span>{{ $point['label'] }}</span>
                @endforeach
            </div>
        </x-ui.card>
    </div>

</x-layouts.dashboard>
