<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Course Groups
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['group_id', 'user_id']);
        });

        // 2. Rubrics Structure
        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('assignments')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_id')->constrained('rubrics')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->float('weight')->default(1.0);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        Schema::create('rubric_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criterion_id')->constrained('rubric_criteria')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->float('points')->default(0.0);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        // 3. Extend Assignments table
        Schema::table('assignments', function (Blueprint $table) {
            $table->boolean('allow_late')->default(false)->after('due_at');
            $table->integer('grace_period_minutes')->default(0)->after('allow_late');
            $table->string('late_penalty_type')->default('none')->after('grace_period_minutes'); // none, percentage_per_period, fixed_points_per_period
            $table->decimal('late_penalty_value', 8, 2)->default(0)->after('late_penalty_type');
            $table->integer('penalty_period_minutes')->default(1440)->after('late_penalty_value'); // default 24h
            $table->integer('maximum_late_minutes')->nullable()->after('penalty_period_minutes');

            $table->integer('max_attempts')->default(1)->after('maximum_late_minutes');
            $table->boolean('allow_resubmission')->default(false)->after('max_attempts');
            $table->boolean('resubmission_after_grading')->default(true)->after('allow_resubmission');
            $table->string('grading_policy')->default('latest_grade')->after('resubmission_after_grading'); // latest_grade, highest_grade, teacher_selected

            $table->boolean('is_group_assignment')->default(false)->after('grading_policy');
            $table->json('allowed_file_types')->nullable()->after('is_group_assignment');
            $table->integer('max_file_size_mb')->default(20)->after('allowed_file_types');
            $table->integer('max_files_count')->default(5)->after('max_file_size_mb');
            $table->foreignId('rubric_id')->nullable()->after('max_files_count')->constrained('rubrics')->nullOnDelete();
        });

        // 4. Extensions
        Schema::create('assignment_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('groups')->cascadeOnDelete();
            $table->dateTime('extended_due_at');
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 5. Submission Versions & Files
        Schema::create('assignment_submission_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->integer('version_number');
            $table->longText('submission_text')->nullable();
            $table->dateTime('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->integer('late_duration_minutes')->default(0);
            $table->float('applied_penalty_points')->default(0.0);
            $table->string('status')->default('submitted');
            $table->timestamps();

            $table->unique(['submission_id', 'version_number']);
        });

        Schema::create('assignment_submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_version_id')->constrained('assignment_submission_versions')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('checksum')->nullable();
            $table->timestamps();
        });

        // 6. Rubric Grading (Historical Snapshot Storage)
        Schema::create('rubric_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('submission_version_id')->nullable()->constrained('assignment_submission_versions')->cascadeOnDelete();
            $table->foreignId('rubric_id')->constrained('rubrics')->cascadeOnDelete();
            $table->float('total_score')->default(0.0);
            $table->foreignId('graded_by')->constrained('users')->cascadeOnDelete();
            $table->dateTime('graded_at');
            $table->timestamps();
        });

        Schema::create('rubric_grade_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_grade_id')->constrained('rubric_grades')->cascadeOnDelete();
            $table->foreignId('criterion_id')->nullable()->constrained('rubric_criteria')->nullOnDelete();
            $table->foreignId('level_id')->nullable()->constrained('rubric_levels')->nullOnDelete();
            $table->string('criterion_name');
            $table->string('level_name');
            $table->float('points_awarded')->default(0.0);
            $table->text('feedback')->nullable();
            $table->timestamps();
        });

        // 7. Extend Submissions table
        Schema::table('submissions', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->after('student_id')->constrained('groups')->nullOnDelete();
            $table->foreignId('active_version_id')->nullable()->after('group_id')->constrained('assignment_submission_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropForeign(['group_id']);
            $table->dropForeign(['active_version_id']);
            $table->dropColumn(['group_id', 'active_version_id']);
        });

        Schema::dropIfExists('rubric_grade_items');
        Schema::dropIfExists('rubric_grades');
        Schema::dropIfExists('assignment_submission_files');
        Schema::dropIfExists('assignment_submission_versions');
        Schema::dropIfExists('assignment_extensions');

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['rubric_id']);
            $table->dropColumn([
                'allow_late',
                'grace_period_minutes',
                'late_penalty_type',
                'late_penalty_value',
                'penalty_period_minutes',
                'maximum_late_minutes',
                'max_attempts',
                'allow_resubmission',
                'resubmission_after_grading',
                'grading_policy',
                'is_group_assignment',
                'allowed_file_types',
                'max_file_size_mb',
                'max_files_count',
                'rubric_id',
            ]);
        });

        Schema::dropIfExists('rubric_levels');
        Schema::dropIfExists('rubric_criteria');
        Schema::dropIfExists('rubrics');
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('groups');
    }
};
