<?php

use App\Models\Assignment;
use App\Models\AssignmentSubmissionFile;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Policies\SubmissionFilePolicy;
use App\Services\Group\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('downloads attachments only for authorized staff and active submission participants', function () {
    foreach (['student', 'teacher', 'admin'] as $role) {
        Role::findOrCreate($role);
    }
    $teacher = User::factory()->create()->assignRole('teacher');
    $admin = User::factory()->create()->assignRole('admin');
    $owner = User::factory()->create()->assignRole('student');
    $snapshotMember = User::factory()->create()->assignRole('student');
    $newMember = User::factory()->create()->assignRole('student');
    $unrelated = User::factory()->create()->assignRole('student');

    $course = Course::factory()->forTeacher($teacher)->create();
    $course->students()->attach([$owner->id, $snapshotMember->id, $newMember->id, $unrelated->id]);
    $groups = app(GroupService::class);
    $group = $groups->createGroup($course, 'Project team');
    $groups->addMember($group, $owner);
    $groups->addMember($group, $snapshotMember);
    $assignment = Assignment::factory()->forCourse($course)->forTeacher($teacher)->published()
        ->create(['is_group_assignment' => true]);
    $submission = Submission::factory()->create([
        'assignment_id' => $assignment->id,
        'student_id' => $owner->id,
        'group_id' => $group->id,
        'group_members_snapshot' => ['member_ids' => [$owner->id, $snapshotMember->id]],
    ]);
    $groups->removeMember($group, $snapshotMember);
    $groups->addMember($group, $newMember);

    $version = $submission->versions()->create(['version_number' => 1, 'submitted_at' => now(), 'status' => 'submitted']);
    $bytes = "Student attachment\n";
    $path = 'submissions/attachment.txt';
    Storage::fake('local')->put($path, $bytes);
    $file = $version->files()->create([
        'original_name' => 'report.txt',
        'stored_name' => 'attachment.txt',
        'path' => $path,
        'mime_type' => 'text/plain',
        'size' => strlen($bytes),
    ]);
    $url = "/api/v1/submission-files/{$file->id}/download";

    expect(Gate::getPolicyFor(AssignmentSubmissionFile::class))->toBeInstanceOf(SubmissionFilePolicy::class);

    foreach ([$owner, $snapshotMember, $teacher, $admin] as $user) {
        $response = $this->actingAs($user, 'sanctum')->get($url)
            ->assertOk()->assertDownload('report.txt');
        expect($response->streamedContent())->toBe($bytes);
    }

    $submission->update(['group_members_snapshot' => null]);
    $this->actingAs($newMember, 'sanctum')->getJson($url)->assertForbidden();
    $submission->update(['group_members_snapshot' => ['member_ids' => [$owner->id, $snapshotMember->id]]]);

    $course->students()->updateExistingPivot($owner->id, ['status' => 'suspended']);
    $course->students()->updateExistingPivot($snapshotMember->id, ['status' => 'cancelled']);
    foreach ([$unrelated, $newMember, $owner, $snapshotMember] as $user) {
        $this->actingAs($user, 'sanctum')->getJson($url)->assertForbidden();
    }

    $this->actingAs($admin, 'sanctum')->getJson('/api/v1/submission-files/999999/download')->assertNotFound();
});
