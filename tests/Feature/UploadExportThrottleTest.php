<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('teacher');
    Role::findOrCreate('admin');

    $this->teacher = User::factory()->create()->assignRole('teacher');
    $this->admin = User::factory()->create()->assignRole('admin');

    // Laravel hashes the named throttle bucket as the limiter name plus its key.
    RateLimiter::clear(md5('uploads'.$this->teacher->id));
    RateLimiter::clear(md5('exports'.$this->admin->id));
});

it('allows ten resource uploads and throttles the eleventh', function () {
    Storage::fake('local');
    $course = Course::factory()->forTeacher($this->teacher)->create();
    $module = $course->modules()->create(['title' => 'Documents']);
    $path = "/api/v1/modules/{$module->id}/resources";
    $this->actingAs($this->teacher, 'sanctum');

    $upload = fn () => $this->post($path, [
        'title' => 'Course notes',
        'type' => 'file',
        'file' => UploadedFile::fake()->create('notes.pdf', 1, 'application/pdf'),
    ], ['Accept' => 'application/json']);

    for ($request = 0; $request < 10; $request++) {
        $upload()->assertCreated();
    }

    $upload()->assertTooManyRequests();
    expect($module->resources()->count())->toBe(10);
});

it('allows five admin CSV exports and throttles the sixth', function () {
    $path = '/api/v1/admin/users/export';
    $this->actingAs($this->admin, 'sanctum');

    for ($request = 0; $request < 5; $request++) {
        $this->get($path)->assertOk();
    }

    $this->get($path)->assertTooManyRequests();
});
