# AI-Powered Question & Answer Evaluation System

A Laravel 13 API for the React application that lets teachers create questions, lets
students answer them, and uses AI to automatically grade student answers and
to generate new questions from a given curriculum.

---

## 1. Overview

Traditional quiz/exam platforms stop at collecting answers — a human still
has to read every response and grade it. This project removes that
bottleneck for open-ended and short-answer questions by using a Large
Language Model (LLM) to:

1. **Evaluate student answers** — compare a student's free-text answer
   against the question, an optional model answer, and a rubric, then return
   a score, a pass/fail or grade-band decision, and written feedback.
2. **Generate questions from curriculum content** — given a topic, chapter,
   or uploaded curriculum text, the AI proposes new questions (with
   suggested type, difficulty, and model answer) that a teacher can review,
   edit, and publish.

The system keeps a human-in-the-loop: teachers can always review, override,
or manually re-grade any AI-produced score, and can accept/reject/edit any
AI-generated question before it goes live.

---

## 2. Goals

- Reduce teacher grading workload for short-answer / essay-style questions.
- Give students fast, consistent feedback instead of waiting days for a
  human grade.
- Help teachers build question banks faster by drafting questions from
  curriculum material instead of writing every one from scratch.
- Keep humans in control: AI output is a suggestion, not a final,
  unreviewable verdict — full audit trail of what the AI did and what the
  teacher changed.

## 3. Non-Goals (for v1)

- Live/online invigilated exams with anti-cheating proctoring.
- Grading of handwritten scans or image-based answers (OCR is out of scope
  initially; can be a later phase).
- Fine-tuning a custom model — v1 uses a hosted LLM API via prompting only.

---

## 4. User Roles

| Role | Capabilities |
|---|---|
| **Admin** | Manage users, courses, roles/permissions, view system-wide analytics, configure AI settings (model, grading strictness, prompts). |
| **Teacher** | Create/manage courses and question banks, write questions manually, request AI-generated questions from curriculum content, publish assignments/quizzes, review and override AI grading, view class analytics. |
| **Student** | View assigned questions/quizzes, submit answers, view AI feedback and grade (once released by teacher), see history of past submissions. |

Roles/permissions are implemented with **spatie/laravel-permission** so
granular abilities (e.g. `review-ai-grades`, `generate-ai-questions`) can be
assigned independently of the three broad roles above.

---

## 5. Core Features

### 5.1 Question & Curriculum Management
- Teachers organize content into **Courses → Units/Topics → Questions**.
- Question types: multiple choice, true/false, short answer, essay
  (auto-grading initially focuses on short answer and essay; MCQ/TF are
  graded deterministically without AI).
- Teachers can upload curriculum material (plain text, or text extracted
  from a PDF/DOCX) per topic, which becomes the context the AI uses to
  generate questions.
- Each question stores: prompt text, type, difficulty, points, an optional
  **model answer**, and an optional **rubric** (list of criteria/keywords
  the AI should look for).

### 5.2 AI Question Generation
- Teacher selects a topic (and optionally uploads/points to curriculum
  text), sets desired count, type mix, and difficulty.
- The system sends the curriculum text plus generation instructions to the
  AI and receives a structured list of draft questions (question text,
  type, suggested model answer, suggested rubric, difficulty).
- Drafts land in a **review queue** — teacher can edit, approve (moves into
  the real question bank), or discard each one. Nothing is published
  without teacher approval.

### 5.3 Student Answer Submission
- Students see assigned quizzes/assignments with a deadline.
- For MCQ/TF, grading is instant and rule-based (no AI needed).
- For short answer/essay, the student's free-text answer is stored and
  queued for AI evaluation.

### 5.4 AI Answer Correction (Auto-Grading)
- When a text answer is submitted, a background job sends the question,
  rubric/model answer, and the student's answer to the AI with a grading
  prompt that asks for:
  - a numeric score (0–100 or 0–max points),
  - a short justification/feedback for the student,
  - a confidence indicator.
- Result is stored against the submission as `ai_score`, `ai_feedback`,
  `ai_confidence`, and `status = pending_review` (or `auto_released`,
  depending on course settings).
