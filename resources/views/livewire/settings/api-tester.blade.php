<div class="space-y-6">
    <div>
        <h1 class="text-lg font-semibold text-navy">Probar APIs</h1>
        <p class="mt-1 text-sm text-slate-500">
            Playground admin para verificar eventos, calendarios y productos. Base:
            <code class="rounded bg-slate-100 px-1 text-xs">{{ $apiBase }}</code>
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-white/70 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="generateApiToken" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:border-teal-300 hover:text-teal-700">
                Generar / rotar token
            </button>
            @if ($apiToken)
                <p class="break-all rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">{{ $apiToken }}</p>
            @else
                <p class="text-sm text-slate-500">Genera un token Sanctum para autenticar las llamadas.</p>
            @endif
        </div>
    </div>

    <form wire:submit="run" class="space-y-4 rounded-2xl border border-white/70 bg-white p-5 shadow-sm">
        <div>
            <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Endpoint</label>
            <select wire:model.live="endpoint" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                @foreach ($endpoints as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        @if (in_array($endpoint, ['events.show', 'calendars.show', 'products.show'], true))
            <div>
                <label class="text-xs font-medium uppercase tracking-wide text-slate-500">ID</label>
                <input type="text" wire:model="resourceId" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="ID del recurso">
            </div>
        @endif

        @if ($endpoint === 'events.index')
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="text-xs font-medium uppercase tracking-wide text-slate-500">From</label>
                    <input type="datetime-local" wire:model="from" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-xs font-medium uppercase tracking-wide text-slate-500">To</label>
                    <input type="datetime-local" wire:model="to" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Calendar ID</label>
                    <input type="number" wire:model="calendarId" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</label>
                    <select wire:model="status" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Cualquiera</option>
                        <option value="scheduled">scheduled</option>
                        <option value="completed">completed</option>
                        <option value="cancelled">cancelled</option>
                    </select>
                </div>
            </div>
        @endif

        @if ($endpoint === 'products.index')
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Buscar</label>
                    <input type="text" wire:model="productQuery" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="q">
                </div>
                <div>
                    <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Tipo</label>
                    <input type="text" wire:model="productType" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="b2b, b2c, workshop…">
                </div>
            </div>
        @endif

        <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
            Ejecutar
        </button>
    </form>

    @if ($error)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $error }}</div>
    @endif

    @if ($responseStatus !== null)
        <div class="rounded-2xl border border-white/70 bg-white p-5 shadow-sm">
            <div class="mb-3 flex items-center gap-3">
                <span class="text-sm font-medium text-slate-500">HTTP</span>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $responseStatus >= 200 && $responseStatus < 300 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                    {{ $responseStatus }}
                </span>
            </div>
            <pre class="max-h-[28rem] overflow-auto rounded-xl bg-slate-950 p-4 text-xs leading-relaxed text-slate-100">{{ $responseBody }}</pre>
        </div>
    @endif
</div>
