<div>
    @if ($open)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="cancel">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="cancel" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="person-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <div>
                        <h2 id="person-modal-title" class="text-lg font-semibold text-navy">Nueva persona</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Registra un contacto en el CRM.</p>
                    </div>
                    <button type="button" wire:click="cancel" class="text-sm text-slate-500 hover:text-slate-700">Cerrar</button>
                </div>
                <form wire:submit="save" class="grid gap-3 overflow-y-auto px-6 py-4 md:grid-cols-2">
                    <label class="block text-sm md:col-span-2">
                        <span class="text-slate-600">Nombre</span>
                        <input type="text" wire:model="name" class="mt-1 w-full" autofocus>
                        @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Teléfono</span>
                        <input type="text" wire:model="phone_raw" placeholder="09xxxxxxxx o +593..." class="mt-1 w-full">
                        @error('phone_raw') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Correo</span>
                        <input type="email" wire:model="email" class="mt-1 w-full">
                        @error('email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Origen</span>
                        <select wire:model="source" class="mt-1 w-full">
                            @foreach (['manual' => 'Manual', 'whatsapp' => 'WhatsApp', 'web' => 'Web', 'diagnostico_gratuito' => 'Diagnóstico gratuito', 'chatwoot' => 'Chatwoot', 'referral' => 'Referido'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Gestor</span>
                        <select wire:model="owner_id" class="mt-1 w-full">
                            <option value="">Sin gestor</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Empresa</span>
                        <select wire:model="organization_id" class="mt-1 w-full">
                            <option value="">Sin empresa</option>
                            @foreach ($organizations as $org)
                                <option value="{{ $org->id }}">{{ $org->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Rol en la empresa</span>
                        <select wire:model="org_role" class="mt-1 w-full">
                            <option value="decisor">Decisor</option>
                            <option value="rrhh">RRHH</option>
                            <option value="sponsor">Sponsor</option>
                            <option value="otro">Otro</option>
                        </select>
                    </label>
                    <label class="block text-sm md:col-span-2">
                        <span class="text-slate-600">Notas</span>
                        <textarea wire:model="notes" rows="3" class="mt-1 w-full"></textarea>
                    </label>
                    <div class="flex justify-end gap-2 md:col-span-2">
                        <button type="button" wire:click="cancel" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        <button type="submit" class="rounded-lg bg-navy px-4 py-2 text-sm text-white">Guardar persona</button>
                    </div>
                </form>
            </div>
        </div>
        @endteleport
    @endif
</div>
