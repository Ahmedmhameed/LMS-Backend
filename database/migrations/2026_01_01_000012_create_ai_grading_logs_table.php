<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_grading_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_id')->constrained()->cascadeOnDelete();
            $table->text('prompt_sent');
            $table->jsonb('raw_response');
            $table->string('model_used');
            $table->integer('latency_ms')->nullable();
            $table->timestamps();

            $table->index('answer_id');
            $table->index('model_used');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_grading_logs');
    }
};
