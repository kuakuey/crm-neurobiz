<?php

namespace App\Livewire\Products;

use App\Models\Offering;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Productos')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $default_amount = '';

    public string $duration_days = '';

    public string $short_description = '';

    public string $description = '';

    public string $link = '';

    public string $brochure_link = '';

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function createNew(): void
    {
        abort_unless(auth()->user()?->canEditAnyCrm(), 403);

        $this->cancelEdit();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->canEditAnyCrm(), 403);

        $product = Offering::query()->findOrFail($id);
        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->default_amount = $product->default_amount !== null ? (string) $product->default_amount : '';
        $this->duration_days = $product->duration_days !== null ? (string) $product->duration_days : '';
        $this->short_description = (string) ($product->short_description ?? '');
        $this->description = (string) ($product->description ?? '');
        $this->link = (string) ($product->link ?? '');
        $this->brochure_link = (string) ($product->brochure_link ?? '');
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->reset('name', 'default_amount', 'duration_days', 'short_description', 'description', 'link', 'brochure_link');
        $this->resetErrorBag();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->canEditAnyCrm(), 403);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'duration_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'link' => ['nullable', 'string', 'max:2048'],
            'brochure_link' => ['nullable', 'string', 'max:2048'],
        ]);

        $payload = [
            'name' => $data['name'],
            'default_amount' => $this->nullableNumber($data['default_amount'] ?? null),
            'duration_days' => $this->nullableInt($data['duration_days'] ?? null),
            'short_description' => $this->nullableString($data['short_description'] ?? null),
            'description' => $this->nullableString($data['description'] ?? null),
            'link' => $this->nullableString($data['link'] ?? null),
            'brochure_link' => $this->nullableString($data['brochure_link'] ?? null),
        ];

        if ($this->editingId) {
            Offering::query()->findOrFail($this->editingId)->update($payload);
            $message = 'Producto actualizado.';
        } else {
            Offering::query()->create($payload + [
                'slug' => Offering::uniqueSlug($data['name']),
                'type' => 'b2b',
            ]);
            $message = 'Producto creado.';
        }

        $this->cancelEdit();
        session()->flash('status', $message);
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->canEditAnyCrm(), 403);

        $product = Offering::query()->findOrFail($id);
        $name = $product->name;

        if ($this->editingId === $product->id) {
            $this->cancelEdit();
        }

        $product->delete();
        session()->flash('status', 'Producto “'.$name.'” eliminado.');
    }

    public function render()
    {
        $products = Offering::query()
            ->with('pipeline')
            ->when($this->q, function ($query) {
                $term = '%'.$this->q.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('type', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('short_description', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.products.index', [
            'products' => $products,
            'canEdit' => auth()->user()?->canEditAnyCrm() ?? false,
        ]);
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function nullableNumber(mixed $value): mixed
    {
        if ($value === '' || $value === null) {
            return null;
        }

        return $value;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === '' || $value === null) {
            return null;
        }

        return (int) $value;
    }
}
