<?php

require_once __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

Config::set('app.url', 'http://localhost:8000');

$BASE = 'http://localhost:8000/api/v1';

$results = [];
$passCount = 0;
$failCount = 0;
$skipCount = 0;
$cleanupIds = [];

function r($method, $url, $token = null, $body = null, $files = null)
{
    $opts = ['headers' => ['Accept' => 'application/json']];
    if ($token) {
        $opts['headers']['Authorization'] = 'Bearer '.$token;
    }
    if ($body) {
        $opts['json'] = $body;
    }
    if ($files) {
        $opts['multipart'] = $files;
    }
    $start = microtime(true);
    $response = Http::timeout(15)->send($method, $url, $opts);
    $elapsed = round((microtime(true) - $start) * 1000, 1);

    return [
        'status' => $response->status(),
        'body' => json_decode($response->body(), true),
        'raw' => $response->body(),
        'time_ms' => $elapsed,
        'headers' => $response->headers(),
    ];
}

function record($endpoint, $test, $verdict, $detail = '')
{
    global $results, $passCount, $failCount, $skipCount;
    $results[] = [
        'endpoint' => $endpoint,
        'test' => $test,
        'verdict' => $verdict,
        'detail' => $detail,
    ];
    if ($verdict === 'pass') {
        $passCount++;
    } elseif ($verdict === 'fail') {
        $failCount++;
    } else {
        $skipCount++;
    }
}

function trackCleanup($type, $id)
{
    global $cleanupIds;
    $cleanupIds[] = ['type' => $type, 'id' => $id];
}

function cleanupAll()
{
    global $cleanupIds, $TOKENS;
    foreach ($cleanupIds as $item) {
        $type = $item['type'];
        $id = $item['id'];
        try {
            $token = $TOKENS['teacher'] ?? null;
            if ($type === 'submission') {
                $token = $TOKENS['student'] ?? null;
            }
            if (! $token) {
                continue;
            }
            $url = match ($type) {
                'course' => "$GLOBALS[BASE]/courses/$id",
                'topic' => "$GLOBALS[BASE]/topics/$id",
                'question' => "$GLOBALS[BASE]/questions/$id",
                'assignment' => "$GLOBALS[BASE]/assignments/$id",
                'submission' => "$GLOBALS[BASE]/submissions/$id",
                default => null,
            };
            if ($url) {
                Http::withToken($token)->delete($url);
            }
        } catch (Throwable $e) {
        }
    }
}

register_shutdown_function(function () {
    cleanupAll();
});

echo "=== LMS AI API Audit ===\n";
echo 'Started at '.date('Y-m-d H:i:s')."\n\n";

// Get fresh tokens by logging in
$res = r('POST', "$BASE/auth/login", null, [
    'email' => 'admin@example.com',
    'password' => 'password',
]);
$adminToken = $res['body']['token'] ?? null;
sleep(2);

$res = r('POST', "$BASE/auth/login", null, [
    'email' => 'test@example.com',
    'password' => 'password',
]);
$teacherToken = $res['body']['token'] ?? null;
sleep(2);

$res = r('POST', "$BASE/auth/login", null, [
    'email' => 'student@example.com',
    'password' => 'password',
]);
$studentToken = $res['body']['token'] ?? null;

$TOKENS = [
    'admin' => $adminToken,
    'teacher' => $teacherToken,
    'student' => $studentToken,
];

echo 'Tokens obtained: admin='.($adminToken ? 'yes' : 'no').' teacher='.($teacherToken ? 'yes' : 'no').' student='.($studentToken ? 'yes' : 'no')."\n\n";

// ============================================================
// SECTION 1: AUTH ENDPOINTS
// ============================================================
echo "--- Auth Endpoints ---\n";

$res = r('POST', "$BASE/auth/register", null, [
    'name' => 'Audit User',
    'email' => 'audit-new@test.com',
    'password' => 'password123',
    'password_confirmation' => 'password123',
]);
record('/auth/register', 'Happy path creates user', $res['status'] === 201 ? 'pass' : 'fail',
    "Status: {$res['status']} Body: ".json_encode($res['body']));

