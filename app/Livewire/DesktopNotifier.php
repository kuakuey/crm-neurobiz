<?php

namespace App\Livewire;

use App\Enums\MeetingStatus;
use App\Livewire\Sinergia\Concerns\LoadsHeyConversations;
use App\Models\Calendar;
use App\Models\Meeting;
use App\Models\Sinergia\Task;
use Livewire\Component;

class DesktopNotifier extends Component
{
    use LoadsHeyConversations;

    public function check(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $timezone = Calendar::query()->where('user_id', $user->id)->value('timezone')
            ?: config('app.timezone', 'America/Guayaquil');
        $today = now($timezone);
        $todayKey = $today->toDateString();
        $todayStart = $today->copy()->startOfDay()->utc();
        $todayEnd = $today->copy()->endOfDay()->utc();

        $alerts = [];

        $tasks = Task::query()
            ->forUser($user)
            ->pending()
            ->whereNotNull('due_at')
            ->whereDate('due_at', $todayKey)
            ->orderBy('due_at')
            ->get(['id', 'title', 'due_at']);

        foreach ($tasks as $task) {
            $alerts[] = [
                'key' => 'task-due-'.$todayKey.'-'.$task->id,
                'title' => 'Tarea vence hoy',
                'body' => $task->title.($task->due_at ? ' · '.$task->due_at->timezone($timezone)->format('H:i') : ''),
                'url' => route('sinergia.tasks.show', $task, absolute: false),
            ];
        }

        $meetings = Meeting::query()
            ->where('user_id', $user->id)
            ->where('status', MeetingStatus::Scheduled)
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get(['id', 'title', 'starts_at', 'timezone']);

        foreach ($meetings as $meeting) {
            $alerts[] = [
                'key' => 'meeting-today-'.$todayKey.'-'.$meeting->id,
                'title' => 'Evento hoy',
                'body' => $meeting->title.' · '.$meeting->localStart()->format('H:i'),
                'url' => route('agenda.meetings.show', $meeting, absolute: false),
            ];
        }

        $conversations = $this->heyConversationsFor($user, 'abiertos')
            ->filter(fn ($conversation) => (int) ($conversation->unread_count ?? 0) > 0)
            ->take(20);

        foreach ($conversations as $conversation) {
            $latest = $conversation->latestMessage;
            $preview = 'Tienes mensajes sin leer';
            if ($latest) {
                if ($latest->is_system) {
                    $preview = (string) $latest->body;
                } elseif (method_exists($latest, 'hasAttachment') && $latest->hasAttachment() && blank($latest->body)) {
                    $preview = ($latest->user?->name ?? 'Alguien').': archivo';
                } else {
                    $preview = ($latest->user?->name ?? 'Alguien').': '.(string) $latest->body;
                }
            }

            $alerts[] = [
                'key' => 'hey-'.$conversation->id.'-'.($latest?->id ?? 0),
                'title' => 'Nuevo mensaje en Hey!',
                'body' => $conversation->title.' · '.$preview,
                'url' => route('sinergia.hey.show', $conversation, absolute: false),
            ];
        }

        if ($alerts === []) {
            return;
        }

        $this->dispatch('desktop-alerts', alerts: $alerts);
    }

    public function render()
    {
        return view('livewire.desktop-notifier');
    }
}
