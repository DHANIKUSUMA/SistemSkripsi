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
        $missingRole = ! Schema::hasColumn('users', 'role');
        $missingIsActive = ! Schema::hasColumn('users', 'is_active');

        if (! $missingRole && ! $missingIsActive) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($missingRole, $missingIsActive) {
            if ($missingRole) {
                $table->string('role')->default('mahasiswa');
            }

            if ($missingIsActive) {
                $table->boolean('is_active')->default(true);
            }
        });
    }

    /**
     * The columns are required by the current user model.
     */
    public function down(): void {}
};
