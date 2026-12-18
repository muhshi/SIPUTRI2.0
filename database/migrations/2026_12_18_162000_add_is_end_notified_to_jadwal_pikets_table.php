<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('jadwal_pikets', 'is_end_notified')) {
            Schema::table('jadwal_pikets', function (Blueprint $table) {
                $table->boolean('is_end_notified')->default(false)->after('is_notified');
            });
        }
    }

    public function down(): void
    {
        // Non-destructive policy: tidak menghapus kolom pada database produksi.
    }
};
