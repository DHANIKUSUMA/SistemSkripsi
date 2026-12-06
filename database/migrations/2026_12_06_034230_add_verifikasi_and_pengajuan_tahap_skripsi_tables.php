<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->string('tahap_skripsi', 32)
                ->default('bimbingan')
                ->after('aktivitas_terakhir_at')
                ->index();
        });

        Schema::table('draf_revisi', function (Blueprint $table): void {
            $table->text('catatan_revisi')->nullable()->after('catatan');
            $table->foreignId('diverifikasi_oleh_dosen_id')
                ->nullable()
                ->after('catatan_revisi')
                ->constrained('dosen')
                ->nullOnDelete();
            $table->timestamp('tanggal_verifikasi')->nullable()->after('diverifikasi_oleh_dosen_id');
        });

        Schema::create('pengajuan_tahap_skripsi', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->cascadeOnDelete();

            $table->foreignId('pembimbing_skripsi_id')
                ->constrained('pembimbing_skripsi')
                ->restrictOnDelete();

            $table->foreignId('dosen_id')
                ->constrained('dosen')
                ->restrictOnDelete();

            $table->foreignId('draf_revisi_id')
                ->nullable()
                ->constrained('draf_revisi')
                ->nullOnDelete();

            $table->string('tahap', 32);
            $table->string('status', 32)->default('pending');
            $table->text('catatan_mahasiswa')->nullable();
            $table->text('catatan_dosen')->nullable();

            $table->foreignId('diputuskan_oleh_dosen_id')
                ->nullable()
                ->constrained('dosen')
                ->nullOnDelete();

            $table->timestamp('tanggal_pengajuan');
            $table->timestamp('tanggal_keputusan')->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_id', 'tahap', 'status'], 'tahap_mhs_tahap_status_idx');
            $table->index(['dosen_id', 'status'], 'tahap_dosen_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_tahap_skripsi');

        Schema::table('draf_revisi', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('diverifikasi_oleh_dosen_id');
            $table->dropColumn(['catatan_revisi', 'tanggal_verifikasi']);
        });

        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->dropIndex(['tahap_skripsi']);
            $table->dropColumn('tahap_skripsi');
        });
    }
};