- Teacher can review AI-graded submissions in bulk, adjust the score, edit
  feedback, and release grades to students. Every override is logged
  (original AI value vs teacher's final value) for transparency and future
  quality analysis.

### 5.5 Analytics
- Per-question: average AI score vs teacher-adjusted score (used to flag
  questions where the AI consistently over/under-grades).
- Per-student: performance trend across topics.
- Per-teacher: how often AI grades are accepted unchanged vs overridden.

### 5.6 Notifications
- Students notified when grades are released.
- Teachers notified when AI-generated questions or AI grades are ready for
  review.

---

## 6. High-Level Architecture

The React client in LMS Front calls the Laravel API over HTTP. Controllers use services and Eloquent to read and update learning records. Background workers process grading and generation jobs.

- **Queues** (`database` driver to start, upgradeable to Redis) handle all
  AI calls asynchronously — grading and question generation never block the
  request/response cycle, since LLM calls can take several seconds.
- An **AI Gateway service class** wraps the actual HTTP calls to the LLM
  provider, so the provider can be swapped (OpenAI, Anthropic, local model)
  without touching business logic.
- **Events & Listeners** decouple "answer submitted" from "grade it" and
  "questions approved" from "notify students", keeping controllers thin.

---

## 7. Tech Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 13 |
| Views | React SPA in LMS Front |
| Styling | Tailwind CSS |
| Database |  PostgreSQL |
| Auth | Sanctum bearer tokens |
| Authorization | spatie/laravel-permission |
| Queue | Laravel Queues |
| AI Provider | Configurable — OpenAI or Anthropic API via HTTP client |
| File/Curriculum uploads | Laravel Storage (local/S3) + `smalot/pdfparser` or similar for PDF text extraction |
| Testing | Pest or PHPUnit |
| Activity logging | spatie/laravel-activitylog (audit trail for AI overrides) |

---

## 8. Database Schema (Draft)

**users** — id, name, email, password, role (via Spatie pivot), timestamps

**courses** — id, name, description, teacher_id, timestamps

**topics** — id, course_id, title, curriculum_text (nullable, long text),
curriculum_file_path (nullable), timestamps

**questions** — id, topic_id, created_by (teacher or "ai"), type (enum:
mcq, true_false, short_answer, essay), prompt, options (json, for MCQ),
correct_option (nullable), model_answer (nullable, text), rubric (nullable,
json), points, difficulty, source (enum: manual, ai_generated), status
(enum: draft, approved, archived), timestamps

**ai_question_drafts** — id, topic_id, generated_payload (json), reviewed_by,
review_status (pending, approved, rejected, edited), timestamps

**assignments** — id, course_id, teacher_id, title, description, due_at,
timestamps

**assignment_question** — pivot: assignment_id, question_id, order, points_override

**submissions** — id, assignment_id, student_id, submitted_at, status
(in_progress, submitted, graded, released), timestamps

**answers** — id, submission_id, question_id, answer_text (nullable, for
text types), selected_option (nullable, for MCQ), ai_score, ai_feedback
(text), ai_confidence, teacher_score (nullable), teacher_feedback
(nullable), final_score (computed/stored), graded_by (ai, teacher),
reviewed_by (nullable, teacher user id), timestamps

**ai_grading_logs** — id, answer_id, prompt_sent (text), raw_response
(json/text), model_used, latency_ms, timestamps *(useful for debugging and
for later fine-tuning/quality review)*

**notifications** — Laravel's built-in notifications table.

---

## 9. AI Integration Design

### 9.1 AI Gateway Service

Set `AI_ALLOWED_HOSTS` to a comma-separated list of exact provider hostnames, such as
`api.openai.com,api.anthropic.com`. If the list is empty, public unicast
destinations are eligible. Every resolved A and AAAA address must pass the
destination check before the gateway pins a validated address for the request.
Provider URLs require HTTPS outside local and testing environments. Loopback
requires `AI_ALLOW_LOOPBACK=true` and is available only in those environments.

A single `App\Services\AI\AIGatewayService` class exposes two methods:

- `generateQuestions(Topic $topic, array $options): array`
- `gradeAnswer(Question $question, Answer $answer): array`

Internally it builds a structured prompt, calls the provider's chat/completion
endpoint, and **requests a strict JSON response** (schema documented in the
prompt) so the result can be parsed reliably instead of relying on free-form
text.

### 9.2 Grading Prompt Strategy
The grading prompt includes:
1. The question text and type.
2. The rubric or model answer (if provided by the teacher).
3. The student's raw answer.
4. Explicit grading instructions: score range, what counts as full/partial
   credit, tone for feedback (constructive, student-facing).

Output is parsed into `score`, `feedback`, `confidence`, and matched
rubric criteria (if rubric-based), and validated (score must be numeric and
within range) before being saved — invalid/unparseable AI output falls
back to `status = needs_manual_review` rather than silently saving garbage.

### 9.3 Question Generation Prompt Strategy
The generation prompt includes the curriculum text (chunked if long),
desired question count/types/difficulty, and instructions to also produce a
model answer/rubric for each generated question, so generated questions are
immediately gradable by the same AI grading pipeline.

### 9.4 Reliability & Cost Controls
- Queue jobs with retry/backoff for transient API failures.
- Cache identical grading requests is not appropriate (answers are unique),
  but curriculum-to-question generation results are cached per
  topic+options to avoid duplicate spend on repeated requests.
- Configurable per-course "AI grading mode": `auto_release` (grades go
  straight to students) vs `review_required` (default — teacher must
  approve first).
- Token/character limits enforced before sending curriculum text to avoid
  oversized requests; long curriculum text is chunked and summarized if
  needed.

---

## 10. Application Flow

**Teacher creates content**
1. Teacher creates a course and topics.
2. Teacher either writes questions manually or requests AI-generated
   questions from a topic's curriculum text.
3. AI drafts appear in a review queue; teacher approves/edits/rejects each.
4. Teacher assembles approved questions into an assignment/quiz with a due
   date.

**Student answers**
5. Student opens the assignment, answers each question, and submits.
6. MCQ/True-False are graded instantly by rule-based logic.
7. Short-answer/essay answers are dispatched as background jobs to the AI
   grading pipeline.

**Grading & release**
8. AI grading job runs, stores `ai_score`/`ai_feedback` on the answer.
9. If the course is in `review_required` mode, the teacher reviews AI
   grades in a dashboard, adjusts as needed, and releases grades.
10. Students are notified and can view their score and feedback per
    question.

---

## 11. Implementation Plan / Roadmap

### Phase 0 — Project Setup
- Install Laravel 13, configure `.env`, database, and queue driver.
- Configure Sanctum authentication and role-based API access.

### Phase 1 — Core Domain (No AI Yet)
- Migrations & models: courses, topics, questions, assignments, submissions,
  answers.
- Teacher CRUD for courses/topics/questions via the API.
- MCQ/True-False rule-based grading (fully functional without AI).
- Student flow: view assignments, submit answers, see instant MCQ results.
- Role-based access control wired up (Admin/Teacher/Student).

### Phase 2 — AI Answer Correction
- Build `AIGatewayService` with a pluggable provider adapter.
- Define and test the grading prompt + strict JSON response schema.
- Queue job `GradeAnswerJob` triggered on short-answer/essay submission.
- Store AI results on `answers`; build teacher review dashboard in LMS Front
  to approve/adjust/release grades.
- Add `ai_grading_logs` for traceability.

### Phase 3 — AI Question Generation
- Curriculum upload/paste UI per topic (with PDF text extraction if a file
  is uploaded).
- `GenerateQuestionsJob` + generation prompt.
- `ai_question_drafts` review queue UI (approve → becomes a real
  `question` row; reject/edit supported).

### Phase 4 — Analytics & Notifications
- Teacher analytics: AI vs final-grade discrepancy per question, per class.
- Student notifications on grade release.
- Admin dashboard: AI usage stats, override rates, configurable AI settings
  (model choice, grading mode default).

### Phase 5 — Hardening & Polish
- Rate limiting and error handling around AI calls (timeouts, malformed
  responses, provider outages → graceful fallback to manual grading).
- Automated tests: feature tests for grading flow with a mocked AI gateway,
  unit tests for prompt builders and response parsers.
- Accessibility/responsive pass in LMS Front.
- Deployment prep (queue worker/supervisor config, caching, `.env`
  hardening).

---

## 12. Non-Functional Requirements

- **Human oversight**: AI never has the final word by default; grade
  release and question publishing require teacher action unless a course
  explicitly opts into auto-release.
- **Transparency**: every AI grading/generation call is logged (prompt,
  response, model, latency) for auditing and debugging.
- **Performance**: AI calls are always asynchronous (queued), so page loads
  and submissions stay fast regardless of AI provider latency.
- **Extensibility**: AI provider is abstracted behind an interface so the
  underlying model/vendor can change without touching controllers or views.
- **Security**: curriculum files and student answers are only accessible to
  authorized course teachers/admins and the owning student; standard
  Laravel authorization policies enforce this on every route.

## 13. Possible Future Enhancements

- OCR support for handwritten/scanned answers.
- Plagiarism/similarity detection across student submissions.
- Adaptive difficulty: AI suggests next question based on student
  performance.
- Multi-language question generation and grading.
- Fine-tuned or locally-hosted grading model to reduce per-call API cost.
## Demo Academy showcase

Use an isolated SQLite file named `moodls-demo.sqlite`. Set the absolute path in
`DB_DATABASE`, and set `DB_CONNECTION=sqlite`, `DEMO_MODE=1`, and `MAIL_MAILER=log`.
Configure the frontend
URL for the demo origin. Refresh cached configuration after changing variables.

Create the empty file, then run `php artisan migrate` and `php artisan demo:seed`.
Each run generates fresh passwords, shown once on an interactive terminal. For
non-interactive use, pass `--password-file=/private/path/demo-credentials.tsv`
to write them once to a new file with mode `0600`. Sign in with an account
from that output, such as `admin1@example.test`. The certificate
number is `DEMO-ACADEMY-001`. Demo mail, including reset links, goes to local logs.
Keep the logs private.

Run `php artisan demo:reset` manually to erase and reseed the dedicated demo
database. The same password-file option applies. There is no scheduled reset configured. The commands refuse production
unless `DEMO_ALLOW=1` is also explicitly set. Use it only for an isolated demo.
`GET /api/v1/health` reports application name and database connectivity.

See [Moodls showcase system limits](docs/SYSTEM_LIMITS.md) before presenting the demo.
