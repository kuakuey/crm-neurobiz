<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Calendar extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'color',
        'timezone',
        'is_active',
        'buffer_before_minutes',
        'buffer_after_minutes',
        'min_notice_minutes',
        'slot_interval_minutes',
        'max_meetings_per_day',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'buffer_before_minutes' => 'integer',
            'buffer_after_minutes' => 'integer',
            'min_notice_minutes' => 'integer',
            'slot_interval_minutes' => 'integer',
            'max_meetings_per_day' => 'integer',
        ];
    }

    public function swatch(): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $this->color) ? $this->color : '#7c3aed';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(CalendarAvailability::class);
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(CalendarDateOverride::class);
    }

    public function bookingLinks(): HasMany
    {
        return $this->hasMany(BookingLink::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }
}
