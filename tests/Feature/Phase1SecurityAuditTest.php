<?php

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Topic;
use App\Models\User;
use App\Services\AI\AIGatewayService;
use App\Services\AI\AiEndpointGuard;
use App\Services\DTOs\GenerationOptions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    foreach (['teacher', 'student', 'admin'] as $role) {
        Role::create(['name' => $role, 'guard_name' => 'web']);
    }
    $this->teacher = User::factory()->create()->assignRole('teacher');
    $this->otherTeacher = User::factory()->create()->assignRole('teacher');
    $this->student = User::factory()->create()->assignRole('student');
    $this->course = Course::factory()->for($this->teacher, 'teacher')->create();
    $this->topic = Topic::factory()->for($this->course)->create();
});

it('returns a reference without internal details for runtime and explicit 500 errors', function () {
    config(['app.debug' => true]);
    Log::spy();
    Route::get('/api/security-test/runtime', fn () => throw new RuntimeException('Internal diagnostic'));
    Route::get('/api/security-test/http', fn () => abort(500, 'Internal diagnostic'));

    foreach (['runtime', 'http'] as $kind) {
        $response = $this->getJson("/api/security-test/{$kind}")
            ->assertStatus(500)
            ->assertJsonPath('message', 'Server Error.')
            ->assertJsonMissingPath('trace')
            ->assertDontSee('Internal diagnostic');
        $reference = $response->json('reference');
        expect($reference)->toBeUuid();
        Log::shouldHaveReceived('error')->withArgs(fn ($message, $context) => $message === 'Request failed.'
            && $context['reference'] === $reference
            && $context['exception']->getMessage() === 'Internal diagnostic')->once();
    }
});

it('hides diagnostics on HTTP 403 and 404', function (int $status, string $message) {
    Route::get('/api/security-test/status', function () use ($status) {
        if ($status === 403) {
            throw new AuthorizationException('Internal diagnostic');
        }

        abort($status, 'Internal diagnostic');
    });
    $this->getJson('/api/security-test/status')->assertStatus($status)->assertExactJson(['message' => $message]);
})->with([[403, 'Forbidden.'], [404, 'Not Found.']]);

it('denies a teacher from creating an assignment in another course', function () {
    $this->actingAs($this->otherTeacher, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/assignments", ['title' => 'Foreign assignment', 'ai_grading_mode' => 'review_required'])
        ->assertForbidden();
});

it('denies an unenrolled or anonymous assignment attempt', function () {
    $assignment = Assignment::factory()->for($this->course)->forTeacher($this->teacher)->published()->create();
    $url = "/api/v1/assignments/{$assignment->id}/attempts";

    $this->postJson($url)->assertUnauthorized();
    $this->actingAs($this->student, 'sanctum')->postJson($url)->assertForbidden();
});

it('denies attempts or completion outside the student course', function () {
    $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/courses/{$this->course->id}/completion/complete")
        ->assertForbidden();
});

it('denies a foreign teacher access to question imports', function (string $operation) {
    $this->actingAs($this->otherTeacher, 'sanctum')
        ->postJson("/api/v1/topics/{$this->topic->id}/questions/import{$operation}")
        ->assertForbidden();
})->with(['', '/preview']);

it('denies saving an answer for a different quiz question', function () {
    $quiz = Quiz::create(['course_id' => $this->course->id, 'teacher_id' => $this->teacher->id, 'title' => 'Quiz']);
    $attempt = QuizAttempt::create([
        'quiz_id' => $quiz->id, 'student_id' => $this->student->id, 'attempt_number' => 1,
        'status' => 'in_progress', 'started_at' => now(), 'expires_at' => now()->addHour(),
    ]);
    $question = Question::factory()->create();

    $this->actingAs($this->student, 'sanctum')
        ->putJson("/api/v1/quiz-attempts/{$attempt->id}/answers/{$question->id}", ['answer_text' => 'Example'])
        ->assertForbidden();
});

it('uses a different credential for the fallback provider or skips it when unconfigured', function (bool $fallbackConfigured) {
    app()->instance(AiEndpointGuard::class, new AiEndpointGuard(fn (string $host) => in_array($host, ['api.openai.com', 'api.anthropic.com'], true) ? ['93.184.216.34'] : []));
    config([
        'ai.defaults.primary_model' => 'gpt-4o',
        'ai.defaults.fallback_model' => 'claude-3-haiku',
        'ai.defaults.max_retries' => 2,
        'services.openai.api_key' => 'fixture-primary',
        'services.anthropic.api_key' => $fallbackConfigured ? 'fixture-fallback' : '',
    ]);
    Log::spy();
    $completion = ['choices' => [['message' => ['content' => ['questions' => []]]]]];
    Http::fake([
        'api.openai.com/*' => $fallbackConfigured
            ? Http::sequence()->pushStatus(500)
            : Http::sequence()->pushStatus(500)->push($completion),
        'api.anthropic.com/*' => Http::response($completion),
    ]);

    expect(app(AIGatewayService::class)->generateQuestions($this->topic, new GenerationOptions))->toBe([]);
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer fixture-primary')
        && parse_url($request->url(), PHP_URL_HOST) === 'api.openai.com');
    Http::assertNotSent(fn (Request $request) => parse_url($request->url(), PHP_URL_HOST) === 'api.anthropic.com'
        && ! $request->hasHeader('Authorization', 'Bearer fixture-fallback'));
    if ($fallbackConfigured) {
        Http::assertSent(fn (Request $request) => parse_url($request->url(), PHP_URL_HOST) === 'api.anthropic.com');
    } else {
        Http::assertNotSent(fn (Request $request) => parse_url($request->url(), PHP_URL_HOST) === 'api.anthropic.com');
        Log::shouldHaveReceived('warning')->with('Skipping AI provider without credentials.', ['provider' => 'anthropic'])->once();
    }
})->with([true, false]);

