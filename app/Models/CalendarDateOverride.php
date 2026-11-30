<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarDateOverride extends Model
{
    protected $fillable = [
        'calendar_id',
        'date',
        'is_blocked',
        'starts_at',
        'ends_at',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_blocked' => 'boolean',
        ];
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function startsLabel(): ?string
    {
        return $this->starts_at ? substr((string) $this->starts_at, 0, 5) : null;
    }

    public function endsLabel(): ?string
    {
        return $this->ends_at ? substr((string) $this->ends_at, 0, 5) : null;
    }
}
