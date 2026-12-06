<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kapasitas_pembimbing', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dosen_id')
                ->unique()
                ->constrained('dosen')
                ->cascadeOnDelete();

            $table->unsignedInteger('kuota_maksimal')->default(0);

            $table->boolean('is_available')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kapasitas_pembimbing');
    }
};
