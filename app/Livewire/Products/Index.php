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

    public ?int $editingId = null;

    public string $name = '';

    public string $type = 'b2b';

    public string $description = '';

    public string $default_amount = '';

    public string $duration_days = '';

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->canEditAnyCrm(), 403);

        $product = Offering::query()->findOrFail($id);
        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->type = $product->type;
        $this->description = (string) ($product->description ?? '');
        $this->default_amount = $product->default_amount !== null ? (string) $product->default_amount : '';
        $this->duration_days = $product->duration_days !== null ? (string) $product->duration_days : '';
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->reset('name', 'type', 'description', 'default_amount', 'duration_days');
        $this->resetErrorBag();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->canEditAnyCrm(), 403);

        $data = $this->validate([
            'editingId' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:2000'],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'duration_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
        ]);

        $product = Offering::query()->findOrFail($data['editingId']);
        $product->update([
            'name' => $data['name'],
            'type' => $data['type'],
            'description' => $data['description'] ?: null,
            'default_amount' => $data['default_amount'] !== '' && $data['default_amount'] !== null
                ? $data['default_amount']
                : null,
            'duration_days' => $data['duration_days'] !== '' && $data['duration_days'] !== null
                ? (int) $data['duration_days']
                : null,
        ]);

        $this->cancelEdit();
        session()->flash('status', 'Producto actualizado.');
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
                        ->orWhere('slug', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.products.index', [
            'products' => $products,
            'canEdit' => auth()->user()?->canEditAnyCrm() ?? false,
        ]);
    }
}
