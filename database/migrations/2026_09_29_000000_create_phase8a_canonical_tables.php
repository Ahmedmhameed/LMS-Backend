<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. assessments (24 fields)
        Schema::create('assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('legacy_assignment_id')->nullable()->index();
            $table->unsignedBigInteger('legacy_quiz_id')->nullable()->index();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('assessment_type', ['assignment', 'quiz']);
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_until')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->integer('max_attempts')->nullable();
            $table->decimal('passing_score_percent', 5, 2)->nullable();
            $table->enum('grading_policy', ['latest', 'highest', 'average', 'first'])->default('latest');
            $table->boolean('allow_late')->default(false);
            $table->string('late_penalty_type')->nullable();
            $table->decimal('late_penalty_value', 8, 2)->nullable();
            $table->boolean('is_group_assignment')->default(false);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('auto_release')->default(false);
            $table->timestamps();
        });

        // 2. attempts (18 fields)
        Schema::create('attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('legacy_submission_version_id')->nullable()->index();
            $table->unsignedBigInteger('legacy_quiz_attempt_id')->nullable()->index();
            $table->foreignUuid('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->integer('attempt_number');
            $table->enum('status', ['in_progress', 'submitted', 'graded', 'released', 'expired'])->default('in_progress');
            $table->boolean('is_released')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->decimal('total_score_override', 8, 2)->nullable();
            $table->decimal('applied_penalty_points', 8, 2)->nullable();
            $table->json('group_members_snapshot')->nullable();
            $table->timestamps();

            $table->index(['assessment_id', 'student_id']);
            $table->index(['submitted_at', 'attempt_number']);
        });

        // Evolve existing answers table (Legacy compatibility & Canonical Domain)
        Schema::table('answers', function (Blueprint $table) {
            $table->unsignedBigInteger('legacy_assignment_answer_id')->nullable()->index();
            $table->unsignedBigInteger('legacy_quiz_attempt_answer_id')->nullable()->index();
            $table->foreignUuid('attempt_id')->nullable()->constrained('attempts')->cascadeOnDelete();
            $table->decimal('system_score', 8, 2)->nullable();
            $table->enum('status', ['draft', 'submitted', 'pending_ai', 'graded'])->default('draft');
            
            // SQLite workaround for altering constrained columns
            // Instead of directly changing `question_id` to nullable, we will let it be for now 
            // since Laravel handles basic SQLite alterations via schema grammars in later versions.
            $table->unsignedBigInteger('question_id')->nullable()->change();
            
            $table->index(['attempt_id', 'question_id']);
        });



        // 4. ai_evaluations (14 fields)
        Schema::create('ai_evaluations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('legacy_ai_grading_log_id')->nullable()->index();
            $table->foreignId('answer_id')->constrained('answers')->cascadeOnDelete();
            $table->text('prompt_sent')->nullable();
            $table->json('raw_response')->nullable();
            $table->string('model_used')->nullable();
            $table->decimal('score_proposed', 8, 2)->nullable();
            $table->text('feedback_proposed')->nullable();
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->integer('latency_ms')->nullable();
            $table->integer('input_tokens')->nullable();
            $table->integer('output_tokens')->nullable();
            $table->timestamps();
        });

        // 5. content_items (14 fields)
        Schema::create('content_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('legacy_topic_id')->nullable()->index();
            $table->unsignedBigInteger('legacy_lesson_id')->nullable()->index();
            $table->unsignedBigInteger('legacy_resource_id')->nullable()->index();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('title');
            $table->text('body_text')->nullable();
            $table->string('file_path')->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->json('metadata')->nullable();
            $table->enum('type', ['topic', 'lesson', 'resource']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_items');
        Schema::dropIfExists('ai_evaluations');
        Schema::table('answers', function (Blueprint $table) {
            $table->dropForeign(['attempt_id']);
            $table->dropIndex(['attempt_id', 'question_id']);
            $table->dropColumn([
                'legacy_assignment_answer_id',
                'legacy_quiz_attempt_answer_id',
                'attempt_id',
                'system_score',
                'status'
            ]);
            $table->unsignedBigInteger('question_id')->nullable(false)->change();
        });
    }
};
