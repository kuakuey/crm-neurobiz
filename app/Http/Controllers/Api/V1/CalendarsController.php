<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Calendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Calendar::query()
            ->withCount('meetings')
            ->orderBy('name');

        if (! $user->canEditAnyAgenda()) {
            $query->where('user_id', $user->id);
        }

        $calendars = $query->get()->map(fn (Calendar $calendar) => $this->serialize($calendar));

        return response()->json(['data' => $calendars]);
    }

    public function show(Request $request, Calendar $calendar): JsonResponse
    {
        $user = $request->user();
        $allowed = $user->canEditAnyAgenda() || $user->canEditCalendar($calendar);
        abort_unless($allowed, 404);

        $calendar->loadCount('meetings');
        $calendar->load(['availabilities', 'overrides']);

        return response()->json([
            'data' => $this->serialize($calendar, detailed: true),
            'verified' => true,
        ]);
    }

    private function serialize(Calendar $calendar, bool $detailed = false): array
    {
        $payload = [
            'id' => $calendar->id,
            'user_id' => $calendar->user_id,
            'name' => $calendar->name,
            'description' => $calendar->description,
            'color' => $calendar->swatch(),
            'timezone' => $calendar->timezone,
            'is_active' => (bool) $calendar->is_active,
            'meetings_count' => (int) ($calendar->meetings_count ?? 0),
        ];

        if ($detailed) {
            $payload['buffer_before_minutes'] = $calendar->buffer_before_minutes;
            $payload['buffer_after_minutes'] = $calendar->buffer_after_minutes;
            $payload['min_notice_minutes'] = $calendar->min_notice_minutes;
            $payload['slot_interval_minutes'] = $calendar->slot_interval_minutes;
            $payload['max_meetings_per_day'] = $calendar->max_meetings_per_day;
            $payload['availabilities'] = $calendar->availabilities;
            $payload['overrides'] = $calendar->overrides;
        }

        return $payload;
    }
}