$res = r('POST', "$BASE/auth/register", null, [
    'name' => '',
    'email' => 'bad-email',
    'password' => 'short',
]);
record('/auth/register', 'Validation rejects invalid input', $res['status'] === 422 ? 'pass' : 'fail',
    "Status: {$res['status']} Body: ".json_encode($res['body']));

$res = r('POST', "$BASE/auth/login", null, [
    'email' => 'admin@example.com',
    'password' => 'password',
]);
record('/auth/login', 'Admin login returns token', $res['status'] === 200 ? 'pass' : 'fail',
    "Status: {$res['status']} Has token: ".(isset($res['body']['token']) ? 'yes' : 'no'));

$res = r('POST', "$BASE/auth/login", null, [
    'email' => 'admin@example.com',
    'password' => 'wrongpassword',
]);
record('/auth/login', 'Wrong password rejected', $res['status'] === 422 || $res['status'] === 401 ? 'pass' : 'fail',
    "Status: {$res['status']}");

$res = r('GET', "$BASE/auth/me", $adminToken);
record('/auth/me', 'Authenticated user returns profile', $res['status'] === 200 ? 'pass' : 'fail',
    "Status: {$res['status']} Has data: ".(is_array($res['body']) ? 'yes' : 'no'));

$res = r('POST', "$BASE/auth/logout", $adminToken);
record('/auth/logout', 'Logout invalidates token', $res['status'] === 200 ? 'pass' : 'fail',
    "Status: {$res['status']}");

$res = r('GET', "$BASE/auth/me", $adminToken);
record('/auth/me', 'Token invalidated after logout', $res['status'] === 401 ? 'pass' : 'fail',
    "Status: {$res['status']}");

// ============================================================
// SECTION 2: COURSES CRUD
// ============================================================
echo "\n--- Courses CRUD ---\n";

$res = r('GET', "$BASE/courses", $studentToken);
record('/courses', 'Student can list courses', $res['status'] === 200 ? 'pass' : 'fail',
    "Status: {$res['status']}");

$res = r('GET', "$BASE/courses", null);
record('/courses', 'Unauthenticated access rejected', $res['status'] === 401 ? 'pass' : 'fail',
    "Status: {$res['status']}");

$res = r('POST', "$BASE/courses", $teacherToken, [
    'name' => 'Audit Test Course',
    'description' => 'Created by audit script',
]);
record('/courses', 'Teacher can create a course', $res['status'] === 201 ? 'pass' : 'fail',
    "Status: {$res['status']} Body: ".json_encode($res['body']));
if (isset($res['body']['data']['id'])) {
    trackCleanup('course', $res['body']['data']['id']);
}
$auditCourseId = $res['body']['data']['id'] ?? null;

$res = r('POST', "$BASE/courses", $studentToken, [
    'name' => 'Student Should Not Create',
    'description' => 'Test',
]);
record('/courses', 'Student cannot create course', $res['status'] === 403 ? 'pass' : 'fail',
    "Status: {$res['status']}");

if ($auditCourseId) {
    $res = r('GET', "$BASE/courses/$auditCourseId", $studentToken);
    record("/courses/$auditCourseId", 'Student can view a specific course', $res['status'] === 200 ? 'pass' : 'fail',
        "Status: {$res['status']}");

    $res = r('PUT', "$BASE/courses/$auditCourseId", $teacherToken, [
        'name' => 'Audit Test Course Updated',
    ]);
    record("/courses/$auditCourseId", 'Teacher can update own course', $res['status'] === 200 ? 'pass' : 'fail',
        "Status: {$res['status']}");

    $res = r('DELETE', "$BASE/courses/$auditCourseId", $teacherToken);
    record("/courses/$auditCourseId", 'Teacher can delete own course', $res['status'] === 204 ? 'pass' : 'fail',
        "Status: {$res['status']}");
}

// ============================================================
// SECTION 3: TOPICS CRUD
// ============================================================
echo "\n--- Topics CRUD ---\n";

