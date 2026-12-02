<div class="mx-auto max-w-2xl space-y-6">
    <div>
        <h1 class="text-lg font-semibold text-navy">Mi perfil</h1>
        <p class="mt-1 text-sm text-slate-500">Actualiza tus datos de acceso. El rol solo lo cambia un administrador.</p>
    </div>

    <section class="rounded-2xl border border-white/70 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-navy text-lg font-semibold text-white">
                {{ mb_strtoupper(mb_substr($name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <div class="truncate font-semibold text-navy">{{ $name }}</div>
                <div class="text-sm text-slate-500">{{ $roleLabel }}</div>
            </div>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</div>
        @endif

        <form wire:submit="saveProfile" class="space-y-4">
            <div>
                <label for="profile-name" class="text-xs font-medium uppercase tracking-wide text-slate-500">Nombre</label>
                <input id="profile-name" type="text" wire:model="name" class="mt-1 w-full rounded-lg border-slate-300 text-sm" autocomplete="name">
                @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="profile-email" class="text-xs font-medium uppercase tracking-wide text-slate-500">Correo</label>
                <input id="profile-email" type="email" wire:model="email" class="mt-1 w-full rounded-lg border-slate-300 text-sm" autocomplete="email">
                @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Rol</label>
                <input type="text" value="{{ $roleLabel }}" disabled class="mt-1 w-full rounded-lg border-slate-200 bg-slate-50 text-sm text-slate-500">
            </div>
            <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                Guardar perfil
            </button>
        </form>
    </section>

    <section class="rounded-2xl border border-white/70 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="font-semibold text-navy">Cambiar contraseña</h2>
        <p class="mt-1 text-sm text-slate-500">Usa al menos 8 caracteres.</p>

        @if (session('password_status'))
            <div class="mt-4 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('password_status') }}</div>
        @endif

        <form wire:submit="savePassword" class="mt-4 space-y-4">
            <div>
                <label for="profile-current-password" class="text-xs font-medium uppercase tracking-wide text-slate-500">Contraseña actual</label>
                <input id="profile-current-password" type="password" wire:model="current_password" class="mt-1 w-full rounded-lg border-slate-300 text-sm" autocomplete="current-password">
                @error('current_password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="profile-password" class="text-xs font-medium uppercase tracking-wide text-slate-500">Nueva contraseña</label>
                <input id="profile-password" type="password" wire:model="password" class="mt-1 w-full rounded-lg border-slate-300 text-sm" autocomplete="new-password">
                @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="profile-password-confirmation" class="text-xs font-medium uppercase tracking-wide text-slate-500">Confirmar nueva contraseña</label>
                <input id="profile-password-confirmation" type="password" wire:model="password_confirmation" class="mt-1 w-full rounded-lg border-slate-300 text-sm" autocomplete="new-password">
            </div>
            <button type="submit" class="rounded-lg bg-navy px-4 py-2 text-sm font-medium text-white hover:bg-navy-700">
                Actualizar contraseña
            </button>
        </form>
    </section>
</div>
