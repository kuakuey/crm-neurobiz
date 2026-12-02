<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Inicio' }} · {{ config('app.name') }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
@php
    $crmOpen = request()->routeIs('deals.*', 'contactos.*', 'people.*', 'organizations.*');
    $agendaOpen = request()->routeIs('agenda.*');
    $sinergiaOpen = request()->routeIs('sinergia.*');
    $settingsOpen = request()->routeIs('settings.*');
    $productsOpen = request()->routeIs('products.*');
    $showSettings = true;
    $navLink = fn (bool $active) => $active
        ? 'bg-white/20 text-white shadow-inner ring-1 ring-white/25'
        : 'text-slate-300 hover:bg-white/5 hover:text-white';
    $childLink = fn (bool $active) => $active
        ? 'bg-white/20 text-white shadow-inner ring-1 ring-white/25'
        : 'text-slate-300 hover:bg-white/5 hover:text-white';
@endphp
<body
    class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased"
    x-data="{
        menuOpen: false,
        groups: {
            agenda: {{ $agendaOpen ? 'true' : 'false' }},
            sinergia: {{ $sinergiaOpen ? 'true' : 'false' }},
            crm: {{ $crmOpen ? 'true' : 'false' }},
            settings: {{ $settingsOpen ? 'true' : 'false' }},
        },
        toggleGroup(key) {
            this.groups[key] = ! this.groups[key];
        },
        syncGroupsFromPath() {
            const path = window.location.pathname;
            this.groups.agenda = path.startsWith('/agenda');
            this.groups.sinergia = path.startsWith('/sinergia');
            this.groups.crm = ['/deals', '/contactos', '/people', '/organizations'].some((prefix) => path.startsWith(prefix));
            this.groups.settings = path.startsWith('/settings');
        },
    }"
    @keydown.escape.window="menuOpen = false"
    @@livewire:navigated.window="syncGroupsFromPath()"
    :class="menuOpen ? 'overflow-hidden xl:overflow-visible' : ''"
