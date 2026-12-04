<?php

namespace App\Models\Sinergia;

use App\Enums\SinergiaTaskStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $table = 'sinergia_tasks';

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'status',
        'due_at',
        'created_by',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'status' => SinergiaTaskStatus::class,
            'due_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Task $task) {
            $task->conversations()
                ->get()
                ->each(fn (Conversation $conversation) => $conversation->delete());
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sinergia_task_assignees', 'task_id', 'user_id')
            ->withTimestamps();
    }

    public function updates(): HasMany
    {
        return $this->hasMany(TaskUpdate::class, 'task_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'task_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', '!=', SinergiaTaskStatus::Hecha->value);
    }

    public function scopeDone(Builder $query): Builder
    {
        return $query->where('status', SinergiaTaskStatus::Hecha->value);
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where(function (Builder $q) use ($userId) {
            $q->where('created_by', $userId)
                ->orWhereHas('assignees', fn (Builder $a) => $a->where('users.id', $userId));
        });
    }

    public function scopeDueOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('due_at', $date);
    }

    public function syncAssignees(array $userIds): void
    {
        $ids = collect($userIds)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $this->assignees()->sync($ids);

        if ($ids !== []) {
            $this->project?->includeUsersInProjectHey($ids);
        }
    }

    public function ensureHeyConversation(User|int $actor): Conversation
    {
        $actorId = $actor instanceof User ? $actor->id : $actor;
        $assigneeIds = $this->relationLoaded('assignees')
            ? $this->assignees->pluck('id')->all()
            : $this->assignees()->pluck('users.id')->all();

        $this->project?->includeUsersInProjectHey(array_merge([$actorId], $assigneeIds));

        $conversation = $this->conversations()->latest('id')->first();

        if (! $conversation) {
            $conversation = Conversation::query()->create([
                'title' => $this->title,
                'created_by' => $actorId,
                'project_id' => $this->project_id,
                'task_id' => $this->id,
            ]);
        }

        $conversation->addParticipant($actorId);
        $conversation->addParticipants($assigneeIds);

        return $conversation;
    }

    public function canBeEditedBy(User $user): bool
    {
        if ($user->isAdmin() || (int) $this->created_by === (int) $user->id) {
            return true;
        }

        $project = $this->relationLoaded('project')
            ? $this->project
            : $this->project()->first();

        if ($project && $project->canBeManagedBy($user)) {
            return true;
        }

        return $this->assignees()->where('users.id', $user->id)->exists();
    }

    public function canBeDeletedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $projectOwnerId = $this->relationLoaded('project')
            ? $this->project?->created_by
            : $this->project()->value('created_by');

        if ((int) $projectOwnerId === (int) $user->id) {
            return true;
        }

        return $this->assignees()->where('users.id', $user->id)->exists();
    }
}
