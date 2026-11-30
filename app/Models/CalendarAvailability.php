<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarAvailability extends Model
{
    protected $fillable = [
        'calendar_id',
        'weekday',
        'starts_at',
        'ends_at',
    ];

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function startsLabel(): string
    {
        return substr((string) $this->starts_at, 0, 5);
    }

    public function endsLabel(): string
    {
        return substr((string) $this->ends_at, 0, 5);
    }
}
