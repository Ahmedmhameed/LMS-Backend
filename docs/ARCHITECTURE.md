# LMS Backend Architecture & Refactoring Record

This document defines the official conventions, canonical architecture, and historical refactoring journey for the LMS Laravel backend (API v1).

The server-rendered web interface was removed. Laravel serves the v1 API and redirects the root to the React application at `FRONTEND_URL`. The canonical data migration commands, handlers and models were retired. The local tag `pre-canonical-migration-removal` identifies the last revision containing them. Database migrations are retained.


It serves as the authoritative, repository-grounded documentation of the backend's current state, designed to allow new senior developers to immediately understand the project's design philosophy, security boundaries, and code organization.

---

## 1. Architectural Canonical Flow

The LMS backend uses a strictly Service-Oriented Laravel Architecture. The canonical flow of a complex request is:

```mermaid
graph TD
    Client[Client Request] --> Route[routes/api.php]
    Route --> Middleware[Auth / Role Middleware]
    Middleware --> FormRequest[FormRequest Validation & Request Auth]
    FormRequest --> Policy[Policy Authorization]
    Policy --> Controller[Controller]
    Controller --> Service[Service Domain Workflow & Transaction]
    Service --> Eloquent[Eloquent DB Access]
    Service --> Job[Job Queued Background Work]
    Eloquent --> Controller
    Controller --> Resource[API Resource Serialization]
    Resource --> Response[JSON API Response]
```

### When to omit layers:
- **Service:** A simple endpoint that only reads data or performs a single-model create/update with no side effects (e.g., creating a `GradeCategory`) may legitimately omit a Service and call Eloquent directly in the Controller.
- **FormRequest:** Trivial endpoints with no body (or a single query parameter like `?search=`) may omit a FormRequest and use inline validation.

---

## 2. Architectural Principles

### Controllers
**Role:** Thin HTTP orchestration.
Controllers receive validated requests, explicitly invoke Policy authorization, call appropriate Services for business logic, coordinate the response, and return Resources.
* **Controllers do not contain:** Substantial business workflows, transaction boundaries, duplicated authorization logic, complex validation, or large query-building workflows.

### FormRequests
**Role:** Input validation and request-specific context authorization.
Complex validation rules belong here. Trivial validation (e.g., for pagination or simple searches) may remain inline. Authorization inside a FormRequest should be limited to rules that are highly specific to the endpoint and don't make sense as a reusable Policy ability.
* **Note on Namespaces:** The repository currently maintains a dual-namespace situation (`app/Http/Requests` and `app/Http/Controllers/FormRequests`). This is a known low-priority inconsistency left unchanged to avoid mass namespace churn.

### Policies
**Role:** Reusable, object-level authorization rules.
Authorization acts as a strict domain boundary. Controllers must not duplicate relationship checks (`if ($user->id !== $course->teacher_id) abort(403);`).
* **Principle of Semantic Precision:** Do not replace a narrow authorization rule with a broader ability merely because the broader ability already exists. (e.g., creating `participateAsStudent` rather than reusing `view` when teachers must be excluded).

### Services
**Role:** Meaningful domain workflows, transaction boundaries, multi-write operations, and domain coordination.
Services encapsulate complex business requirements (e.g., `AssignmentService`, `GradebookService`). 
* **Important:** Services are not generic CRUD wrappers. They are created for meaningful workflows.

### Eloquent
**Role:** Persistence, relationships, scopes, and small entity-level behavior.
We leverage Eloquent fully. Eager loading (`with`), aggregates (`withCount`, `withMax`, `withExists`), and scopes are heavily used to avoid N+1 queries. We explicitly reject generic repository wrappers that cripple Eloquent's feature set.

### Resources
**Role:** API serialization only.
Resources transform Eloquent models into JSON. They must not contain substantial business workflows, nor should they trigger hidden database queries. Relationship-aware serialization should use `$this->whenLoaded()` or `$this->whenCounted()`. Defensive fallbacks are used occasionally but the primary strategy is eager loading upstream.

### Jobs
**Role:** Thin background orchestrators.
Jobs handle retries, backoff, and idempotency, but they should generally delegate the actual domain logic back to a Service.

---

## 3. Explicitly Rejected Architectural Patterns

The following patterns are intentionally rejected to maintain high velocity, low cognitive load, and framework alignment.

- **BaseService / BaseRepository / Global Repository Layer:** Abstracting Eloquent behind repositories is an anti-pattern when Eloquent is our Active Record implementation. It breaks eager loading and scoping for theoretical purity.
- **Generic Transaction Managers / Workflow Managers:** We rely directly on `DB::transaction()` within our Services.
- **Generic DTO/Action Frameworks / CQRS / Event Sourcing:** While powerful for hyper-scale systems, they introduce immense boilerplate, cognitive load, and eventual consistency challenges that do not solve LMS's current synchronous domain problems.
- **Interfaces for every class:** Interfaces are only used when multiple implementations actively exist (e.g., varying AI providers), not as a default for every Service.

