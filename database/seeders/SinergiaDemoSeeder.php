<?php

namespace Database\Seeders;

use App\Enums\SinergiaTaskStatus;
use App\Models\Sinergia\Project;
use App\Models\Sinergia\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SinergiaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'admin@neurobiz.local')->first()
            ?? User::query()->orderBy('id')->first();

        if (! $owner) {
            $this->command?->error('No hay usuarios. Ejecuta primero DatabaseSeeder.');

            return;
        }

        $helpers = User::query()
            ->whereKeyNot($owner->id)
            ->orderBy('id')
            ->limit(3)
            ->get();

        $catalog = [
            'Página Web' => [
                'description' => 'Diseño y desarrollo del sitio corporativo.',
                'tasks' => [
                    ['Banner inicio', 'pendiente', 2],
                    ['Banner quienes somos', 'en_progreso', 3],
                    ['Sección servicios', 'pendiente', 5],
                    ['Formulario de contacto', 'hecha', -2],
                    ['Optimizar imágenes', 'en_progreso', 1],
                    ['Revisión responsive', 'pendiente', 7],
                ],
            ],
            'Campaña Q1' => [
                'description' => 'Piezas y copy para la campaña del primer trimestre.',
                'tasks' => [
                    ['Brief creativo', 'hecha', -5],
                    ['Posts Instagram', 'en_progreso', 1],
                    ['Stories producto', 'pendiente', 2],
                    ['Landing promo', 'pendiente', 4],
                    ['Email nurturing', 'pendiente', 6],
                    ['Reporte de métricas', 'pendiente', 10],
                ],
            ],
            'Onboarding CRM' => [
                'description' => 'Capacitación y puesta en marcha del CRM.',
                'tasks' => [
                    ['Importar contactos', 'hecha', -3],
                    ['Configurar pipelines', 'en_progreso', 0],
                    ['Plantillas WhatsApp', 'pendiente', 2],
                    ['Permisos de equipo', 'hecha', -1],
                    ['Demo con ventas', 'pendiente', 3],
                    ['Checklist go-live', 'pendiente', 8],
                ],
            ],
            'App móvil' => [
                'description' => 'Prototipo y validación de la app para clientes.',
                'tasks' => [
                    ['Wireframes home', 'hecha', -4],
                    ['Flujo de login', 'en_progreso', 1],
                    ['Pantalla de agenda', 'pendiente', 3],
                    ['Notificaciones push', 'pendiente', 5],
                    ['Pruebas en iOS', 'pendiente', 9],
                    ['Pruebas en Android', 'pendiente', 9],
                ],
            ],
        ];

        foreach ($catalog as $name => $data) {
            $project = Project::query()->updateOrCreate(
                [
                    'name' => $name,
                    'created_by' => $owner->id,
                ],
                [
                    'description' => $data['description'],
                    'archived_at' => null,
                ]
            );
            $project->addMember($owner);

            foreach ($helpers as $helper) {
                $project->addMember($helper);
            }

            // Evitar duplicar tareas demo si se re-ejecuta.
            if ($project->tasks()->count() >= 5) {
                continue;
            }

            foreach ($data['tasks'] as $index => [$title, $status, $dueOffset]) {
                $assignee = $helpers->isNotEmpty()
                    ? $helpers[$index % $helpers->count()]
                    : $owner;

                $task = Task::query()->create([
                    'project_id' => $project->id,
                    'title' => $title,
                    'description' => "Tarea demo: {$title}",
                    'status' => SinergiaTaskStatus::from($status),
                    'due_at' => Carbon::today()->addDays($dueOffset)->toDateString(),
                    'created_by' => $owner->id,
                    'position' => $index + 1,
                ]);

                $task->syncAssignees([$owner->id, $assignee->id]);
                $task->load('assignees');
                $task->ensureHeyConversation($owner);
            }
        }

        $this->command?->info('Sinergia demo: 4 proyectos con 6 tareas c/u listos para '.$owner->email);
    }
}
