<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $calendarIds = DB::table('calendars')
            ->where('name', 'Agenda principal')
            ->pluck('id');

        if ($calendarIds->isEmpty()) {
            return;
        }

        $meetingIds = DB::table('meetings')
            ->whereIn('calendar_id', $calendarIds)
            ->pluck('id');

        if ($meetingIds->isNotEmpty()) {
            DB::table('meeting_guests')->whereIn('meeting_id', $meetingIds)->delete();
            DB::table('meetings')->whereIn('id', $meetingIds)->delete();
        }

        DB::table('booking_links')->whereIn('calendar_id', $calendarIds)->delete();
        DB::table('calendar_availabilities')->whereIn('calendar_id', $calendarIds)->delete();
        DB::table('calendar_date_overrides')->whereIn('calendar_id', $calendarIds)->delete();
        DB::table('calendars')->whereIn('id', $calendarIds)->delete();
    }

    public function down(): void
    {
        // No se recrean calendarios automáticos.
    }
};
