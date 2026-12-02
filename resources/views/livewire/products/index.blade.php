<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-navy">Productos</h1>
            <p class="text-sm text-slate-500">Catálogo de offerings disponibles para deals y APIs.</p>
        </div>
        <input
            type="search"
            wire:model.live.debounce.300ms="q"
            placeholder="Buscar producto"
            class="w-full max-w-md rounded-lg border-slate-300 text-sm"
        >
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</div>
    @endif

    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($products as $product)
            <li class="rounded-2xl border border-white/70 bg-white p-5 shadow-sm">
                @if ($editingId === $product->id)
                    <form wire:submit="save" class="space-y-3">
                        <div>
                            <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Nombre</label>
                            <input type="text" wire:model="name" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Tipo</label>
                            <input type="text" wire:model="type" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            @error('type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Monto</label>
                                <input type="number" step="0.01" min="0" wire:model="default_amount" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            </div>
                            <div>
                                <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Días</label>
                                <input type="number" min="0" wire:model="duration_days" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-medium uppercase tracking-wide text-slate-500">Descripción</label>
                            <textarea wire:model="description" rows="3" class="mt-1 w-full rounded-lg border-slate-300 text-sm"></textarea>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="rounded-lg bg-teal-600 px-3 py-1.5 text-sm font-medium text-white">Guardar</button>
                            <button type="button" wire:click="cancelEdit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-600">Cancelar</button>
                        </div>
                    </form>
                @else
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-navy">{{ $product->name }}</div>
                            <div class="mt-1 text-xs uppercase tracking-wide text-slate-400">{{ $product->type }} · {{ $product->slug }}</div>
                        </div>
                        @if ($canEdit)
                            <button type="button" wire:click="edit({{ $product->id }})" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:border-teal-300 hover:text-teal-700">Editar</button>
                        @endif
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                        <span>{{ $product->default_amount !== null ? '$'.number_format((float) $product->default_amount, 2) : 'Sin monto' }}</span>
                        <span>{{ $product->duration_days ? $product->duration_days.' días' : 'Sin duración' }}</span>
                    </div>
                    @if ($product->pipeline)
                        <p class="mt-2 text-xs text-slate-400">Pipeline: {{ $product->pipeline->name }}</p>
                    @endif
                    @if (filled($product->description))
                        <p class="mt-3 text-sm text-slate-600">{{ $product->description }}</p>
                    @endif
                @endif
            </li>
        @empty
            <li class="col-span-full rounded-2xl border border-dashed border-slate-200 bg-white px-4 py-12 text-center text-sm text-slate-500">
                No hay productos en el catálogo.
            </li>
        @endforelse
    </ul>

    @if ($products->hasPages())
        <div class="rounded-2xl border border-white/70 bg-white px-4 py-3 shadow-sm">{{ $products->links() }}</div>
    @endif
</div>
