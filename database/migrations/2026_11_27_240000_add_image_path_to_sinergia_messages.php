<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sinergia_messages', 'attachment_path') || Schema::hasColumn('sinergia_messages', 'image_path')) {
            return;
        }

        Schema::table('sinergia_messages', function (Blueprint $table) {
            $table->string('attachment_path')->nullable()->after('body');
        });

        Schema::table('sinergia_messages', function (Blueprint $table) {
            $table->text('body')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('sinergia_messages', 'attachment_path')) {
            Schema::table('sinergia_messages', function (Blueprint $table) {
                $table->dropColumn('attachment_path');
            });
        }
    }
};
