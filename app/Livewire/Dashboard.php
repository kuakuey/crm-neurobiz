<?php

namespace App\Livewire;

use App\Enums\MeetingStatus;
use App\Models\Activity;
use App\Models\Calendar;
use App\Models\Deal;
use App\Models\Meeting;
use App\Models\Person;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Inicio')]
class Dashboard extends Component
{
    public function render()
    {
        $openDeals = Deal::query()->where('status', 'open');
        $timezone = Calendar::query()->where('user_id', auth()->id())->value('timezone') ?: 'America/Guayaquil';
        $todayStart = now($timezone)->startOfDay()->utc();
        $todayEnd = now($timezone)->endOfDay()->utc();

        return view('livewire.dashboard', [
            'leadsThisWeek' => Person::query()->where('created_at', '>=', now()->startOfWeek())->count(),
            'openDeals' => (clone $openDeals)->count(),
            'pipelineValue' => (clone $openDeals)->sum('amount'),
            'tasksToday' => Activity::query()->dueToday()->count(),
            'overdue' => Activity::query()->overdue()->count(),
            'recentPeople' => Person::query()->latest()->limit(6)->get(),
            'todayTasks' => Activity::query()->pending()->where(function ($q) {
                $q->whereDate('due_at', today())
                    ->orWhere(fn ($q2) => $q2->whereNotNull('due_at')->where('due_at', '<', now()));
            })->with(['person', 'deal'])->orderBy('due_at')->limit(8)->get(),
            'meetingsToday' => Meeting::query()
                ->with('calendar')
                ->where('user_id', auth()->id())
                ->where('status', MeetingStatus::Scheduled)
                ->whereBetween('starts_at', [$todayStart, $todayEnd])
                ->orderBy('starts_at')
                ->limit(5)
                ->get(),
        ]);
    }
}
