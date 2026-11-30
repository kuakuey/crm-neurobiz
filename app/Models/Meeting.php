<?php

namespace App\Models;

use App\Enums\MeetingStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    protected $fillable = [
        'user_id',
        'calendar_id',
        'booking_link_id',
        'person_id',
        'activity_id',
        'title',
        'description',
        'guest_note',
        'location',
        'kind',
        'source',
        'status',
        'timezone',
        'starts_at',
        'ends_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => MeetingStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function bookingLink(): BelongsTo
    {
        return $this->belongsTo(BookingLink::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(MeetingGuest::class);
    }

    public function localStart(): CarbonInterface
    {
        return $this->starts_at->copy()->timezone($this->timezone);
    }

    public function localEnd(): CarbonInterface
    {
        return $this->ends_at->copy()->timezone($this->timezone);
    }

    public function whenLabel(): string
    {
        $start = $this->localStart()->locale('es');
        $end = $this->localEnd()->locale('es');

        return $start->isoFormat('dddd D [de] MMMM, HH:mm').' – '.$end->format('H:i');
    }
}
