<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Ingresar' }} · CRM Neurobiz</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-fixed bg-gradient-to-br from-violet-500 via-violet-700 to-fuchsia-600 font-sans antialiased">
    <div class="pointer-events-none fixed -left-32 -top-32 h-96 w-96 rounded-full bg-white/25 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none fixed -bottom-40 -right-24 h-[28rem] w-[28rem] rounded-full bg-fuchsia-300/30 blur-3xl" aria-hidden="true"></div>
    <div class="relative flex min-h-screen items-center justify-center px-4">
        <div class="glass-strong w-full max-w-md rounded-3xl p-8">
            <div class="mb-6">
                <div class="text-xs uppercase tracking-[0.25em] text-teal-700">Neurobiz</div>
                <h1 class="mt-2 text-2xl font-semibold text-navy">CRM comercial</h1>
                <p class="mt-1 text-sm text-slate-500">Memoria comercial de consultoría y coaching.</p>
            </div>
            {{ $slot }}
        </div>
    </div>
    @include('partials.ajax-ui')
    @livewireScripts
</body>
</html>
