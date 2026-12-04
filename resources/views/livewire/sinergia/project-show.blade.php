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
            @if ($canManage && ! $project->isClosed())
                <button type="button" wire:click="openProjectForm" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">Editar</button>
            @endif
            @if ($canCreateTasks && ! $project->isClosed())
                <button type="button" wire:click="openTaskForm" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">Nueva tarea</button>
            @endif
            @if ($canManage && ! $project->isClosed())
                <button type="button" wire:click="closeProject" wire:confirm="¿Cerrar este proyecto? También se cerrará su Hey!" class="rounded-lg border border-rose-200 px-3 py-2 text-sm text-rose-700">Cerrar proyecto</button>
            @endif
        </div>
    </div>

    @if ($showProjectForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="closeProjectForm">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="closeProjectForm" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="project-edit-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="project-edit-modal-title" class="text-lg font-semibold text-navy">Editar proyecto</h2>
                    <button type="button" wire:click="closeProjectForm" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Cerrar">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <div class="space-y-4 px-6 py-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Nombre</label>
                        <input type="text" wire:model="projectName" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Ej. Banners Web" autofocus>
                        @error('projectName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Descripción</label>
                        <textarea wire:model="projectDescription" rows="3" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Opcional"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="closeProjectForm" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">Cancelar</button>
                    <button type="button" wire:click="saveProject" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Guardar cambios</button>
                </div>
            </div>
        </div>
        @endteleport
    @endif

    @if ($showTaskForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="closeTaskForm">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="closeTaskForm" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="project-task-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="project-task-modal-title" class="text-lg font-semibold text-navy">{{ $editingTaskId ? 'Editar tarea' : 'Nueva tarea' }}</h2>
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
                        <p class="mt-1 text-xs text-slate-400">Opcional. Si lo dejas vacío, la tarea no tiene límite.</p>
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
                    <button type="button" wire:click="saveTask" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">
                        {{ $editingTaskId ? 'Guardar cambios' : 'Crear tarea' }}
                    </button>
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
                @php
                    $task->setRelation('project', $project);
                    $canEditTask = $task->canBeEditedBy(auth()->user());
                @endphp
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div>
                        <a href="{{ route('sinergia.tasks.show', $task) }}" wire:navigate class="font-medium hover:text-teal-700">{{ $task->title }}</a>
                        <div class="text-xs text-slate-500">
                            {{ $task->status->label() }}
                            · {{ $task->due_at ? $task->due_at->format('d/m/Y') : 'Sin límite' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('sinergia.tasks.show', $task) }}" wire:navigate title="Ver tarea" aria-label="Ver tarea"
                           class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:border-teal-300 hover:text-teal-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </a>
                        @if ($canEditTask && ! $project->isClosed())
                            <button type="button" wire:click="editTask({{ $task->id }})" title="Editar tarea" aria-label="Editar tarea"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:border-teal-300 hover:text-teal-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                        @endif
                        @if ($task->canBeDeletedBy(auth()->user()))
                            <button type="button" wire:click="deleteTask({{ $task->id }})" wire:confirm="¿Eliminar esta tarea?" title="Eliminar tarea" aria-label="Eliminar tarea"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-white text-rose-600 hover:border-rose-300 hover:bg-rose-50">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 11v6M14 11v6"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                </svg>
                            </button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Este proyecto aún no tiene tareas.</li>
            @endforelse
        </ul>
    </section>
</div>
