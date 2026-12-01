<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Agenda\CalendarModal;
use App\Livewire\Agenda\Calendars;
use App\Livewire\Agenda\MeetingShow;
use App\Livewire\People\Index as PeopleIndex;
use App\Models\Calendar;
use App\Models\Meeting;
use App\Models\Person;
use App\Models\User;
use App\Services\Agenda\AgendaProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_equipo_cannot_open_settings(): void
    {
        $equipo = User::factory()->create(['role' => Role::Equipo]);
        $colaborador = User::factory()->create(['role' => Role::Colaborador]);

        $this->actingAs($equipo)->get(route('settings.users'))->assertForbidden();
        $this->actingAs($equipo)->get(route('settings.calendars'))->assertForbidden();
        $this->actingAs($equipo)->get(route('settings.integrations'))->assertForbidden();
        $this->actingAs($colaborador)->get(route('settings.users'))->assertForbidden();
        $this->actingAs($colaborador)->get(route('settings.calendars'))->assertForbidden();
        $this->actingAs($colaborador)->get(route('settings.integrations'))->assertForbidden();

        $this->actingAs($equipo)->get(route('settings.notifications'))->assertOk()->assertSee('Notificación de prueba');
        $this->actingAs($colaborador)->get(route('settings.notifications'))->assertOk()->assertSee('Enviar notificación de prueba');

        $this->actingAs($equipo)->get(route('dashboard'))->assertOk()->assertSee('Configuración')->assertSee('Notificaciones')->assertDontSee('>Usuarios<', false);
        $this->actingAs($colaborador)->get(route('dashboard'))->assertOk()->assertSee('Configuración')->assertDontSee(route('settings.users'), false);
    }

    public function test_equipo_does_not_see_unassigned_contacts(): void
    {
        $owner = User::factory()->create(['role' => Role::Colaborador]);
        $equipo = User::factory()->create(['role' => Role::Equipo]);

        Person::factory()->create(['name' => 'Ajeno Libre', 'owner_id' => null]);
        Person::factory()->create(['name' => 'Mio Equipo', 'owner_id' => $equipo->id]);
        Person::factory()->create(['name' => 'De Otro', 'owner_id' => $owner->id]);

        $this->actingAs($equipo)
            ->get(route('contactos.index'))
            ->assertOk()
            ->assertSee('Mio Equipo')
            ->assertDontSee('Ajeno Libre')
            ->assertDontSee('De Otro');

        Livewire::actingAs($equipo)
            ->test(PeopleIndex::class)
            ->assertSee('Mio Equipo')
            ->assertDontSee('De Otro');
    }

    public function test_equipo_cannot_edit_another_users_calendar_or_meeting_but_admin_can(): void
    {
        $owner = User::factory()->create(['role' => Role::Colaborador]);
        $equipo = User::factory()->create(['role' => Role::Equipo]);
        $admin = User::factory()->create(['role' => Role::Admin]);

        $calendar = app(AgendaProvisioner::class)->ensure($owner);

        $meeting = Meeting::query()->create([
            'user_id' => $owner->id,
            'calendar_id' => $calendar->id,
            'title' => 'Reunión ajena',
            'kind' => 'individual',
            'source' => 'manual',
            'status' => 'scheduled',
            'timezone' => $calendar->timezone,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ]);

        Livewire::actingAs($equipo)
            ->test(Calendars::class)
            ->assertForbidden();

        Livewire::actingAs($equipo)
            ->test(CalendarModal::class)
            ->call('edit', $calendar->id)
            ->assertForbidden();

        Livewire::actingAs($equipo)
            ->test(MeetingShow::class, ['meeting' => $meeting])
            ->assertSet('canEdit', false)
            ->call('save')
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(MeetingShow::class, ['meeting' => $meeting])
            ->assertSet('canEdit', true)
            ->set('title', 'Reunión editada por admin')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Reunión editada por admin', $meeting->fresh()->title);

        // Los calendarios solo los edita quien los creó (incluido Admin).
        Livewire::actingAs($admin)
            ->test(CalendarModal::class)
            ->call('edit', $calendar->id)
            ->assertForbidden();

        $orphan = app(AgendaProvisioner::class)->ensure($admin, 'Para borrar');
        Livewire::actingAs($admin)
            ->test(Calendars::class)
            ->call('delete', $orphan->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('calendars', ['id' => $orphan->id]);
    }

    public function test_colaborador_can_edit_any_meeting_like_admin(): void
    {
        $owner = User::factory()->create(['role' => Role::Equipo]);
        $colaborador = User::factory()->create(['role' => Role::Colaborador]);
        $calendar = app(AgendaProvisioner::class)->ensure($owner);

        $meeting = Meeting::query()->create([
            'user_id' => $owner->id,
            'calendar_id' => $calendar->id,
            'title' => 'De equipo',
            'kind' => 'individual',
            'source' => 'manual',
            'status' => 'scheduled',
            'timezone' => $calendar->timezone,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addMinutes(30),
        ]);

        Livewire::actingAs($colaborador)
            ->test(MeetingShow::class, ['meeting' => $meeting])
            ->assertSet('canEdit', true)
            ->set('title', 'Editada por colaborador')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Editada por colaborador', $meeting->fresh()->title);
    }
}
