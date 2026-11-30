<?php

namespace App\Livewire\Agenda;

use App\Exceptions\SlotUnavailableException;
use App\Models\BookingLink;
use App\Services\Agenda\AvailabilityService;
use App\Services\Agenda\BookingService;
use App\Support\AgendaLabels;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Reservar')]
class Book extends Component
{
    public BookingLink $link;

    public string $month = '';

    public ?string $selectedDate = null;

    public ?string $selectedSlot = null;

    public string $guestName = '';

    public string $guestEmail = '';

    public string $guestPhone = '';

    public string $guestNote = '';

    public bool $booked = false;

    public ?string $whenLabel = null;

    public function mount(string $slug, AvailabilityService $availability): void
    {
        $link = BookingLink::query()
            ->with(['calendar.availabilities', 'calendar.overrides', 'user'])
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($link->is_active && $link->calendar->is_active, 404);

        $this->link = $link;
        $timezone = $link->calendar->timezone;
        $today = now($timezone);
        $this->month = $today->format('Y-m');

        $firstOpen = $this->firstOpenDate($availability, $today->copy()->startOfDay(), $today->copy()->addWeeks(8)->endOfDay());
        $this->selectedDate = $firstOpen ?? $today->toDateString();
        $this->month = Carbon::parse($this->selectedDate, $timezone)->format('Y-m');
    }

    public function previousMonth(): void
    {
        $this->month = Carbon::parse($this->month.'-01')->subMonth()->format('Y-m');
        $this->selectedSlot = null;
    }

    public function nextMonth(): void
    {
        $this->month = Carbon::parse($this->month.'-01')->addMonth()->format('Y-m');
        $this->selectedSlot = null;
    }

    public function selectDay(string $date): void
    {
        $this->selectedDate = Carbon::parse($date)->toDateString();
        $this->selectedSlot = null;
        $this->resetErrorBag('selectedSlot');
    }

    public function clearSlot(): void
    {
        $this->selectedSlot = null;
        $this->resetErrorBag('selectedSlot');
    }

    public function confirm(BookingService $bookings): void
    {
        $this->validate([
            'guestName' => ['required', 'string', 'max:120'],
            'guestEmail' => ['required', 'email', 'max:255'],
            'guestPhone' => ['nullable', 'string', 'max:40'],
            'guestNote' => ['nullable', 'string', 'max:1000'],
            'selectedSlot' => ['required', 'string'],
        ]);

        try {
            $meeting = $bookings->book($this->link, (string) $this->selectedSlot, [
                'name' => $this->guestName,
                'email' => $this->guestEmail,
                'phone' => $this->guestPhone ?: null,
                'note' => $this->guestNote ?: null,
            ]);
        } catch (SlotUnavailableException $exception) {
            $this->selectedSlot = null;
            $this->addError('selectedSlot', $exception->getMessage());

            return;
        }

        $this->booked = true;
        $this->whenLabel = $meeting->whenLabel();
    }

    public function render(AvailabilityService $availability)
    {
        $this->link->loadMissing(['calendar.availabilities', 'calendar.overrides', 'user']);
        $calendar = $this->link->calendar;
        $timezone = $calendar->timezone;
        $cursor = Carbon::parse($this->month.'-01', $timezone);
        $gridStart = $cursor->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $gridStart->copy()->addDays(42);
        $busy = $availability->busyBetween(
            $this->link->user_id,
            $gridStart->copy()->utc(),
            $gridEnd->copy()->utc(),
            null,
            $calendar->id,
        );

        $days = [];
        for ($i = 0; $i < 42; $i++) {
            $day = $gridStart->copy()->addDays($i);
            $key = $day->toDateString();
            $hasSlots = $day->gte(now($timezone)->startOfDay()) && $availability->slotsFor($this->link, $day, $busy) !== [];
            $days[] = [
                'date' => $key,
                'label' => $day->day,
                'inMonth' => $day->month === $cursor->month,
                'open' => $hasSlots,
            ];
        }

        $slots = [];
        if ($this->selectedDate) {
            $slots = $availability->slotsFor($this->link, Carbon::parse($this->selectedDate, $timezone), $busy);
        }

        return view('livewire.agenda.book', [
            'days' => $days,
            'slots' => $slots,
            'weekdayLabels' => array_values(AgendaLabels::shortWeekdays()),
            'monthLabel' => ucfirst(AgendaLabels::monthName((int) $cursor->month)).' '.$cursor->year,
            'timezone' => $timezone,
        ]);
    }

    private function firstOpenDate(AvailabilityService $availability, Carbon $from, Carbon $until): ?string
    {
        $this->link->loadMissing(['calendar.availabilities', 'calendar.overrides']);
        $busy = $availability->busyBetween(
            $this->link->user_id,
            $from->copy()->utc(),
            $until->copy()->utc(),
            null,
            $this->link->calendar_id,
        );

        for ($day = $from->copy(); $day->lte($until); $day->addDay()) {
            if ($availability->slotsFor($this->link, $day, $busy) !== []) {
                return $day->toDateString();
            }
        }

        return null;
    }
}
