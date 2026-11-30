<form wire:submit="authenticate" class="space-y-5">
    <div>
        <label for="login-email" class="sr-only">Correo</label>
        <input
            id="login-email"
            type="email"
            wire:model="email"
            autocomplete="username"
            placeholder="Correo"
            class="login-input w-full"
            required
            autofocus
        >
        @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="login-password" class="sr-only">Contraseña</label>
        <input
            id="login-password"
            type="password"
            wire:model="password"
            autocomplete="current-password"
            placeholder="Contraseña"
            class="login-input w-full"
            required
        >
        @error('password') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <label class="flex items-center gap-2 text-sm text-slate-500">
        <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-teal-600">
        Recordarme
    </label>

    <button type="submit" class="login-submit w-full">
        Entrar
    </button>
</form>
