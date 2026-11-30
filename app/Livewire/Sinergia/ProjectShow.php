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
#[Title('Sinergia · Proyecto')]
class ProjectShow extends Component
{
    public Project $project;

    public bool $showTaskForm = false;

    public string $taskTitle = '';

    public string $taskDescription = '';

    public ?string $taskDue = null;

    /** @var array<int> */
    public array $taskAssigneeIds = [];

    public function mount(Project $project): void
    {
        $user = auth()->user();
        $allowed = $project->members()->where('users.id', $user->id)->exists()
            || (int) $project->created_by === (int) $user->id
            || $project->tasks()->whereHas('assignees', fn ($q) => $q->where('users.id', $user->id))->exists();

        abort_unless($allowed, 403);
        $this->project = $project;
        $this->taskAssigneeIds = [$user->id];
    }

    public function openTaskForm(): void
    {
        abort_unless($this->project->userCanCreateTasks(auth()->user()), 403);
        $this->resetValidation();
        $this->taskTitle = '';
        $this->taskDescription = '';
        $this->taskDue = null;
        $this->taskAssigneeIds = [auth()->id()];
        $this->showTaskForm = true;
    }

    public function closeTaskForm(): void
    {
        $this->showTaskForm = false;
        $this->resetValidation();
    }

    public function createTask(): void
    {
        abort_unless($this->project->userCanCreateTasks(auth()->user()), 403);

        $this->validate([
            'taskTitle' => ['required', 'string', 'max:255'],
            'taskDescription' => ['nullable', 'string', 'max:5000'],
            'taskDue' => ['nullable', 'date'],
            'taskAssigneeIds' => ['array'],
            'taskAssigneeIds.*' => ['integer', 'exists:users,id'],
        ]);

        $user = auth()->user();
        $position = (int) $this->project->tasks()->max('position') + 1;

        $task = Task::query()->create([
            'project_id' => $this->project->id,
            'title' => $this->taskTitle,
            'description' => $this->taskDescription ?: null,
            'status' => SinergiaTaskStatus::Pendiente,
            'due_at' => $this->taskDue ? \Carbon\Carbon::parse($this->taskDue)->toDateString() : null,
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
        $this->taskAssigneeIds = [$user->id];
    }

    public function openHey()
    {
        $conversation = $this->project->ensureProjectHey(auth()->user());

        return $this->redirect(route('sinergia.hey.show', $conversation), navigate: true);
    }

    public function closeProject()
    {
        abort_unless($this->canManageProject(), 403);
        $this->project->close();

        return $this->redirect(route('sinergia.tasks'), navigate: true);
    }

    public function deleteProject()
    {
        abort_unless($this->project->canBeDeletedBy(auth()->user()), 403);
        $this->project->deleteWithRelations();

        return $this->redirect(route('sinergia.tasks'), navigate: true);
    }

    public function deleteTask(int $taskId)
    {
        $task = $this->project->tasks()->findOrFail($taskId);
        abort_unless($task->canBeDeletedBy(auth()->user()), 403);
        $task->delete();
    }

    public function render()
    {
        $user = auth()->user();
        $tasks = $this->project->tasks()
            ->with('assignees')
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        $users = User::query()->orderBy('name')->get(['id', 'name']);
        $conversation = $this->project->projectConversation();

        return view('livewire.sinergia.project-show', [
            'tasks' => $tasks,
            'users' => $users,
            'conversation' => $conversation,
            'canManage' => $this->canManageProject(),
            'canCreateTasks' => $this->project->userCanCreateTasks($user),
            'canDeleteProject' => $this->project->canBeDeletedBy($user),
        ]);
    }

    private function canManageProject(): bool
    {
        $user = auth()->user();

        return $user->isAdmin()
            || (int) $this->project->created_by === (int) $user->id
            || $this->project->members()->where('users.id', $user->id)->exists();
    }
}