$res = r('GET', "$BASE/courses/1/topics", $studentToken);
record('/topics (index)', 'Student can list course topics', $res['status'] === 200 ? 'pass' : 'fail',
    "Status: {$res['status']}");

$res = r('POST', "$BASE/courses/1/topics", $teacherToken, [
    'title' => 'Audit Test Topic',
    'description' => 'Created by audit script',
]);
record('/topics (store)', 'Teacher can create topic', $res['status'] === 201 ? 'pass' : 'fail',
    "Status: {$res['status']} Body: ".json_encode($res['body']));
if (isset($res['body']['data']['id'])) {
    trackCleanup('topic', $res['body']['data']['id']);
}
$auditTopicId = $res['body']['data']['id'] ?? null;

if ($auditTopicId) {
    $res = r('GET', "$BASE/topics/$auditTopicId", $studentToken);
    record("/topics/$auditTopicId", 'Student can view a topic', $res['status'] === 200 ? 'pass' : 'fail',
        "Status: {$res['status']}");

    $res = r('PUT', "$BASE/topics/$auditTopicId", $teacherToken, [
        'title' => 'Audit Test Topic Updated',
    ]);
    record("/topics/$auditTopicId", 'Teacher can update topic', $res['status'] === 200 ? 'pass' : 'fail',
        "Status: {$res['status']}");

    $res = r('DELETE', "$BASE/topics/$auditTopicId", $teacherToken);
    record("/topics/$auditTopicId", 'Teacher can delete topic', $res['status'] === 204 ? 'pass' : 'fail',
        "Status: {$res['status']}");
}

// ============================================================
// SECTION 4: QUESTIONS CRUD
// ============================================================
echo "\n--- Questions CRUD ---\n";

$res = r('GET', "$BASE/topics/1/questions", $studentToken);
record('/questions (index)', 'Student can list topic questions', $res['status'] === 200 ? 'pass' : 'fail',
    "Status: {$res['status']}");

$res = r('POST', "$BASE/topics/1/questions", $teacherToken, [
    'prompt' => 'Audit test question?',
    'type' => 'mcq',
    'points' => 5,
    'options' => ['A', 'B', 'C', 'D'],
    'correct_option' => 'A',
]);
record('/questions (store)', 'Teacher can create question', $res['status'] === 201 ? 'pass' : 'fail',
    "Status: {$res['status']} Body: ".json_encode($res['body']));
if (isset($res['body']['data']['id'])) {
    trackCleanup('question', $res['body']['data']['id']);
}
$auditQuestionId = $res['body']['data']['id'] ?? null;

if ($auditQuestionId) {
    $res = r('GET', "$BASE/questions/$auditQuestionId", $studentToken);
    record("/questions/$auditQuestionId", 'Student can view a question', $res['status'] === 200 ? 'pass' : 'fail',
        "Status: {$res['status']}");

    $res = r('PUT', "$BASE/questions/$auditQuestionId", $teacherToken, [
        'prompt' => 'Updated audit test question?',
        'points' => 10,
    ]);
    record("/questions/$auditQuestionId", 'Teacher can update question', $res['status'] === 200 ? 'pass' : 'fail',
        "Status: {$res['status']}");

    $res = r('DELETE', "$BASE/questions/$auditQuestionId", $teacherToken);
    record("/questions/$auditQuestionId", 'Teacher can delete question', $res['status'] === 204 ? 'pass' : 'fail',
        "Status: {$res['status']}");
}

// ============================================================
// DRY RUN SUMMARY
// ============================================================
echo "\n=== Dry Run Summary (Sections 1-4) ===\n";
echo "Pass: $passCount | Fail: $failCount | Skip: $skipCount\n";
echo 'Cleanup items tracked: '.count($cleanupIds)."\n";

foreach ($results as $r) {
    if ($r['verdict'] === 'fail') {
        echo "FAIL: {$r['endpoint']} | {$r['test']} | {$r['detail']}\n";
    }
}

echo 'Done at '.date('Y-m-d H:i:s')."\n";
