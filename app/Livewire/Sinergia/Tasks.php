<?php

namespace App\Livewire\Sinergia;

use App\Enums\SinergiaTaskStatus;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sinergia · Tareas')]
class Tasks extends Component
{
    public string $filter = 'proyectos';

    public bool $showProjectForm = false;

    public bool $showTaskForm = false;

    public ?int $editingProjectId = null;

    public string $projectName = '';

    public string $projectDescription = '';

    public ?int $editingTaskId = null;

    public ?int $taskProjectId = null;

    public string $taskTitle = '';

    public string $taskDescription = '';

    public ?string $taskDue = null;

    /** @var array<int> */
    public array $taskAssigneeIds = [];

    public function openProjectForm(): void
    {
        $this->resetValidation();
        $this->showTaskForm = false;
        $this->editingTaskId = null;
        $this->editingProjectId = null;
        $this->projectName = '';
        $this->projectDescription = '';
        $this->showProjectForm = true;
    }

    public function editProject(int $projectId): void
    {
        $project = Project::query()->findOrFail($projectId);
        abort_unless($project->canBeManagedBy(auth()->user()) && ! $project->isClosed(), 403);

        $this->resetValidation();
        $this->showTaskForm = false;
        $this->editingTaskId = null;
        $this->editingProjectId = $project->id;
        $this->projectName = $project->name;
        $this->projectDescription = (string) ($project->description ?? '');
        $this->showProjectForm = true;
    }

    public function closeProjectForm(): void
    {
        $this->showProjectForm = false;
        $this->editingProjectId = null;
        $this->resetValidation();
    }

