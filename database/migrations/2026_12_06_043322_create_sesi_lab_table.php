<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_lab', function (Blueprint $table): void {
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

            $table->date('tanggal_sesi');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('ruang_lab', 120)->nullable();
            $table->text('deskripsi_progres');

            $table->string('nama_file_asli')->nullable();
            $table->string('path_file', 500)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('ukuran_file')->nullable();

            $table->string('status', 32)->default('pending');
            $table->text('catatan_verifikasi')->nullable();

            $table->foreignId('diverifikasi_oleh_dosen_id')
                ->nullable()
                ->constrained('dosen')
                ->nullOnDelete();

            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_id', 'status']);
            $table->index(['mahasiswa_id', 'tanggal_sesi']);
            $table->index(['dosen_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_lab');
    }
};
