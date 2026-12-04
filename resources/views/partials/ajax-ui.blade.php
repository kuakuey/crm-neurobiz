{{-- Barra de actividad AJAX (se activa con la clase `is-busy` del <html>). --}}
<div class="ajax-bar" aria-hidden="true"></div>

{{-- Avisos: persisten entre navegaciones (`wire:navigate`) y escuchan el evento `toast`. --}}
@persist('toasts')
    <div
        x-data="{
            items: [],
            seq: 0,
            push(detail) {
                const data = Array.isArray(detail) ? { message: detail[0], type: detail[1] } : (detail || {});
                if (! data.message) return;
                const id = ++this.seq;
                this.items.push({ id, message: data.message, type: data.type || 'success' });
                setTimeout(() => this.drop(id), 4500);
            },
            drop(id) {
                this.items = this.items.filter((item) => item.id !== id);
            },
        }"
        @toast.window="push($event.detail)"
        class="pointer-events-none fixed inset-x-0 top-4 z-[120] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6"
        role="status"
        aria-live="polite"
    >
        <template x-for="item in items" :key="item.id">
            <div
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="glass-strong pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl px-4 py-3 text-sm text-slate-800"
            >
                <span
                    class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full"
                    :class="item.type === 'error' ? 'bg-rose-500' : 'bg-teal-500'"
                    aria-hidden="true"
                ></span>
                <span class="min-w-0 flex-1" x-text="item.message"></span>
                <button type="button" class="-mr-1 rounded p-0.5 text-slate-400 hover:text-slate-700" @click="drop(item.id)" aria-label="Cerrar aviso">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
        </template>
    </div>
@endpersist

{{-- Mensaje flash que llegó tras una redirección: se muestra como toast. --}}
@if (session('status'))
    <div
        class="hidden"
        data-flash="{{ session('status') }}"
        x-data
        x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('toast', { detail: { message: $el.dataset.flash } })))"
    >{{ session('status') }}</div>
@endif
