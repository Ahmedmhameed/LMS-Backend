<?php

use App\Models\Course;
use App\Models\User;
use App\Services\Admin\Exports\ActivityLogCsvExport;
use App\Services\Admin\Exports\AnalyticsCsvExport;
use App\Services\Admin\Exports\UsersCsvExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('users export preserves the CSV bytes and directory filters', function () {
    $this->travelTo(now()->setDate(2026, 1, 10));
    Role::create(['name' => 'student', 'guard_name' => 'web']);
    Role::create(['name' => 'teacher', 'guard_name' => 'web']);
    User::factory()->create(['name' => 'Match Student', 'email' => 'student@example.test'])->assignRole('student');
    User::factory()->create(['name' => 'Match Teacher'])->assignRole('teacher');
    User::factory()->unverified()->create(['name' => 'Match Unverified'])->assignRole('student');
    User::factory()->create(['name' => 'Match Older', 'created_at' => '2026-01-09'])->assignRole('student');
    User::factory()->create(['name' => 'Other Student'])->assignRole('student');

    $response = TestResponse::fromBaseResponse(app(UsersCsvExport::class)->export([
        'role' => 'student', 'status' => 'verified', 'from' => '2026-01-10', 'to' => '2026-01-10',
    ], 'MATCH'));

    $response->assertHeader('Content-Type', 'text/csv')->assertDownload('users-2026-01-10.csv');
    expect($response->streamedContent())
        ->toBe("Name,Email,Roles,Status,Joined\n\"Match Student\",student@example.test,student,Verified,2026-01-10\n");
});

test('activity log export preserves CSV fields and filters', function () {
    $this->travelTo(now()->setDate(2026, 1, 10)->setTime(12, 0));
    $actor = User::factory()->create(['name' => 'Admin User', 'email' => 'operator@example.test']);
    $course = Course::factory()->create();
    activity('SECURITY')->causedBy($actor)->performedOn($course)->log('Test event');
    activity('CONTENT')->causedBy($actor)->performedOn($course)->log('Test event');
    activity('SECURITY')->causedBy($actor)->performedOn($course)->log('Other action');

    $other = User::factory()->create(['name' => 'Other User', 'email' => 'other@example.test']);
    activity('SECURITY')->causedBy($other)->performedOn($course)->log('Test event');
    activity('SECURITY')->performedOn($course)->log('Test event');

    foreach (['Admin', 'operator@example.test', (string) $actor->id] as $search) {
        $response = TestResponse::fromBaseResponse(app(ActivityLogCsvExport::class)->export([
            'range' => 'custom', 'from' => '2026-01-10', 'to' => '2026-01-10',
            'category' => 'SECURITY', 'action' => 'Test', 'actor' => $search, 'target' => (string) $course->id,
        ]));

        $response->assertHeader('Content-Type', 'text/csv')->assertDownload('activity-log-2026-01-10.csv');
        expect($response->streamedContent())
            ->toBe("Timestamp,Actor,Action,Category,Target,Properties\n\"2026-01-10 12:00:00\",\"Admin User\",\"Test event\",SECURITY,\"Course #{$course->id}\",[]\n");
    }
});

test('analytics export preserves section order and the selected period and course', function () {
    $this->travelTo(now()->setDate(2026, 1, 10));
    User::factory()->create(['created_at' => '2026-01-09']);
    $course = Course::factory()->create(['name' => 'Selected Course']);
    Course::factory()->create(['name' => 'Other Course', 'created_at' => '2026-01-09']);

    $response = TestResponse::fromBaseResponse(app(AnalyticsCsvExport::class)->export([
        'range' => 'custom', 'from' => '2026-01-10', 'to' => '2026-01-10', 'course' => $course->id,
    ]));

    $response->assertHeader('Content-Type', 'text/csv')->assertDownload('analytics-2026-01-10.csv');
    expect(rtrim($response->streamedContent(), "\n"))->toBe(implode("\n", [
        'Metric,Value',
        'Range,"2026-01-10 to 2026-01-10"',
        'Course,'.$course->id,
        '"Total Users",3',
        '"Total Courses",2',
        '"AI-Graded Answers",0',
        '"Teacher Override Rate (%)",0',
        '',
        '"AI Calls by Day",Count',
        '"Jan 10",0',
        '',
        '"Override Rate by Course",AI-Graded,"Rate %"',
        '"Selected Course",0,0',
    ]));
});

test('admin CSV exports neutralize formula cells and preserve normal and numeric values', function () {
    $unsafeName = '=HYPERLINK("example")';
    $actor = User::factory()->create(['name' => $unsafeName]);
    User::factory()->create(['name' => 'Normal Student']);
    Course::factory()->create(['name' => ' +Course']);
    activity('SECURITY')->causedBy($actor)->log("\tAction");

    $readCsv = function ($export): array {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, TestResponse::fromBaseResponse($export)->streamedContent());
        rewind($stream);
        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    };

    $users = $readCsv(app(UsersCsvExport::class)->export([]));
    expect(array_column($users, 0))->toContain("'".$unsafeName, 'Normal Student');

    $logs = $readCsv(app(ActivityLogCsvExport::class)->export(['category' => 'SECURITY']));
    expect(array_column($logs, 1))->toContain("'".$unsafeName);
    expect(array_column($logs, 2))->toContain("'\tAction");

    $analytics = $readCsv(app(AnalyticsCsvExport::class)->export([]));
    expect($analytics)->toContain(["' +Course", '0', '0'], ['Total Courses', '1']);
});

test('CSV cell escaping preserves whitespace and covers all formula indicators', function (string $text) {
    expect(\App\Support\CsvCell::safe($text))->toBe("'".$text);
})->with(['=formula', ' +formula', '-formula', '@formula', "\ttext", " \rtext"]);
