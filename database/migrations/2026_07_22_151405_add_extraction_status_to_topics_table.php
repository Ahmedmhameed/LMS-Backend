<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->string('extraction_status')->default('pending')->after('curriculum_file_path');
            $table->text('extraction_error')->nullable()->after('extraction_status');
        });
    }

    public function down(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->dropColumn(['extraction_status', 'extraction_error']);
        });
    }
};