---

## 4. Transaction Architecture

**Where transactions belong:** Services.

Transactions (`DB::transaction`) are required for atomic multi-write workflows (e.g., finalizing a submission and syncing grades to the gradebook). 
* **The Controller Transaction Anti-Pattern:** Controllers must never manually start `DB::beginTransaction()`. If an operation requires a transaction, it indicates a domain workflow that belongs in a Service.
* **Current Distribution:** Transactions are heavily utilized in `AssignmentSubmissionService`, `GradebookService`, and `AiDraftService` to ensure multi-model integrity.

---

## 5. Authorization & Security Architecture

### Authentication
The API utilizes **Laravel Sanctum** bearer token authentication.

### Roles
The system operates on three primary Spatie roles:
- `student`
- `teacher`
- `admin`

### Policy-Based Authorization & Course Isolation
All critical endpoints enforce authorization via Laravel Policies.
- **Course Isolation:** Teachers can only manage courses they own (`teacher_id`). Students can only view and participate in courses they are enrolled in. 
- **Submission Isolation:** Students can only view their own submissions. Teachers can view all submissions for their courses. Group submissions rely on group membership checks.

### Registration Hardening
Public registration endpoints explicitly prevent users from arbitrarily requesting privileged roles (`admin`, `teacher`). New users default to the `student` role.

### IDOR / BOLA Protections
Previous refactoring phases systematically replaced weak controller `findOrFail()` logic with scoped queries and explicit `$this->authorize()` checks, eliminating Insecure Direct Object Reference vulnerabilities.

---

## 6. Eloquent, N+1, & Serialization Architecture

The backend relies heavily on `$course->gradeItems()->with(['category', 'studentGrades'])->get()` patterns to avoid N+1 queries. 

### Phase 7.1 Finding: Nested Lesson N+1
During Phase 7, a classic nested N+1 risk was identified where `LessonResource` dynamically checked completion statuses, causing per-lesson queries when a Module was loaded.
* **Fix:** The `ModuleController` was refactored to use a student-scoped `withExists()` on the nested `lessons` relationship, passing the pre-calculated boolean down to the Resource. The Resource is now strictly serialization-only.

### Serialization Strategy
Resources strictly use:
- `whenLoaded()` for relationships
- `whenCounted()` for counts
- Pre-calculated boolean fields (`is_completed`) passed from the controller via `withExists()`.

---

## 7. Refactoring History (Phases 1 - 8.1)

The LMS backend underwent a systematic architecture cleanup and hardening journey.

### Phase 1: Architecture Foundation
Established the baseline `ARCHITECTURE.md` and ADRs, committing to the Service-Oriented Laravel pattern and explicitly rejecting Repositories and CQRS.

### Phase 2: Assignment Canonical Refactor
Established the `Assignment` domain as the canonical reference implementation for Controllers, Services, FormRequests, and Policies.

### Phase 3: Authorization & Policy Consistency
Centralized authorization. Removed duplicated `if ($user->id !== ...)` logic from controllers and implemented strict Laravel Policies across all major domains.

### Phase 4: FormRequest & Validation Consistency
Moved complex validation logic out of controllers into FormRequests, establishing clear boundaries between structural validation (FormRequests) and domain state validation (Services).

### Phase 5: Eloquent Query & Aggregation Consistency
Refactored controllers to utilize eager loading, `withCount`, and `withMax`. Removed N+1 queries hidden in bounded/unbounded loops. Optimized complex queries (like `atRiskStudents()`) to perform aggregations at the database level rather than in-memory collections.

### Phase 6: Service & Transaction Boundary Consistency
Audited all controllers for hidden business logic. Moved multi-write workflows into Services, standardizing `DB::transaction()` usage entirely within the Service layer.

### Phase 7 & 7.1: Serialization & Eloquent Loading Consistency
Stripped all hidden database queries from API Resources. Ensured all Resources relied purely on data eager-loaded by the Controller/Service. Phase 7.1 specifically remediated a nested N+1 issue in `LessonResource` completion loading.

### Phase 8 & 8.1: Service-Oriented Architecture & Regression Remediation
**Phase 8** targeted final edge cases across the codebase, replacing remaining manual controller authorization with Policies.
* **The Regression:** Phase 8 replaced manual checks in `ActivityCompletionController@toggleManual` and `GradebookController@studentView` with `$this->authorize('view', $course)`. However, `CoursePolicy@view` inherently permits the course teacher, unintentionally granting teachers access to student-specific endpoints.
* **Phase 8.1 Remediation:** A highly specific `participateAsStudent` ability was added to `CoursePolicy` to correctly permit only admins and enrolled students, locking teachers out of these endpoints.

