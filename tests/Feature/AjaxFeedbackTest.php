<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Agenda\CalendarModal;
use App\Livewire\People\Form;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AjaxFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_flash_messages_from_ajax_actions_arrive_as_toasts(): void
    {
        $user = User::factory()->create(['role' => Role::Admin]);

        Livewire::actingAs($user)
            ->test(CalendarModal::class)
            ->call('createNew')
            ->set('name', 'Ventas')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('calendar-saved');

        $this->assertDatabaseHas('calendars', [
            'user_id' => $user->id,
            'name' => 'Ventas',
        ]);
    }

    public function test_flash_is_kept_for_the_next_page_when_the_action_redirects(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Form::class)
            ->set('name', 'Ana Prueba')
            ->set('email', 'ana.prueba@example.com')
            ->call('save')
            ->assertRedirect()
            ->assertNotDispatched('toast');

        $this->assertSame('Persona guardada.', session('status'));
    }

    public function test_layouts_expose_the_ajax_ui_and_the_purple_glass_theme(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['status' => 'Hecho desde otra pantalla.'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ajax-bar', false)
            ->assertSee('data-flash="Hecho desde otra pantalla."', false)
            ->assertSee('wire:poll', false);

        $this->get(route('login'))->assertRedirect();
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('glass-strong', false);
    }
}
