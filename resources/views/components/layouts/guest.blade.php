{{-- Guest/auth shell component --}}
{{-- Usage: <x-layouts.guest title="Login | Nocturnal Scholar"> ...content... </x-layouts.guest> --}}

@php
    $title = $title ?? 'Nocturnal Scholar';
@endphp

<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    @vite('resources/css/app.css')
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4">
    {{ $slot }}
</body>
</html>
