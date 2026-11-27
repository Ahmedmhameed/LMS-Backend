# LMS — Project Documentation

## Project Aim and Description

**LMS** is a Laravel 13 web application that automates question/answer evaluation using AI. Traditional quiz platforms stop at collecting answers and require human grading. This project removes that bottleneck by using a Large Language Model (LLM) to:

- **Evaluate student answers** — compare free-text answers against the question, optional model answer, and rubric, then return a score, grade decision, and written feedback.
- **Generate questions from curriculum** — given a topic or uploaded curriculum text, the AI proposes new questions with suggested type, difficulty, model answer, and rubric for teacher review.

The system maintains a human-in-the-loop: teachers can review, override, or manually re-grade any AI-produced score, and can accept/reject/edit any AI-generated question before publication.

## Use Cases

| Use Case | Description |
|----------|-------------|
| **AI-Supported Grading** | Teachers publish assignments with questions. Students submit answers. The AI evaluates free-text responses automatically; teachers can review, adjust, and release finalized grades. |
| **Curriculum-Based Question Generation** | Teachers upload lecture notes or curriculum files (PDF, DOCX, TXT). The system extracts text and asks the LLM to draft assessment questions aligned to the material. |
| **AI Settings Administration** | Admins configure the primary/fallback AI provider, model, timeout, token limits, temperature, and default grading strictness. |
| **Analytics & Activity Tracking** | Teachers and admins view dashboards with course performance, submission volume, and system-wide activity logs. |

## Project Structure

```
LMS Backend/
├── app/
│   ├── Actions/            # Fortify auth actions (register, password reset, profile update)
│   ├── Enums/              # Value objects: QuestionType, Difficulty, AssignmentStatus, SubmissionStatus, QuestionStatus, QuestionSource, AiDraftReviewStatus, GradedBy, AiGradingMode, ExtractionStatus
│   ├── Events/             # Domain events: CurriculumUploaded, AnswerSubmitted, GradeReleased, AiQuestionDraftReviewed
│   ├── Exceptions/         # Custom exceptions (e.g., CurriculumExtractionException)
│   ├── Http/
│   │   ├── Controllers/    # Web, API v1, Admin, Teacher controllers
│   │   ├── Middleware/      # TrackLastActivity, role middleware
│   │   └── Requests/       # Form requests for validation
│   ├── Jobs/               # Background jobs (reserved for future async work)
│   ├── Listeners/          # Event listeners: ExtractCurriculumText, TriggerAiGrading, LogAiGrading, NotifyStudentOfGradeRelease, NotifyTeacherOfSubmission
│   ├── Models/             # Eloquent models: User, Course, Topic, Question, Assignment, Submission, Answer, AiQuestionDraft, AiGradingLog, Setting, UserProfile
│   ├── Notifications/      # Database notifications: NewSubmissionNotification, GradesReleasedNotification
│   ├── Policies/           # Authorization policies
│   ├── Providers/          # Service providers (App, Event, Fortify)
│   ├── Services/
│   │   ├── AI/             # AIGatewayService, prompt builders for grading/question generation
│   │   ├── Assignment/     # AssignmentPublishingService
│   │   ├── Curriculum/     # CurriculumExtractionService (PDF/DOCX/TXT text extraction)
│   │   ├── Enrollment/     # EnrollmentService
│   │   ├── Grading/        # ObjectiveGrader, AnswerPersistence, GradeRelease, AnswerOverride
│   │   └── DTOs/           # AIGradingResult, GenerationOptions
│   └── View/Components/    # Reusable Blade components (UI kit)
├── config/
│   ├── ai.php              # AI model catalog, defaults (primary/fallback, timeout, temperature)
│   ├── fortify.php         # Fortify feature flags
│   └── ...
├── database/
│   ├── factories/          # Model factories (User, Course, Topic, Question, Assignment, Submission, Answer, AiQuestionDraft)
│   ├── migrations/         # Schema: users, courses, topics, questions, assignments, assignment_question, submissions, answers, ai_question_drafts, ai_grading_logs, settings, etc.
│   └── seeders/            # Database seeders
├── docs/
│   └── project.md          # This file
├── resources/
│   ├── css/                # Tailwind / custom CSS
│   ├── js/                 # Alpine.js / Vite entry
│   └── views/              # Blade templates organized by dashboard role
├── routes/
│   ├── web.php             # Server-rendered routes (Blade/Livewire)
│   ├── api.php             # JSON API v1 ( Sanctum )
│   └── console.php         # Artisan commands
├── tests/
│   ├── Feature/            # Feature tests (Pest): API flows, curriculum extraction, grading, drafts, analytics
│   └── Unit/               # Unit tests (Pest): enums, events, services
└── public/                 # Document root
```

