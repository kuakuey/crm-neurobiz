<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Conversaciones que aún apuntan a tareas inexistentes.
        $orphanIds = DB::table('sinergia_conversations as c')
            ->leftJoin('sinergia_tasks as t', 't.id', '=', 'c.task_id')
            ->whereNotNull('c.task_id')
            ->whereNull('t.id')
            ->pluck('c.id');

        if ($orphanIds->isNotEmpty()) {
            DB::table('sinergia_messages')->whereIn('conversation_id', $orphanIds)->delete();
            if (Schema::hasTable('sinergia_conversation_participants')) {
                DB::table('sinergia_conversation_participants')->whereIn('conversation_id', $orphanIds)->delete();
            }
            DB::table('sinergia_conversations')->whereIn('id', $orphanIds)->delete();
        }

        Schema::table('sinergia_conversations', function (Blueprint $table) {
            $table->dropForeign(['task_id']);
        });

        Schema::table('sinergia_conversations', function (Blueprint $table) {
            $table->foreign('task_id')
                ->references('id')
                ->on('sinergia_tasks')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sinergia_conversations', function (Blueprint $table) {
            $table->dropForeign(['task_id']);
        });

        Schema::table('sinergia_conversations', function (Blueprint $table) {
            $table->foreign('task_id')
                ->references('id')
                ->on('sinergia_tasks')
                ->nullOnDelete();
        });
    }
};
