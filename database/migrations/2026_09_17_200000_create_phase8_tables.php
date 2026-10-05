<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->enum('status', ['draft', 'published', 'archived'])->default('published')->after('ai_grading_mode');
            $table->float('completion_min_progress_percent')->default(100.0)->after('status');
            $table->float('completion_min_grade_percent')->nullable()->after('completion_min_progress_percent');
            $table->boolean('certificate_enabled')->default(true)->after('completion_min_grade_percent');
        });

        Schema::table('course_user', function (Blueprint $table) {
            $table->enum('status', ['pending', 'active', 'completed', 'cancelled', 'suspended'])->default('active')->after('user_id');
            $table->timestamp('enrolled_at')->nullable()->after('status');
            $table->timestamp('completed_at')->nullable()->after('enrolled_at');
            $table->foreignId('approved_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
        });

        Schema::create('course_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamp('completed_at');
            $table->float('final_grade_percent')->nullable();
            $table->string('final_letter_grade')->nullable();
            $table->json('requirements_snapshot')->nullable();
            $table->unsignedBigInteger('certificate_id')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'course_id']);
            $table->index(['course_id', 'completed_at']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number')->unique();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('completion_id')->constrained('course_completions')->cascadeOnDelete();
            $table->string('student_name_snapshot');
            $table->string('course_name_snapshot');
            $table->timestamp('issued_at');
            $table->enum('status', ['active', 'revoked'])->default('active');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason')->nullable();
            $table->timestamps();

            $table->index('certificate_number');
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('course_completions');

        Schema::table('course_user', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['status', 'enrolled_at', 'completed_at', 'approved_by']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['status', 'completion_min_progress_percent', 'completion_min_grade_percent', 'certificate_enabled']);
        });
    }
};
