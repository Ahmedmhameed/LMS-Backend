<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Activity Completions
        Schema::create('activity_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('completable_type');
            $table->unsignedBigInteger('completable_id');
            $table->string('status')->default('not_started'); // not_started, in_progress, completed
            $table->timestamp('completed_at')->nullable();
            $table->boolean('is_manual')->default(false);
            $table->timestamps();

            $table->unique(['student_id', 'completable_type', 'completable_id'], 'student_completable_unique');
            $table->index(['course_id', 'student_id']);
        });

        // Add is_required column to resources if not existing
        if (! Schema::hasColumn('resources', 'is_required')) {
            Schema::table('resources', function (Blueprint $table) {
                $table->boolean('is_required')->default(true)->after('is_visible');
            });
        }

        // 2. Announcements & Announcement Reads
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('status')->default('published'); // draft, published, scheduled
            $table->timestamp('published_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['announcement_id', 'student_id']);
        });

        // 3. Forums, Threads & Posts
        Schema::create('forums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
        });

        Schema::create('forum_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_id')->constrained('forums')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        Schema::create('forum_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('forum_threads')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // 4. Manual Course Events
        Schema::create('course_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('event_type')->default('course_event'); // assignment_due, quiz_available, quiz_due, announcement, course_event
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_events');
        Schema::dropIfExists('forum_posts');
        Schema::dropIfExists('forum_threads');
        Schema::dropIfExists('forums');
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
        if (Schema::hasColumn('resources', 'is_required')) {
            Schema::table('resources', function (Blueprint $table) {
                $table->dropColumn('is_required');
            });
        }
        Schema::dropIfExists('activity_completions');
    }
};
