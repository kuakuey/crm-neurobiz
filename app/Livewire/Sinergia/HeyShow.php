<?php

namespace App\Livewire\Sinergia;

use App\Enums\SinergiaTaskStatus;
use App\Livewire\Sinergia\Concerns\LoadsHeyConversations;
use App\Models\Sinergia\Conversation;
use App\Models\Sinergia\Message;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Sinergia · Hey!')]
class HeyShow extends Component
{
    use LoadsHeyConversations;
    use WithFileUploads;

    public Conversation $conversation;

    public string $filter = 'abiertos';

    public string $body = '';

    /** @var mixed */
    public $attachment = null;

    public bool $showForm = false;

    public string $title = '';

    public ?int $projectId = null;

    public ?int $taskId = null;

    public bool $showTaskSettings = false;

    public ?string $dueAt = null;

    /** @var array<int> */
    public array $assigneeIds = [];

    public ?string $viewingImage = null;

    public int $lastMessageId = 0;

    public function mount(Conversation $conversation): void
    {
        $this->authorizeConversation($conversation);
        $this->conversation = $conversation->load(['creator', 'project', 'task.assignees']);
        $this->conversation->markAsReadBy(auth()->user());
        $this->syncTaskFormFromConversation();
        $this->filter = $this->heyFilterFromSession();
        $this->lastMessageId = $this->latestMessageId();
    }

    public function refreshChat(): void
    {
        $this->authorizeConversation($this->conversation);

        $latestId = $this->latestMessageId();
        $hasNew = $latestId !== $this->lastMessageId;
        $this->lastMessageId = $latestId;
        $this->conversation->unsetRelation('messages');

        if ($hasNew) {
            $this->conversation->markAsReadBy(auth()->user());
        }

        $this->js('
            requestAnimationFrame(() => {
                const el = document.getElementById("hey-chat-scroll");
                if (el) el.scrollTop = el.scrollHeight;
            });
        ');
    }

    public function setFilter(string $filter): void
    {
        if (! in_array($filter, ['todos', 'abiertos', 'completados'], true)) {
            return;
        }

        $this->filter = $filter;
        $this->rememberHeyFilter($filter);
    }

    public function deleteConversation()
    {
        $this->authorizeConversation($this->conversation);
        abort_unless($this->conversation->canBeDeletedBy(auth()->user()), 403);

        $this->conversation->delete();

        return $this->redirect(route('sinergia.hey'), navigate: true);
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

    public function openTaskSettings(): void
    {
        $this->authorizeConversation($this->conversation);
        abort_unless($this->conversation->task_id, 403);
        $this->resetValidation();
        $this->syncTaskFormFromConversation();
        $this->showTaskSettings = true;
    }

    public function closeTaskSettings(): void
    {
        $this->showTaskSettings = false;
        $this->resetValidation();
        $this->syncTaskFormFromConversation();
    }

    public function saveTaskSettings(): void
    {
        $this->authorizeConversation($this->conversation);
        $task = $this->taskFromConversation();
        abort_unless($task, 403);

        $this->validate([
            'dueAt' => ['nullable', 'date'],
            'assigneeIds' => ['array'],
            'assigneeIds.*' => ['integer', 'exists:users,id'],
        ]);

        $actor = auth()->user();
        $previousDue = $task->due_at?->toDateString();
        $newDue = $this->dueAt
            ? Carbon::parse($this->dueAt)->toDateString()
            : null;
        $previousAssigneeIds = $task->assignees->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $nextAssigneeIds = collect($this->assigneeIds)->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

        $task->update(['due_at' => $newDue]);
        $task->syncAssignees($nextAssigneeIds);
        $task->load('assignees');
        $this->conversation->addParticipants($nextAssigneeIds);

        if ($previousDue !== $newDue) {
            if ($newDue) {
                $label = Carbon::parse($newDue)->format('d/m/Y');
                $this->postSystemMessage("{$actor->name} cambió el vencimiento a {$label}");
            } else {
                $this->postSystemMessage("{$actor->name} quitó el vencimiento");
            }
        }

        $addedIds = array_values(array_diff($nextAssigneeIds, $previousAssigneeIds));
        if ($addedIds !== []) {
            $names = User::query()
                ->whereIn('id', $addedIds)
                ->orderBy('name')
                ->pluck('name')
                ->all();
            $list = $this->joinNames($names);
            $this->postSystemMessage("{$actor->name} asignó a {$list}");
        }

        $this->conversation->setRelation('task', $task);
        $this->syncTaskFormFromConversation();
        $this->showTaskSettings = false;
    }

    public function toggleTaskComplete(): void
    {
        $this->authorizeConversation($this->conversation);
        $task = $this->taskFromConversation();
        abort_unless($task, 403);

        $actor = auth()->user();

        if ($task->status === SinergiaTaskStatus::Hecha) {
            $task->update(['status' => SinergiaTaskStatus::Pendiente]);
            $this->postSystemMessage("{$actor->name} reabrió la tarea");
        } else {
            $task->update(['status' => SinergiaTaskStatus::Hecha]);
            $this->postSystemMessage("{$actor->name} marcó como completada la tarea");
            $this->body = '';
            $this->attachment = null;
            $this->resetValidation(['body', 'attachment']);
        }

        $this->conversation->setRelation('task', $task->fresh(['assignees']));
        $this->syncTaskFormFromConversation();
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

    public function clearAttachment(): void
    {
        $this->attachment = null;
        $this->resetValidation('attachment');
    }

    public function updatedAttachment(): void
    {
        if ($this->taskIsCompleted()) {
            $this->attachment = null;
            $this->addError('attachment', 'La tarea está completada. Reábrela para escribir o adjuntar.');
        }
    }

    public function openImage(string $url): void
    {
        $this->viewingImage = $url;
    }

    public function closeImage(): void
    {
        $this->viewingImage = null;
    }

    public function sendMessage(): void
    {
        $this->authorizeConversation($this->conversation);
        abort_if($this->conversation->isClosed(), 403);
        abort_if($this->taskIsCompleted(), 403);

        $this->body = trim($this->body);

        $this->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,bmp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv',
                'required_without:body',
            ],
        ], [
            'body.required_without' => 'Escribe un mensaje o adjunta un archivo.',
            'attachment.required_without' => 'Escribe un mensaje o adjunta un archivo.',
            'attachment.mimes' => 'El archivo debe ser imagen, PDF o documento.',
            'attachment.max' => 'El archivo no puede superar 10 MB.',
        ]);

        $attachmentPath = null;
        if ($this->attachment) {
            $attachmentPath = $this->attachment->store(
                'sinergia/hey/'.$this->conversation->id,
                'public'
            );
        }

        Message::query()->create([
            'conversation_id' => $this->conversation->id,
            'user_id' => auth()->id(),
            'body' => $this->body !== '' ? $this->body : null,
            'attachment_path' => $attachmentPath,
            'is_system' => false,
        ]);

        $this->conversation->touch();
        $this->conversation->unsetRelation('messages');
        $this->conversation->markAsReadBy(auth()->user());
        $this->body = '';
        $this->attachment = null;
        $this->lastMessageId = $this->latestMessageId();

        if ($this->conversation->task_id) {
            $task = $this->conversation->task ?? Task::query()->find($this->conversation->task_id);
            if ($task && $task->status === SinergiaTaskStatus::Pendiente) {
                $task->update(['status' => SinergiaTaskStatus::EnProgreso]);
                $this->conversation->setRelation('task', $task->fresh(['assignees']));
            }
        }
    }

