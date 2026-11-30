<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sinergia_projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sinergia_project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sinergia_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('sinergia_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sinergia_projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('pendiente');
            $table->timestamp('due_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('sinergia_task_assignees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('sinergia_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['task_id', 'user_id']);
        });

        Schema::create('sinergia_task_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('sinergia_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('sinergia_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('sinergia_projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('sinergia_tasks')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('sinergia_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('sinergia_conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('attachment_path')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sinergia_messages');
        Schema::dropIfExists('sinergia_conversations');
        Schema::dropIfExists('sinergia_task_updates');
        Schema::dropIfExists('sinergia_task_assignees');
        Schema::dropIfExists('sinergia_tasks');
        Schema::dropIfExists('sinergia_project_members');
        Schema::dropIfExists('sinergia_projects');
    }
};
