<?php

namespace App\Livewire\Agenda;

use App\Models\BookingLink;
use App\Models\Calendar;
use App\Support\AgendaLabels;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Enlaces de reserva')]
class BookingLinks extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public ?string $slug = null;

    public string $description = '';

    public ?int $calendar_id = null;

    public int $duration_minutes = 30;

    public string $location_type = 'video';

    public string $location = '';

    public string $kind = 'individual';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->calendar_id = auth()->user()->calendars()->where('is_active', true)->value('id');
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetErrorBag();
    }

    public function createNew(): void
    {
        $calendarId = auth()->user()->calendars()->where('is_active', true)->value('id');
        if (! $calendarId) {
            $this->dispatch('open-calendar');

            return;
        }

        $this->showForm = true;
        $this->reset('editingId', 'name', 'slug', 'description', 'location');
        $this->duration_minutes = 30;
        $this->location_type = 'video';
        $this->kind = 'individual';
        $this->is_active = true;
        $this->calendar_id = $calendarId;
        $this->resetErrorBag();
    }

    public function edit(int $id): void
    {
        $link = $this->editable($id);
        $this->showForm = true;
        $this->editingId = $link->id;
        $this->name = $link->name;
        $this->slug = $link->slug;
        $this->description = $link->description ?? '';
        $this->calendar_id = $link->calendar_id;
        $this->duration_minutes = $link->duration_minutes;
        $this->location_type = $link->location_type;
        $this->location = $link->location ?? '';
        $this->kind = $link->kind;
        $this->is_active = $link->is_active;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->slug = trim((string) $this->slug) ?: null;

        $data = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'alpha_dash', 'max:80', Rule::unique('booking_links', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'calendar_id' => [
                'required',
                'integer',
                Rule::exists('calendars', 'id')->where(function ($query) {
                    $ownerId = $this->editingId
                        ? BookingLink::query()->whereKey($this->editingId)->value('user_id')
                        : auth()->id();

                    $query->where('user_id', $ownerId)->where('is_active', true);
                }),
            ],
            'duration_minutes' => ['required', 'integer', 'in:15,30,45,60,90'],
            'location_type' => ['required', 'in:'.implode(',', array_keys(AgendaLabels::locationTypes()))],
            'location' => ['nullable', 'string', 'max:255'],
            'kind' => ['required', 'in:'.implode(',', array_keys(AgendaLabels::kinds()))],
            'is_active' => ['boolean'],
        ]);

        $link = $this->editingId ? $this->editable($this->editingId) : new BookingLink(['user_id' => auth()->id()]);
        $calendar = Calendar::query()->where('user_id', $link->user_id ?: auth()->id())->findOrFail($data['calendar_id']);
        $slug = $data['slug'] ?: BookingLink::uniqueSlug($data['name'], $this->editingId);

        $link->fill([
            'calendar_id' => $calendar->id,
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?: null,
            'duration_minutes' => $data['duration_minutes'],
            'location_type' => $data['location_type'],
            'location' => $data['location'] ?: null,
            'kind' => $data['kind'],
            'is_active' => $data['is_active'],
        ])->save();

        $this->editingId = $link->id;
        $this->slug = $link->slug;
        session()->flash('status', 'Enlace guardado.');
    }

    public function toggle(int $id): void
    {
        $link = $this->editable($id);
        $link->is_active = ! $link->is_active;
        $link->save();
        if ($this->editingId === $id) {
            $this->is_active = $link->is_active;
        }
    }

    public function delete(int $id): void
    {
        $this->editable($id)->delete();
        $this->showForm = false;
        $this->editingId = null;
        session()->flash('status', 'Enlace eliminado.');
    }

    #[On('calendar-saved')]
    public function refreshAfterCalendarChange(): void
    {
        $this->calendar_id = auth()->user()->calendars()->where('is_active', true)->value('id');
    }

    public function render()
    {
        $user = auth()->user();
        $links = BookingLink::query()
            ->with(['calendar'])
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        return view('livewire.agenda.booking-links', [
            'links' => $links,
            'calendars' => $user->calendars()->where('is_active', true)->orderBy('name')->get(),
            'kinds' => AgendaLabels::kinds(),
            'locationTypes' => AgendaLabels::locationTypes(),
        ]);
    }

    private function editable(int $id): BookingLink
    {
        $link = BookingLink::query()->findOrFail($id);
        abort_unless(auth()->user()?->canEditBookingLink($link), 403);

        return $link;
    }
}
