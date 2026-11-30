<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sinergia_messages', 'image_path') && ! Schema::hasColumn('sinergia_messages', 'attachment_path')) {
            Schema::table('sinergia_messages', function (Blueprint $table) {
                $table->renameColumn('image_path', 'attachment_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sinergia_messages', 'attachment_path') && ! Schema::hasColumn('sinergia_messages', 'image_path')) {
            Schema::table('sinergia_messages', function (Blueprint $table) {
                $table->renameColumn('attachment_path', 'image_path');
            });
        }
    }
};
