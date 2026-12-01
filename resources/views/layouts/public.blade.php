<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Reserva' }} · {{ config('app.name') }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-800 antialiased">
    <!-- <header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
            <div>
                <div class="text-xs uppercase tracking-[0.2em] text-teal-700">Neurobiz</div>
                <div class="font-semibold text-navy">Agenda</div>
            </div>
            @auth
                <a href="{{ route('agenda.board') }}" class="text-sm text-teal-700" wire:navigate>Ir a mi agenda</a>
            @endauth
        </div>
    </header> -->
    <main class="mx-auto flex w-full max-w-5xl flex-1 items-center px-4 py-8">
        <div class="w-full">
            {{ $slot }}
        </div>
    </main>
    @include('partials.ajax-ui')
    @livewireScripts
</body>
</html>
