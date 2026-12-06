<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_pembimbing', function (Blueprint $table) {
            $table->id();

            $table->foreignId('mahasiswa_id')
                ->constrained('mahasiswa')
                ->cascadeOnDelete();

            $table->foreignId('dosen_id')
                ->constrained('dosen')
                ->cascadeOnDelete();

            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
            ])->default('pending');

            $table->text('catatan_mahasiswa')->nullable();

            $table->text('alasan_penolakan')->nullable();

            $table->timestamp('tanggal_pengajuan')->nullable();

            $table->timestamp('tanggal_keputusan')->nullable();

            $table->timestamps();

            $table->index(['mahasiswa_id', 'status']);
            $table->index(['dosen_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_pembimbing');
    }
};
