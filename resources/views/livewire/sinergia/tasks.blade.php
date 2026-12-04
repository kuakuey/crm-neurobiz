<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-navy">Tareas</h2>
            <p class="text-sm text-slate-500">Tus proyectos y las tareas que te asignaron.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" wire:click="openProjectForm" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">
                Nuevo proyecto
            </button>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach (['proyectos' => 'Mis proyectos', 'hechas' => 'Hechas'] as $key => $label)
            <button type="button" wire:click="$set('filter', '{{ $key }}')"
                    class="rounded-full px-3 py-1 text-sm {{ $filter === $key ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-600' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($showProjectForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="closeProjectForm">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="closeProjectForm" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="sinergia-project-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="sinergia-project-modal-title" class="text-lg font-semibold text-navy">{{ $editingProjectId ? 'Editar proyecto' : 'Nuevo proyecto' }}</h2>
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
                    <button type="button" wire:click="saveProject" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">
                        {{ $editingProjectId ? 'Guardar cambios' : 'Crear proyecto' }}
                    </button>
                </div>
            </div>
        </div>
        @endteleport
    @endif

    @if ($showTaskForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="closeTaskForm">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="closeTaskForm" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="sinergia-task-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="sinergia-task-modal-title" class="text-lg font-semibold text-navy">{{ $editingTaskId ? 'Editar tarea' : 'Nueva tarea' }}</h2>
                    <button type="button" wire:click="closeTaskForm" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Cerrar">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <div class="space-y-4 overflow-y-auto px-6 py-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Proyecto</label>
                        <select wire:model="taskProjectId" class="w-full rounded-lg border-slate-300 text-sm" @disabled($editingTaskId)>
                            <option value="">Selecciona…</option>
                            @foreach ($memberProjects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                            @if ($editingTaskId && $taskProjectId && ! $memberProjects->contains('id', $taskProjectId))
                                @php $lockedProject = $projects->firstWhere('id', $taskProjectId); @endphp
                                @if ($lockedProject)
                                    <option value="{{ $lockedProject->id }}">{{ $lockedProject->name }}</option>
                                @endif
                            @endif
                        </select>
                        @error('taskProjectId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Título</label>
                        <input type="text" wire:model="taskTitle" class="w-full rounded-lg border-slate-300 text-sm" placeholder="Ej. Banner para el inicio">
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

    @php
        $projectCards = $projects->values();
        $placeholderCount = 1;
    @endphp

    <div class="grid grid-cols-1 gap-5 md:grid-cols-3 md:items-stretch">
        @foreach ($projectCards as $project)
            @php
                $taskCount = (int) ($project->tasks_total_count ?? $project->tasks->count());
                $doneCount = (int) ($project->tasks_done_count ?? 0);
                $progress = $taskCount > 0 ? (int) round(($doneCount / $taskCount) * 100) : 0;
            @endphp
            <section class="sinergia-project-card flex w-full min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex shrink-0 items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3">
                    <div class="min-w-0">
                        <a href="{{ route('sinergia.projects.show', $project) }}" wire:navigate class="block truncate text-base font-semibold text-navy hover:text-teal-700">
                            {{ $project->name }}
                        </a>
                        <p class="mt-0.5 text-xs text-slate-500">Tareas: {{ $taskCount }}</p>
                        @if ($project->description)
                            <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ $project->description }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 text-sm font-semibold text-teal-700">{{ $progress }}%</span>
                </div>

                <ul class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto overscroll-contain">
                    @forelse ($project->tasks as $task)
                        @php
                            $isDone = $task->status->value === 'hecha';
                            $statusTone = match ($task->status->value) {
                                'en_progreso' => 'bg-sky-50 text-sky-700',
                                'hecha' => 'bg-emerald-50 text-emerald-700',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <li class="px-4 py-3 {{ $isDone ? 'opacity-50' : '' }}">
                            <a href="{{ route('sinergia.tasks.show', $task) }}" wire:navigate class="block space-y-1.5 rounded-lg hover:bg-slate-50">
                                <div class="grid grid-cols-2 gap-x-3 gap-y-1">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-800 {{ $isDone ? 'line-through' : '' }}">{{ $task->title }}</p>
                                    </div>
                                    <div class="min-w-0 text-right">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $statusTone }}">{{ $task->status->label() }}</span>
                                    </div>
                                    <div class="min-w-0 text-xs text-slate-500 {{ $isDone ? 'line-through' : '' }}">
                                        {{ $task->due_at ? $task->due_at->format('d/m/Y') : 'Sin límite' }}
                                    </div>
                                    <div class="min-w-0 truncate text-right text-xs text-slate-500 {{ $isDone ? 'line-through' : '' }}">
                                        {{ $task->assignees->isNotEmpty() ? $task->assignees->pluck('name')->join(', ') : 'Sin encargado' }}
                                    </div>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-slate-500">Sin tareas en este filtro.</li>
                    @endforelse
                </ul>

                @if ($filter !== 'hechas')
                    <div class="flex shrink-0 justify-center border-t border-slate-100 px-4 py-3">
                        <button type="button" wire:click="openTaskForm({{ $project->id }})" title="Nueva tarea" aria-label="Nueva tarea"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-dashed border-slate-300 text-slate-500 hover:border-teal-400 hover:text-teal-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        </button>
                    </div>
                @endif
            </section>
        @endforeach

        @for ($i = 0; $i < $placeholderCount; $i++)
            <section class="sinergia-project-card flex w-full min-w-0 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center">
                <p class="text-sm text-slate-500">Espacio para un proyecto</p>
                <button type="button" wire:click="openProjectForm" title="Nuevo proyecto" aria-label="Nuevo proyecto"
                        class="mt-3 inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:border-teal-300 hover:text-teal-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                </button>
            </section>
        @endfor
    </div>
</div>
