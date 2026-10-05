{{-- Admin sidebar navigation partial --}}
<aside class="fixed left-0 top-0 h-screen w-sidebar-width bg-surface-container border-r border-outline-variant/10 flex flex-col py-base z-50">
    <div class="px-6 py-8">
        <h1 class="font-headline-md text-headline-md font-bold text-primary">Nocturnal Scholar</h1>
        <p class="text-on-surface-variant font-label-sm opacity-70">Admin Suite</p>
    </div>
    <nav class="flex-1 px-3 space-y-1">
        <a class="flex items-center px-4 py-3 font-label-md rounded-xl transition-colors {{ request()->routeIs('admin.dashboard') ? 'text-primary font-bold bg-surface-container-highest' : 'text-on-surface-variant hover:bg-surface-container-highest' }}" href="{{ route('admin.dashboard') }}">
            <span class="material-symbols-outlined mr-3" data-icon="dashboard">dashboard</span> Dashboard
        </a>
        <a class="flex items-center px-4 py-3 font-label-md rounded-xl transition-colors {{ request()->routeIs('admin.users.*') ? 'text-primary font-bold bg-surface-container-highest' : 'text-on-surface-variant hover:bg-surface-container-highest' }}" href="{{ route('admin.users.index') }}">
            <span class="material-symbols-outlined mr-3" data-icon="group">group</span> Users
        </a>
        <a class="flex items-center px-4 py-3 font-label-md rounded-xl transition-colors {{ request()->routeIs('admin.ai-settings.*') ? 'text-primary font-bold bg-surface-container-highest' : 'text-on-surface-variant hover:bg-surface-container-highest' }}" href="{{ route('admin.ai-settings.edit') }}">
            <span class="material-symbols-outlined mr-3" data-icon="smart_toy">smart_toy</span> AI Settings
        </a>
        <a class="flex items-center px-4 py-3 font-label-md rounded-xl transition-colors {{ request()->routeIs('admin.analytics') ? 'text-primary font-bold bg-surface-container-highest' : 'text-on-surface-variant hover:bg-surface-container-highest' }}" href="{{ route('admin.analytics') }}">
            <span class="material-symbols-outlined mr-3" data-icon="monitoring">monitoring</span> Analytics
        </a>
        <a class="flex items-center px-4 py-3 font-label-md rounded-xl transition-colors {{ request()->routeIs('admin.activity-log') ? 'text-primary font-bold bg-surface-container-highest' : 'text-on-surface-variant hover:bg-surface-container-highest' }}" href="{{ route('admin.activity-log') }}">
            <span class="material-symbols-outlined mr-3" data-icon="history">history</span> Activity
        </a>
    </nav>
    <div class="mt-auto px-3 border-t border-outline-variant/10 pt-4">
        <div class="flex items-center px-4 py-3 text-secondary text-label-sm font-bold bg-secondary/5 rounded-xl mb-4">
            <span class="w-2 h-2 bg-secondary rounded-full mr-3 status-pulse"></span> System Status: Healthy
        </div>
    </div>
</aside>
