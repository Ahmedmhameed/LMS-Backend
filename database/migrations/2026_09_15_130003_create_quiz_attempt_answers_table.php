<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->string('selected_option')->nullable();
            $table->decimal('ai_score', 8, 2)->nullable();
            $table->text('ai_feedback')->nullable();
            $table->decimal('ai_confidence', 5, 2)->nullable();
            $table->decimal('teacher_score', 8, 2)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->decimal('final_score', 8, 2)->default(0.00);
            $table->string('graded_by')->default('system'); // system, ai, teacher
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['quiz_attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answers');
    }
};
