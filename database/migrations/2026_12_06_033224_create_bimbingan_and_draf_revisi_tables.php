<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->timestamp('aktivitas_terakhir_at')
                ->nullable()
                ->after('status_registrasi')
                ->index();
        });

        Schema::create('bimbingan', function (Blueprint $table): void {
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

            $table->date('tanggal_bimbingan');
            $table->string('topik');
            $table->text('keterangan');
            $table->string('status', 32)->default('submitted');
            $table->timestamps();

            $table->index(['mahasiswa_id', 'tanggal_bimbingan']);
            $table->index(['dosen_id', 'tanggal_bimbingan']);
        });

        Schema::create('draf_revisi', function (Blueprint $table): void {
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

            $table->foreignId('bimbingan_id')
                ->nullable()
                ->constrained('bimbingan')
                ->nullOnDelete();

            $table->unsignedInteger('versi');
            $table->string('nama_file_asli');
            $table->string('path_file', 500);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('ukuran_file');
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_unggah');
            $table->string('status', 32)->default('submitted');
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'versi']);
            $table->index(['mahasiswa_id', 'tanggal_unggah']);
            $table->index(['dosen_id', 'tanggal_unggah']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draf_revisi');
        Schema::dropIfExists('bimbingan');

        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->dropIndex(['aktivitas_terakhir_at']);
            $table->dropColumn('aktivitas_terakhir_at');
        });
    }
};
