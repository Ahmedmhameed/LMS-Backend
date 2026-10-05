{{-- Authenticated app shell component --}}
{{-- Usage: <x-layouts.app :pageTitle="'My Courses'" role="teacher"> ...content... </x-layouts.app> --}}

@php
    $role = $role ?? (auth()->check() ? auth()->user()->role?->name ?? 'student' : 'guest');
    $pageTitle = $pageTitle ?? 'Nocturnal Scholar';
@endphp

<!DOCTYPE html>
<html class="dark" lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title ?? $pageTitle }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

    @vite('resources/css/app.css')
</head>

<body class="bg-background text-on-surface min-h-screen">

    <!-- {{-- Notifications dropdown mount point --}}
    @livewire('notifications-dropdown', ['user' => auth()->user()]) -->

    {{-- Role-specific sidebar nav (teacher, admin) --}}
    @if (in_array($role, ['teacher', 'admin']))
        @includeIf('components.layouts.partials.nav-' . $role)
    @endif

    {{-- Student top nav --}}
    @if ($role === 'student')
        @include('components.layouts.partials.nav-student')
    @endif

    {{-- Main content area --}}
    <main
        class="{{ in_array($role, ['teacher', 'admin']) ? 'md:ml-sidebar-width' : '' }} {{ in_array($role, ['teacher', 'admin']) ? 'min-h-screen' : 'pt-24 pb-12 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto' }}">
        {{ $slot }}
    </main>

    {{-- Student mobile bottom nav --}}
    @if ($role === 'student')
        <nav
            class="md:hidden fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-margin-mobile py-2 bg-surface-container rounded-t-xl border-t border-outline-variant/5">
            <a class="flex flex-col items-center justify-center text-on-surface-variant px-4 py-1 hover:text-on-surface transition-colors"
                href="{{ route('courses.index') }}">
                <span class="material-symbols-outlined">school</span>
                <span class="font-label-sm text-label-sm">Courses</span>
            </a>
            <a class="flex flex-col items-center justify-center bg-primary-container/20 text-primary rounded-xl px-4 py-1 scale-90"
                href="{{ route('student.assignments.index') }}">
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">assignment</span>
                <span class="font-label-sm text-label-sm">Assignments</span>
            </a>
            <a class="flex flex-col items-center justify-center text-on-surface-variant px-4 py-1 hover:text-on-surface transition-colors"
                href="{{ route('student.grades.index') }}">
                <span class="material-symbols-outlined">grade</span>
                <span class="font-label-sm text-label-sm">Grades</span>
            </a>
        </nav>
    @endif

    {{-- Teacher mobile bottom nav --}}
    @if ($role === 'teacher')
        <nav
            class="md:hidden fixed bottom-0 left-0 right-0 h-16 bg-surface-container border-t border-outline-variant/10 flex items-center justify-around px-4 z-50">
            <a class="flex flex-col items-center gap-1 text-on-surface-variant" href="{{ route('courses.index') }}">
                <span class="material-symbols-outlined" data-icon="school">school</span>
                <span class="text-[10px]">Courses</span>
            </a>
            <button
                class="-mt-8 w-14 h-14 bg-primary text-on-primary rounded-full shadow-lg flex items-center justify-center">
                <span class="material-symbols-outlined text-[28px]" data-icon="add">add</span>
            </button>
            <a class="flex flex-col items-center gap-1 text-on-surface-variant" href="{{ route('teacher.analytics') }}">
                <span class="material-symbols-outlined" data-icon="analytics">analytics</span>
                <span class="text-[10px]">Stats</span>
            </a>
            <a class="flex flex-col items-center gap-1 text-on-surface-variant" href="{{ route('profile.edit') }}">
                <span class="material-symbols-outlined" data-icon="settings">settings</span>
                <span class="text-[10px]">Settings</span>
            </a>
        </nav>
    @endif

</body>

</html>