---

## 8. Phase 8.1 Authorization Matrix

The specific matrix enforced by Phase 8.1 for `ActivityCompletionController@toggleManual` and `GradebookController@studentView`:

| Actor | toggleManual | studentView |
| :--- | :--- | :--- |
| Enrolled student | Allowed (200) | Allowed (200) |
| Non-enrolled student | Denied (403) | Denied (403) |
| Teacher | Denied (403) | Denied (403) |
| Admin | Allowed (200) | Allowed (200) |

*(Note: The route `gradebook/me` includes a `role:student` middleware. In tests, the admin is assigned the student role to verify that the underlying policy logic correctly authorizes admins.)*

---

## 9. Testing & Verification Baseline

The test suite provides comprehensive coverage of HTTP endpoints, authorization rules, security boundaries, and grading integrity. 

**Verified Phase 8.1 Baseline:**
```text
Tests: 205
Assertions: 933
Failures: 0
Skipped: 0
```
This test baseline serves as the official regression guard for all architectural invariants established during the refactoring journey.

---

## 10. API Contract & Frontend Compatibility

**The API contract is frozen.** Architectural refactoring must never silently change API contracts.
- **Routes, Methods, and Payloads:** Strictly preserved to maintain compatibility with existing frontends.
- **Standard Envelope:** Responses follow a standard envelope: `{ data, message, meta, errors, token }`.
- **Pagination:** Uses Laravel's default paginator structure within the `meta` or `links` envelope where applicable.

---

## 11. Contributor Guide: How to Add a New Feature

When adding new functionality, follow this exact workflow to prevent architectural regressions:

1. **Identify the Domain:** Understand which models and workflows are involved.
2. **Identify Authorization Boundary:** Add the required ability to the relevant Policy (e.g., `CoursePolicy`, `AssignmentPolicy`).
3. **FormRequest:** If validation is more than 1-2 trivial rules, create a FormRequest.
4. **Service:** If the operation requires multi-model writes, external API calls, or complex domain rules, create/update a Service.
5. **Transactions:** Place `DB::transaction()` inside the Service around atomic multi-write operations.
6. **Querying:** Build the query in the Controller using Eloquent. Eager-load all relationships and counts required by the Resource.
7. **Resource:** Serialize the result using an API Resource, utilizing `$this->whenLoaded()`.
8. **Jobs:** Keep queued Jobs thin; they should unpack parameters and call the Service.
9. **Test:** Write Feature tests verifying success paths, authorization blocks (403), and validation errors (422). Run the full Pest suite to ensure no regressions.

---

## 12. When NOT to Create a Service

**Do not create a Service for ceremony.** 
If an endpoint simply updates a user's profile text or toggles a boolean flag with no side effects, it is perfectly acceptable for the Controller to do:
```php
$user->update($request->validated());
return new UserResource($user);
```
Services exist for **meaningful domain workflows**, not to arbitrarily satisfy a rule that every controller method must delegate to a Service class.

---

## 13. When NOT to Create an Abstraction

This project operates on an anti-overengineering principle.
Do not create:
- `BaseManager`, `Action`, `DTO Frameworks`, `Generic Validation Services`, or `Factories`
Unless there is a concrete, demonstrated domain requirement that the standard framework tools (FormRequests, Resources, Services) cannot handle cleanly. **Abstractions should solve demonstrated complexity rather than anticipated complexity.**

---

## 14. Known Findings / Remaining Issues

The following are known, confirmed issues left explicitly unresolved as they are low priority or outside the scope of architecture hardening:

- **LOW:** Dual FormRequest Namespaces. The repository contains FormRequests in both `app/Http/Requests` and `app/Http/Controllers/FormRequests`. This organizational inconsistency is known but left intact to avoid mass file-movement churn.
- **LOW:** Working tree contains large amounts of unrelated uncommitted changes from prior feature branches (e.g., `TeacherAnalyticsService`, `CurriculumExtractionService`). These do not violate the core architecture but require eventual branching/committing strategy resolution.

---

## 15. Architecture Decision Record Summary

*Reference: `docs/adr/001-backend-architecture.md`*

- **Decision:** Adhere to a Service-Oriented Laravel Architecture.
- **Context:** Avoid architectural fragmentation and overengineering (CQRS, Repositories).
- **Alternatives Rejected:** Repositories (breaks Active Record features), Event Sourcing (unnecessary cognitive load for synchronous domains).
- **Consequences:** Controllers remain thin HTTP translators. Transactions live in Services. Queries remain tightly coupled to Eloquent. High velocity and low onboarding friction are preserved.
