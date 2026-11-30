<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sinergia_conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('sinergia_conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id'], 'sinergia_conv_user_unique');
        });

        $now = now();

        $projectConversations = DB::table('sinergia_conversations')
            ->whereNotNull('project_id')
            ->whereNull('task_id')
            ->get(['id', 'created_by', 'project_id']);

        foreach ($projectConversations as $conversation) {
            $userIds = collect([$conversation->created_by])
                ->merge(
                    DB::table('sinergia_project_members')
                        ->where('project_id', $conversation->project_id)
                        ->pluck('user_id')
                )
                ->merge(
                    DB::table('sinergia_task_assignees')
                        ->join('sinergia_tasks', 'sinergia_tasks.id', '=', 'sinergia_task_assignees.task_id')
                        ->where('sinergia_tasks.project_id', $conversation->project_id)
                        ->pluck('sinergia_task_assignees.user_id')
                )
                ->filter()
                ->unique()
                ->values();

            foreach ($userIds as $userId) {
                DB::table('sinergia_conversation_participants')->insertOrIgnore([
                    'conversation_id' => $conversation->id,
                    'user_id' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sinergia_conversation_participants');
    }
};