## Business Roles

| Role        | Capabilities                                                                                                                                                                                                   |
| ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Admin**   | Manage users, courses, roles/permissions, view system-wide analytics, configure AI settings (model, grading strictness, prompts), view activity log.                                                           |
| **Teacher** | Create/manage courses and question banks, write questions manually, request AI-generated questions from curriculum content, publish assignments/quizzes, review and override AI grading, view class analytics. |
| **Student** | View assigned questions/quizzes, submit answers, view AI feedback and grade (once released by teacher), see history of past submissions.                                                                       |

Roles and permissions are managed via **spatie/laravel-permission**. Granular abilities (e.g., `review-ai-grades`, `generate-ai-questions`) can be assigned independently of the three broad roles.

## Technology Stack

| Layer                   | Choice                                                                                    |
| ----------------------- | ----------------------------------------------------------------------------------------- |
| Framework               | Laravel 13 (PHP 8.4)                                                                      |
| Views                   | Blade templates + Livewire (reactive components) + Alpine.js (light client interactivity) |
| Styling                 | Tailwind CSS                                                                              |
| Database                | PostgreSQL (production) / SQLite in-memory (testing)                                      |
| Authentication          | Laravel Fortify                                                                           |
| Authorization           | spatie/laravel-permission                                                                 |
| Queue                   | Laravel Queues (sync in tests, database driver in production; upgradeable to Redis)       |
| AI Provider             | Configurable — OpenAI or Anthropic API via HTTP client                                    |
| File/Curriculum uploads | Laravel Storage (local/S3) + PDF text extraction (smalot/pdfparser)                       |
| Testing                 | Pest PHP                                                                                  |
| Activity Logging        | spatie/laravel-activitylog                                                                |
| API                     | Laravel Sanctum                                                                           |

## Endpoints

### Web Routes (Blade/Livewire)

**Public**
- `GET /` — Welcome page

**Authenticated (verified)**
- `GET /dashboard` — Main dashboard
- `GET /profile` — View/edit profile
- `PUT /profile` — Update profile
- `PUT /profile/password` — Update password
- `DELETE /profile` — Delete account

**Notifications**
- `GET /notifications` — List notifications
- `PATCH /notifications/{notification}/read` — Mark as read
- `PATCH /notifications/read-all` — Mark all as read

**Courses**
- `GET /courses` — List courses
- `GET /courses/create` — Create form
- `POST /courses` — Store course
- `GET /courses/{course}` — Show course
- `GET /courses/{course}/edit` — Edit form
- `PUT /courses/{course}` — Update course
- `DELETE /courses/{course}` — Delete course
- `POST /courses/{course}/students` — Enroll student
- `DELETE /courses/{course}/students/{user}` — Unenroll student

**Topics**
- `GET /courses/{course}/topics` — List topics
- `POST /courses/{course}/topics` — Store topic
- `GET /topics/{topic}` — Show topic
- `GET /topics/{topic}/edit` — Edit form
- `PUT /topics/{topic}` — Update topic
- `DELETE /topics/{topic}` — Delete topic
- `POST /topics/{topic}/curriculum` — Upload curriculum file

**Questions**
- `GET /topics/{topic}/questions` — List questions
- `GET /topics/{topic}/questions/create` — Create form
- `POST /topics/{topic}/questions` — Store question
- `GET /questions/{question}` — Show question
- `GET /questions/{question}/edit` — Edit form
- `PUT /questions/{question}` — Update question
- `DELETE /questions/{question}` — Delete question

**Assignments**
- `GET /courses/{course}/assignments` — List assignments
- `GET /courses/{course}/assignments/create` — Create form
- `POST /courses/{course}/assignments` — Store assignment
- `GET /assignments/{assignment}` — Show assignment
- `GET /assignments/{assignment}/edit` — Edit form
- `PUT /assignments/{assignment}` — Update assignment
- `DELETE /assignments/{assignment}` — Delete assignment
- `POST /assignments/{assignment}/publish` — Publish assignment

**Submissions**
- `GET /assignments/{assignment}/submissions` — Submission form (create)
- `POST /assignments/{assignment}/submissions` — Start/continue submission
- `POST /assignments/{assignment}/submissions/submit` — Submit answers
- `GET /submissions/{submission}/results` — View results

**Gradebook**
- `GET /assignments/{assignment}/gradebook` — Teacher gradebook view

