<?php

namespace App\Livewire\Sinergia;

use App\Livewire\Sinergia\Concerns\LoadsHeyConversations;
use App\Models\Sinergia\Conversation;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sinergia · Hey!')]
class Hey extends Component
{
    use LoadsHeyConversations;

    public string $filter = 'abiertos';

    public bool $showForm = false;

    public string $title = '';

    public ?int $projectId = null;

    public ?int $taskId = null;

    public function mount(): void
    {
        $this->filter = $this->heyFilterFromSession();
    }

    public function setFilter(string $filter): void
    {
        if (! in_array($filter, ['todos', 'abiertos', 'completados'], true)) {
            return;
        }

        $this->filter = $filter;
        $this->rememberHeyFilter($filter);
    }

    public function openForm(?int $projectId = null, ?int $taskId = null): void
    {
        $this->resetValidation();
        $this->title = '';
        $this->projectId = $projectId;
        $this->taskId = $taskId;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function updatedTaskId($value): void
    {
        if (! $value) {
            return;
        }

        $task = Task::query()->with('project')->find($value);
        if ($task) {
            $this->projectId = $task->project_id;
            if ($this->title === '') {
                $this->title = $task->title;
            }
        }
    }

    public function createConversation()
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'projectId' => ['nullable', 'exists:sinergia_projects,id'],
            'taskId' => ['nullable', 'exists:sinergia_tasks,id'],
        ]);

        $user = auth()->user();

        if ($this->projectId) {
            abort_unless(
                Project::query()
                    ->whereKey($this->projectId)
                    ->where(function ($query) use ($user) {
                        $query->ownedBy($user)
                            ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id));
                    })
                    ->exists(),
                403
            );
        }

        if ($this->taskId) {
            $task = Task::query()->findOrFail($this->taskId);
            abort_unless(
                Task::query()->whereKey($task->id)->forUser($user)->exists()
                    || Project::query()
                        ->whereKey($task->project_id)
                        ->where(function ($query) use ($user) {
                            $query->ownedBy($user)
                                ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id));
                        })
                        ->exists(),
                403
            );
            $this->projectId = $task->project_id;
        }

        $conversation = Conversation::query()->create([
            'title' => $this->title,
            'created_by' => $user->id,
            'project_id' => $this->projectId,
            'task_id' => $this->taskId,
        ]);
        $conversation->addParticipant($user);

        if ($this->taskId) {
            $assigneeIds = Task::query()->find($this->taskId)?->assignees()->pluck('users.id')->all() ?? [];
            $conversation->addParticipants($assigneeIds);
            if ($this->projectId) {
                Project::query()->find($this->projectId)?->includeUsersInProjectHey($assigneeIds);
            }
        }

        return $this->redirect(route('sinergia.hey.show', $conversation), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $projects = $this->heyProjectsFor($user);

        return view('livewire.sinergia.hey', [
            'conversations' => $this->heyConversationsFor($user, $this->filter),
            'projects' => $projects,
            'tasks' => $this->heyTasksFor($user, $projects),
            'activeId' => null,
            'currentUserId' => $user->id,
        ]);
    }
}
