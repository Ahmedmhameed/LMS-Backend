# LMS Backend API Specification

This document is the definitive API specification for the `LMS Backend` Laravel backend service. It is designed **exclusively for frontend developers**, enabling complete frontend integration without inspecting backend PHP source code.

> **Source of Truth Notice**: This documentation is derived directly from the audited codebase (`routes/api.php`, Controllers, FormRequests, Eloquent API Resources, Policies, Models, Enums, and verified Pest test suites).

---

## Table of Contents
1. [API Overview](#1-api-overview)
2. [Authentication](#2-authentication)
3. [Complete Endpoint Inventory](#3-complete-endpoint-inventory)
4. [Authorization Matrix](#4-authorization-matrix)
5. [Resource Schemas](#5-resource-schemas)
6. [State Machines & Lifecycles](#6-state-machines--lifecycles)
7. [Asynchronous Workflows](#7-asynchronous-workflows)
8. [Realtime & Notifications](#8-realtime--notifications)
9. [HTTP Status Codes & Error Handling](#9-http-status-codes--error-handling)
10. [Pagination, Filtering & Sorting](#10-pagination-filtering--sorting)
11. [Frontend Integration Workflows](#11-frontend-integration-workflows)
12. [Endpoint Reference](#12-endpoint-reference)
    - [Authentication](#authentication-endpoints)
    - [Courses & Enrollments](#courses--enrollments)
    - [Topics & Curriculum](#topics--curriculum)
    - [Questions](#questions)
    - [AI Question Generation & Drafts](#ai-question-generation--drafts)
    - [Assignments](#assignments)
    - [Submissions & Answers](#submissions--answers)
    - [Grade Review & Release](#grade-review--release)
    - [Analytics](#analytics)
    - [Notifications](#notifications)
    - [Admin Operations](#admin-operations)
13. [Documentation Quality Verification](#13-documentation-quality-verification)

---

## 1. API Overview

- **API Name**: `LMS Backend` Core Learning & Assessment Engine API
- **API Version**: `v1`
- **Base Path**: `/api/v1`
- **Supported Content-Type**: `application/json` (except file uploads which require `multipart/form-data`)
- **Authentication Mechanism**: Bearer Token Authentication (Laravel Sanctum plain-text API tokens).
- **Date/Time Standard**: ISO 8601 UTC strings (e.g., `2026-09-08T14:30:00.000000Z` or `2026-09-08T14:30:00+00:00`).

Browser requests use bearer tokens. Set `FRONTEND_URL` to the SPA origin or set `CORS_ALLOWED_ORIGINS` to an explicit comma-separated list of allowed origins. Only matching origins receive a cross-origin response header.

### Common Required Headers

#### Standard Request Header
```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: application/json
```

#### File Upload Header (Curriculum Upload)
```http
Authorization: Bearer {token}
Accept: application/json
Content-Type: multipart/form-data
```

---

## 2. Authentication

Authentication is token-based. Requests to protected routes must supply `Authorization: Bearer {token}`.

### 1. Register User (`POST /api/v1/auth/register`)
- **Public**: Yes
- **Rate Limit**: 6 requests / minute per IP/user
- **Request Body**:
```json
{
  "name": "Alex Student",
  "email": "alex@example.com",
  "password": "SecretPassword123!",
  "role": "student"
}
```
*`role` is optional (`student` or `teacher`, defaults to `student`).*

- **Success Response (HTTP 201 Created)**:
```json
{
  "data": {
    "id": 2,
    "name": "Alex Student",
    "email": "alex@example.com",
    "roles": ["student"]
  },
  "token": "1|AbCdEf123456..."
}
```

### 2. Login User (`POST /api/v1/auth/login`)
- **Public**: Yes
- **Rate Limit**: 6 requests / minute per IP/user
- **Request Body**:
```json
{
  "email": "alex@example.com",
  "password": "SecretPassword123!"
}
```

- **Success Response (HTTP 200 OK)**:
```json
{
  "data": {
    "id": 2,
    "name": "Alex Student",
    "email": "alex@example.com",
    "roles": ["student"]
  },
  "token": "2|XyZ987654321..."
}
```

### 3. Current User Profile (`GET /api/v1/auth/me`)
- **Auth**: Bearer Token required
- **Success Response (HTTP 200 OK)**:
```json
{
  "data": {
    "id": 2,
    "name": "Alex Student",
    "email": "alex@example.com",
    "roles": ["student"]
  }
}
```

### 4. Logout User (`POST /api/v1/auth/logout`)
- **Auth**: Bearer Token required
- **Success Response (HTTP 204 No Content)**: Empty body. Current token is revoked.

---

## 3. Complete Endpoint Inventory

The [generated route list](api_routes_inventory.json) includes every registered application route, its HTTP methods and middleware. The table below describes commonly used API endpoints.

| Method | Endpoint | Auth | Role / Permission | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/forgot-password` | No | Public | Request a reset link with an email address. A valid address receives the same acknowledgement regardless of registration. |
| `POST` | `/api/v1/auth/reset-password` | No | Public | Submit token, email, password and password_confirmation. Success revokes existing tokens. An invalid or expired link returns 422. |
| `GET` | `/api/v1/admin/users/export` | Yes | Admin | Download users as CSV with the export filters. |
| `GET` | `/api/v1/admin/activity-log/export` | Yes | Admin | Download activity records as CSV with the export filters. |
| `GET` | `/api/v1/admin/analytics/export` | Yes | Admin | Download analytics as CSV with the export filters. |
| `POST` | `/api/v1/auth/register` | No | Public | Register new user account |
| `POST` | `/api/v1/auth/login` | No | Public | Authenticate user and acquire token |
| `POST` | `/api/v1/auth/logout` | Yes | Any | Revoke current access token |
| `GET` | `/api/v1/auth/me` | Yes | Any | Retrieve current authenticated user profile |
| `GET` | `/api/v1/courses` | Yes | Any | List courses (filtered by user role) |
| `GET` | `/api/v1/student/courses` | Yes | Student | List courses student is enrolled in |
| `GET` | `/api/v1/teacher/courses` | Yes | Teacher / Admin | List courses created by teacher |
| `POST` | `/api/v1/courses` | Yes | Teacher / Admin | Create a new course |
| `GET` | `/api/v1/courses/{course}` | Yes | Course Member / Admin | Get detailed course view |
| `PUT` | `/api/v1/courses/{course}` | Yes | Course Owner / Admin | Update course details |
| `DELETE` | `/api/v1/courses/{course}` | Yes | Course Owner / Admin | Delete course |
| `GET` | `/api/v1/courses/{course}/topics` | Yes | Course Member / Admin | List topics for a course |
| `POST` | `/api/v1/courses/{course}/topics` | Yes | Course Owner / Admin | Create a new topic in course |
| `GET` | `/api/v1/courses/{course}/assignments` | Yes | Course Member / Admin | List assignments in course |
| `POST` | `/api/v1/courses/{course}/assignments` | Yes | Course Owner / Admin | Create assignment in course |
| `POST` | `/api/v1/courses/{course}/students` | Yes | Course Owner / Admin | Enroll student in course |
| `DELETE` | `/api/v1/courses/{course}/students/{user}` | Yes | Course Owner / Admin | Unenroll student from course |
| `GET` | `/api/v1/topics/{topic}` | Yes | Course Member / Admin | Show topic details |
| `PUT` | `/api/v1/topics/{topic}` | Yes | Course Owner / Admin | Update topic details or curriculum text |
| `DELETE` | `/api/v1/topics/{topic}` | Yes | Course Owner / Admin | Delete topic |
| `GET` | `/api/v1/topics/{topic}/questions` | Yes | Course Member / Admin | List questions in topic (paginated) |
| `POST` | `/api/v1/topics/{topic}/questions` | Yes | Course Owner / Admin | Create manual question in topic |
| `POST` | `/api/v1/topics/{topic}/ai-questions/generate` | Yes | Course Owner / Admin | Dispatch AI background question generation |
| `GET` | `/api/v1/topics/{topic}/ai-questions/drafts` | Yes | Course Owner / Admin | List AI-generated question drafts |
| `POST` | `/api/v1/topics/{topic}/curriculum` | Yes | Course Owner / Admin | Upload curriculum file (PDF/TXT/DOCX) |
| `GET` | `/api/v1/questions/{question}` | Yes | Course Member / Admin | Get question details |
| `PUT` | `/api/v1/questions/{question}` | Yes | Question Creator / Admin | Update question details |
| `DELETE` | `/api/v1/questions/{question}` | Yes | Question Creator / Admin | Delete question |
| `GET` | `/api/v1/assignments/{assignment}` | Yes | Course Member / Admin | Show assignment details with attached questions |
| `PUT` | `/api/v1/assignments/{assignment}` | Yes | Course Owner / Admin | Update assignment settings |
| `DELETE` | `/api/v1/assignments/{assignment}` | Yes | Course Owner / Admin | Delete assignment |
| `POST` | `/api/v1/assignments/{assignment}/publish` | Yes | Course Owner / Admin | Publish assignment to enrolled students |
| `POST` | `/api/v1/assignments/{assignment}/questions` | Yes | Course Owner / Admin | Attach question to assignment |
| `DELETE` | `/api/v1/assignments/{assignment}/questions/{question}` | Yes | Course Owner / Admin | Detach question from assignment |
| `GET` | `/api/v1/student/assignments` | Yes | Student | List assignments across enrolled courses |
| `GET` | `/api/v1/teacher/assignments` | Yes | Teacher / Admin | List assignments across owned courses |
| `GET` | `/api/v1/teacher/submissions` | Yes | Teacher / Admin | List all student submissions requiring review |
| `GET` | `/api/v1/assignments/{assignment}/submissions` | Yes | Teacher / Admin | List submissions for a specific assignment |
| `POST` | `/api/v1/assignments/{assignment}/submissions` | Yes | Enrolled Student | Start/retrieve student submission for assignment |
| `GET` | `/api/v1/assignments/{assignment}/submissions/{submission}/answers` | Yes | Course Member / Admin | List answers for a submission |
| `GET` | `/api/v1/assignments/{assignment}/submissions/{submission}/answers/{answer}` | Yes | Course Member / Admin | Show specific answer details |
| `PUT` | `/api/v1/assignments/{assignment}/submissions/{submission}/answers/{answer}` | Yes | Teacher / Admin | Update answer score / feedback |
| `PUT` | `/api/v1/submissions/{submission}/answers` | Yes | Submission Student | Bulk save/autosave student answers |
| `POST` | `/api/v1/submissions/{submission}/submit` | Yes | Submission Student | Finalize and submit assignment |
| `GET` | `/api/v1/student/submissions` | Yes | Student | List student's own submissions |
| `GET` | `/api/v1/submissions/{submission}/results` | Yes | Submission Student / Admin | View released student assignment results |
| `GET` | `/api/v1/submissions/{submission}/review` | Yes | Teacher / Admin | View submission details for teacher grading review |
| `PUT` | `/api/v1/answers/{answer}/override` | Yes | Teacher / Admin | Override AI/system score and feedback |
| `POST` | `/api/v1/ai-drafts/{draft}/approve` | Yes | Teacher / Admin | Approve AI question draft into official question |
| `POST` | `/api/v1/ai-drafts/{draft}/reject` | Yes | Teacher / Admin | Reject AI question draft with optional reason |
| `POST` | `/api/v1/submissions/{submission}/release` | Yes | Teacher / Admin | Release graded submission results to student |
| `GET` | `/api/v1/analytics` | Yes | Any Course Member | Get course analytics performance metrics |
| `GET` | `/api/v1/notifications` | Yes | Any | List notifications for authenticated user |
| `GET` | `/api/v1/admin/users` | Yes | Admin | List all platform users |
| `GET` | `/api/v1/admin/users/{user}` | Yes | Admin | Show user profile details |
| `PUT` | `/api/v1/admin/users/{user}` | Yes | Admin | Update user name / email |
| `DELETE` | `/api/v1/admin/users/{user}` | Yes | Admin | Delete user account |
| `GET` | `/api/v1/admin/ai-settings` | Yes | Admin | Show global AI configuration & health status |
| `PUT` | `/api/v1/admin/ai-settings` | Yes | Admin | Update global AI settings (models, timeouts) |
| `GET` | `/api/v1/admin/analytics` | Yes | Admin | Get system-wide platform analytics |
| `GET` | `/api/v1/admin/activity-log` | Yes | Admin | List system audit log entries |

---

## 4. Authorization Matrix

The backend enforces role-based authorization (`admin`, `teacher`, `student`) alongside resource ownership policies:

| API Feature Area | Student | Teacher | Admin | Policy Rule / Notes |
| :--- | :---: | :---: | :---: | :--- |
| **Browse Enrolled Courses** | ✅ | ✅ | ✅ | Students see enrolled; Teachers see owned; Admins see all. |
| **Create / Update Course** | ❌ | ✅ | ✅ | Teachers can only update courses they own (`teacher_id`). |
| **Enroll / Unenroll Students** | ❌ | ✅ | ✅ | Limited to course owner or system admin. |
| **Upload Curriculum / Topics** | ❌ | ✅ | ✅ | Triggers async background text extraction job. |
| **Generate AI Questions** | ❌ | ✅ | ✅ | Dispatches background LLM generation batch job. |
| **Approve / Reject AI Drafts** | ❌ | ✅ | ✅ | Converts draft into approved topic question upon approval. |
| **Publish Assignment** | ❌ | ✅ | ✅ | Requires at least 1 attached question before publishing. |
| **Start Submission & Save Answers** | ✅ | ❌ | ❌ | Enrolled students only while submission is `in_progress`. |
| **Finalize Submission** | ✅ | ❌ | ❌ | Marks submission `submitted` & dispatches AI evaluation. |
| **Override AI Scores / Feedback** | ❌ | ✅ | ✅ | Sets `graded_by=teacher`, recalculates final total score. |
| **Release Grade Results** | ❌ | ✅ | ✅ | Transitions submission status to `released`. |
| **View Released Results** | ✅ | ✅ | ✅ | Students blocked until status is `released` (HTTP 403). |
| **Admin AI & System Settings** | ❌ | ❌ | ✅ | Governed by `role:admin` middleware. |

---

## 5. Resource Schemas

### User Resource
```json
{
  "id": 1,
  "name": "Professor Vance",
  "email": "teacher@example.com",
  "roles": ["teacher"]
}
```

### Course Resource
```json
{
  "id": 10,
  "name": "Advanced Artificial Intelligence",
  "description": "Comprehensive AI concepts.",
  "ai_grading_mode": "review_required",
  "teacher_id": 1,
  "students_count": 45,
  "topics_count": 6,
  "assignments_count": 3,
  "created_at": "2026-09-08T10:00:00.000000Z",
  "updated_at": "2026-09-08T10:00:00.000000Z"
}
```
*`ai_grading_mode` values: `review_required`, `auto_release`.*

### Topic Resource
```json
{
  "id": 5,
  "course_id": 10,
  "title": "Neural Networks & Backpropagation",
  "curriculum_text": "Extracted text content...",
  "curriculum_file_path": "curriculums/10/topic_5_uuid.pdf",
  "extraction_status": "completed",
  "extraction_error": null,
  "questions_count": 12,
  "created_at": "2026-09-08T11:00:00.000000Z",
  "updated_at": "2026-09-08T11:05:00.000000Z"
}
```
*`extraction_status` values: `pending`, `processing`, `completed`, `failed`.*

### Question Resource
```json
{
  "id": 42,
  "prompt": "Explain the vanishing gradient problem.",
  "type": "essay",
  "type_label": "Essay",
  "points": 10,
  "difficulty": "hard",
  "status": "approved",
  "source": "ai_generated",
  "options": null,
  "model_answer": "Occurs when gradients shrink exponentially during backprop.",
  "rubric": ["Identifies sigmoid/tanh activation cause", "Explains gradient propagation chain rule"],
  "correct_option": null
}
```
*`type` values: `mcq`, `true_false`, `short_answer`, `essay`.*  
*`difficulty` values: `easy`, `medium`, `hard`.*  
*`status` values: `draft`, `approved`, `rejected`.*  
*`source` values: `manual`, `ai_generated`.*

### AI Question Draft Resource
```json
{
  "id": 99,
  "topic_id": 5,
  "generation_batch_id": "9f38e684-482a-43b8-8090-f20cf124d7bc",
  "item_index": 0,
  "type": "mcq",
  "prompt": "Which function suffers most from vanishing gradients?",
  "options": {"A": "ReLU", "B": "Sigmoid", "C": "LeakyReLU"},
  "correct_option": "B",
  "model_answer": null,
  "rubric": null,
  "points": 5,
  "difficulty": "medium",
  "status": "pending_review",
  "rejection_reason": null,
  "created_at": "2026-09-08T12:00:00.000000Z"
}
```
*`status` values: `pending_review`, `approved`, `rejected`.*

### Assignment Resource
```json
{
  "id": 14,
  "course_id": 10,
  "teacher_id": 1,
  "title": "Midterm Examination",
  "description": "Covers Modules 1 to 4.",
  "due_at": "2026-10-15T23:59:59.000000Z",
  "ai_grading_mode": "review_required",
  "status": "published",
  "questions_count": 5,
  "submissions_count": 18,
  "created_at": "2026-09-08T12:00:00.000000Z",
  "updated_at": "2026-09-08T12:30:00.000000Z"
}
```
*`status` values: `draft`, `published`, `closed`.*

### Submission Resource
```json
{
  "id": 77,
  "assignment_id": 14,
  "assignment_title": "Midterm Examination",
  "student_id": 2,
  "student_name": "Alex Student",
  "status": "submitted",
  "submitted_at": "2026-09-08T13:00:00.000000Z",
  "total_score": 45,
  "answers_pending_ai": 0,
  "answers": []
}
```
*`status` values: `in_progress`, `submitted`, `graded`, `released`.*

### Answer Resource
```json
{
  "id": 301,
  "submission_id": 77,
  "score": 10,
  "feedback": "Excellent explanation of gradient flow.",
  "graded_by": "ai",
  "question": {
    "id": 42,
    "prompt": "Explain the vanishing gradient problem.",
    "type": "essay",
    "points": 10
  },
  "answer_text": "The vanishing gradient problem happens when...",
  "selected_option": null
}
```
*`graded_by` values: `system`, `ai`, `teacher`.*

---

## 6. State Machines & Lifecycles

### 1. Assignment State Machine
```text
  [ draft ] ────( POST /assignments/{id}/publish )────► [ published ] ────► [ closed ]
```
- **Rules**:
  - `draft`: Questions can be attached/detached. Students cannot view or submit.
  - `published`: Enrolled students can create submissions.
  - Publishing requires at least **1 attached question**.

### 2. Submission State Machine
```text
  [ in_progress ] ──( POST /submissions/{submission}/submit )──► [ submitted ] ──( AI Grading Job )──► [ graded ] ──( POST /submissions/{submission}/release )──► [ released ]
```
- **Rules**:
  - `in_progress`: Created when student opens assignment. Student can autosave `PUT /submissions/{id}/answers`.
  - `submitted`: Finalized by student. Immutable timestamp `submitted_at` set. `PUT /submissions/{id}/answers` is permanently locked. `GradeAnswerJob` queued.
  - `graded`: AI background evaluation complete. Scores calculated.
  - `released`: Teacher releases grades to student. Student can now access `GET /submissions/{id}/results`.

### 3. Curriculum Extraction Lifecycle
```text
  [ pending ] ────► [ processing ] ────► [ completed ] (or [ failed ])
```

---

## 7. Asynchronous Workflows

### 1. AI Question Generation Workflow
1. Teacher calls `POST /api/v1/topics/{topic}/ai-questions/generate` with payload `{"count": 5, "types": ["mcq", "essay"], "difficulty": "medium"}`.
2. Backend generates a client-traceable `generation_batch_id` UUID and dispatches `GenerateQuestionsJob` to the queue. Returns **HTTP 202 Accepted**.
3. Frontend polls `GET /api/v1/topics/{topic}/ai-questions/drafts`.
4. Teacher reviews drafts via `POST /api/v1/ai-drafts/{draft}/approve` or `POST /api/v1/ai-drafts/{draft}/reject`. Approved drafts become official `Question` records.

### 2. Auto AI Grading Workflow
1. Student calls `POST /api/v1/submissions/{submission}/submit`.
2. Backend updates status to `submitted` and dispatches `GradeAnswerJob` for essay/short answer questions. Multiple choice / True-False questions are auto-graded immediately by the system (`graded_by=system`).
3. Upon AI job completion, if the course/assignment mode is `auto_release`, status transitions to `released`. If `review_required`, status becomes `graded` awaiting teacher review via `GET /api/v1/submissions/{submission}/review`.

---

## 8. Realtime & Notifications

The backend utilizes database notifications accessible via `GET /api/v1/notifications`.

### Notification Resource Format
```json
{
  "id": "e9b46244-1234-4567-89ab-cdef01234567",
  "type": "App\\Notifications\\GradeReleasedNotification",
  "message": "Your grade for Midterm Examination has been released.",
  "read_at": null,
  "url": "/submissions/77/results",
  "created_at": "2026-09-08T14:00:00.000000Z"
}
```

---

## 9. HTTP Status Codes & Error Handling

| Status Code | Meaning | Frontend Action |
| :--- | :--- | :--- |
| `200 OK` | Request succeeded | Process returned data payload. |
| `201 Created` | Resource created successfully | Update local state with newly created resource. |
| `202 Accepted` | Asynchronous task accepted/queued | Show loading indicator; poll status endpoint. |
| `204 No Content` | Action succeeded with no body | Remove item from local state. |
| `400 Bad Request` | Invalid query or state violation | Alert user to invalid request state. |
| `401 Unauthorized` | Missing or invalid Bearer token | Clear token & redirect to Login screen. |
| `403 Forbidden` | Access denied for user role/ownership | Show permission error notification. |
| `404 Not Found` | Target resource does not exist | Show 404 Empty State / redirect. |
| `422 Unprocessable` | Validation failed | Render inline error messages under form fields. |
| `429 Too Many Requests`| Rate limit exceeded | Display "Please slow down" banner with retry timer. |

### Validation Error Structure (`422 Unprocessable Entity`)
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "The email field is required."
    ],
    "password": [
      "The password field must be at least 8 characters."
    ]
  }
}
```

---

## 10. Pagination, Filtering & Sorting

Endpoints returning resource lists (e.g. `/topics/{topic}/questions`, `/student/submissions`, `/admin/users`, `/admin/activity-log`) support standard query parameters.

### Query Parameters
- `page` (integer): Current page number (default: `1`).
- `per_page` (integer): Results per page (default: `15`).
- `role` (string): Filter by role (`admin`, `teacher`, `student`).
- `status` (string): Filter by status (`verified`, `unverified`, `draft`, `published`, `submitted`, `released`).

### Paginated Response Structure
```json
{
  "data": [ ... ],
  "links": {
    "first": "http://localhost/api/v1/admin/users?page=1",
    "last": "http://localhost/api/v1/admin/users?page=3",
    "prev": null,
    "next": "http://localhost/api/v1/admin/users?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "per_page": 15,
    "to": 15,
    "total": 42
  }
}
```

---

## 11. Frontend Integration Workflows

### Student Submission & Results Workflow
```text
  1. GET /api/v1/student/assignments  ──────► View active assignments
  2. POST /api/v1/assignments/{id}/submissions ──► Retrieve or start in_progress submission
  3. PUT /api/v1/submissions/{id}/answers ───► Auto-save answers periodically
  4. POST /api/v1/submissions/{id}/submit ───► Finalize submission (locks editing)
  5. GET /api/v1/submissions/{id}/results ──► View grades (once status is 'released')
```

---

## 12. Endpoint Reference

Examples for selected endpoints are provided below.

---

### Authentication Endpoints

#### POST /api/v1/auth/register
##### Purpose
Registers a new user account and returns an API access token.
##### Authentication
Not required
##### Authorization
Public access.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `name` | string | Required | `required|string|max:255` | Full user display name |
| `email` | string | Required | `required|string|email|max:255|unique:users` | Unique email address |
| `password` | string | Required | `required|string|min:8` | User password |
| `role` | string | Optional | `sometimes|string|in:student,teacher` | Account role (default: `student`) |

##### Example Request
```http
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "Password123!",
  "role": "student"
}
```
##### Success Response (HTTP 201 Created)
```json
{
  "data": {
    "id": 5,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "roles": ["student"]
  },
  "token": "1|AbCdEf1234567890"
}
```

---

#### POST /api/v1/auth/login
##### Purpose
Authenticates user credentials and returns a Bearer access token.
##### Authentication
Not required
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `email` | string | Required | `required|string|email` | User email address |
| `password` | string | Required | `required|string` | Account password |

##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 5,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "roles": ["student"]
  },
  "token": "2|XyZ9876543210"
}
```

---

#### GET /api/v1/auth/me
##### Purpose
Returns profile information for the authenticated user.
##### Authentication
Required (`Bearer token`)
##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 5,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "roles": ["student"]
  }
}
```

---

#### POST /api/v1/auth/logout
##### Purpose
Revokes the current access token.
##### Authentication
Required (`Bearer token`)
##### Success Response (HTTP 204 No Content)
Empty body.

---

### Courses & Enrollments

#### GET /api/v1/courses
##### Purpose
Lists courses. (Admins see all; Teachers see owned; Students see enrolled).
##### Authentication
Required
##### Success Response (HTTP 200 OK)
```json
{
  "data": [
    {
      "id": 1,
      "name": "Computer Science 101",
      "description": "Introductory CS course.",
      "ai_grading_mode": "review_required",
      "teacher_id": 2,
      "students_count": 30,
      "topics_count": 4,
      "assignments_count": 2,
      "created_at": "2026-09-08T10:00:00.000000Z",
      "updated_at": "2026-09-08T10:00:00.000000Z"
    }
  ]
}
```

---

#### POST /api/v1/courses
##### Purpose
Creates a new course.
##### Authorization
Teachers / Admins
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `name` | string | Required | `required|string|max:255` | Course title |
| `description` | string | Optional | `nullable|string` | Course description |
| `ai_grading_mode` | string | Required | `required|string|in:review_required,auto_release` | Default AI grading behavior |

---

#### POST /api/v1/courses/{course}/students
##### Purpose
Enrolls a student in a course.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `user_id` | integer | Required | `required|exists:users,id` | User ID of student |

##### Success Response (HTTP 201 Created)
Empty body.

---

#### DELETE /api/v1/courses/{course}/students/{user}
##### Purpose
Unenrolls a student from a course.
##### Success Response (HTTP 204 No Content)
Empty body.

---

### Topics & Curriculum

#### POST /api/v1/topics/{topic}/curriculum
##### Purpose
Uploads a curriculum file for a topic to extract context for AI generation.
##### Request Headers
`Content-Type: multipart/form-data`
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `curriculum_file` | file | Required | `required|file|mimes:pdf,txt,docx,doc|max:10240` | File max 10MB |

##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 3,
    "course_id": 1,
    "title": "Algorithms",
    "curriculum_text": null,
    "curriculum_file_path": "curriculums/1/topic_3_hash.pdf",
    "extraction_status": "pending",
    "extraction_error": null
  },
  "message": "Curriculum uploaded and extraction queued."
}
```

---

### AI Question Generation & Drafts

#### POST /api/v1/topics/{topic}/ai-questions/generate
##### Purpose
Dispatches an asynchronous AI question generation job for a topic.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `count` | integer | Required | `required|integer|min:1|max:20` | Number of questions to generate |
| `types` | array | Required | `required|array|min:1` | Types: `mcq`, `true_false`, `short_answer`, `essay` |
| `difficulty` | string | Required | `required|string|in:easy,medium,hard` | Target difficulty |

##### Success Response (HTTP 202 Accepted)
```json
{
  "message": "AI question generation dispatched.",
  "generation_batch_id": "9f38e684-482a-43b8-8090-f20cf124d7bc",
  "status": "processing"
}
```

---

#### GET /api/v1/topics/{topic}/ai-questions/drafts
##### Purpose
Retrieves AI-generated question drafts for review.
##### Success Response (HTTP 200 OK)
```json
{
  "data": [
    {
      "id": 12,
      "topic_id": 3,
      "generation_batch_id": "9f38e684-482a-43b8-8090-f20cf124d7bc",
      "item_index": 0,
      "type": "mcq",
      "prompt": "What is the worst-case time complexity of QuickSort?",
      "options": {"A": "O(N)", "B": "O(N log N)", "C": "O(N^2)"},
      "correct_option": "C",
      "points": 5,
      "difficulty": "medium",
      "status": "pending_review"
    }
  ]
}
```

---

#### POST /api/v1/ai-drafts/{draft}/approve
##### Purpose
Approves an AI question draft, creating an official approved question.
##### Success Response (HTTP 200 OK)
```json
{
  "message": "AI draft approved.",
  "data": {
    "id": 55,
    "prompt": "What is the worst-case time complexity of QuickSort?",
    "type": "mcq",
    "status": "approved",
    "source": "ai_generated"
  }
}
```

---

#### POST /api/v1/ai-drafts/{draft}/reject
##### Purpose
Rejects an AI question draft with a feedback reason.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `reason` | string | Required | `required|string|max:2000` | Rejection feedback |

##### Success Response (HTTP 200 OK)
```json
{
  "message": "AI draft rejected.",
  "data": {
    "id": 12,
    "status": "rejected",
    "rejection_reason": "Inaccurate options list."
  }
}
```

---

### Submissions & Answers

#### POST /api/v1/assignments/{assignment}/submissions
##### Purpose
Retrieves or creates a student submission in `in_progress` state.
##### Authorization
Students enrolled in course.
##### Success Response (HTTP 201 Created / 200 OK)
```json
{
  "data": {
    "id": 88,
    "assignment_id": 14,
    "assignment_title": "Midterm Exam",
    "student_id": 5,
    "status": "in_progress",
    "submitted_at": null,
    "total_score": 0,
    "answers": []
  }
}
```

---

#### PUT /api/v1/submissions/{submission}/answers
##### Purpose
Autosaves or updates student answers while submission is `in_progress`.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `answers` | array | Required | `required|array` | List of student answers |
| `answers.*.question_id` | integer | Required | `required|exists:questions,id` | Question ID |
| `answers.*.answer_text` | string | Optional | `nullable|string` | Text answer for short_answer/essay |
| `answers.*.selected_option` | string | Optional | `nullable|string` | Selected option key (e.g. `B`) for MCQ/TF |

##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 88,
    "status": "in_progress",
    "answers": [
      {
        "id": 401,
        "submission_id": 88,
        "question": {"id": 10, "prompt": "Define recursion.", "type": "short_answer", "points": 5},
        "answer_text": "Recursion is when a function calls itself.",
        "selected_option": null
      }
    ]
  },
  "message": "Answers saved."
}
```

---

#### POST /api/v1/submissions/{submission}/submit
##### Purpose
Finalizes and locks student submission, triggering automated AI grading.
##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 88,
    "status": "submitted",
    "submitted_at": "2026-09-08T14:30:00+00:00"
  },
  "message": "Submission finalized."
}
```

---

#### PUT /api/v1/answers/{answer}/override
##### Purpose
Teacher override of an answer's score and feedback.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `teacher_score` | numeric | Required | `required|numeric|min:0` | Adjusted score |
| `teacher_feedback` | string | Optional | `nullable|string|max:5000` | Teacher feedback explanation |

##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 401,
    "submission_id": 88,
    "score": 5,
    "feedback": "Great concise definition.",
    "graded_by": "teacher",
    "teacher_score": 5,
    "teacher_feedback": "Great concise definition."
  },
  "message": "Answer override updated successfully."
}
```

---

#### POST /api/v1/submissions/{submission}/release
##### Purpose
Releases graded submission results to the student.
##### Authorization
Teachers / Admins
##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "id": 88,
    "status": "released",
    "submitted_at": "2026-09-08T14:30:00+00:00",
    "total_score": 95
  },
  "message": "Submission grades released to student."
}
```

---

### Admin Operations

#### GET /api/v1/admin/ai-settings
##### Purpose
Retrieves global AI model settings, active configurations, and AI gateway health.
##### Authorization
Admin only (`role:admin`)
##### Success Response (HTTP 200 OK)
```json
{
  "data": {
    "primary_model": "gpt-4o",
    "fallback_model": "gpt-4o-mini",
    "timeout_ms": 30000,
    "max_retries": 3,
    "token_limit": 4096,
    "temperature": 0.2,
    "grading_mode": "review_required"
  },
  "models": {
    "gpt-4o": "OpenAI GPT-4o",
    "gpt-4o-mini": "OpenAI GPT-4o Mini"
  },
  "health": {
    "status": "healthy",
    "latency_ms": 142
  }
}
```

---

#### PUT /api/v1/admin/ai-settings
##### Purpose
Updates global AI parameters and resets gateway instance cache.
##### Request Body
| Field | Type | Required | Validation | Description |
| :--- | :--- | :--- | :--- | :--- |
| `primary_model` | string | Required | `required|string|in:...` | Primary LLM model key |
| `fallback_model` | string | Required | `required|string|in:...` | Secondary fallback model key |
| `timeout_ms` | integer | Required | `required|integer|min:500|max:120000` | HTTP timeout in ms |
| `max_retries` | integer | Required | `required|integer|min:1|max:10` | Max retry attempts |
| `token_limit` | integer | Required | `required|integer|min:1|max:128000` | Max completion tokens |
| `temperature` | numeric | Required | `required|numeric|min:0|max:2` | LLM temperature sampling |
| `auto_release` | boolean | Optional | `nullable|boolean` | Toggle auto release mode |

##### Success Response (HTTP 200 OK)
```json
{
  "message": "AI configuration deployed successfully.",
  "data": {
    "primary_model": "gpt-4o",
    "fallback_model": "gpt-4o-mini",
    "grading_mode": "auto_release"
  }
}
```

---

## 13. Documentation Quality Verification

Regenerate the inventory with `php artisan route:list --json --except-vendor`. The backend root redirects to the React application. All other application routes in this inventory are under `/api/v1`.
