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
        Schema::table('answers', function (Blueprint $table) {
            $table->index('graded_by');
            $table->index(['submission_id', 'graded_by']);
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->index(['assignment_id', 'status']);
            $table->index(['student_id', 'status']);
        });

        Schema::table('ai_grading_logs', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('answers', function (Blueprint $table) {
            $table->dropIndex(['graded_by']);
            $table->dropIndex(['submission_id', 'graded_by']);
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex(['assignment_id', 'status']);
            $table->dropIndex(['student_id', 'status']);
        });

        Schema::table('ai_grading_logs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
        });
    }
};