>
    <div
        x-show="menuOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-40 bg-slate-900/50 xl:hidden"
        @click="menuOpen = false"
        aria-hidden="true"
    ></div>
    <div class="flex min-h-screen">
        <aside id="app-sidebar" class="nav-drawer" :class="{ 'is-open': menuOpen }">
            <div class="flex items-center justify-between gap-3 px-6 py-6">
                <a href="{{ route('dashboard') }}" wire:navigate.hover @click="menuOpen = false" class="block min-w-0">
                    <img
                        src="{{ asset('brand/logo-light.svg') }}"
                        alt="Neurobiz"
                        class="h-8 w-auto max-w-[9.5rem]"
                    >
                </a>
                <button type="button" class="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white xl:hidden" @click="menuOpen = false" aria-label="Cerrar menú">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
            <nav class="flex-1 space-y-2.5 overflow-y-auto px-3">
                <a href="{{ route('dashboard') }}" wire:navigate.hover @click="menuOpen = false"
                   class="flex items-center gap-4 rounded-lg px-3 py-2.5 text-sm {{ $navLink(request()->routeIs('dashboard')) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z"/>
                    </svg>
                    <span>Inicio</span>
                </a>

                <div>
                    <button
                        type="button"
                        class="flex w-full items-center gap-4 rounded-lg px-3 py-2.5 text-left text-sm {{ $navLink($agendaOpen) }}"
                        @click="toggleGroup('agenda')"
                        :aria-expanded="groups.agenda ? 'true' : 'false'"
                    >
                        <svg class="h-5 w-5 shrink-0 opacity-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v3m8-3v3M4.5 9h15M6 5.5h12A1.5 1.5 0 0 1 19.5 7v12A1.5 1.5 0 0 1 18 20.5H6A1.5 1.5 0 0 1 4.5 19V7A1.5 1.5 0 0 1 6 5.5Z"/>
                        </svg>
                        <span class="flex-1">Agenda</span>
                        <svg class="h-4 w-4 shrink-0 opacity-70 transition-transform" :class="groups.agenda && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div x-show="groups.agenda" x-cloak class="mb-2 mt-1 ml-3 space-y-1 border-l border-white/10 pl-2">
                        <a href="{{ route('agenda.board') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('agenda.board')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h7"/>
                            </svg>
                            <span>Tablero</span>
                        </a>
                        <a href="{{ route('agenda.events') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('agenda.events')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4.5 9h15M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/>
                                <path stroke-linecap="round" d="M8 13h3M8 17h8"/>
                            </svg>
                            <span>Eventos</span>
                        </a>
                        <a href="{{ route('agenda.meetings') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('agenda.meetings*')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-3.5l4 3v-9l-4 3Z"/>
                            </svg>
                            <span>Reuniones</span>
                        </a>
                        <a href="{{ route('agenda.links') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('agenda.links')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 0 0 7.07 0l1.41-1.41a5 5 0 0 0-7.07-7.07L10 5.93M14 11a5 5 0 0 0-7.07 0L5.52 12.4a5 5 0 0 0 7.07 7.07L14 18.07"/>
                            </svg>
                            <span>Enlaces</span>
                        </a>
                        <a href="{{ route('agenda.invitations') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('agenda.invitations')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6.5h16v11H4v-11Zm0 0 8 6 8-6"/>
                            </svg>
                            <span>Invitaciones</span>
                        </a>
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        class="flex w-full items-center gap-4 rounded-lg px-3 py-2.5 text-left text-sm {{ $navLink($sinergiaOpen) }}"
                        @click="toggleGroup('sinergia')"
                        :aria-expanded="groups.sinergia ? 'true' : 'false'"
                    >
                        <svg class="h-5 w-5 shrink-0 opacity-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1.2a3.3 3.3 0 0 0-3.3-3.3H7.3A3.3 3.3 0 0 0 4 17.8V19"/>
                            <circle cx="10" cy="8" r="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 19v-1.1a2.7 2.7 0 0 0-2-2.6"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 5.2a3 3 0 0 1 0 5.6"/>
                        </svg>
                        <span class="flex-1">Sinergia</span>
                        <svg class="h-4 w-4 shrink-0 opacity-70 transition-transform" :class="groups.sinergia && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div x-show="groups.sinergia" x-cloak class="mb-2 mt-1 ml-3 space-y-1 border-l border-white/10 pl-2">
                        <a href="{{ route('sinergia.tasks') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('sinergia.tasks') || request()->routeIs('sinergia.tasks.show') || request()->routeIs('sinergia.projects.show')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6h11M9 12h11M9 18h11M5 6h.01M5 12h.01M5 18h.01"/>
                            </svg>
                            <span>Tareas</span>
                        </a>
                        <a href="{{ route('sinergia.hey') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('sinergia.hey*')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6.5h16v9H8l-4 3.5V6.5Z"/>
                            </svg>
                            <span>Hey!</span>
                        </a>
                    </div>
                </div>

                <div>
                    <button
                        type="button"
                        class="flex w-full items-center gap-4 rounded-lg px-3 py-2.5 text-left text-sm {{ $navLink($crmOpen) }}"
                        @click="toggleGroup('crm')"
                        :aria-expanded="groups.crm ? 'true' : 'false'"
                    >
                        <svg class="h-5 w-5 shrink-0 opacity-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 19.5V9.75A1.75 1.75 0 0 1 5.25 8h3.5v11.5m0 0h6.5m-6.5 0V5.25A1.75 1.75 0 0 1 10.5 3.5h3A1.75 1.75 0 0 1 15.25 5.25V19.5m0 0h3.25A1.75 1.75 0 0 0 20.25 17.75V12A1.75 1.75 0 0 0 18.5 10.25H15.25"/>
                        </svg>
                        <span class="flex-1">CRM</span>
                        <svg class="h-4 w-4 shrink-0 opacity-70 transition-transform" :class="groups.crm && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>
                    <div x-show="groups.crm" x-cloak class="mb-2 mt-1 ml-3 space-y-1 border-l border-white/10 pl-2">
                        <a href="{{ route('deals.index') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('deals.*')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5h4.5V18H4V5.5Zm7.75 4H16.5V18h-4.75V9.5Zm7.75-3H22V18h-2.5V6.5Z"/>
                            </svg>
                            <span>Pipeline</span>
                        </a>
                        <a href="{{ route('contactos.index') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('contactos.*', 'people.*')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m14.5-7a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM9.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/>
                            </svg>
                            <span>Contactos</span>
                        </a>
                        <a href="{{ route('organizations.index') }}" wire:navigate.hover @click="menuOpen = false"
                           class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('organizations.*')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 20.5V5.75A1.75 1.75 0 0 1 5.75 4h7.5A1.75 1.75 0 0 1 15 5.75V20.5m0-11h3.25A1.75 1.75 0 0 1 20 11.25v9.25M7 8h3M7 12h3M7 16h3"/>
                            </svg>
                            <span>Empresas</span>
                        </a>
                    </div>
                </div>

                <a href="{{ route('products.index') }}" wire:navigate.hover @click="menuOpen = false"
                   class="flex items-center gap-4 rounded-lg px-3 py-2.5 text-sm {{ $navLink($productsOpen) }}">
                    <svg class="h-5 w-5 shrink-0 opacity-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7.5 12 3 4 7.5v9L12 21l8-4.5v-9Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 12 4 7.5M12 12l8-4.5M12 12v9"/>
                    </svg>
                    <span>Productos</span>
                </a>

                @if ($showSettings)
                    <div>
                        <button
                            type="button"
                            class="flex w-full items-center gap-4 rounded-lg px-3 py-2.5 text-left text-sm {{ $navLink($settingsOpen) }}"
                            @click="toggleGroup('settings')"
                            :aria-expanded="groups.settings ? 'true' : 'false'"
                        >
                            <svg class="h-5 w-5 shrink-0 opacity-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.3 3.5h3.4l.4 2.1a6.9 6.9 0 0 1 1.7 1l2-.9 1.7 2.9-1.6 1.4c.1.4.2.8.2 1.2s-.1.8-.2 1.2l1.6 1.4-1.7 2.9-2-.9a6.9 6.9 0 0 1-1.7 1l-.4 2.1h-3.4l-.4-2.1a6.9 6.9 0 0 1-1.7-1l-2 .9-1.7-2.9 1.6-1.4A6.5 6.5 0 0 1 5.5 12c0-.4.1-.8.2-1.2L4.1 9.4 5.8 6.5l2 .9a6.9 6.9 0 0 1 1.7-1l.4-2.1ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>
                            </svg>
                            <span class="flex-1">Configuración</span>
                            <svg class="h-4 w-4 shrink-0 opacity-70 transition-transform" :class="groups.settings && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div x-show="groups.settings" x-cloak class="mb-2 mt-1 ml-3 space-y-1 border-l border-white/10 pl-2">
                            <a href="{{ route('settings.notifications') }}" wire:navigate.hover @click="menuOpen = false"
                               class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('settings.notifications')) }}">
                                <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/>
                                </svg>
                                <span>Notificaciones</span>
                            </a>
                            @if (auth()->user()?->isAdmin())
                                <a href="{{ route('settings.users') }}" wire:navigate.hover @click="menuOpen = false"
                                   class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('settings.users')) }}">
                                    <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m14.5-7a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM9.5 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/>
                                    </svg>
                                    <span>Usuarios</span>
                                </a>
                                <a href="{{ route('settings.calendars') }}" wire:navigate.hover @click="menuOpen = false"
                                   class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('settings.calendars')) }}">
                                    <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4.5 9h15M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/>
                                    </svg>
                                    <span>Calendarios</span>
                                </a>
                                <a href="{{ route('settings.integrations') }}" wire:navigate.hover @click="menuOpen = false"
                                   class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('settings.integrations')) }}">
                                    <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 8h3V5a2 2 0 1 1 4 0v3h3a2 2 0 1 1 0 4h-3v3a2 2 0 1 1-4 0v-3H8a2 2 0 1 1 0-4Z"/>
                                    </svg>
                                    <span>Integraciones</span>
                                </a>
                                <a href="{{ route('settings.api-tester') }}" wire:navigate.hover @click="menuOpen = false"
                                   class="flex items-center gap-4 rounded-lg px-3 py-2 text-sm {{ $childLink(request()->routeIs('settings.api-tester')) }}">
                                    <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h10M4 17h7"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 14 5 3-5 3v-6Z"/>
                                    </svg>
                                    <span>Probar APIs</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            </nav>
            <div class="border-t border-white/10 p-4 text-sm">
                <a href="{{ route('profile.edit') }}" wire:navigate.hover @click="menuOpen = false" class="block rounded-lg px-1 py-1 hover:bg-white/5 {{ request()->routeIs('profile.edit') ? 'bg-white/10' : '' }}">
                    <div class="font-medium text-white">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-300">{{ auth()->user()->role?->label() }} · Mi perfil</div>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button class="text-xs text-teal-200 hover:text-white">Cerrar sesión</button>
                </form>
            </div>
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <button
                type="button"
                class="fixed left-3 top-3 z-30 rounded-xl border border-white/70 bg-white p-2 text-navy shadow-glass xl:hidden"
                @click="menuOpen = !menuOpen"
                :aria-expanded="menuOpen ? 'true' : 'false'"
                aria-controls="app-sidebar"
                aria-label="Menú"
            >
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
            <main class="flex-1 px-4 pb-6 pt-16 lg:px-8 xl:pt-6">
                {{ $slot }}
            </main>
        </div>
    </div>
    @include('partials.ajax-ui')
    @livewire('desktop-notifier')
    @livewireScripts
</body>
</html>
