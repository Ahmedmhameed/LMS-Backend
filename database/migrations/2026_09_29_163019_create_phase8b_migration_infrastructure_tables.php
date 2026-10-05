<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add index on legacy IDs to optimize updateOrCreate during migration retries
        // Note: we'll create the tracking tables first
        Schema::create('migration_runs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('source_domain');
            $table->enum('status', ['running', 'completed', 'failed'])->default('running');
            $table->integer('records_processed')->default(0);
            $table->integer('records_migrated')->default(0);
            $table->integer('records_quarantined')->default(0);
            $table->integer('records_failed')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // The old migration_quarantine might have existed in CanonicalMigrationService
        if (!Schema::hasTable('migration_quarantine')) {
            Schema::create('migration_quarantine', function (Blueprint $table) {
                $table->id();
                $table->foreignId('migration_run_id')->nullable()->constrained('migration_runs')->nullOnDelete();
                $table->string('record_type');
                $table->unsignedBigInteger('legacy_id');
                $table->text('reason');
                $table->json('payload')->nullable();
                $table->integer('retry_count')->default(0);
                $table->enum('status', ['pending', 'retrying', 'resolved', 'failed_permanently'])->default('pending');
                $table->timestamps();

                $table->unique(['record_type', 'legacy_id']);
            });
        } else {
            Schema::table('migration_quarantine', function (Blueprint $table) {
                if (!Schema::hasColumn('migration_quarantine', 'migration_run_id')) {
                    $table->foreignId('migration_run_id')->nullable()->constrained('migration_runs')->nullOnDelete();
                }
                if (!Schema::hasColumn('migration_quarantine', 'payload')) {
                    $table->json('payload')->nullable();
                }
                if (!Schema::hasColumn('migration_quarantine', 'retry_count')) {
                    $table->integer('retry_count')->default(0);
                }
                if (!Schema::hasColumn('migration_quarantine', 'status')) {
                    $table->enum('status', ['pending', 'retrying', 'resolved', 'failed_permanently'])->default('pending');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('migration_quarantine');
        Schema::dropIfExists('migration_runs');
    }
};
