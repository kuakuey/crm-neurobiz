<?php

namespace App\Models;

use App\Enums\GuestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MeetingGuest extends Model
{
    protected $fillable = [
        'meeting_id',
        'person_id',
        'user_id',
        'name',
        'email',
        'token',
        'status',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GuestStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MeetingGuest $guest) {
            $guest->token ??= Str::random(48);
            $guest->email = strtolower(trim($guest->email));
        });

        static::updating(function (MeetingGuest $guest) {
            if ($guest->isDirty('email')) {
                $guest->email = strtolower(trim($guest->email));
            }
        });
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responseUrl(): string
    {
        return route('agenda.invitation', $this->token);
    }
}
