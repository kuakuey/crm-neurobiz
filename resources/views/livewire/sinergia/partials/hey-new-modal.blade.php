@if ($showForm)
    @teleport('body')
        <x-modal title="Nueva conversación" close="closeForm" form="createConversation">
            <div>
                <label class="field-label mb-1">Título</label>
                <input type="text" wire:model="title" class="w-full" placeholder="¿De qué hablamos?">
                @error('title') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="field-label mb-1">Proyecto (opcional)</label>
                <select wire:model="projectId" class="w-full">
                    <option value="">Sin proyecto</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}">{{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label mb-1">Tarea (opcional)</label>
                <select wire:model.live="taskId" class="w-full">
                    <option value="">Sin tarea</option>
                    @foreach ($tasks as $task)
                        <option value="{{ $task->id }}">{{ $task->title }}</option>
                    @endforeach
                </select>
            </div>

            <x-slot:footer>
                <button type="button" wire:click="closeForm" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear</button>
            </x-slot:footer>
        </x-modal>
    @endteleport
@endif
