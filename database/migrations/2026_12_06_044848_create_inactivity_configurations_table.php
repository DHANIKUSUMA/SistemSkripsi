<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inactivity_configurations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warning_days');
            $table->unsignedBigInteger('passive_days');
            $table->timestamps();
        });

        DB::table('inactivity_configurations')->insert([
            'id' => 1,
            'warning_days' => 14,
            'passive_days' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('inactivity_configurations');
    }
};