    public function saveProject(): void
    {
        $this->validate([
            'projectName' => ['required', 'string', 'max:255'],
            'projectDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = auth()->user();

        if ($this->editingProjectId) {
            $project = Project::query()->findOrFail($this->editingProjectId);
            abort_unless($project->canBeManagedBy($user) && ! $project->isClosed(), 403);

            $project->update([
                'name' => $this->projectName,
                'description' => $this->projectDescription ?: null,
            ]);

            $hey = $project->projectConversation();
            if ($hey && ! $hey->isClosed()) {
                $hey->update(['title' => $project->name]);
            }

            $this->closeProjectForm();
            $this->projectName = '';
            $this->projectDescription = '';

            return;
        }

        $project = Project::query()->create([
            'name' => $this->projectName,
            'description' => $this->projectDescription ?: null,
            'created_by' => $user->id,
        ]);
        $project->addMember($user);

        $this->closeProjectForm();
        $this->projectName = '';
        $this->projectDescription = '';
        $this->taskProjectId = $project->id;
    }

    public function openTaskForm(?int $projectId = null): void
    {
        $this->resetValidation();
        $this->showProjectForm = false;
        $this->editingProjectId = null;
        $this->editingTaskId = null;
        $this->taskProjectId = $projectId;
        $this->taskTitle = '';
        $this->taskDescription = '';
        $this->taskDue = null;
        $this->taskAssigneeIds = [auth()->id()];
        $this->showTaskForm = true;
    }

    public function editTask(int $taskId): void
    {
        $task = Task::query()->with(['assignees', 'project'])->findOrFail($taskId);
        abort_unless($task->canBeEditedBy(auth()->user()), 403);
        abort_unless($task->project && ! $task->project->isClosed(), 403);

        $this->resetValidation();
        $this->showProjectForm = false;
        $this->editingProjectId = null;
        $this->editingTaskId = $task->id;
        $this->taskProjectId = $task->project_id;
        $this->taskTitle = $task->title;
        $this->taskDescription = (string) ($task->description ?? '');
        $this->taskDue = $task->due_at?->toDateString();
        $this->taskAssigneeIds = $task->assignees->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->showTaskForm = true;
    }

    public function closeTaskForm(): void
    {
        $this->showTaskForm = false;
        $this->editingTaskId = null;
        $this->resetValidation();
    }

    public function saveTask(): void
    {
        $this->validate([
            'taskProjectId' => ['required', 'exists:sinergia_projects,id'],
            'taskTitle' => ['required', 'string', 'max:255'],
            'taskDescription' => ['nullable', 'string', 'max:5000'],
            'taskDue' => ['nullable', 'date'],
            'taskAssigneeIds' => ['array'],
            'taskAssigneeIds.*' => ['integer', 'exists:users,id'],
        ]);

        $user = auth()->user();
        $dueAt = filled($this->taskDue)
            ? \Carbon\Carbon::parse($this->taskDue)->toDateString()
            : null;

        if ($this->editingTaskId) {
            $task = Task::query()->with(['assignees', 'project'])->findOrFail($this->editingTaskId);
            abort_unless($task->canBeEditedBy($user), 403);
            abort_unless($task->project && ! $task->project->isClosed(), 403);

            $task->update([
                'title' => $this->taskTitle,
                'description' => $this->taskDescription ?: null,
                'due_at' => $dueAt,
            ]);

            $assignees = collect($this->taskAssigneeIds)->filter()->unique()->values()->all();
            if ($assignees === []) {
                $assignees = [$user->id];
            }
            $task->syncAssignees($assignees);
            $task->load('assignees');

            $hey = $task->conversations()->latest('id')->first();
            if ($hey && ! $hey->isClosed()) {
                $hey->update(['title' => $task->title]);
                $hey->addParticipants($assignees);
            }

            $this->closeTaskForm();
            $this->taskTitle = '';
            $this->taskDescription = '';
            $this->taskDue = null;

            return;
        }

        $project = Project::query()
            ->whereUserCanCreateTasks($user)
            ->findOrFail($this->taskProjectId);

        $position = (int) $project->tasks()->max('position') + 1;

        $task = Task::query()->create([
            'project_id' => $project->id,
            'title' => $this->taskTitle,
            'description' => $this->taskDescription ?: null,
            'status' => SinergiaTaskStatus::Pendiente,
            'due_at' => $dueAt,
            'created_by' => $user->id,
            'position' => $position,
        ]);

        $assignees = collect($this->taskAssigneeIds)->filter()->unique()->values()->all();
        if ($assignees === []) {
            $assignees = [$user->id];
        }
        $task->syncAssignees($assignees);
        $task->load('assignees');
        $task->ensureHeyConversation($user);

        $this->closeTaskForm();
        $this->taskTitle = '';
        $this->taskDescription = '';
        $this->taskDue = null;
    }

    public function setStatus(int $taskId, string $status): void
    {
        $user = auth()->user();
        $task = Task::query()
            ->where(function ($query) use ($user) {
                $query->forUser($user)
                    ->orWhereHas('project', fn ($p) => $p->forMember($user)->orWhere(fn ($q) => $q->ownedBy($user)));
            })
            ->findOrFail($taskId);

        $task->update(['status' => SinergiaTaskStatus::from($status)]);
    }

    public function deleteProject(int $projectId)
    {
        $project = Project::query()->findOrFail($projectId);
        abort_unless($project->canBeDeletedBy(auth()->user()), 403);
        $project->deleteWithRelations();
    }

    public function deleteTask(int $taskId)
    {
        $task = Task::query()->with('project')->findOrFail($taskId);
        abort_unless($task->canBeDeletedBy(auth()->user()), 403);
        $task->delete();
    }

    public function render()
    {
        $user = auth()->user();

        if ($this->filter === 'hechas') {
            $projects = Project::query()
                ->where(function ($query) use ($user) {
                    $query->ownedBy($user)
                        ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id))
                        ->orWhereHas('tasks.assignees', fn ($a) => $a->where('users.id', $user->id));
                })
                ->whereHas('tasks')
                ->withCount([
                    'tasks as tasks_total_count',
                    'tasks as tasks_done_count' => fn ($q) => $q->done(),
                ])
                ->with([
                    'members:users.id',
                    'tasks' => function ($query) {
                        $query->with('assignees')->done()->orderByDesc('updated_at');
                    },
                ])
                ->orderBy('name')
                ->get()
                ->filter(function (Project $project) {
                    $total = (int) $project->tasks_total_count;
                    $done = (int) $project->tasks_done_count;

                    return $total > 0 && $done === $total;
                })
                ->values();
        } else {
            // Mis proyectos + proyectos donde estoy asignado a alguna tarea:
            // si entro por una asignación, veo todas las tareas del proyecto.
            $taskOrder = function ($query) {
                $query->with('assignees')
                    ->orderByRaw("CASE WHEN status = 'hecha' THEN 1 ELSE 0 END")
                    ->orderBy('position')
                    ->orderBy('id');
            };

            $owned = Project::query()
                ->active()
                ->ownedBy($user)
                ->withCount([
                    'tasks as tasks_total_count',
                    'tasks as tasks_done_count' => fn ($q) => $q->done(),
                ])
                ->with(['members:users.id', 'tasks' => $taskOrder])
                ->orderBy('name')
                ->get();

            $assignedOnly = Project::query()
                ->active()
                ->where('created_by', '!=', $user->id)
                ->where(function ($query) use ($user) {
                    $query->whereHas('members', fn ($m) => $m->where('users.id', $user->id))
                        ->orWhereHas('tasks.assignees', fn ($a) => $a->where('users.id', $user->id));
                })
                ->withCount([
                    'tasks as tasks_total_count',
                    'tasks as tasks_done_count' => fn ($q) => $q->done(),
                ])
                ->with(['members:users.id', 'tasks' => $taskOrder])
                ->orderBy('name')
                ->get();

            $projects = $owned->concat($assignedOnly)->unique('id')->values();
        }

        $memberProjects = Project::query()
            ->active()
            ->whereUserCanCreateTasks($user)
            ->orderBy('name')
            ->get();

        $users = User::query()->orderBy('name')->get(['id', 'name']);

        return view('livewire.sinergia.tasks', [
            'projects' => $projects,
            'memberProjects' => $memberProjects,
            'users' => $users,
            'statuses' => SinergiaTaskStatus::cases(),
            'currentUserId' => $user->id,
            'isAdmin' => $user->isAdmin(),
        ]);
    }
}
