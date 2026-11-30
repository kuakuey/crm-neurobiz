<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sinergia_conversation_participants')) {
            Schema::create('sinergia_conversation_participants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')
                    ->constrained('sinergia_conversations')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->timestamp('last_read_at')->nullable();
                $table->timestamps();
                // Nombre corto: el auto-generado supera el límite de 64 de MySQL.
                $table->unique(['conversation_id', 'user_id'], 'sinergia_conv_user_unique');
            });
        } else {
            $this->ensureShortUniqueIndex();
        }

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

    private function ensureShortUniqueIndex(): void
    {
        $indexes = collect(Schema::getIndexes('sinergia_conversation_participants'));

        if ($indexes->contains(fn (array $index) => ($index['name'] ?? '') === 'sinergia_conv_user_unique')) {
            return;
        }

        // Quitar un índice único previo con el nombre largo (si llegó a crearse).
        $legacy = $indexes->first(function (array $index) {
            return ($index['unique'] ?? false)
                && ($index['columns'] ?? []) === ['conversation_id', 'user_id'];
        });

        if ($legacy) {
            Schema::table('sinergia_conversation_participants', function (Blueprint $table) use ($legacy) {
                $table->dropUnique($legacy['name']);
            });
        }

        Schema::table('sinergia_conversation_participants', function (Blueprint $table) {
            $table->unique(['conversation_id', 'user_id'], 'sinergia_conv_user_unique');
        });
    }
};
