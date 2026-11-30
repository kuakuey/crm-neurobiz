<?php

namespace App\Models\Sinergia;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $table = 'sinergia_conversations';

    protected $fillable = [
        'title',
        'created_by',
        'project_id',
        'task_id',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen($query)
    {
        return $query->whereNull('closed_at');
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function close(): void
    {
        if ($this->closed_at) {
            return;
        }

        $this->forceFill(['closed_at' => now()])->save();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'conversation_id')->latestOfMany();
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'sinergia_conversation_participants', 'conversation_id', 'user_id')
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    public function addParticipant(User|int $user): void
    {
        $userId = $user instanceof User ? $user->id : $user;
        $this->participants()->syncWithoutDetaching([$userId]);
    }

    public function addParticipants(array $userIds): void
    {
        $ids = collect($userIds)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        if ($ids === []) {
            return;
        }

        $this->participants()->syncWithoutDetaching($ids);
    }

    public function markAsReadBy(User|int $user): void
    {
        $userId = $user instanceof User ? $user->id : (int) $user;
        $this->addParticipant($userId);
        $this->participants()->updateExistingPivot($userId, [
            'last_read_at' => now(),
        ]);
    }

    public function scopeWithUnreadCountFor(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : (int) $user;

        return $query->withCount([
            'messages as unread_count' => function (Builder $messages) use ($userId) {
                $messages->where('sinergia_messages.user_id', '!=', $userId)
                    ->where('sinergia_messages.is_system', false)
                    ->whereRaw(
                        'sinergia_messages.created_at > COALESCE(
                            (
                                SELECT last_read_at
                                FROM sinergia_conversation_participants
                                WHERE sinergia_conversation_participants.conversation_id = sinergia_messages.conversation_id
                                  AND sinergia_conversation_participants.user_id = ?
                            ),
                            ?
                        )',
                        [$userId, '1970-01-01 00:00:00']
                    );
            },
        ]);
    }

    public function hasParticipant(User|int $user): bool
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $this->participants()->where('users.id', $userId)->exists();
    }

    public function scopeForParticipant(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->whereHas('participants', fn (Builder $q) => $q->where('users.id', $userId));
    }

    public function canBeDeletedBy(User $user): bool
    {
        if ($user->isAdmin() || (int) $this->created_by === (int) $user->id) {
            return true;
        }

        if ($this->project_id) {
            return Project::query()
                ->whereKey($this->project_id)
                ->ownedBy($user)
                ->exists();
        }

        return false;
    }

    public function canBeAccessedBy(User $user): bool
    {
        if ((int) $this->created_by === (int) $user->id || $user->isAdmin()) {
            return true;
        }

        if ($this->hasParticipant($user)) {
            return true;
        }

        if ($this->project_id === null && $this->task_id === null) {
            return true;
        }

        if ($this->project_id) {
            $inProject = Project::query()
                ->whereKey($this->project_id)
                ->where(function (Builder $query) use ($user) {
                    $query->ownedBy($user)
                        ->orWhereHas('members', fn (Builder $m) => $m->where('users.id', $user->id));
                })
                ->exists();

            if ($inProject) {
                return true;
            }
        }

        if ($this->task_id) {
            return Task::query()->whereKey($this->task_id)->forUser($user)->exists();
        }

        return false;
    }
}
