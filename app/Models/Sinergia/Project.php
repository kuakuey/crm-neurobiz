<?php

namespace App\Models\Sinergia;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $table = 'sinergia_projects';

    protected $fillable = [
        'name',
        'description',
        'created_by',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sinergia_project_members', 'project_id', 'user_id')
            ->withTimestamps();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'project_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'project_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeForMember(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->whereHas('members', fn (Builder $q) => $q->where('users.id', $userId));
    }

    public function scopeOwnedBy(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('created_by', $userId);
    }

    public function scopeWhereUserCanCreateTasks(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where(function (Builder $q) use ($userId) {
            $q->where('created_by', $userId)
                ->orWhereHas('members', fn (Builder $m) => $m->where('users.id', $userId))
                ->orWhereHas('tasks.assignees', fn (Builder $a) => $a->where('users.id', $userId));
        });
    }

    public function userCanAccess(User $user): bool
    {
        if ($user->isAdmin() || (int) $this->created_by === (int) $user->id) {
            return true;
        }

        if ($this->members()->where('users.id', $user->id)->exists()) {
            return true;
        }

        return $this->tasks()
            ->whereHas('assignees', fn (Builder $a) => $a->where('users.id', $user->id))
            ->exists();
    }

    public function userCanCreateTasks(User $user): bool
    {
        return $this->userCanAccess($user);
    }

    public function addMember(User|int $user): void
    {
        $userId = $user instanceof User ? $user->id : $user;
        $this->members()->syncWithoutDetaching([$userId]);
    }

    public function projectConversation(): ?Conversation
    {
        return $this->conversations()
            ->whereNull('task_id')
            ->latest('id')
            ->first();
    }

    public function ensureProjectHey(User|int $user): Conversation
    {
        $userId = $user instanceof User ? $user->id : $user;
        $existing = $this->projectConversation();

        if ($existing) {
            $existing->addParticipant($userId);

            return $existing;
        }

        $conversation = Conversation::query()->create([
            'title' => $this->name,
            'created_by' => $userId,
            'project_id' => $this->id,
            'task_id' => null,
        ]);
        $conversation->addParticipant($userId);

        return $conversation;
    }

    public function includeUsersInProjectHey(array $userIds): ?Conversation
    {
        $conversation = $this->projectConversation();
        if (! $conversation) {
            return null;
        }

        $conversation->addParticipants($userIds);

        return $conversation;
    }

    public function close(): void
    {
        if ($this->archived_at) {
            return;
        }

        $this->forceFill(['archived_at' => now()])->save();

        $this->conversations()
            ->whereNull('task_id')
            ->whereNull('closed_at')
            ->get()
            ->each(fn (Conversation $conversation) => $conversation->close());
    }

    public function isClosed(): bool
    {
        return $this->archived_at !== null;
    }

    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin() || (int) $this->created_by === (int) $user->id) {
            return true;
        }

        return $this->members()->where('users.id', $user->id)->exists();
    }

    public function canBeDeletedBy(User $user): bool
    {
        return $user->isAdmin() || (int) $this->created_by === (int) $user->id;
    }

    public function deleteWithRelations(): void
    {
        $this->conversations()
            ->get()
            ->each(fn (Conversation $conversation) => $conversation->close());

        $this->delete();
    }
}
