<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->text('answer_text')->nullable();
            $table->string('selected_option')->nullable();
            $table->decimal('ai_score', 5, 2)->nullable();
            $table->text('ai_feedback')->nullable();
            $table->decimal('ai_confidence', 4, 3)->nullable();
            $table->decimal('teacher_score', 5, 2)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('graded_by')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('submission_id');
            $table->index('question_id');
            $table->index('reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
    }
};
