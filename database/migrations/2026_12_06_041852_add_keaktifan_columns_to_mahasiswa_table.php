<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->string('status_keaktifan', 32)
                ->default('aktif')
                ->after('tahap_skripsi')
                ->index();
            $table->unsignedInteger('hari_inaktif')
                ->default(0)
                ->after('status_keaktifan');
            $table->timestamp('status_keaktifan_updated_at')
                ->nullable()
                ->after('hari_inaktif');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table): void {
            $table->dropIndex(['status_keaktifan']);
            $table->dropColumn([
                'status_keaktifan',
                'hari_inaktif',
                'status_keaktifan_updated_at',
            ]);
        });
    }
};
