<?php

use App\Models\Course;
use App\Models\Forum;
use App\Models\ForumThread;
use App\Models\User;
use App\Notifications\MentionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'teacher']);
    Role::firstOrCreate(['name' => 'student']);

    $this->author = User::factory()->create(['name' => 'Author User', 'email' => 'author@test.com']);
    $this->author->assignRole('teacher');

    $this->targetUser = User::factory()->create(['name' => 'Ahmed', 'email' => 'ahmed@test.com']);
    $this->targetUser->assignRole('student');

    $this->otherUser = User::factory()->create(['name' => 'AhmedKhan', 'email' => 'ahmedkhan@test.com']);
    $this->otherUser->assignRole('student');

    $this->course = Course::create([
        'name' => 'History 101',
        'teacher_id' => $this->author->id,
    ]);

    $this->course->students()->attach($this->targetUser->id);
    $this->course->students()->attach($this->otherUser->id);

    $this->forum = Forum::create([
        'course_id' => $this->course->id,
        'title' => 'General Discussion',
    ]);
});

test('forum post mention matching requires exact handle match and does not notify substring matches', function () {
    Notification::fake();

    $this->actingAs($this->author, 'sanctum')
        ->postJson("/api/v1/forums/{$this->forum->id}/threads", [
            'title' => 'Hello @Ahmed',
            'body' => 'Greeting @Ahmed, welcome to the course!',
        ]);

    // Exact match 'Ahmed' should receive notification
    Notification::assertSentTo($this->targetUser, MentionNotification::class);

    // Substring match 'AhmedKhan' should NOT receive notification
    Notification::assertNotSentTo($this->otherUser, MentionNotification::class);
});