**AI Question Generation**
- `GET /topics/{topic}/ai/generate` — AI generation form
- `POST /topics/{topic}/ai/generate` — Trigger AI generation
- `GET /topics/{topic}/ai/questions/review` — Review AI drafts (teacher|admin)
- `POST /topics/{topic}/ai/questions/{draft}/approve` — Approve draft (teacher|admin)
- `POST /topics/{topic}/ai/questions/{draft}/reject` — Reject draft (teacher|admin)

**Grading Review**
- `GET /submissions/{submission}/grade` — Review grade (teacher|admin)
- `POST /submissions/{submission}/override` — Override AI grade (teacher|admin)
- `POST /submissions/{submission}/release` — Release grades (teacher|admin)

**Teacher Analytics**
- `GET /teacher/analytics` — Teacher analytics dashboard (teacher|admin)

**Student Routes (role:student)**
- `GET /student/assignments` — Student assignments dashboard
- `GET /student/grades` — Student grades and progress

**Admin Routes (role:admin)**
- `GET /admin/dashboard` — Admin dashboard
- `GET /admin/users` — Manage users
- `GET /admin/users/export` — Export users
- `PUT /admin/users/{user}` — Update user
- `DELETE /admin/users/{user}` — Delete user
- `GET /admin/ai-settings` — View AI settings
- `PUT /admin/ai-settings` — Update AI settings
- `GET /admin/analytics` — System analytics
- `GET /admin/analytics/export` — Export analytics
- `GET /admin/activity-log` — Activity log
- `GET /admin/activity-log/export` — Export activity log

### API Routes (v1 — Sanctum)

