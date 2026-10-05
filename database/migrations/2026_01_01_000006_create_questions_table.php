<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type');
            $table->text('prompt');
            $table->jsonb('options')->nullable();
            $table->string('correct_option')->nullable();
            $table->text('model_answer')->nullable();
            $table->jsonb('rubric')->nullable();
            $table->integer('points')->default(1);
            $table->string('difficulty')->nullable();
            $table->string('source')->default('manual');
            $table->string('status')->default('draft');
            $table->timestamps();

            $table->index('topic_id');
            $table->index('created_by');
            $table->index(['source', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
