<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'program_studi')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('program_studi', 100)
                ->nullable()
                ->after('role')
                ->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'program_studi')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['program_studi']);
            $table->dropColumn('program_studi');
        });
    }
};
