<?php

use App\Http\Controllers\Api\V1\ActivityCompletionController as ActivityCompletionApiController;
use App\Http\Controllers\Api\V1\Admin\ActivityLogController as AdminActivityLogApiController;
use App\Http\Controllers\Api\V1\Admin\AiSettingsController as AdminAiSettingsApiController;
use App\Http\Controllers\Api\V1\Admin\AnalyticsController as AdminAnalyticsApiController;
use App\Http\Controllers\Api\V1\Admin\OverviewController as AdminOverviewApiController;
use App\Http\Controllers\Api\V1\Admin\SubmissionController as AdminSubmissionApiController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserApiController;
use App\Http\Controllers\Api\V1\AiDraftController as AiDraftApiController;
use App\Http\Controllers\Api\V1\AiQuestionGenerationController as AiQuestionGenerationApiController;
use App\Http\Controllers\Api\V1\AnalyticsController as AnalyticsApiController;
use App\Http\Controllers\Api\V1\AnnouncementController as AnnouncementApiController;
use App\Http\Controllers\Api\V1\AnswerController as AnswerApiController;
use App\Http\Controllers\Api\V1\AssignmentController as AssignmentApiController;
use App\Http\Controllers\Api\V1\AuthController as AuthApiController;
use App\Http\Controllers\Api\V1\CalendarController as CalendarApiController;
use App\Http\Controllers\Api\V1\CourseController as CourseApiController;
use App\Http\Controllers\Api\V1\CourseEnrollmentController as CourseEnrollmentApiController;
use App\Http\Controllers\Api\V1\CourseEventController as CourseEventApiController;
use App\Http\Controllers\Api\V1\CurriculumUploadController as CurriculumUploadApiController;
use App\Http\Controllers\Api\V1\ForumController as ForumApiController;
use App\Http\Controllers\Api\V1\ForumPostController as ForumPostApiController;
use App\Http\Controllers\Api\V1\ForumThreadController as ForumThreadApiController;
use App\Http\Controllers\Api\V1\GradebookController as GradebookApiController;
use App\Http\Controllers\Api\V1\GradeReviewController as GradeReviewApiController;
use App\Http\Controllers\Api\V1\ModuleController as ModuleApiController;
use App\Http\Controllers\Api\V1\NotificationController as NotificationApiController;
use App\Http\Controllers\Api\V1\PasswordRecoveryController;
use App\Http\Controllers\Api\V1\QuestionController as QuestionApiController;
use App\Http\Controllers\Api\V1\QuizAttemptController as QuizAttemptApiController;
use App\Http\Controllers\Api\V1\QuizAttemptAnswerController as QuizAttemptAnswerApiController;
use App\Http\Controllers\Api\V1\QuizController as QuizApiController;
use App\Http\Controllers\Api\V1\ResourceController as ResourceApiController;
use App\Http\Controllers\Api\V1\SelfEnrollmentController as SelfEnrollmentApiController;
use App\Http\Controllers\Api\V1\SubmissionController as SubmissionApiController;
use App\Http\Controllers\Api\V1\TopicController as TopicApiController;
use App\Http\Controllers\Api\V1\AssignmentExtensionController as AssignmentExtensionApiController;
use App\Http\Controllers\Api\V1\BulkEnrollmentController as BulkEnrollmentApiController;
use App\Http\Controllers\Api\V1\GroupController as GroupApiController;
use App\Http\Controllers\Api\V1\QuestionImportExportController as QuestionImportExportApiController;
use App\Http\Controllers\Api\V1\RubricController as RubricApiController;
use App\Http\Controllers\Api\V1\SubmissionFileController as SubmissionFileApiController;
use App\Http\Controllers\Api\V1\SubmissionVersionController as SubmissionVersionApiController;
use App\Http\Controllers\Api\V1\ConversationController as ConversationApiController;
use App\Http\Controllers\Api\V1\LessonController as LessonApiController;
use App\Http\Controllers\Api\V1\CourseCompletionController as CourseCompletionApiController;
use App\Http\Controllers\Api\V1\CertificateController as CertificateApiController;
use App\Http\Controllers\Api\V1\ProfileController as ProfileApiController;
use App\Http\Controllers\Api\V1\BlockController as BlockApiController;
use App\Http\Controllers\Api\V1\UserSearchController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', function () {
        try {
            DB::connection()->selectOne('SELECT 1');
            $connected = true;
        } catch (\Exception) {
            $connected = false;
        }

        return response()->json(['name' => config('app.name'), 'database' => $connected], $connected ? 200 : 503);
    })->name('api.health');

    Route::post('auth/login', [AuthApiController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('api.auth.login');

    Route::post('auth/register', [AuthApiController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('api.auth.register');

    Route::post('auth/forgot-password', [PasswordRecoveryController::class, 'sendLink'])
        ->middleware('throttle:5,1,forgot-password:')
        ->name('api.auth.forgot-password');

    Route::post('auth/reset-password', [PasswordRecoveryController::class, 'reset'])
        ->middleware('throttle:5,1,reset-password:')
        ->name('api.auth.reset-password');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthApiController::class, 'logout'])
            ->name('api.auth.logout');

        Route::get('auth/me', [AuthApiController::class, 'me'])
            ->name('api.auth.me');

        Route::get('profile', [ProfileApiController::class, 'show'])
            ->name('api.profile.show');

        Route::put('profile', [ProfileApiController::class, 'update'])
            ->name('api.profile.update');

        Route::get('courses', [CourseApiController::class, 'index'])
            ->name('api.courses.index');

        Route::get('student/courses', [CourseApiController::class, 'studentIndex'])
            ->middleware('role:student')
            ->name('api.student.courses.index');

        Route::get('teacher/courses', [CourseApiController::class, 'teacherIndex'])
            ->middleware('role:teacher|admin')
            ->name('api.teacher.courses.index');

        Route::post('courses', [CourseApiController::class, 'store'])
            ->name('api.courses.store');

        Route::get('courses/{course}', [CourseApiController::class, 'show'])
            ->name('api.courses.show');

        Route::put('courses/{course}', [CourseApiController::class, 'update'])
            ->name('api.courses.update');

        Route::delete('courses/{course}', [CourseApiController::class, 'destroy'])
            ->name('api.courses.destroy');

        Route::prefix('courses/{course}')->group(function () {
            Route::get('topics', [TopicApiController::class, 'index'])
                ->name('api.topics.index');

            Route::post('topics', [TopicApiController::class, 'store'])
                ->name('api.topics.store');

            Route::get('modules', [ModuleApiController::class, 'index'])
                ->name('api.modules.index');

            Route::post('modules', [ModuleApiController::class, 'store'])
                ->middleware('role:teacher|admin')
                ->name('api.modules.store');

            Route::post('modules/reorder', [ModuleApiController::class, 'reorder'])
                ->middleware('role:teacher|admin')
                ->name('api.modules.reorder');

            Route::post('enrollment-code', [SelfEnrollmentApiController::class, 'generate'])
                ->middleware('role:teacher|admin')
                ->name('api.enrollment-code.generate');

            Route::get('enrollment-code', [SelfEnrollmentApiController::class, 'showCode'])
                ->middleware('role:teacher|admin')
                ->name('api.enrollment-code.show');

            Route::get('quizzes', [QuizApiController::class, 'index'])
                ->name('api.quizzes.index');

            Route::post('quizzes', [QuizApiController::class, 'store'])
                ->middleware('role:teacher|admin')
                ->name('api.quizzes.store');

            Route::get('gradebook', [GradebookApiController::class, 'teacherMatrix'])
                ->middleware('role:teacher|admin')
                ->name('api.gradebook.matrix');

            Route::get('gradebook/me', [GradebookApiController::class, 'studentView'])
                ->middleware('role:student')
                ->name('api.gradebook.student');

            Route::post('grade-categories', [GradebookApiController::class, 'storeCategory'])
                ->middleware('role:teacher|admin')
                ->name('api.grade-categories.store');

            Route::get('assignments', [AssignmentApiController::class, 'index'])
                ->name('api.assignments.index');

            Route::post('assignments', [AssignmentApiController::class, 'store'])
                ->name('api.assignments.store');

            Route::post('students', [CourseEnrollmentApiController::class, 'store'])
                ->name('api.enrollments.store');

            Route::delete('students/{user}', [CourseEnrollmentApiController::class, 'destroy'])
                ->name('api.enrollments.destroy');

            // Phase 3 Course Routes
            Route::get('announcements', [AnnouncementApiController::class, 'index'])
                ->name('api.announcements.index');
            Route::post('announcements', [AnnouncementApiController::class, 'store'])
                ->name('api.announcements.store');

            Route::get('forums', [ForumApiController::class, 'index'])
                ->name('api.forums.index');
            Route::post('forums', [ForumApiController::class, 'store'])
                ->name('api.forums.store');
            Route::get('forums/search', [ForumApiController::class, 'search'])
                ->name('api.forums.search');

            Route::get('progress', [ActivityCompletionApiController::class, 'courseProgress'])
                ->name('api.progress.course');
            Route::get('progress/students', [ActivityCompletionApiController::class, 'teacherStudentsProgress'])
                ->middleware('role:teacher|admin')
                ->name('api.progress.students');

            Route::post('events', [CourseEventApiController::class, 'store'])
                ->middleware('role:teacher|admin')
                ->name('api.events.store');
        });

        Route::get('topics/{topic}', [TopicApiController::class, 'show'])
            ->name('api.topics.show');

        Route::post('enroll/self', [SelfEnrollmentApiController::class, 'enroll'])
            ->middleware('role:student')
            ->name('api.enroll.self');

        Route::post('courses/{course}/join', [SelfEnrollmentApiController::class, 'join'])
            ->middleware('role:student')
            ->name('api.courses.join');

        Route::get('modules/{module}', [ModuleApiController::class, 'show'])
            ->name('api.modules.show');

        Route::put('modules/{module}', [ModuleApiController::class, 'update'])
            ->middleware('role:teacher|admin')
            ->name('api.modules.update');

        Route::delete('modules/{module}', [ModuleApiController::class, 'destroy'])
            ->middleware('role:teacher|admin')
            ->name('api.modules.destroy');

        Route::prefix('modules/{module}')->group(function () {
            Route::get('lessons', [LessonApiController::class, 'index'])
                ->name('api.lessons.index');

            Route::post('lessons', [LessonApiController::class, 'store'])
                ->middleware('role:teacher|admin')
                ->name('api.lessons.store');

            Route::post('lessons/reorder', [LessonApiController::class, 'reorder'])
                ->middleware('role:teacher|admin')
                ->name('api.lessons.reorder');

            Route::post('resources', [ResourceApiController::class, 'store'])
                ->middleware('role:teacher|admin')
                ->middleware('throttle:uploads')
                ->name('api.resources.store');
        });

        Route::get('lessons/{lesson}', [LessonApiController::class, 'show'])
            ->name('api.lessons.show');

        Route::put('lessons/{lesson}', [LessonApiController::class, 'update'])
            ->middleware('role:teacher|admin')
            ->name('api.lessons.update');

        Route::delete('lessons/{lesson}', [LessonApiController::class, 'destroy'])
            ->middleware('role:teacher|admin')
            ->name('api.lessons.destroy');

        Route::post('lessons/{lesson}/publish', [LessonApiController::class, 'publish'])
            ->middleware('role:teacher|admin')
            ->name('api.lessons.publish');

        Route::post('lessons/{lesson}/unpublish', [LessonApiController::class, 'unpublish'])
            ->middleware('role:teacher|admin')
            ->name('api.lessons.unpublish');

        Route::post('lessons/{lesson}/resources', [ResourceApiController::class, 'storeForLesson'])
            ->middleware('role:teacher|admin')
            ->middleware('throttle:uploads')
            ->name('api.lessons.resources.store');

        Route::post('lessons/{lesson}/complete', [LessonApiController::class, 'complete'])
            ->middleware('role:student')
            ->name('api.lessons.complete');

        Route::get('lessons/{lesson}/navigation', [LessonApiController::class, 'navigation'])
            ->name('api.lessons.navigation');

        Route::get('resources/{resource}', [ResourceApiController::class, 'show'])
            ->name('api.resources.show');

        Route::put('resources/{resource}', [ResourceApiController::class, 'update'])
            ->middleware('role:teacher|admin')
            ->name('api.resources.update');

        Route::delete('resources/{resource}', [ResourceApiController::class, 'destroy'])
            ->middleware('role:teacher|admin')
            ->name('api.resources.destroy');

        Route::get('resources/{resource}/download', [ResourceApiController::class, 'download'])
            ->name('api.resources.download');

        Route::get('quizzes/{quiz}', [QuizApiController::class, 'show'])
            ->name('api.quizzes.show');

        Route::post('quizzes/{quiz}/publish', [QuizApiController::class, 'publish'])
            ->middleware('role:teacher|admin')
            ->name('api.quizzes.publish');

        Route::post('quizzes/{quiz}/questions', [QuizApiController::class, 'attachQuestion'])
            ->middleware('role:teacher|admin')
            ->name('api.quizzes.questions.attach');

        Route::delete('quizzes/{quiz}', [QuizApiController::class, 'destroy'])
            ->middleware('role:teacher|admin')
            ->name('api.quizzes.destroy');

        Route::post('quizzes/{quiz}/start', [QuizAttemptApiController::class, 'start'])
            ->middleware('role:student')
            ->name('api.quizzes.start');

        Route::get('quizzes/{quiz}/active-attempt', [QuizAttemptApiController::class, 'active'])
            ->middleware('role:student')
            ->name('api.quizzes.active-attempt');

        Route::get('quiz-attempts/{attempt}', [QuizAttemptApiController::class, 'show'])
            ->name('api.quiz-attempts.show');

        Route::put('quiz-attempts/{attempt}/answers/{question}', [QuizAttemptApiController::class, 'saveAnswer'])
            ->middleware('role:student')
            ->name('api.quiz-attempts.answers.save');

        Route::post('quiz-attempts/{attempt}/submit', [QuizAttemptApiController::class, 'submit'])
            ->middleware('role:student')
            ->name('api.quiz-attempts.submit');

        Route::post('quiz-attempt-answers/{quizAttemptAnswer}/override', [QuizAttemptAnswerApiController::class, 'override'])
            ->middleware('role:teacher|admin')
            ->name('api.quiz-attempt-answers.override');

        Route::post('grade-items/{item}/override', [GradebookApiController::class, 'overrideGrade'])
            ->middleware('role:teacher|admin')
            ->name('api.grade-items.override');

        Route::put('topics/{topic}', [TopicApiController::class, 'update'])
            ->name('api.topics.update');

        Route::delete('topics/{topic}', [TopicApiController::class, 'destroy'])
            ->name('api.topics.destroy');

        Route::prefix('topics/{topic}')->group(function () {
            Route::get('questions', [QuestionApiController::class, 'index'])
                ->name('api.questions.index');

            Route::post('questions', [QuestionApiController::class, 'store'])
                ->name('api.questions.store');

            Route::post('ai-questions/generate', [AiQuestionGenerationApiController::class, 'store'])
                ->middleware('throttle:ai-generate')
                ->name('api.ai-questions.generate');

            Route::get('ai-questions/drafts', [AiDraftApiController::class, 'index'])
                ->name('api.ai-questions.drafts');

            Route::post('curriculum', [CurriculumUploadApiController::class, 'store'])
                ->middleware('throttle:extract')
                ->name('api.curriculum.store');
        });

        Route::get('questions/{question}', [QuestionApiController::class, 'show'])
            ->name('api.questions.show');

        Route::put('questions/{question}', [QuestionApiController::class, 'update'])
            ->name('api.questions.update');

        Route::delete('questions/{question}', [QuestionApiController::class, 'destroy'])
            ->name('api.questions.destroy');

        Route::get('assignments/{assignment}', [AssignmentApiController::class, 'show'])
            ->name('api.assignments.show');

        Route::put('assignments/{assignment}', [AssignmentApiController::class, 'update'])
            ->name('api.assignments.update');

        Route::delete('assignments/{assignment}', [AssignmentApiController::class, 'destroy'])
            ->name('api.assignments.destroy');

        Route::post('assignments/{assignment}/publish', [AssignmentApiController::class, 'publish'])
            ->name('api.assignments.publish');

        Route::post('assignments/{assignment}/questions', [AssignmentApiController::class, 'attachQuestion'])
            ->name('api.assignments.questions.attach');

        Route::delete('assignments/{assignment}/questions/{question}', [AssignmentApiController::class, 'detachQuestion'])
            ->name('api.assignments.questions.detach');

        Route::get('student/assignments', [AssignmentApiController::class, 'studentIndex'])
            ->middleware('role:student')
            ->name('api.student.assignments.index');

        Route::get('teacher/assignments', [AssignmentApiController::class, 'teacherIndex'])
            ->middleware('role:teacher|admin')
            ->name('api.teacher.assignments.index');

        Route::get('teacher/submissions', [GradeReviewApiController::class, 'teacherIndex'])
            ->middleware('role:teacher|admin')
            ->name('api.teacher.submissions.index');

        Route::prefix('assignments/{assignment}')->group(function () {
            Route::get('submissions', [GradeReviewApiController::class, 'index'])
                ->middleware('role:teacher|admin')
                ->name('api.submissions.index');

            Route::post('submissions', [SubmissionApiController::class, 'store'])
                ->middleware('role:student')
                ->name('api.submissions.store');

            Route::prefix('submissions/{submission}')->group(function () {
                Route::get('answers', [AnswerApiController::class, 'index'])
                    ->name('api.answers.index');

                Route::get('answers/{answer}', [AnswerApiController::class, 'show'])
                    ->name('api.answers.show');

                Route::put('answers/{answer}', [AnswerApiController::class, 'update'])
                    ->middleware('role:teacher|admin')
                    ->name('api.answers.update');
            });
        });

        Route::put('submissions/{submission}/answers', [SubmissionApiController::class, 'updateAnswers'])
            ->middleware('throttle:ai-grade')
            ->middleware('role:student')
            ->name('api.submissions.answers.update');

        Route::post('submissions/{submission}/submit', [SubmissionApiController::class, 'submit'])
            ->middleware('role:student')
            ->name('api.submissions.submit');

        Route::get('student/submissions', [SubmissionApiController::class, 'index'])
            ->middleware('role:student')
            ->name('api.student.submissions.index');

        Route::get('submissions/{submission}/results', [SubmissionApiController::class, 'results'])
            ->name('api.submissions.results');

        Route::get('submissions/{submission}/review', [GradeReviewApiController::class, 'show'])
            ->middleware('role:teacher|admin')
            ->name('api.submissions.review');

        Route::put('answers/{answer}/override', [GradeReviewApiController::class, 'override'])
            ->middleware('role:teacher|admin')
            ->name('api.answers.override');

        Route::get('ai-drafts/{draft}', [AiDraftApiController::class, 'show'])
            ->name('api.ai-drafts.show');

        Route::post('ai-drafts/{draft}/approve', [AiDraftApiController::class, 'approve'])
            ->middleware('role:teacher|admin')
            ->name('api.ai-drafts.approve');

        Route::post('ai-drafts/{draft}/reject', [AiDraftApiController::class, 'reject'])
            ->middleware('role:teacher|admin')
            ->name('api.ai-drafts.reject');

        Route::post('submissions/{submission}/release', [GradeReviewApiController::class, 'release'])
            ->middleware('role:teacher|admin')
            ->name('api.submissions.release');

        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('overview', [AdminOverviewApiController::class, 'index'])
                ->name('api.admin.overview.index');

            Route::get('users', [AdminUserApiController::class, 'index'])
                ->name('api.admin.users.index');

            Route::get('users/export', [AdminUserApiController::class, 'export'])
                ->middleware('throttle:exports')
                ->name('api.admin.users.export');

            Route::get('users/{user}', [AdminUserApiController::class, 'show'])
                ->name('api.admin.users.show');

            Route::put('users/{user}', [AdminUserApiController::class, 'update'])
                ->name('api.admin.users.update');

            Route::delete('users/{user}', [AdminUserApiController::class, 'destroy'])
                ->name('api.admin.users.destroy');

            Route::get('ai-settings', [AdminAiSettingsApiController::class, 'show'])
                ->name('api.admin.ai-settings.show');

            Route::put('ai-settings', [AdminAiSettingsApiController::class, 'update'])
                ->name('api.admin.ai-settings.update');

            Route::delete('ai-settings/{credential}', [AdminAiSettingsApiController::class, 'deleteCredential'])
                ->whereIn('credential', ['api-key', 'base-url'])
                ->name('api.admin.ai-settings.credentials.delete');

            Route::post('ai-settings/test', [AdminAiSettingsApiController::class, 'testConnection'])
                ->middleware('throttle:5,1')
                ->name('api.admin.ai-settings.test');

            Route::get('analytics/export', [AdminAnalyticsApiController::class, 'export'])
                ->middleware('throttle:exports')
                ->name('api.admin.analytics.export');

            Route::get('analytics', [AdminAnalyticsApiController::class, 'index'])
                ->name('api.admin.analytics.index');

            Route::get('activity-log/export', [AdminActivityLogApiController::class, 'export'])
                ->middleware('throttle:exports')
                ->name('api.admin.activity-log.export');

            Route::get('activity-log', [AdminActivityLogApiController::class, 'index'])
                ->name('api.admin.activity-log.index');

            Route::get('submissions', [AdminSubmissionApiController::class, 'index'])
                ->name('api.admin.submissions.index');
            Route::post('submissions/bulk-release', [AdminSubmissionApiController::class, 'bulkRelease'])
                ->name('api.admin.submissions.bulk-release');
        });

        // Standalone Announcements
        Route::get('announcements/{announcement}', [AnnouncementApiController::class, 'show'])
            ->name('api.announcements.show');
        Route::put('announcements/{announcement}', [AnnouncementApiController::class, 'update'])
            ->name('api.announcements.update');
        Route::delete('announcements/{announcement}', [AnnouncementApiController::class, 'destroy'])
            ->name('api.announcements.destroy');
        Route::post('announcements/{announcement}/read', [AnnouncementApiController::class, 'markAsRead'])
            ->name('api.announcements.read');

        // Standalone Forums, Threads, Posts
        Route::get('forums/{forum}', [ForumApiController::class, 'show'])
            ->name('api.forums.show');
        Route::put('forums/{forum}', [ForumApiController::class, 'update'])
            ->name('api.forums.update');
        Route::delete('forums/{forum}', [ForumApiController::class, 'destroy'])
            ->name('api.forums.destroy');

        Route::get('forums/{forum}/threads', [ForumThreadApiController::class, 'index'])
            ->name('api.threads.index');
        Route::post('forums/{forum}/threads', [ForumThreadApiController::class, 'store'])
            ->name('api.threads.store');

        Route::get('threads/{thread}', [ForumThreadApiController::class, 'show'])
            ->name('api.threads.show');
        Route::delete('threads/{thread}', [ForumThreadApiController::class, 'destroy'])
            ->name('api.threads.destroy');
        Route::post('threads/{thread}/lock', [ForumThreadApiController::class, 'toggleLock'])
            ->name('api.threads.lock');
        Route::post('threads/{thread}/pin', [ForumThreadApiController::class, 'togglePin'])
            ->name('api.threads.pin');
        Route::post('threads/{thread}/archive', [ForumThreadApiController::class, 'archive'])
            ->name('api.threads.archive');

        Route::get('threads/{thread}/posts', [ForumPostApiController::class, 'index'])
            ->name('api.posts.index');
        Route::post('threads/{thread}/posts', [ForumPostApiController::class, 'store'])
            ->name('api.posts.store');
        Route::put('posts/{post}', [ForumPostApiController::class, 'update'])
            ->name('api.posts.update');
        Route::delete('posts/{post}', [ForumPostApiController::class, 'destroy'])
            ->name('api.posts.destroy');

        // Messaging Conversations
        Route::get('conversations', [ConversationApiController::class, 'index'])
            ->name('api.conversations.index');
        Route::post('conversations', [ConversationApiController::class, 'store'])
            ->name('api.conversations.store');
        Route::get('conversations/{conversation}', [ConversationApiController::class, 'show'])
            ->name('api.conversations.show');
        Route::get('conversations/{conversation}/messages', [ConversationApiController::class, 'messages'])
            ->name('api.conversations.messages');
        Route::post('conversations/{conversation}/messages', [ConversationApiController::class, 'sendMessage'])
            ->middleware('throttle:60,1')
            ->name('api.conversations.messages.send');
        Route::post('conversations/{conversation}/read', [ConversationApiController::class, 'markRead'])
            ->name('api.conversations.read');
        Route::delete('messages/{message}', [ConversationApiController::class, 'deleteMessage'])
            ->name('api.messages.destroy');

        // User Blocking
        Route::post('users/{user}/block', [BlockApiController::class, 'store'])
            ->name('api.users.block.store');
        Route::delete('users/{user}/block', [BlockApiController::class, 'destroy'])
            ->name('api.users.block.destroy');

        // User Search
        Route::get('users/search', [UserSearchController::class, 'search'])
            ->name('api.users.search');

        // Progress Toggle
        Route::post('completions/toggle', [ActivityCompletionApiController::class, 'toggleManual'])
            ->name('api.completions.toggle');

        // Calendar & Events
        Route::get('calendar', [CalendarApiController::class, 'index'])
            ->name('api.calendar.index');
        Route::put('events/{event}', [CourseEventApiController::class, 'update'])
            ->name('api.events.update');
        Route::delete('events/{event}', [CourseEventApiController::class, 'destroy'])
            ->name('api.events.destroy');

        // Phase 4 Routes
        // Course Questions Index
        Route::get('courses/{course}/questions', [QuestionApiController::class, 'courseQuestions'])->name('api.courses.questions.index');

        // Groups
        Route::get('courses/{course}/groups', [GroupApiController::class, 'index'])->name('api.groups.index');
        Route::post('courses/{course}/groups', [GroupApiController::class, 'store'])->name('api.groups.store');
        Route::put('groups/{group}', [GroupApiController::class, 'update'])->name('api.groups.update');
        Route::delete('groups/{group}', [GroupApiController::class, 'destroy'])->name('api.groups.destroy');
        Route::post('groups/{group}/members', [GroupApiController::class, 'addMember'])->name('api.groups.members.add');
        Route::delete('groups/{group}/members/{user}', [GroupApiController::class, 'removeMember'])->name('api.groups.members.remove');

        // Rubrics
        Route::get('courses/{course}/rubrics', [RubricApiController::class, 'index'])->name('api.rubrics.index');
        Route::post('courses/{course}/rubrics', [RubricApiController::class, 'store'])->name('api.rubrics.store');
        Route::get('rubrics/{rubric}', [RubricApiController::class, 'show'])->name('api.rubrics.show');
        Route::post('submissions/{submission}/rubric-grade/{rubric}', [RubricApiController::class, 'gradeSubmission'])->name('api.rubrics.grade');

        // Extensions
        Route::get('assignments/{assignment}/extensions', [AssignmentExtensionApiController::class, 'index'])->name('api.extensions.index');
        Route::post('assignments/{assignment}/extensions', [AssignmentExtensionApiController::class, 'store'])->name('api.extensions.store');
        Route::delete('extensions/{extension}', [AssignmentExtensionApiController::class, 'destroy'])->name('api.extensions.destroy');

        // Versioned Submissions & Files
        Route::post('assignments/{assignment}/attempts', [SubmissionApiController::class, 'submitAttempt'])->middleware('throttle:uploads')->name('api.assignments.attempts.store');
        Route::get('submissions/{submission}/versions', [SubmissionVersionApiController::class, 'index'])->name('api.submissions.versions.index');
        Route::get('submission-files/{file}/download', [SubmissionFileApiController::class, 'download'])->name('api.submission-files.download');

        // Question Bank Import/Export
        Route::post('topics/{topic}/questions/import/preview', [QuestionImportExportApiController::class, 'previewImport'])->middleware('throttle:imports')->name('api.questions.import.preview');
        Route::post('topics/{topic}/questions/import', [QuestionImportExportApiController::class, 'import'])->middleware('throttle:imports')->name('api.questions.import');
        Route::get('topics/{topic}/questions/export', [QuestionImportExportApiController::class, 'export'])->middleware('throttle:exports')->name('api.questions.export');

        // Bulk CSV Enrollment
        Route::post('courses/{course}/enrollments/import/preview', [BulkEnrollmentApiController::class, 'preview'])->middleware('throttle:imports')->name('api.enrollments.import.preview');
        Route::post('courses/{course}/enrollments/import', [BulkEnrollmentApiController::class, 'import'])->middleware('throttle:imports')->name('api.enrollments.import');

        // Notifications
        Route::get('notifications', [NotificationApiController::class, 'index'])
            ->name('api.notifications.index');
        Route::post('notifications/{id}/read', [NotificationApiController::class, 'markAsRead'])
            ->name('api.notifications.read');
        Route::post('notifications/read-all', [NotificationApiController::class, 'markAllAsRead'])
            ->name('api.notifications.read-all');

        Route::get('analytics', [AnalyticsApiController::class, 'index'])
            ->name('api.analytics.index');

        // Phase 5 Routes
        Route::get('student/dashboard', [AnalyticsApiController::class, 'studentDashboard'])
            ->middleware('role:student')
            ->name('api.student.dashboard');

        Route::get('student/progress', [ActivityCompletionApiController::class, 'studentGlobalProgress'])
            ->middleware('role:student')
            ->name('api.student.progress');

        Route::get('courses/{course}/analytics', [AnalyticsApiController::class, 'courseAnalytics'])
            ->middleware('role:teacher|admin')
            ->name('api.courses.analytics');

        // Phase 8 Routes
        // Course Lifecycle Management
        Route::post('courses/{course}/publish', [CourseApiController::class, 'publish'])
            ->middleware('role:teacher|admin')
            ->name('api.courses.publish');
        Route::post('courses/{course}/unpublish', [CourseApiController::class, 'unpublish'])
            ->middleware('role:teacher|admin')
            ->name('api.courses.unpublish');
        Route::post('courses/{course}/archive', [CourseApiController::class, 'archive'])
            ->middleware('role:teacher|admin')
            ->name('api.courses.archive');
        Route::post('courses/{course}/restore', [CourseApiController::class, 'restore'])
            ->middleware('role:teacher|admin')
            ->name('api.courses.restore');

        // Enrollment Status Management
        Route::put('courses/{course}/students/{user}/status', [CourseEnrollmentApiController::class, 'updateStatus'])
            ->middleware('role:teacher|admin')
            ->name('api.enrollments.status.update');
        Route::post('courses/{course}/students/{user}/approve', [CourseEnrollmentApiController::class, 'approve'])
            ->middleware('role:teacher|admin')
            ->name('api.enrollments.approve');
        Route::post('courses/{course}/students/{user}/suspend', [CourseEnrollmentApiController::class, 'suspend'])
            ->middleware('role:teacher|admin')
            ->name('api.enrollments.suspend');
        Route::post('courses/{course}/students/{user}/cancel', [CourseEnrollmentApiController::class, 'cancel'])
            ->middleware('role:teacher|admin')
            ->name('api.enrollments.cancel');

        // Course Completion & Certificates
        Route::get('courses/{course}/completion/eligibility', [CourseCompletionApiController::class, 'showEligibility'])
            ->name('api.courses.completion.eligibility');
        Route::post('courses/{course}/completion/complete', [CourseCompletionApiController::class, 'complete'])
            ->name('api.courses.complete');
        Route::get('courses/{course}/completions', [CourseCompletionApiController::class, 'index'])
            ->middleware('role:teacher|admin')
            ->name('api.courses.completions.index');
        Route::get('student/completions', [CourseCompletionApiController::class, 'myCompletions'])
            ->middleware('role:student')
            ->name('api.student.completions');

        Route::get('certificates/{certificate}', [CertificateApiController::class, 'show'])
            ->name('api.certificates.show');
        Route::get('certificates/{certificate}/download', [CertificateApiController::class, 'download'])
            ->name('api.certificates.download');
        Route::post('certificates/{certificate}/revoke', [CertificateApiController::class, 'revoke'])
            ->middleware('role:teacher|admin')
            ->name('api.certificates.revoke');
        Route::get('student/certificates', [CertificateApiController::class, 'myCertificates'])
            ->middleware('role:student')
            ->name('api.student.certificates');
    });

    // Public Rate-Limited Certificate Verification
    Route::get('certificates/{certificateNumber}/verify', [CertificateApiController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('api.certificates.verify');
});
