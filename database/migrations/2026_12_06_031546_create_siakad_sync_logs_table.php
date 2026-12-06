<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siakad_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 32)->default('siakad')->index();
            $table->string('sync_type', 64)->index();
            $table->string('status', 32)->index();
            $table->boolean('has_identifier')->default(false);
            $table->unsignedInteger('processed_count')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('unchanged_count')->default(0);
            $table->unsignedInteger('not_found_count')->default(0);
            $table->unsignedInteger('conflict_count')->default(0);
            $table->string('error_code', 64)->nullable();
            $table->text('summary_message')->nullable();
            $table->json('warnings')->nullable();
            $table->foreignId('triggered_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siakad_sync_logs');
    }
};
