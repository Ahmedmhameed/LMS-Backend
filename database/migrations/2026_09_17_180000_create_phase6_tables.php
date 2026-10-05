<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Conversations
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->string('type')->default('direct'); // direct, group, course
            $table->string('title')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['course_id', 'type']);
        });

        // 2. Conversation Participants
        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
            $table->index(['user_id', 'conversation_id']);
        });

        // 3. Messages
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['conversation_id', 'created_at']);
        });

        // 4. Soft deletes & status on forum_threads / forum_posts
        if (! Schema::hasColumn('forum_threads', 'status')) {
            Schema::table('forum_threads', function (Blueprint $table) {
                $table->string('status')->default('open')->after('is_locked'); // open, locked, archived
            });
        }

        if (! Schema::hasColumn('forum_threads', 'deleted_at')) {
            Schema::table('forum_threads', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (! Schema::hasColumn('forum_posts', 'deleted_at')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('forum_posts', 'deleted_at')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasColumn('forum_threads', 'deleted_at')) {
            Schema::table('forum_threads', function (Blueprint $table) {
                $table->dropSoftDeletes();
                $table->dropColumn('status');
            });
        }

        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
    }
};