**Auth**
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/register`
- `POST /api/v1/auth/logout`
- `GET /api/v1/auth/me`

**Courses**
- `GET /api/v1/courses`
- `GET /api/v1/student/courses` (student)
- `GET /api/v1/teacher/courses` (teacher|admin)
- `POST /api/v1/courses`
- `GET /api/v1/courses/{course}`
- `PUT /api/v1/courses/{course}`
- `DELETE /api/v1/courses/{course}`
- `POST /api/v1/courses/{course}/students`
- `DELETE /api/v1/courses/{course}/students/{user}`

**Topics**
- `GET /api/v1/courses/{course}/topics`
- `POST /api/v1/courses/{course}/topics`
- `GET /api/v1/topics/{topic}`
- `PUT /api/v1/topics/{topic}`
- `DELETE /api/v1/topics/{topic}`
- `GET /api/v1/topics/{topic}/questions`
- `POST /api/v1/topics/{topic}/questions`
- `POST /api/v1/topics/{topic}/ai-questions/generate`
- `GET /api/v1/topics/{topic}/ai-questions/drafts`
- `POST /api/v1/topics/{topic}/curriculum`

**Questions**
- `GET /api/v1/questions/{question}`
- `PUT /api/v1/questions/{question}`
- `DELETE /api/v1/questions/{question}`

**Assignments**
- `GET /api/v1/courses/{course}/assignments`
- `POST /api/v1/courses/{course}/assignments`
- `GET /api/v1/assignments/{assignment}`
- `PUT /api/v1/assignments/{assignment}`
- `DELETE /api/v1/assignments/{assignment}`
- `POST /api/v1/assignments/{assignment}/publish`
- `POST /api/v1/assignments/{assignment}/questions`
- `DELETE /api/v1/assignments/{assignment}/questions/{question}`
- `GET /api/v1/student/assignments` (student)
- `GET /api/v1/teacher/assignments` (teacher|admin)
- `GET /api/v1/assignments/{assignment}/submissions` (teacher|admin)

**Submissions**
- `POST /api/v1/assignments/{assignment}/submissions` (student)
- `GET /api/v1/student/submissions` (student)
- `GET /api/v1/submissions/{submission}/results`
- `GET /api/v1/submissions/{submission}/review` (teacher|admin)
- `POST /api/v1/submissions/{submission}/submit` (student)
- `PUT /api/v1/submissions/{submission}/answers` (student)
- `POST /api/v1/submissions/{submission}/release` (teacher|admin)

**Answers**
- `GET /api/v1/assignments/{assignment}/submissions/{submission}/answers`
- `GET /api/v1/assignments/{assignment}/submissions/{submission}/answers/{answer}`
- `PUT /api/v1/assignments/{assignment}/submissions/{submission}/answers/{answer}` (teacher|admin)
- `PUT /api/v1/answers/{answer}/override` (teacher|admin)

**AI Drafts**
- `POST /api/v1/ai-drafts/{draft}/approve` (teacher|admin)
- `POST /api/v1/ai-drafts/{draft}/reject` (teacher|admin)

**Notifications**
- `GET /api/v1/notifications`

**Analytics**
- `GET /api/v1/analytics`
- `GET /api/v1/admin/analytics` (admin)

**Admin**
- `GET /api/v1/admin/users` (admin)
- `GET /api/v1/admin/users/{user}` (admin)
- `PUT /api/v1/admin/users/{user}` (admin)
- `DELETE /api/v1/admin/users/{user}` (admin)
- `GET /api/v1/admin/ai-settings` (admin)
- `PUT /api/v1/admin/ai-settings` (admin)
- `GET /api/v1/admin/activity-log` (admin)

## What Is Done

### Authentication & Authorization
- Laravel Fortify with email verification, password reset, and 2FA support.
- spatie/laravel-permission with three base roles: `admin`, `teacher`, `student`.
- Route-level role middleware and policy-based authorization.
- Sanctum API token authentication for v1 endpoints.

### Course & Topic Management
- Full CRUD for courses and topics.
- Teachers manage their own courses; admins can view/manage all.
- Curriculum file upload per topic (PDF, DOCX, TXT).
- Real PDF text extraction via `smalot/pdfparser` queued in the background.
- Extraction status exposed in API (`TopicResource`) and teacher Blade view (`topic-detail.blade.php`).

### Question Bank
- Teachers create/manual-write questions (MCQ, True/False, etc.) per topic.
- Questions have difficulty, points, model answer, and rubric.

### Assignments & Submissions
- Teachers build assignments from topics/questions, then publish.
- Students view assignments, submit answers (selected options or free text), and finalize submissions.
- Submission lifecycle: `in_progress` → `submitted` → `released`.

### AI Grading Flow
- On submission, AI evaluates free-text answers using the configured LLM.
- Result includes score, feedback, confidence, and matched criteria.
- Teachers can review AI grades, override scores/feedback, and release finalized grades.
- Students see released grades and AI feedback.

### AI Question Generation
- Teachers trigger AI draft generation from curriculum text.
- Drafts flow through a review pipeline (approve/reject) before becoming real questions.

### Notifications & Activity
- Students are notified when grades are released.
- Teachers are notified of new submissions.
- spatie/activitylog tracks key actions.

### API (v1 — Sanctum)
- Complete JSON API mirroring the web flow: courses, topics, questions, assignments, submissions, answers, AI drafts, analytics, admin endpoints.
- Role-scoped endpoints (student, teacher, admin).

## What Is Missing / Out of Scope

| Area                             | Status          | Notes                                                                                                                                                                                                   |
| -------------------------------- | --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **OCR for scanned PDFs**         | Not implemented | The extractor detects empty-text PDFs and fails gracefully, but no OCR (e.g., Tesseract) path exists. Scanned/image-only PDFs cannot be processed.                                                      |
| **Background queue worker**      | Not bundled     | Extraction is queued via `ShouldQueue`, but the project does not ship a persistent worker setup (e.g., Supervisor config). In production the `database` driver requires a running `queue:work` process. |
| **File cleanup / retention**     | Not implemented | Old curriculum files and failed extraction records are never purged. A scheduled cleanup job would be needed.                                                                                           |
| **Real-time extraction status**  | Basic           | Status is persisted to the database and shown on refresh, but there is no WebSocket/polling push for "processing → completed" transitions.                                                              |
| **Advanced assignment features** | Missing         | No due-date enforcement, no late penalties, no auto-publish scheduling, no question banks across courses.                                                                                               |
| **Rich-text / markup editing**   | Missing         | Questions and answers are plain text / structured arrays; no WYSIWYG or LaTeX support.                                                                                                                  |
| **Accessibility / WCAG audit**   | Not done        | Tailwind is used, but no formal accessibility testing has been performed.                                                                                                                               |
| **Production hardening**         | Partial         | No rate limiting on AI endpoints beyond `throttle:ai-generate` and `throttle:ai-grade`; no circuit breaker for provider outages; no job deduplication for duplicate curriculum uploads.                 |

## Test Coverage

- **51 total tests** (50 passing, 1 unrelated legacy failure in `Tests\Feature\ExampleTest::test_the_application_returns_a_successful_response`).
- Feature tests cover API journeys, curriculum extraction (valid PDF, corrupted PDF, DOCX, plain text), AI draft review authorization, grade review authorization, submission flow, and analytics.
- Unit tests cover enums and services.
- Pest PHP is the test runner.

## Getting Started

1. `composer install`
2. `cp .env.example .env && php artisan key:generate`
3. Configure database and AI provider keys in `.env`.
4. `php artisan migrate --seed`
5. Start the separate LMS Front application.
6. `php artisan serve`

Queue worker (production):
```bash
php artisan queue:work --tries=3
```

Run tests:
```bash
php artisan test --compact
```
