<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add group_members_snapshot and total_score to submissions
        Schema::table('submissions', function (Blueprint $table) {
            $table->json('group_members_snapshot')->nullable()->after('group_id');
            $table->float('total_score')->default(0.0)->after('status');
        });

        // 2. Add criterion_weight to rubric_grade_items
        Schema::table('rubric_grade_items', function (Blueprint $table) {
            $table->float('criterion_weight')->default(1.0)->after('level_name');
        });

        // 3. Unique indexes on assignment_extensions for target uniqueness
        Schema::table('assignment_extensions', function (Blueprint $table) {
            $table->unique(['assignment_id', 'student_id'], 'ext_assignment_student_unique');
            $table->unique(['assignment_id', 'group_id'], 'ext_assignment_group_unique');
        });
    }

    public function down(): void
    {
        Schema::table('assignment_extensions', function (Blueprint $table) {
            $table->dropUnique('ext_assignment_student_unique');
            $table->dropUnique('ext_assignment_group_unique');
        });

        Schema::table('rubric_grade_items', function (Blueprint $table) {
            $table->dropColumn('criterion_weight');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['group_members_snapshot', 'total_score']);
        });
    }
};
