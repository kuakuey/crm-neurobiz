@if ($showForm)
    @teleport('body')
    <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="closeForm">
        <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="closeForm" aria-label="Cerrar"></button>
        <div class="relative z-10 my-auto flex w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="hey-modal-title">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <h2 id="hey-modal-title" class="text-lg font-semibold text-navy">Nueva conversación</h2>
                <button type="button" wire:click="closeForm" class="text-sm text-slate-500">Cerrar</button>
            </div>
            <div class="space-y-4 px-6 py-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Título</label>
                    <input type="text" wire:model="title" class="w-full rounded-lg border-slate-300 text-sm" placeholder="¿De qué hablamos?">
                    @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Proyecto (opcional)</label>
                    <select wire:model="projectId" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Sin proyecto</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Tarea (opcional)</label>
                    <select wire:model.live="taskId" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Sin tarea</option>
                        @foreach ($tasks as $task)
                            <option value="{{ $task->id }}">{{ $task->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                <button type="button" wire:click="closeForm" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">Cancelar</button>
                <button type="button" wire:click="createConversation" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Crear</button>
            </div>
        </div>
    </div>
    @endteleport
@endif
