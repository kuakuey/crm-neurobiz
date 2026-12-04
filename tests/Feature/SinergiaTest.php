<?php

namespace Tests\Feature;

use App\Enums\SinergiaTaskStatus;
use App\Livewire\Sinergia\Hey;
use App\Livewire\Sinergia\HeyShow;
use App\Livewire\Sinergia\TaskShow;
use App\Livewire\Sinergia\Tasks;
use App\Models\Sinergia\Conversation;
use App\Models\Sinergia\Message;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SinergiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_sinergia_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sinergia.tasks'))
            ->assertOk()
            ->assertSee('Tareas')
            ->assertSee('Sinergia');

        $this->get(route('sinergia.hey'))->assertOk()->assertSee('Hey!');
    }

    public function test_guest_is_redirected_from_sinergia(): void
    {
        $this->get(route('sinergia.tasks'))->assertRedirect(route('login'));
    }

    public function test_can_create_project_and_assigned_task_appears_for_assignee(): void
    {
        $owner = User::factory()->create(['name' => 'Owner']);
        $assignee = User::factory()->create(['name' => 'Assignee']);

        Livewire::actingAs($owner)
            ->test(Tasks::class)
            ->call('openProjectForm')
            ->assertSet('showProjectForm', true)
            ->set('projectName', 'Banners Web')
            ->set('projectDescription', 'Assets del sitio')
            ->call('saveProject')
            ->assertSet('showProjectForm', false);

        $project = Project::query()->first();
        $this->assertNotNull($project);
        $this->assertTrue($project->members()->where('users.id', $owner->id)->exists());
        $this->assertNull(
            Conversation::query()->where('project_id', $project->id)->whereNull('task_id')->first()
        );

        Livewire::actingAs($owner)
            ->test(Tasks::class)
            ->call('openTaskForm', $project->id)
            ->assertSet('showTaskForm', true)
            ->set('taskTitle', 'Banner para el inicio')
            ->set('taskAssigneeIds', [$assignee->id])
            ->call('saveTask')
            ->assertSet('showTaskForm', false);

        $task = Task::query()->first();
        $this->assertSame('Banner para el inicio', $task->title);
        $this->assertTrue($task->assignees()->where('users.id', $assignee->id)->exists());
        $this->assertFalse($project->fresh()->members()->where('users.id', $assignee->id)->exists());
        $this->assertNull(
            Conversation::query()->where('project_id', $project->id)->whereNull('task_id')->first()
        );

        $taskHey = Conversation::query()->where('task_id', $task->id)->first();
        $this->assertNotNull($taskHey);
        $this->assertTrue($taskHey->participants()->where('users.id', $assignee->id)->exists());

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->assertSee('Banners Web')
            ->assertSee('Banner para el inicio');

        Livewire::actingAs($assignee)
            ->test(HeyShow::class, ['conversation' => $taskHey])
            ->assertOk()
            ->set('body', 'Listo para empezar')
            ->call('sendMessage')
            ->assertSee('Listo para empezar');
    }

    public function test_owner_can_edit_project_from_tasks_board(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $project = $this->makeProject($owner, 'Banners Web');
        $hey = $project->projectConversation();
        $this->makeTask($project, $owner, 'Banner para el inicio', assignees: [$assignee->id]);

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->call('editProject', $project->id)
            ->assertForbidden();

        Livewire::actingAs($owner)
            ->test(Tasks::class)
            ->call('editProject', $project->id)
            ->assertSet('showProjectForm', true)
            ->assertSet('editingProjectId', $project->id)
            ->assertSet('projectName', 'Banners Web')
            ->set('projectName', 'Banners Web 2026')
            ->set('projectDescription', 'Nueva descripción')
            ->call('saveProject')
            ->assertSet('showProjectForm', false)
            ->assertSee('Banners Web 2026');

        $project->refresh();
        $this->assertSame('Banners Web 2026', $project->name);
        $this->assertSame('Nueva descripción', $project->description);
        $this->assertSame('Banners Web 2026', $hey->fresh()->title);
    }

    public function test_closing_project_closes_its_hey(): void
    {
        $user = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $hey = $project->ensureProjectHey($user);

        Livewire::actingAs($user)
            ->test(\App\Livewire\Sinergia\ProjectShow::class, ['project' => $project])
            ->call('closeProject')
            ->assertRedirect(route('sinergia.tasks'));

        $this->assertNotNull($project->fresh()->archived_at);
        $this->assertNotNull($hey->fresh()->closed_at);
    }

    public function test_only_owner_or_admin_can_delete_project(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $admin = User::factory()->create(['role' => \App\Enums\Role::Admin]);
        $project = $this->makeProject($owner, 'Banners Web');
        $this->makeTask($project, $owner, 'Banner para el inicio', assignees: [$assignee->id]);

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->call('deleteProject', $project->id)
            ->assertForbidden();

        $this->assertDatabaseHas('sinergia_projects', ['id' => $project->id]);

        Livewire::actingAs($admin)
            ->test(Tasks::class)
            ->call('deleteProject', $project->id);

        $this->assertDatabaseMissing('sinergia_projects', ['id' => $project->id]);
    }

    public function test_assignee_can_delete_task_but_not_project(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $project = $this->makeProject($owner, 'Banners Web');
        $task = $this->makeTask($project, $owner, 'Banner para el inicio', assignees: [$assignee->id]);
        $conversation = $task->ensureHeyConversation($owner);

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->call('deleteTask', $task->id);

        $this->assertDatabaseMissing('sinergia_tasks', ['id' => $task->id]);
        $this->assertDatabaseMissing('sinergia_conversations', ['id' => $conversation->id]);
        $this->assertDatabaseHas('sinergia_projects', ['id' => $project->id]);
    }

    public function test_assignee_can_create_tasks_in_assigned_project(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $project = $this->makeProject($owner, 'Banners Web');
        $this->makeTask($project, $owner, 'Banner para el inicio', assignees: [$assignee->id]);

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->call('openTaskForm', $project->id)
            ->set('taskTitle', 'Banner quienes somos')
            ->set('taskAssigneeIds', [$assignee->id])
            ->call('saveTask')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('sinergia_tasks', [
            'project_id' => $project->id,
            'title' => 'Banner quienes somos',
            'created_by' => $assignee->id,
        ]);
    }

    public function test_can_edit_task_and_clear_deadline(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $project = $this->makeProject($owner, 'Banners Web');
        $task = $this->makeTask(
            $project,
            $owner,
            'Banner para el inicio',
            extra: ['due_at' => now()->addDays(3)->toDateString(), 'description' => 'Borrador'],
            assignees: [$assignee->id]
        );
        $hey = $task->ensureHeyConversation($owner);

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->call('editTask', $task->id)
            ->assertSet('showTaskForm', true)
            ->assertSet('editingTaskId', $task->id)
            ->assertSet('taskTitle', 'Banner para el inicio')
            ->set('taskTitle', 'Banner homepage')
            ->set('taskDescription', 'Versión final')
            ->set('taskDue', null)
            ->set('taskAssigneeIds', [$assignee->id, $owner->id])
            ->call('saveTask')
            ->assertSet('showTaskForm', false)
            ->assertSee('Banner homepage')
            ->assertSee('Sin límite');

        $task->refresh();
        $this->assertSame('Banner homepage', $task->title);
        $this->assertSame('Versión final', $task->description);
        $this->assertNull($task->due_at);
        $this->assertTrue($task->assignees()->where('users.id', $owner->id)->exists());
        $this->assertSame('Banner homepage', $hey->fresh()->title);
    }

    public function test_assignee_can_see_all_project_tasks_once_assigned_to_one(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->makeProject($owner, 'Banners Web');
        $this->makeTask($project, $owner, 'Banner para el inicio', assignees: [$assignee->id]);
        $this->makeTask($project, $owner, 'Banner quienes somos', assignees: [$other->id]);

        Livewire::actingAs($assignee)
            ->test(Tasks::class)
            ->assertSee('Banner para el inicio')
            ->assertSee('Banner quienes somos');

        $otherTask = Task::query()->where('title', 'Banner quienes somos')->first();
        Livewire::actingAs($assignee)
            ->test(TaskShow::class, ['task' => $otherTask])
            ->assertRedirect();

        $conversation = Conversation::query()->where('task_id', $otherTask->id)->first();
        $this->assertNotNull($conversation);

        Livewire::actingAs($assignee)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->assertOk()
            ->assertSee('Banner quienes somos');
    }

    public function test_clicking_task_opens_hey_chat_and_first_message_marks_in_progress(): void
    {
        $user = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $task = $this->makeTask($project, $user, 'Banner para el inicio');

        Livewire::actingAs($user)
            ->test(TaskShow::class, ['task' => $task])
            ->assertRedirect();

        $conversation = Conversation::query()->where('task_id', $task->id)->first();
        $this->assertNotNull($conversation);
        $this->assertSame($project->id, $conversation->project_id);

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->assertSee('Banner para el inicio')
            ->set('body', 'Diseño en Figma listo para revisión')
            ->call('sendMessage')
            ->assertSet('body', '')
            ->assertSee('Diseño en Figma listo para revisión');

        $this->assertDatabaseHas('sinergia_messages', [
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'body' => 'Diseño en Figma listo para revisión',
        ]);
        $this->assertSame(SinergiaTaskStatus::EnProgreso, $task->fresh()->status);
    }

    public function test_task_hey_can_complete_and_update_settings_with_system_messages(): void
    {
        $user = User::factory()->create(['name' => 'Ana']);
        $assignee = User::factory()->create(['name' => 'Luis']);
        $project = $this->makeProject($user, 'Banners Web');
        $task = $this->makeTask($project, $user, 'Banner para el inicio', assignees: [$user->id]);
        $conversation = $task->ensureHeyConversation($user);

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->assertSee('Completado')
            ->call('toggleTaskComplete')
            ->assertSee('Reabrir')
            ->assertSee('Ana marcó como completada la tarea');

        $this->assertSame(SinergiaTaskStatus::Hecha, $task->fresh()->status);

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation->fresh()])
            ->assertSee('Tarea completada')
            ->set('body', 'No debería enviarse')
            ->call('sendMessage')
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation->fresh()])
            ->call('openTaskSettings')
            ->set('dueAt', '2026-12-01')
            ->set('assigneeIds', [$user->id, $assignee->id])
            ->call('saveTaskSettings')
            ->assertSee('Ana cambió el vencimiento a 01/12/2026')
            ->assertSee('Ana asignó a Luis');

        $task->refresh();
        $this->assertTrue($task->assignees->pluck('id')->contains($assignee->id));
        $this->assertSame('2026-12-01', $task->due_at?->toDateString());
    }

    public function test_creator_can_delete_hey_conversation(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $task = $this->makeTask($project, $user, 'Banner para el inicio', assignees: [$other->id]);
        $conversation = $task->ensureHeyConversation($user);

        Livewire::actingAs($other)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->call('deleteConversation')
            ->assertForbidden();

        $this->assertDatabaseHas('sinergia_conversations', ['id' => $conversation->id]);

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation->fresh()])
            ->call('deleteConversation')
            ->assertRedirect(route('sinergia.hey'));

        $this->assertDatabaseMissing('sinergia_conversations', ['id' => $conversation->id]);
        $this->assertDatabaseHas('sinergia_tasks', ['id' => $task->id]);
    }

    public function test_hey_shows_unread_message_count_until_opened(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->makeProject($owner, 'Banners Web');
        $task = $this->makeTask($project, $owner, 'Banner para el inicio', assignees: [$member->id]);
        $conversation = $task->ensureHeyConversation($owner);
        $conversation->addParticipant($member);

        Message::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $owner->id,
            'body' => 'Primer mensaje',
            'is_system' => false,
        ]);
        Message::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $owner->id,
            'body' => 'Segundo mensaje',
            'is_system' => false,
        ]);

        Livewire::actingAs($member)
            ->test(Hey::class)
            ->assertSee('2');

        Livewire::actingAs($member)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->assertOk();

        Livewire::actingAs($member)
            ->test(Hey::class)
            ->assertDontSeeHtml('>2</span>');
    }

    public function test_hey_filter_separates_open_and_completed_task_chats(): void
    {
        $user = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $openTask = $this->makeTask($project, $user, 'Banner abierto');
        $doneTask = $this->makeTask($project, $user, 'Banner cerrado');
        $doneTask->update(['status' => SinergiaTaskStatus::Hecha]);

        $openChat = $openTask->ensureHeyConversation($user);
        $doneChat = $doneTask->ensureHeyConversation($user);

        Livewire::actingAs($user)
            ->test(Hey::class)
            ->assertSet('filter', 'abiertos')
            ->assertSee('Banner abierto')
            ->assertDontSee('Banner cerrado')
            ->call('setFilter', 'completados')
            ->assertSee('Banner cerrado')
            ->assertDontSee('Banner abierto')
            ->call('setFilter', 'todos')
            ->assertSee('Banner abierto')
            ->assertSee('Banner cerrado');

        $this->assertDatabaseHas('sinergia_conversations', ['id' => $openChat->id]);
        $this->assertDatabaseHas('sinergia_conversations', ['id' => $doneChat->id]);
    }

    public function test_can_send_photo_in_hey_chat(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $task = $this->makeTask($project, $user, 'Banner para el inicio');
        $conversation = $task->ensureHeyConversation($user);
        $photo = UploadedFile::fake()->create('captura.png', 120, 'image/png');

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->set('attachment', $photo)
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertSet('attachment', null);

        $message = Message::query()->where('conversation_id', $conversation->id)->latest('id')->first();
        $this->assertNotNull($message);
        $this->assertNotNull($message->attachment_path);
        Storage::disk('public')->assertExists($message->attachment_path);
    }

    public function test_can_send_pdf_in_hey_chat(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $task = $this->makeTask($project, $user, 'Banner para el inicio');
        $conversation = $task->ensureHeyConversation($user);
        $pdf = UploadedFile::fake()->create('brief.pdf', 240, 'application/pdf');

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $conversation])
            ->set('attachment', $pdf)
            ->call('sendMessage')
            ->assertHasNoErrors();

        $message = Message::query()->where('conversation_id', $conversation->id)->latest('id')->first();
        $this->assertNotNull($message?->attachment_path);
        $this->assertFalse($message->isImageAttachment());
        Storage::disk('public')->assertExists($message->attachment_path);
    }

    public function test_can_create_free_and_task_conversations_and_post_messages(): void
    {
        $user = User::factory()->create();
        $project = $this->makeProject($user, 'Banners Web');
        $task = $this->makeTask($project, $user, 'Banners para quienes somos');

        Livewire::actingAs($user)
            ->test(Hey::class)
            ->call('openForm')
            ->set('title', 'Standup del lunes')
            ->call('createConversation')
            ->assertRedirect();

        $free = Conversation::query()->where('title', 'Standup del lunes')->first();
        $this->assertNotNull($free);
        $this->assertNull($free->project_id);
        $this->assertNull($free->task_id);

        Livewire::actingAs($user)
            ->test(Hey::class)
            ->call('openForm')
            ->set('title', 'Feedback banner')
            ->set('taskId', $task->id)
            ->call('createConversation')
            ->assertRedirect();

        $linked = Conversation::query()->where('title', 'Feedback banner')->first();
        $this->assertSame($task->id, $linked->task_id);
        $this->assertSame($project->id, $linked->project_id);

        Livewire::actingAs($user)
            ->test(HeyShow::class, ['conversation' => $linked])
            ->set('body', '¿Podemos subir contraste?')
            ->call('sendMessage')
            ->assertSee('¿Podemos subir contraste?');

        $this->assertDatabaseHas('sinergia_messages', [
            'conversation_id' => $linked->id,
            'user_id' => $user->id,
            'body' => '¿Podemos subir contraste?',
        ]);
    }

    private function makeProject(User $user, string $name): Project
    {
        $project = Project::query()->create([
            'name' => $name,
            'description' => null,
            'created_by' => $user->id,
        ]);
        $project->addMember($user);
        $project->ensureProjectHey($user);

        return $project;
    }

    private function makeTask(Project $project, User $user, string $title, array $extra = [], array $assignees = []): Task
    {
        $task = Task::query()->create(array_merge([
            'project_id' => $project->id,
            'title' => $title,
            'description' => null,
            'status' => SinergiaTaskStatus::Pendiente,
            'due_at' => null,
            'created_by' => $user->id,
            'position' => 1,
        ], $extra));

        $task->syncAssignees($assignees !== [] ? $assignees : [$user->id]);

        return $task;
    }
}
