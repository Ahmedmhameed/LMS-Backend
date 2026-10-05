<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->enum('type', ['text', 'video', 'audio', 'document', 'link', 'embed', 'mixed'])->default('text');
            $table->integer('order')->default(0);
            $table->enum('status', ['draft', 'published', 'archived'])->default('published');
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_required')->default(true);
            $table->integer('estimated_duration_minutes')->nullable();
            $table->text('video_url')->nullable();
            $table->text('embed_code')->nullable();
            $table->timestamps();

            $table->index(['module_id', 'order']);
            $table->index(['status', 'is_visible']);
        });

        Schema::table('resources', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('module_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['draft', 'published', 'archived'])->default('published')->after('is_required');
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->enum('status', ['draft', 'published', 'archived'])->default('published')->after('is_visible');
        });
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('resources', function (Blueprint $table) {
            $table->dropForeign(['lesson_id']);
            $table->dropColumn(['lesson_id', 'status']);
        });

        Schema::dropIfExists('lessons');
    }
};