it('rejects legacy curriculum documents on the API', function () {
    $url = "/api/v1/topics/{$this->topic->id}/curriculum";
    $file = UploadedFile::fake()->createWithContent('legacy.DOC', 'Legacy document');

    $this->actingAs($this->otherTeacher, 'sanctum')
        ->postJson($url, ['curriculum_file' => $file])
        ->assertForbidden();
    $this->actingAs($this->teacher, 'sanctum')
        ->postJson($url, ['curriculum_file' => $file])
        ->assertUnprocessable()
        ->assertJsonPath('errors.curriculum_file.0', 'Legacy .doc files are not supported. Upload a .docx, .pdf, or .txt file.');
});

it('rejects legacy and mismatched assignment uploads by inspecting content', function (string $name, string $message) {
    $assignment = Assignment::factory()->for($this->course)->forTeacher($this->teacher)->published()
        ->create(['allowed_file_types' => ['.pdf'], 'due_at' => now()->addDay()]);
    $this->course->students()->attach($this->student);

    $tempFile = UploadedFile::fake()->createWithContent($name, 'Plain text only.');
    $file = new UploadedFile($tempFile->getPathname(), $name, 'application/pdf', UPLOAD_ERR_OK, true);
    $this->actingAs($this->student, 'sanctum')
        ->postJson("/api/v1/assignments/{$assignment->id}/attempts", ['files' => [$file]])
        ->assertUnprocessable()
        ->assertJsonPath('message', $message);
})->with([
    ['legacy.doc', 'Legacy .doc files are not supported. Upload a file in an allowed format.'],
    ['spoofed.pdf', 'The submission file content does not match an allowed file type.'],
]);

it('rejects legacy resource uploads and denies uploads by outsiders', function (string $target) {
    $module = Module::create(['course_id' => $this->course->id, 'title' => 'Module']);
    $lesson = Lesson::create(['module_id' => $module->id, 'title' => 'Lesson']);
    $subject = $target === 'modules' ? $module : $lesson;
    $url = "/api/v1/{$target}/{$subject->id}/resources";
    $payload = ['title' => 'File', 'type' => 'file', 'file' => UploadedFile::fake()->create('legacy.doc')];

    $this->actingAs($this->otherTeacher, 'sanctum')->postJson($url, $payload)->assertForbidden();
    $this->actingAs($this->teacher, 'sanctum')->postJson($url, $payload)->assertUnprocessable()
        ->assertJsonPath('errors.file.0', 'Legacy .doc files are not supported. Upload a .docx file instead.');
})->with(['modules', 'lessons']);

it('rejects assigning a student as the course teacher on create or update', function (string $method) {
    $path = $method === 'POST' ? '/api/v1/courses' : "/api/v1/courses/{$this->course->id}";
    $this->actingAs($this->teacher, 'sanctum')->json($method, $path, [
        'name' => 'Course',
        'ai_grading_mode' => 'review_required',
        'teacher_id' => $this->student->id,
    ])->assertForbidden();
})->with(['POST', 'PUT']);
