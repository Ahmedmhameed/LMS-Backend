{{-- Student top navigation partial --}}
<header class="fixed top-0 left-0 w-full z-50 bg-surface/80 backdrop-blur-md border-b border-outline-variant/10 flex justify-between items-center h-16 px-margin-mobile md:px-margin-desktop">
    <div class="flex items-center gap-8">
        <h1 class="font-headline-md text-headline-md font-bold text-primary">Nocturnal Scholar</h1>
        <nav class="hidden md:flex items-center gap-6 h-full">
            <a class="text-on-surface-variant hover:bg-surface-container-highest/20 transition-colors h-full flex items-center px-2 font-label-md text-label-md {{ request()->is('dashboard/student/courses*') ? 'text-primary font-bold border-b-2 border-primary' : '' }}" href="{{ route('courses.index') }}">My Courses</a>

            <a class="text-on-surface-variant hover:bg-surface-container-highest/20 transition-colors h-full flex items-center px-2 font-label-md text-label-md {{ request()->is('dashboard/student/assignments*') ? 'text-primary font-bold border-b-2 border-primary' : '' }}" href="{{ route('student.assignments.index') }}">Assignments</a>

            <a class="text-on-surface-variant hover:bg-surface-container-highest/20 transition-colors h-full flex items-center px-2 font-label-md text-label-md {{ request()->is('dashboard/student/my-grades*') ? 'text-primary font-bold border-b-2 border-primary' : '' }}" href="{{ route('student.grades.index') }}">Grades</a>
        </nav>
    </div>
    <div class="flex items-center gap-2">
        <button class="p-2 rounded-full hover:bg-surface-container-highest/20 transition-colors">
            <span class="material-symbols-outlined text-on-surface-variant">notifications</span>
        </button>
        <button class="p-2 rounded-full hover:bg-surface-container-highest/20 transition-colors">
            <span class="material-symbols-outlined text-on-surface-variant">account_circle</span>
        </button>
    </div>
</header>
