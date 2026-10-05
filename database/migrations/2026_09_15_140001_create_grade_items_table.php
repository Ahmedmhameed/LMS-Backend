<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('grade_categories')->nullOnDelete();
            $table->string('title');
            $table->string('item_type'); // assignment, quiz, manual
            $table->unsignedBigInteger('item_id')->nullable(); // Polymorphic ID (assignment_id or quiz_id)
            $table->decimal('max_points', 8, 2)->default(100.00);
            $table->decimal('weight_percent', 5, 2)->default(0.00);
            $table->boolean('is_hidden')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->index(['course_id', 'item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_items');
    }
};