    public function render()
    {
        $user = auth()->user();
        $projects = $this->heyProjectsFor($user);
        $this->conversation->unsetRelation('messages');
        $messages = Message::query()
            ->where('conversation_id', $this->conversation->id)
            ->with('user')
            ->orderBy('id')
            ->get();
        $this->lastMessageId = (int) ($messages->last()->id ?? 0);

        $task = $this->conversation->task_id
            ? Task::query()->with('assignees')->find($this->conversation->task_id)
            : null;
        if ($task) {
            $this->conversation->setRelation('task', $task);
        }

        return view('livewire.sinergia.hey-show', [
            'conversations' => $this->heyConversationsFor($user, $this->filter),
            'projects' => $projects,
            'tasks' => $this->heyTasksFor($user, $projects),
            'messages' => $messages,
            'activeId' => $this->conversation->id,
            'currentUserId' => $user->id,
            'task' => $task,
            'taskCompleted' => $this->taskIsCompleted($task),
            'canDeleteConversation' => $this->conversation->canBeDeletedBy($user),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function authorizeConversation(Conversation $conversation): void
    {
        abort_unless($conversation->canBeAccessedBy(auth()->user()), 403);
    }

    private function taskIsCompleted(?Task $task = null): bool
    {
        $task ??= $this->taskFromConversation();

        return $task !== null && $task->status === SinergiaTaskStatus::Hecha;
    }

    private function taskFromConversation(): ?Task
    {
        if (! $this->conversation->task_id) {
            return null;
        }

        $task = $this->conversation->task ?? Task::query()->with('assignees')->find($this->conversation->task_id);
        if ($task && ! $task->relationLoaded('assignees')) {
            $task->load('assignees');
        }

        return $task;
    }

    private function syncTaskFormFromConversation(): void
    {
        $task = $this->taskFromConversation();
        if (! $task) {
            $this->dueAt = null;
            $this->assigneeIds = [];

            return;
        }

        $this->dueAt = $task->due_at?->toDateString();
        $this->assigneeIds = $task->assignees->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function postSystemMessage(string $body): void
    {
        Message::query()->create([
            'conversation_id' => $this->conversation->id,
            'user_id' => auth()->id(),
            'body' => $body,
            'is_system' => true,
        ]);
        $this->conversation->unsetRelation('messages');
        $this->conversation->touch();
        $this->lastMessageId = $this->latestMessageId();
    }

    private function latestMessageId(): int
    {
        return (int) Message::query()
            ->where('conversation_id', $this->conversation->id)
            ->max('id');
    }

    /** @param  array<int, string>  $names */
    private function joinNames(array $names): string
    {
        $names = array_values($names);
        if ($names === []) {
            return '';
        }
        if (count($names) === 1) {
            return $names[0];
        }
        if (count($names) === 2) {
            return $names[0].' y '.$names[1];
        }

        $last = array_pop($names);

        return implode(', ', $names).' y '.$last;
    }
}
