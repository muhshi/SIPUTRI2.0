<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('hari_liburs')) {
            Schema::create('hari_liburs', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('nama_libur');
                $table->string('jenis')->default('wfh'); // wfh, kegiatan, cuti_bersama, libur_nasional, lainnya
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive policy: do not drop existing data tables automatically.
    }
};
