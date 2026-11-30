<?php

namespace App\Livewire\Sinergia\Concerns;

use App\Enums\SinergiaTaskStatus;
use App\Models\Sinergia\Conversation;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use Illuminate\Support\Collection;

trait LoadsHeyConversations
{
    protected function heyFilterFromSession(): string
    {
        $filter = session('sinergia.hey_filter', 'abiertos');

        return in_array($filter, ['todos', 'abiertos', 'completados'], true)
            ? $filter
            : 'abiertos';
    }

    protected function rememberHeyFilter(string $filter): void
    {
        if (! in_array($filter, ['todos', 'abiertos', 'completados'], true)) {
            return;
        }

        session(['sinergia.hey_filter' => $filter]);
    }

    protected function heyConversationsFor($user, string $filter = 'abiertos'): Collection
    {
        $accessibleProjectIds = Project::query()
            ->where(function ($query) use ($user) {
                $query->ownedBy($user)
                    ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id));
            })
            ->pluck('id');

        $query = Conversation::query()
            ->open()
            ->withUnreadCountFor($user)
            ->with(['creator', 'project', 'task', 'latestMessage.user'])
            ->where(function ($query) use ($user, $accessibleProjectIds) {
                $query->where(function ($free) {
                    $free->whereNull('project_id')->whereNull('task_id');
                })
                    ->orWhere('created_by', $user->id)
                    ->orWhereIn('project_id', $accessibleProjectIds)
                    ->orWhereHas('participants', fn ($p) => $p->where('users.id', $user->id))
                    ->orWhereHas('task', fn ($q) => $q->forUser($user));
            });

        if ($filter === 'abiertos') {
            $query->where(function ($q) {
                $q->whereNull('task_id')
                    ->orWhereHas('task', fn ($task) => $task->where('status', '!=', SinergiaTaskStatus::Hecha->value));
            });
        } elseif ($filter === 'completados') {
            $query->whereHas('task', fn ($task) => $task->where('status', SinergiaTaskStatus::Hecha->value));
        }

        return $query->latest('updated_at')->get();
    }

    protected function heyProjectsFor($user): Collection
    {
        return Project::query()
            ->active()
            ->where(function ($query) use ($user) {
                $query->ownedBy($user)
                    ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id));
            })
            ->orderBy('name')
            ->get();
    }

    protected function heyTasksFor($user, Collection $projects): Collection
    {
        $projectIds = $projects->pluck('id');

        return Task::query()
            ->where(function ($query) use ($user, $projectIds) {
                $query->whereIn('project_id', $projectIds)
                    ->orWhere(fn ($q) => $q->forUser($user));
            })
            ->pending()
            ->orderBy('title')
            ->get(['id', 'title', 'project_id']);
    }
}
