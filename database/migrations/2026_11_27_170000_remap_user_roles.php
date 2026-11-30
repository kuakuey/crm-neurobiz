<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')->where('role', 'comercial')->update(['role' => 'colaborador']);
        DB::table('users')->where('role', 'direccion')->update(['role' => 'colaborador']);
        DB::table('users')->where('role', 'coach')->update(['role' => 'equipo']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')->where('role', 'colaborador')->update(['role' => 'comercial']);
        DB::table('users')->where('role', 'equipo')->update(['role' => 'coach']);
    }
};
