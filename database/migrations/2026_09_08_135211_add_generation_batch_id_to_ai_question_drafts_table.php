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
        Schema::table('ai_question_drafts', function (Blueprint $table) {
            $table->string('generation_batch_id', 64)->nullable()->after('topic_id');
            $table->unsignedInteger('item_index')->nullable()->after('generation_batch_id');

            $table->index('generation_batch_id');
            $table->unique(['generation_batch_id', 'item_index']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_question_drafts', function (Blueprint $table) {
            $table->dropUnique(['generation_batch_id', 'item_index']);
            $table->dropIndex(['generation_batch_id']);
            $table->dropColumn(['generation_batch_id', 'item_index']);
        });
    }
};
