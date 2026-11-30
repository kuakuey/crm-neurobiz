<?php

namespace App\Livewire\People;

use App\Models\Organization;
use App\Models\Person;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Component;

class PersonModal extends Component
{
    public bool $open = false;

    public string $name = '';

    public string $phone_raw = '';

    public string $email = '';

    public string $source = 'manual';

    public ?int $owner_id = null;

    public ?int $organization_id = null;

    public string $org_role = 'decisor';

    public string $notes = '';

    #[On('open-person')]
    public function open(): void
    {
        $this->reset('name', 'phone_raw', 'email', 'organization_id', 'notes');
        $this->source = 'manual';
        $this->org_role = 'decisor';
        $this->owner_id = auth()->id();
        $this->resetErrorBag();
        $this->open = true;
    }

    public function cancel(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        if (! auth()->user()?->canEditAnyCrm()) {
            $this->owner_id = auth()->id();
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_raw' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email'],
            'source' => ['required', 'string'],
            'owner_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string'],
        ], [], [
            'name' => 'nombre',
            'phone_raw' => 'teléfono',
            'email' => 'correo',
        ]);

        $person = Person::query()->create($data);

        if ($this->organization_id) {
            $person->organizations()->syncWithoutDetaching([
                $this->organization_id => ['role' => $this->org_role],
            ]);
        }

        $this->open = false;
        session()->flash('status', 'Persona guardada.');
        $this->dispatch('person-saved', id: $person->id);
    }

    public function render()
    {
        return view('livewire.people.person-modal', [
            'users' => $this->open ? User::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'organizations' => $this->open ? Organization::query()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }
}
