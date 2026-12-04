<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-navy">Productos</h1>
            <p class="text-sm text-slate-500">Catálogo de offerings disponibles para deals y APIs.</p>
        </div>
        <div class="flex w-full max-w-xl flex-wrap items-center justify-end gap-3">
            <input
                type="search"
                wire:model.live.debounce.300ms="q"
                placeholder="Buscar producto"
                class="min-w-[12rem] flex-1 rounded-lg border-slate-300 text-sm"
            >
            @if ($canEdit)
                <button type="button" wire:click="createNew" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Nuevo producto</button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">{{ session('status') }}</div>
    @endif

    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($products as $product)
            <li class="rounded-2xl border border-white/70 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-navy">{{ $product->name }}</div>
                        <div class="mt-1 text-xs uppercase tracking-wide text-slate-400">{{ $product->type }} · {{ $product->slug }}</div>
                    </div>
                    @if ($canEdit)
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" wire:click="edit({{ $product->id }})" title="Editar producto" aria-label="Editar producto"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:border-teal-300 hover:text-teal-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                            <button type="button" wire:click="delete({{ $product->id }})" wire:confirm="¿Eliminar este producto?" title="Eliminar producto" aria-label="Eliminar producto"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-white text-rose-600 hover:border-rose-300 hover:bg-rose-50">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 11v6M14 11v6"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                </svg>
                            </button>
                        </div>
                    @endif
                </div>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                    <span>{{ $product->default_amount !== null ? '$'.number_format((float) $product->default_amount, 2) : 'Sin monto' }}</span>
                    <span>{{ $product->duration_days ? $product->duration_days.' días' : 'Sin duración' }}</span>
                </div>
                @if ($product->pipeline)
                    <p class="mt-2 text-xs text-slate-400">Pipeline: {{ $product->pipeline->name }}</p>
                @endif
                @if (filled($product->short_description))
                    <p class="mt-3 text-sm text-slate-600">{{ $product->short_description }}</p>
                @elseif (filled($product->description))
                    <p class="mt-3 line-clamp-3 text-sm text-slate-600">{{ $product->description }}</p>
                @endif
                @if (filled($product->link) || filled($product->brochure_link))
                    <div class="mt-3 flex flex-wrap gap-3 text-xs">
                        @if (filled($product->link))
                            <a href="{{ $product->link }}" target="_blank" rel="noopener noreferrer" class="text-teal-700 hover:underline">Link</a>
                        @endif
                        @if (filled($product->brochure_link))
                            <a href="{{ $product->brochure_link }}" target="_blank" rel="noopener noreferrer" class="text-teal-700 hover:underline">Brochure</a>
                        @endif
                    </div>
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

    @if ($showForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="cancelEdit">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="cancelEdit" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="product-edit-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="product-edit-modal-title" class="text-lg font-semibold text-navy">{{ $editingId ? 'Editar producto' : 'Nuevo producto' }}</h2>
                    <button type="button" wire:click="cancelEdit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Cerrar">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
                    <div class="space-y-4 overflow-y-auto px-6 py-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Nombre</label>
                            <input type="text" wire:model="name" class="w-full rounded-lg border-slate-300 text-sm" autofocus>
                            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Monto</label>
                                <input type="number" step="0.01" min="0" wire:model="default_amount" class="w-full rounded-lg border-slate-300 text-sm">
                                @error('default_amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Días</label>
                                <input type="number" min="0" wire:model="duration_days" class="w-full rounded-lg border-slate-300 text-sm">
                                @error('duration_days') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Descripción corta</label>
                            <textarea wire:model="short_description" rows="2" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Resumen para n8n y fichas"></textarea>
                            @error('short_description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Descripción larga</label>
                            <textarea wire:model="description" rows="5" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Detalle comercial del producto"></textarea>
                            @error('description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Link</label>
                            <input type="url" wire:model="link" class="w-full rounded-lg border-slate-300 text-sm" placeholder="https://">
                            @error('link') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Link de brochure</label>
                            <input type="url" wire:model="brochure_link" class="w-full rounded-lg border-slate-300 text-sm" placeholder="https://">
                            @error('brochure_link') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                        <button type="button" wire:click="cancelEdit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600">Cancelar</button>
                        <button type="submit" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">{{ $editingId ? 'Guardar' : 'Crear' }}</button>
                    </div>
                </form>
            </div>
        </div>
        @endteleport
    @endif
</div>
