<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offerings', function (Blueprint $table) {
            $table->string('short_description', 500)->nullable()->after('description');
            $table->string('link', 2048)->nullable()->after('kpi_notes');
            $table->string('brochure_link', 2048)->nullable()->after('link');
        });

        $rows = DB::table('offerings')
            ->whereNull('short_description')
            ->whereNotNull('description')
            ->get(['id', 'description']);

        foreach ($rows as $row) {
            DB::table('offerings')->where('id', $row->id)->update([
                'short_description' => Str::limit((string) $row->description, 500, ''),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('offerings', function (Blueprint $table) {
            $table->dropColumn(['short_description', 'link', 'brochure_link']);
        });
    }
};
