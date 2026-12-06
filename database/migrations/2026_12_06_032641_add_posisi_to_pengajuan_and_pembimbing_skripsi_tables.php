<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_pembimbing', function (Blueprint $table): void {
            $table->unsignedTinyInteger('posisi')->default(1)->after('dosen_id');
            $table->index(['mahasiswa_id', 'posisi', 'status'], 'pengajuan_mhs_posisi_status_idx');
        });

        Schema::table('pembimbing_skripsi', function (Blueprint $table): void {
            $table->unsignedTinyInteger('posisi')->default(1)->after('dosen_id');
            $table->unique(['mahasiswa_id', 'posisi']);
            $table->unique(['mahasiswa_id', 'dosen_id']);
            $table->dropUnique(['mahasiswa_id']);
        });
    }

    public function down(): void
    {
        Schema::table('pembimbing_skripsi', function (Blueprint $table): void {
            $table->unique(['mahasiswa_id']);
            $table->dropUnique(['mahasiswa_id', 'posisi']);
            $table->dropUnique(['mahasiswa_id', 'dosen_id']);
            $table->dropColumn('posisi');
        });

        Schema::table('pengajuan_pembimbing', function (Blueprint $table): void {
            $table->dropIndex('pengajuan_mhs_posisi_status_idx');
            $table->dropColumn('posisi');
        });
    }
};
