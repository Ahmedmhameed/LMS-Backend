# Architecture Decision Record: Backend Architecture

**Date:** 2026-09-24
**Status:** Accepted

## Context
LMS requires a maintainable, predictable backend architecture to support its Learning Management System and AI grading features. As the application grows in complexity—managing concurrent submissions, dynamic grading logic, and various user roles—there is a risk of architectural fragmentation. Teams often default to adding layers of abstraction (like Repositories, Command Query Responsibility Segregation (CQRS), or Event Sourcing) in an attempt to scale, which can lead to unnecessary boilerplate and overhead.

## Decision
We have decided to strictly adhere to a **Service-Oriented Laravel Architecture**. 

The core flow is:
`HTTP Request` -> `FormRequest` -> `Controller` -> `Application Service` -> `Eloquent Model` -> `API Resource`

### Why this architecture?
1. **Leveraging the Framework:** Laravel provides exceptionally powerful, highly optimized tools (Eloquent, FormRequests, Policies, Resources). Fighting the framework by hiding these behind generic custom abstractions eliminates their benefits.
2. **Predictability:** A thin controller orchestrating a FormRequest and a dedicated Service is universally understood by any developer familiar with modern PHP.
3. **Safety Boundaries:** Complex workflows (like saving a quiz attempt and grading it via AI) inherently require database transactions and external API calls. Services provide a natural boundary to encapsulate these side effects away from the HTTP layer.

### Why NOT Repositories, CQRS, or Event Sourcing?
- **Repositories:** Abstracting Eloquent behind a Repository interface (`UserRepositoryInterface`) is an anti-pattern in modern Laravel unless you are actively swapping out the underlying database engine (e.g., MySQL to MongoDB). Eloquent *is* our Active Record implementation. Wrapping it simply creates busywork and breaks features like eager loading (`with()`) and scoping.
- **Generic Base Classes:** `BaseService` or `BaseRepository` classes usually become dumping grounds for god-methods (`getAll()`, `findById()`). We prefer focused, explicitly named classes.
- **CQRS / Event Sourcing:** While powerful for hyper-scale distributed systems, LMS heavily benefits from synchronous, ACID-compliant relational states. Event Sourcing introduces immense cognitive load and eventual consistency challenges that are not currently required to solve the domain's problems.

## Consequences
- Developers must rely on `DB::transaction()` within Services.
- Controllers must remain strictly for HTTP translation and delegating to Services.
- All database state queries remain tightly coupled to Eloquent Models.
- The project will maintain high velocity and low onboarding friction.
