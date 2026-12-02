<?php

namespace Tests\Feature;

use App\Livewire\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_opens_from_authenticated_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Ana Perfil',
            'email' => 'ana@neurobiz.local',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Mi perfil')
            ->assertSee('Ana Perfil');
    }

    public function test_user_can_update_name_and_email(): void
    {
        $user = User::factory()->create([
            'name' => 'Viejo Nombre',
            'email' => 'viejo@neurobiz.local',
        ]);

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('name', 'Nuevo Nombre')
            ->set('email', 'nuevo@neurobiz.local')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nuevo Nombre',
            'email' => 'nuevo@neurobiz.local',
        ]);
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('current_password', 'password')
            ->set('password', 'nueva-clave-9')
            ->set('password_confirmation', 'nueva-clave-9')
            ->call('savePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-9', $user->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('current_password', 'incorrecta')
            ->set('password', 'nueva-clave-9')
            ->set('password_confirmation', 'nueva-clave-9')
            ->call('savePassword')
            ->assertHasErrors(['current_password']);
    }
}
