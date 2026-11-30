<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('sinergia.tasks') }}" wire:navigate class="text-sm text-teal-700 hover:underline">← Tareas</a>
            <h2 class="mt-1 text-xl font-semibold text-navy">{{ $project->name }}</h2>
            @if ($project->description)
                <p class="text-sm text-slate-500">{{ $project->description }}</p>
            @endif
            @if ($project->isClosed())
                <p class="mt-1 text-xs font-medium text-rose-600">Proyecto cerrado</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($conversation && ! $conversation->isClosed())
                <a href="{{ route('sinergia.hey.show', $conversation) }}" wire:navigate class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Abrir Hey!</a>
            @elseif (! $project->isClosed())
                <button type="button" wire:click="openHey" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Abrir Hey!</button>
            @endif
            @if ($canCreateTasks && ! $project->isClosed())
                <button type="button" wire:click="openTaskForm" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">Nueva tarea</button>
            @endif
            @if ($canManage && ! $project->isClosed())
                <button type="button" wire:click="closeProject" wire:confirm="¿Cerrar este proyecto? También se cerrará su Hey!" class="rounded-lg border border-rose-200 px-3 py-2 text-sm text-rose-700">Cerrar proyecto</button>
            @endif
        </div>
    </div>

    @if ($showTaskForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="closeTaskForm">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="closeTaskForm" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="project-task-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="project-task-modal-title" class="text-lg font-semibold text-navy">Nueva tarea</h2>
                    <button type="button" wire:click="closeTaskForm" class="text-sm text-slate-500">Cerrar</button>
                </div>
                <div class="space-y-4 overflow-y-auto px-6 py-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Título</label>
                        <input type="text" wire:model="taskTitle" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Título de la tarea">
                        @error('taskTitle') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Descripción</label>
                        <textarea wire:model="taskDescription" rows="2" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Vencimiento</label>
                        <input type="date" wire:model="taskDue" class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Asignados</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($users as $user)
                                <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2 py-1 text-sm">
                                    <input type="checkbox" wire:model="taskAssigneeIds" value="{{ $user->id }}" class="rounded border-slate-300 text-teal-600">
                                    {{ $user->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="closeTaskForm" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">Cancelar</button>
                    <button type="button" wire:click="createTask" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Crear tarea</button>
                </div>
            </div>
        </div>
        @endteleport
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="font-semibold text-navy">Tareas</h3>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($tasks as $task)
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div>
                        <a href="{{ route('sinergia.tasks.show', $task) }}" wire:navigate class="font-medium hover:text-teal-700">{{ $task->title }}</a>
                        <div class="text-xs text-slate-500">
                            {{ $task->status->label() }}
                            @if ($task->due_at) · {{ $task->due_at->format('d/m/Y') }} @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('sinergia.tasks.show', $task) }}" wire:navigate class="text-sm text-teal-700">Ver</a>
                        @if ($task->canBeDeletedBy(auth()->user()))
                            <button type="button" wire:click="deleteTask({{ $task->id }})" wire:confirm="¿Eliminar esta tarea?" class="text-sm text-rose-600">Eliminar</button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Este proyecto aún no tiene tareas.</li>
            @endforelse
        </ul>
    </section>
</div>
