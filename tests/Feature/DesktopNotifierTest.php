<?php

namespace Tests\Feature;

use App\Enums\MeetingStatus;
use App\Enums\SinergiaTaskStatus;
use App\Livewire\DesktopNotifier;
use App\Models\Calendar;
use App\Models\Meeting;
use App\Models\Sinergia\Conversation;
use App\Models\Sinergia\Message;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DesktopNotifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_dispatches_alerts_for_tasks_meetings_and_hey(): void
    {
        $user = User::factory()->create();
        $calendar = Calendar::query()->create([
            'user_id' => $user->id,
            'name' => 'Laboral',
            'color' => '#7c3aed',
            'timezone' => 'America/Guayaquil',
            'is_active' => true,
        ]);

        $project = Project::query()->create([
            'name' => 'Demo',
            'created_by' => $user->id,
        ]);
        $project->addMember($user);

        $task = Task::query()->create([
            'project_id' => $project->id,
            'title' => 'Entregar banner',
            'status' => SinergiaTaskStatus::Pendiente,
            'due_at' => now($calendar->timezone),
            'created_by' => $user->id,
            'position' => 1,
        ]);
        $task->syncAssignees([$user->id]);

        Meeting::query()->create([
            'user_id' => $user->id,
            'calendar_id' => $calendar->id,
            'title' => 'Kickoff',
            'kind' => 'individual',
            'source' => 'manual',
            'status' => MeetingStatus::Scheduled,
            'timezone' => $calendar->timezone,
            'starts_at' => now($calendar->timezone)->setTime(15, 0)->utc(),
            'ends_at' => now($calendar->timezone)->setTime(15, 30)->utc(),
        ]);

        $conversation = Conversation::query()->create([
            'title' => 'Chat demo',
            'created_by' => $user->id,
        ]);
        $conversation->addParticipant($user);
        $other = User::factory()->create();
        $conversation->addParticipant($other);
        Message::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $other->id,
            'body' => 'Hola desde otro usuario',
            'is_system' => false,
        ]);

        Livewire::actingAs($user)
            ->test(DesktopNotifier::class)
            ->call('check')
            ->assertDispatched('desktop-alerts');
    }
}
