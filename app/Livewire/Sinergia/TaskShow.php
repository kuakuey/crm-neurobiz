<?php

namespace App\Livewire\Sinergia;

use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sinergia · Tarea')]
class TaskShow extends Component
{
    public function mount(Task $task)
    {
        $project = $task->project ?? Project::query()->findOrFail($task->project_id);
        abort_unless($project->userCanAccess(auth()->user()), 403);

        $task->loadMissing(['assignees', 'project']);
        $conversation = $task->ensureHeyConversation(auth()->user());

        return $this->redirect(route('sinergia.hey.show', $conversation), navigate: true);
    }

    public function render()
    {
        return view('livewire.sinergia.task-show');
    }
}
