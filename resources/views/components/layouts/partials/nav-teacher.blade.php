{{-- Teacher sidebar navigation partial --}}
<aside class="fixed left-0 top-0 h-full w-sidebar-width bg-surface-container border-r border-outline-variant/10 flex flex-col gap-2 p-4 z-40 hidden md:flex">
    <div class="flex items-center gap-3 mb-8 px-2">
        <div class="w-10 h-10 bg-primary-container rounded-lg flex items-center justify-center text-on-primary-container">
            <span class="material-symbols-outlined text-2xl" data-icon="school">school</span>
        </div>
        <div>
            <h1 class="font-headline-sm text-headline-sm font-bold text-primary">Nocturnal Scholar</h1>
            <p class="text-label-sm text-on-surface-variant">Academic Excellence</p>
        </div>
    </div>
    <nav class="flex-grow flex flex-col gap-1">
        <a class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('courses.*') ? 'bg-primary-container text-on-primary-container rounded-lg font-bold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-variant/30 rounded-lg' }} transition-all duration-300 font-label-md text-label-md" href="{{ route('courses.index') }}">
            <span class="material-symbols-outlined" data-icon="school">school</span>
            <span>Courses</span>
        </a>
        <a class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('teacher.analytics') ? 'bg-primary-container text-on-primary-container rounded-lg font-bold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-variant/30 rounded-lg' }} transition-all duration-300 font-label-md text-label-md" href="{{ route('teacher.analytics') }}">
            <span class="material-symbols-outlined" data-icon="analytics">analytics</span>
            <span>Analytics</span>
        </a>
        <div class="mt-auto pt-4 border-t border-outline-variant/10">
            <a class="flex items-center gap-3 px-4 py-3 text-on-surface-variant hover:text-on-surface hover:bg-surface-variant/30 rounded-lg transition-all duration-300 font-label-md text-label-md" href="{{ route('profile.edit') }}">
                <span class="material-symbols-outlined" data-icon="settings">settings</span>
                <span>Settings</span>
            </a>
        </div>
    </nav>
</aside>
