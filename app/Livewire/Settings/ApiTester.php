<?php

namespace App\Livewire\Settings;

use Illuminate\Http\Request;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Probar APIs')]
class ApiTester extends Component
{
    public string $endpoint = 'events.index';

    public string $resourceId = '';

    public string $from = '';

    public string $to = '';

    public string $calendarId = '';

    public string $status = '';

    public string $productQuery = '';

    public string $productType = '';

    public ?string $apiToken = null;

    public ?int $responseStatus = null;

    public string $responseBody = '';

    public ?string $error = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function generateApiToken(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        auth()->user()->tokens()->where('name', 'api-tester')->delete();
        $this->apiToken = auth()->user()->createToken('api-tester')->plainTextToken;
        session()->flash('status', 'Token generado. Cópialo ahora; no se volverá a mostrar.');
    }

    public function run(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->error = null;
        $this->responseStatus = null;
        $this->responseBody = '';

        if (! filled($this->apiToken)) {
            $this->error = 'Genera un token API antes de ejecutar la prueba.';

            return;
        }

        try {
            [$method, $path, $query] = $this->resolveRequest();
        } catch (\InvalidArgumentException $e) {
            $this->error = $e->getMessage();

            return;
        }

        try {
            $request = Request::create($path, $method, $query);
            $request->headers->set('Accept', 'application/json');
            $request->headers->set('Authorization', 'Bearer '.$this->apiToken);

            $kernelResponse = app()->handle($request);
            $this->responseStatus = $kernelResponse->getStatusCode();
            $content = $kernelResponse->getContent() ?: '';
            $decoded = json_decode($content, true);
            $this->responseBody = $decoded !== null
                ? (json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: $content)
                : $content;
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    /**
     * @return array{0:string,1:string,2:array<string,mixed>}
     */
    private function resolveRequest(): array
    {
        return match ($this->endpoint) {
            'events.show' => ['GET', '/api/v1/events/'.$this->requiredId(), []],
            'calendars.index' => ['GET', '/api/v1/calendars', []],
            'calendars.show' => ['GET', '/api/v1/calendars/'.$this->requiredId(), []],
            'products.index' => ['GET', '/api/v1/products', array_filter([
                'q' => $this->productQuery ?: null,
                'type' => $this->productType ?: null,
            ])],
            'products.show' => ['GET', '/api/v1/products/'.$this->requiredId(), []],
            default => ['GET', '/api/v1/events', array_filter([
                'from' => $this->from ?: null,
                'to' => $this->to ?: null,
                'calendar_id' => $this->calendarId ?: null,
                'status' => $this->status ?: null,
            ])],
        };
    }

    private function requiredId(): string
    {
        $id = trim($this->resourceId);
        if ($id === '') {
            throw new \InvalidArgumentException('Indica el ID del recurso.');
        }

        return $id;
    }

    public function render()
    {
        return view('livewire.settings.api-tester', [
            'endpoints' => [
                'events.index' => 'GET /api/v1/events',
                'events.show' => 'GET /api/v1/events/{id}',
                'calendars.index' => 'GET /api/v1/calendars',
                'calendars.show' => 'GET /api/v1/calendars/{id}',
                'products.index' => 'GET /api/v1/products',
                'products.show' => 'GET /api/v1/products/{id}',
            ],
            'apiBase' => url('/api/v1'),
        ]);
    }
}
