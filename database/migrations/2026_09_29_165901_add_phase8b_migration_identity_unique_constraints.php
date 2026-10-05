<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->verifyNoDuplicates('assessments', 'legacy_assignment_id');
        $this->verifyNoDuplicates('assessments', 'legacy_quiz_id');
        $this->verifyNoDuplicates('attempts', 'legacy_submission_version_id');
        $this->verifyNoDuplicates('attempts', 'legacy_quiz_attempt_id');
        $this->verifyNoDuplicates('answers', 'legacy_quiz_attempt_answer_id');
        $this->verifyNoDuplicates('ai_evaluations', 'legacy_ai_grading_log_id');
        $this->verifyNoDuplicates('content_items', 'legacy_topic_id');
        $this->verifyNoDuplicates('content_items', 'legacy_lesson_id');
        $this->verifyNoDuplicates('content_items', 'legacy_resource_id');

        // Also verify for synthetic answers (where question_id IS NULL)
        $syntheticDups = DB::table('answers')
            ->select('attempt_id')
            ->whereNull('question_id')
            ->groupBy('attempt_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($syntheticDups > 0) {
            throw new \Exception("Cannot apply unique constraint: Found {$syntheticDups} duplicate synthetic answers (multiple question_id=NULL for same attempt_id).");
        }

        Schema::table('assessments', function (Blueprint $table) {
            $table->unique('legacy_assignment_id');
            $table->unique('legacy_quiz_id');
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->unique('legacy_submission_version_id');
            $table->unique('legacy_quiz_attempt_id');
        });

        Schema::table('answers', function (Blueprint $table) {
            $table->unique('legacy_quiz_attempt_answer_id');
        });

        // Partial unique index for assignment synthetic answers (only one question_id=NULL per attempt)
        // This natively protects against multiple synthetic answers per attempt.
        DB::statement('CREATE UNIQUE INDEX answers_attempt_synthetic_unique ON answers (attempt_id) WHERE question_id IS NULL');

        Schema::table('ai_evaluations', function (Blueprint $table) {
            $table->unique('legacy_ai_grading_log_id');
        });

        Schema::table('content_items', function (Blueprint $table) {
            $table->unique('legacy_topic_id');
            $table->unique('legacy_lesson_id');
            $table->unique('legacy_resource_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropUnique(['legacy_resource_id']);
            $table->dropUnique(['legacy_lesson_id']);
            $table->dropUnique(['legacy_topic_id']);
        });

        Schema::table('ai_evaluations', function (Blueprint $table) {
            $table->dropUnique(['legacy_ai_grading_log_id']);
        });

        DB::statement('DROP INDEX IF EXISTS answers_attempt_synthetic_unique');

        Schema::table('answers', function (Blueprint $table) {
            $table->dropUnique(['legacy_quiz_attempt_answer_id']);
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropUnique(['legacy_quiz_attempt_id']);
            $table->dropUnique(['legacy_submission_version_id']);
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropUnique(['legacy_quiz_id']);
            $table->dropUnique(['legacy_assignment_id']);
        });
    }

    protected function verifyNoDuplicates(string $table, string $column): void
    {
        $count = DB::table($table)
            ->select($column)
            ->whereNotNull($column)
            ->groupBy($column)
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($count > 0) {
            throw new \Exception("Cannot apply unique constraint: Found {$count} duplicate values for {$table}.{$column}. Please resolve conflicts before running this migration.");
        }
    }
};
