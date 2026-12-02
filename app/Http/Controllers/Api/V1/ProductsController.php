<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Offering;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'max:40'],
        ]);

        $products = Offering::query()
            ->with('pipeline:id,name')
            ->when($data['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($data['q'] ?? null, function ($q, $term) {
                $like = '%'.$term.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->orderBy('name')
            ->get()
            ->map(fn (Offering $product) => $this->serialize($product));

        return response()->json(['data' => $products]);
    }

    public function show(Offering $offering): JsonResponse
    {
        $offering->load('pipeline:id,name');

        return response()->json([
            'data' => $this->serialize($offering, detailed: true),
            'verified' => true,
        ]);
    }

    private function serialize(Offering $product, bool $detailed = false): array
    {
        $payload = [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'type' => $product->type,
            'default_amount' => $product->default_amount !== null ? (float) $product->default_amount : null,
            'duration_days' => $product->duration_days,
            'is_retainer' => (bool) $product->is_retainer,
            'pipeline' => $product->pipeline ? [
                'id' => $product->pipeline->id,
                'name' => $product->pipeline->name,
            ] : null,
        ];

        if ($detailed) {
            $payload['description'] = $product->description;
            $payload['retainer_months'] = $product->retainer_months;
            $payload['kpi_notes'] = $product->kpi_notes;
            $payload['pipeline_id'] = $product->pipeline_id;
        }

        return $payload;
    }
}
