<?php

use App\Models\Course;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('unauthenticated user cannot search users', function () {
    $response = $this->getJson('/api/v1/users/search?q=alice');

    $response->assertStatus(401);
});

test('authenticated user requires search term q and validates length and per_page limits', function () {
    $user = User::factory()->create();

    // Missing q
    $this->actingAs($user)->getJson('/api/v1/users/search')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['q']);

    // Empty q after trim
    $this->actingAs($user)->getJson('/api/v1/users/search?q=%20%20')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['q']);

    // Too long q (>100 chars)
    $longQuery = str_repeat('a', 101);
    $this->actingAs($user)->getJson('/api/v1/users/search?q=' . $longQuery)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['q']);

    // Excessive per_page (>50)
    $this->actingAs($user)->getJson('/api/v1/users/search?q=test&per_page=100')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['per_page']);
});

test('whitespace in query is trimmed properly', function () {
    $student1 = User::factory()->create(['name' => 'Alice Smith']);
    $student2 = User::factory()->create(['name' => 'Bob Jones']);

    $course = Course::factory()->create();
    $course->students()->attach([$student1->id, $student2->id]);

    $response = $this->actingAs($student1)->getJson('/api/v1/users/search?q=%20%20Bob%20%20');

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => 'Bob Jones']);
});

test('user can search for eligible users sharing a course', function () {
    $student1 = User::factory()->create(['name' => 'Alice Smith', 'email' => 'alice@example.com']);
    $student2 = User::factory()->create(['name' => 'Bob Jones', 'email' => 'bob@example.com']);
    $unrelatedUser = User::factory()->create(['name' => 'Alice Brown', 'email' => 'alice.brown@example.com']);

    $course = Course::factory()->create();
    $course->students()->attach([$student1->id, $student2->id]);

    // Search by name
    $response = $this->actingAs($student1)->getJson('/api/v1/users/search?q=bob');
    $response->assertStatus(200)
        ->assertJsonFragment(['email' => 'bob@example.com']);

    // Unrelated user with matching name 'Alice' is not in course, and self 'Alice' is excluded
    $responseSearchAlice = $this->actingAs($student1)->getJson('/api/v1/users/search?q=alice');
    $responseSearchAlice->assertStatus(200)
        ->assertJsonMissing(['email' => 'alice@example.com'])
        ->assertJsonMissing(['email' => 'alice.brown@example.com']);
});

test('student can search teacher of enrolled course', function () {
    $teacher = User::factory()->create(['name' => 'Professor Oak', 'email' => 'oak@example.com']);
    $student = User::factory()->create(['name' => 'Ash Ketchum', 'email' => 'ash@example.com']);

    $course = Course::factory()->create(['teacher_id' => $teacher->id]);
    $course->students()->attach($student->id);

    $response = $this->actingAs($student)->getJson('/api/v1/users/search?q=oak');

    $response->assertStatus(200)
        ->assertJsonFragment(['email' => 'oak@example.com']);
});

test('user can search for eligible users sharing a group', function () {
    $user1 = User::factory()->create(['name' => 'Charlie Day']);
    $user2 = User::factory()->create(['name' => 'Dennis Reynolds']);

    $course = Course::factory()->create();
    $group = Group::create(['course_id' => $course->id, 'name' => 'Test Group']);
    $group->members()->attach([$user1->id, $user2->id]);

    $response = $this->actingAs($user1)->getJson('/api/v1/users/search?q=dennis');

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => 'Dennis Reynolds']);
});

test('admin can search across all users in system', function () {
    Role::create(['name' => 'admin', 'guard_name' => 'web']);

    $admin = User::factory()->create(['name' => 'Admin User']);
    $admin->assignRole('admin');

    $unrelatedUser = User::factory()->create(['name' => 'Isolated User', 'email' => 'isolated@example.com']);

    $response = $this->actingAs($admin)->getJson('/api/v1/users/search?q=isolated');

    $response->assertStatus(200)
        ->assertJsonFragment(['email' => 'isolated@example.com']);
});

test('search serialization excludes sensitive user fields', function () {
    $student1 = User::factory()->create(['name' => 'Alice Smith']);
    $student2 = User::factory()->create(['name' => 'Bob Jones']);

    $course = Course::factory()->create();
    $course->students()->attach([$student1->id, $student2->id]);

    $response = $this->actingAs($student1)->getJson('/api/v1/users/search?q=bob');

    $response->assertStatus(200);
    $data = $response->json('data');

    expect($data)->toHaveCount(1);
    expect($data[0])->toHaveKeys(['id', 'name', 'email']);
    expect($data[0])->not->toHaveKey('password');
    expect($data[0])->not->toHaveKey('remember_token');
});
