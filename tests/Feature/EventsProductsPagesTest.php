<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Products\Index as ProductsIndex;
use App\Livewire\Settings\ApiTester;
use App\Models\Offering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventsProductsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_agenda_events_and_products_pages_render(): void
    {
        $this->seedCatalog();
        $user = User::factory()->create(['role' => Role::Admin]);

        $this->actingAs($user)
            ->get(route('agenda.events'))
            ->assertOk()
            ->assertSee('Nuevo evento')
            ->assertSee('Eventos');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Productos')
            ->assertSee(Offering::query()->first()->name);

        $this->get(route('settings.api-tester'))
            ->assertOk()
            ->assertSee('Probar APIs');
    }

    public function test_api_tester_is_admin_only(): void
    {
        $equipo = User::factory()->create(['role' => Role::Equipo]);

        $this->actingAs($equipo)
            ->get(route('settings.api-tester'))
            ->assertForbidden();
    }

    public function test_equipo_can_view_products_but_not_edit(): void
    {
        $this->seedCatalog();
        $equipo = User::factory()->create(['role' => Role::Equipo]);
        $product = Offering::query()->firstOrFail();

        $this->actingAs($equipo)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee('Editar');

        Livewire::actingAs($equipo)
            ->test(ProductsIndex::class)
            ->call('edit', $product->id)
            ->assertForbidden();
    }

    public function test_api_tester_generates_token_and_runs_products_list(): void
    {
        $this->seedCatalog();
        $admin = User::factory()->create(['role' => Role::Admin]);

        $component = Livewire::actingAs($admin)
            ->test(ApiTester::class)
            ->call('generateApiToken');

        $this->assertIsString($component->get('apiToken'));
        $this->assertGreaterThan(10, strlen($component->get('apiToken')));

        $component
            ->set('endpoint', 'products.index')
            ->call('run')
            ->assertSet('responseStatus', 200)
            ->assertSet('error', null);
    }
}
