<?php

use App\Enums\AssignmentStatus;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AiSettingsController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AiQuestionGenerationController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AssignmentPublishController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseEnrollmentController;
use App\Http\Controllers\CurriculumUploadController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradebookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\Teacher\AiDraftReviewController;
use App\Http\Controllers\Teacher\GradeReviewController;
use App\Http\Controllers\TeacherAnalyticsController;
use App\Http\Controllers\TopicController;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes are provided by Laravel Fortify.
|
*/

Route::view('/', 'welcome');
/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::prefix('profile')
        ->name('profile.')
        ->group(function () {

            Route::get('/', [ProfileController::class, 'edit'])
                ->name('edit');

            Route::put('/', [ProfileController::class, 'update'])
                ->name('update');

            Route::put('password', [ProfileController::class, 'updatePassword'])
                ->name('password.update');

            Route::delete('/', [ProfileController::class, 'destroy'])
                ->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    */

    Route::prefix('notifications')
        ->name('notifications.')
        ->group(function () {

            Route::get('/', [NotificationController::class, 'index'])
                ->name('index');

            Route::patch('{notification}/read', [NotificationController::class, 'markAsRead'])
                ->name('read');

            Route::patch('read-all', [NotificationController::class, 'markAllAsRead'])
                ->name('read-all');
        });

    /*
    |--------------------------------------------------------------------------
    | Courses
    |--------------------------------------------------------------------------
    */

    Route::resource('courses', CourseController::class);

    /*
    |--------------------------------------------------------------------------
    | Course Enrollment
    |--------------------------------------------------------------------------
    */

    Route::prefix('courses/{course}')
        ->name('courses.')
        ->group(function () {

            Route::post('/students', [CourseEnrollmentController::class, 'store'])
                ->name('students.store');

            Route::delete('/students/{user}', [CourseEnrollmentController::class, 'destroy'])
                ->name('students.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Topics
    |--------------------------------------------------------------------------
    */

    Route::prefix('courses/{course}')
        ->name('courses.')
        ->group(function () {

            Route::get('/topics', [TopicController::class, 'index'])
                ->name('topics.index');

            Route::post('/topics', [TopicController::class, 'store'])
                ->name('topics.store');
        });

    Route::get('/topics/{topic}', [TopicController::class, 'show'])
        ->name('topics.show');

    Route::get('/topics/{topic}/edit', [TopicController::class, 'edit'])
        ->name('topics.edit');

    Route::put('/topics/{topic}', [TopicController::class, 'update'])
        ->name('topics.update');

    Route::delete('/topics/{topic}', [TopicController::class, 'destroy'])
        ->name('topics.destroy');

    /*
    |--------------------------------------------------------------------------
    | Curriculum Upload
    |--------------------------------------------------------------------------
    */

    Route::post('/topics/{topic}/curriculum', [CurriculumUploadController::class, 'store'])
        ->name('topics.curriculum.store');

    /*
    |--------------------------------------------------------------------------
    | Questions
    |--------------------------------------------------------------------------
    */

    Route::prefix('topics/{topic}')
        ->name('topics.')
        ->group(function () {

            Route::get('/questions', [QuestionController::class, 'index'])
                ->name('questions.index');

            Route::get('/questions/create', [QuestionController::class, 'create'])
                ->name('questions.create');

            Route::post('/questions', [QuestionController::class, 'store'])
                ->name('questions.store');
        });

    Route::get('/questions/{question}', [QuestionController::class, 'show'])
        ->name('questions.show');

    Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])
        ->name('questions.edit');

    Route::put('/questions/{question}', [QuestionController::class, 'update'])
        ->name('questions.update');

    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])
        ->name('questions.destroy');

    /*
    |--------------------------------------------------------------------------
    | Assignments
    |--------------------------------------------------------------------------
    */

    Route::prefix('courses/{course}')
        ->name('courses.')
        ->group(function () {

            Route::get('/assignments', [AssignmentController::class, 'index'])
                ->name('assignments.index');

            Route::get('/assignments/create', [AssignmentController::class, 'create'])
                ->name('assignments.create');

            Route::post('/assignments', [AssignmentController::class, 'store'])
                ->name('assignments.store');
        });

    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])
        ->name('assignments.show');

    Route::get('/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])
        ->name('assignments.edit');

    Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])
        ->name('assignments.update');

    Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])
        ->name('assignments.destroy');

    Route::post('/assignments/{assignment}/publish', [AssignmentPublishController::class, 'store'])
        ->name('assignments.publish');

    /*
    |--------------------------------------------------------------------------
    | Submissions
    |--------------------------------------------------------------------------
    */

    Route::prefix('assignments/{assignment}')
        ->name('assignments.')
        ->group(function () {

            Route::get('/submissions', [SubmissionController::class, 'create'])
                ->name('submissions.create');

            Route::post('/submissions', [SubmissionController::class, 'store'])
                ->name('submissions.store');

            Route::post('/submissions/submit', [SubmissionController::class, 'submit'])
                ->name('submissions.submit');
        });

    Route::get('/submissions/{submission}/results', [SubmissionController::class, 'results'])
        ->name('submissions.results');

    /*
    |--------------------------------------------------------------------------
    | Gradebook
    |--------------------------------------------------------------------------
    */

    Route::get('/assignments/{assignment}/gradebook', [GradebookController::class, 'index'])
        ->name('assignments.gradebook');

    /*
    |--------------------------------------------------------------------------
    | AI Question Generation
    |--------------------------------------------------------------------------
    */

    Route::get('/topics/{topic}/ai/generate', [AiQuestionGenerationController::class, 'create'])
        ->name('topics.ai.generate.create');

    Route::post('/topics/{topic}/ai/generate', [AiQuestionGenerationController::class, 'store'])
        ->name('topics.ai.generate');

    Route::get('/topics/{topic}/ai/questions/review', [AiDraftReviewController::class, 'index'])
        ->name('topics.ai-questions.review')
        ->middleware('role:teacher|admin');

    Route::post('/topics/{topic}/ai/questions/{draft}/approve', [AiDraftReviewController::class, 'approve'])
        ->name('topics.ai-questions.approve')
        ->middleware('role:teacher|admin');

    Route::post('/topics/{topic}/ai/questions/{draft}/reject', [AiDraftReviewController::class, 'reject'])
        ->name('topics.ai-questions.reject')
        ->middleware('role:teacher|admin');

    /*
    |--------------------------------------------------------------------------
    | Grading Review
    |--------------------------------------------------------------------------
    */

    Route::get('/submissions/{submission}/grade', [GradeReviewController::class, 'show'])
        ->name('submissions.grade')
        ->middleware('role:teacher|admin');

    Route::post('/submissions/{submission}/override', [GradeReviewController::class, 'override'])
        ->name('submissions.override')
        ->middleware('role:teacher|admin');

    Route::post('/submissions/{submission}/release', [GradeReviewController::class, 'release'])
        ->name('submissions.release')
        ->middleware('role:teacher|admin');

    /*
    |--------------------------------------------------------------------------
    | Teacher Analytics
    |--------------------------------------------------------------------------
    */

    Route::get('/teacher/analytics', [TeacherAnalyticsController::class, 'index'])
        ->name('teacher.analytics')
        ->middleware('role:teacher|admin');

    /*
    |--------------------------------------------------------------------------
    | Student Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('student')
        ->name('student.')
        ->middleware(['auth', 'verified', 'role:student'])
        ->group(function () {

            Route::get('/assignments', function (Request $request) {
                $user = $request->user();
                $courseIds = $user->enrolledCourses()->pluck('courses.id');

                $assignments = Assignment::query()
                    ->whereIn('course_id', $courseIds)
                    ->where('status', AssignmentStatus::Published->value)
                    ->with([
                        'course',
                        'questions',
                        'submissions' => fn ($q) => $q->where('student_id', $user->id)->with('answers'),
                    ])
                    ->orderBy('due_at')
                    ->get();

                $groups = [
                    'upcoming' => [],
                    'in_progress' => [],
                    'submitted' => [],
                    'graded' => [],
                ];

                foreach ($assignments as $assignment) {
                    $submission = $assignment->submissions->first();

                    if (! $submission) {
                        $groups['upcoming'][] = ['assignment' => $assignment, 'submission' => null];

                        continue;
                    }

                    $status = $submission->status->value;

                    if ($status === 'in_progress') {
                        $groups['in_progress'][] = ['assignment' => $assignment, 'submission' => $submission];
                    } elseif ($status === 'released') {
                        $groups['graded'][] = ['assignment' => $assignment, 'submission' => $submission];
                    } else {
                        $groups['submitted'][] = ['assignment' => $assignment, 'submission' => $submission];
                    }
                }

                return view('dashboard.student.assignments', ['groups' => $groups]);
            })->name('assignments.index');

            Route::get('/grades', function (Request $request) {
                $user = $request->user();

                $submissions = Submission::query()
                    ->where('student_id', $user->id)
                    ->whereNotNull('submitted_at')
                    ->with(['assignment.course', 'answers'])
                    ->orderByDesc('submitted_at')
                    ->get();

                $scored = $submissions->filter(fn ($s) => $s->answers->sum('final_score') > 0);

                $metrics = [
                    'average' => $scored->count() ? round($scored->avg(fn ($s) => $s->answers->sum('final_score')), 1) : null,
                    'completed' => $submissions->count(),
                    'released' => $submissions->where('status', SubmissionStatus::Released->value)->count(),
                ];

                return view('dashboard.student.my-grades-progress', [
                    'submissions' => $submissions,
                    'metrics' => $metrics,
                ]);
            })->name('grades.index');
        });

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->name('admin.')
        ->middleware(['auth', 'verified', 'role:admin'])
        ->group(function () {

            Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/users', [UserController::class, 'index'])
                ->name('users.index');

            Route::get('/users/export', [UserController::class, 'export'])
                ->name('users.export');

            Route::put('/users/{user}', [UserController::class, 'update'])
                ->name('users.update');

            Route::delete('/users/{user}', [UserController::class, 'destroy'])
                ->name('users.destroy');

            Route::get('/ai-settings', [AiSettingsController::class, 'edit'])
                ->name('ai-settings.edit');

            Route::put('/ai-settings', [AiSettingsController::class, 'update'])
                ->name('ai-settings.update');

            Route::get('/analytics', [AnalyticsController::class, 'index'])
                ->name('analytics');

            Route::get('/analytics/export', [AnalyticsController::class, 'export'])
                ->name('analytics.export');

            Route::get('/activity-log', [ActivityLogController::class, 'index'])
                ->name('activity-log');

            Route::get('/activity-log/export', [ActivityLogController::class, 'export'])
                ->name('activity-log.export');
        });

});
