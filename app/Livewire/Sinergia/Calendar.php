<?php

namespace App\Livewire\Sinergia;

use App\Models\Sinergia\Task;
use App\Support\AgendaLabels;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sinergia · Calendario')]
class Calendar extends Component
{
    public string $month = '';

    public string $selectedDate = '';

    public function mount(): void
    {
        $today = now();
        $this->month = $today->format('Y-m');
        $this->selectedDate = $today->toDateString();
    }

    public function previousMonth(): void
    {
        $this->month = Carbon::parse($this->month.'-01')->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = Carbon::parse($this->month.'-01')->addMonth()->format('Y-m');
    }

    public function selectDay(string $date): void
    {
        $this->selectedDate = Carbon::parse($date)->toDateString();
        $this->month = Carbon::parse($this->selectedDate)->format('Y-m');
    }

    public function render()
    {
        $user = auth()->user();
        $cursor = Carbon::parse($this->month.'-01');
        $gridStart = $cursor->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $gridStart->copy()->addDays(41);

        $tasks = Task::query()
            ->forUser($user)
            ->pending()
            ->with('project')
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [
                $gridStart->copy()->startOfDay(),
                $gridEnd->copy()->endOfDay(),
            ])
            ->orderBy('due_at')
            ->get();

        $byDay = [];
        foreach ($tasks as $task) {
            $byDay[$task->due_at->toDateString()][] = $task;
        }

        $days = [];
        for ($i = 0; $i < 42; $i++) {
            $day = $gridStart->copy()->addDays($i);
            $key = $day->toDateString();
            $dayTasks = collect($byDay[$key] ?? []);
            $days[] = [
                'date' => $key,
                'label' => $day->day,
                'inMonth' => $day->month === $cursor->month,
                'isToday' => $key === now()->toDateString(),
                'count' => $dayTasks->count(),
            ];
        }

        return view('livewire.sinergia.calendar', [
            'days' => $days,
            'weekdayLabels' => array_values(AgendaLabels::shortWeekdays()),
            'monthLabel' => ucfirst(AgendaLabels::monthName((int) $cursor->month)).' '.$cursor->year,
            'selectedTasks' => $byDay[$this->selectedDate] ?? [],
            'selectedLabel' => Carbon::parse($this->selectedDate)->locale('es')->isoFormat('dddd D [de] MMMM'),
        ]);
    }
}
