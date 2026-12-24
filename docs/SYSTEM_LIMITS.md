# Moodls showcase system limits

- **Availability** — Catalog demonstration only, with no uptime SLA (SRS §10.2).
- **Performance** — No load-test results or capacity claims. Local smoke checks use a PHP development server and SQLite (SRS §10.2).
- **Browsers** — Chromium 158 was smoke-tested on login, the student dashboard, the teacher course page and admin users. Other browsers were not formally tested.
- **Real-time** — There is no WebSocket transport. `NotificationBell.tsx` polls every 30 seconds. `MessagingCenter.tsx` fetches messages on open or conversation selection and refetches after relevant mutations, with no fixed polling interval.
- **AI** — Generation and AI grading use queued jobs and an external provider. Generated questions remain drafts until approved, and grading under review-required mode is subject to teacher review (`GenerateQuestionsJob`, `GradeAnswerJob`, `GradeReleaseService`).
- **Files** — Curriculum extraction handles text-based PDF, DOCX and TXT. Scanned PDFs do not receive OCR (`CurriculumExtractionService`, SRS FR-AID-001).
- **Question import** — GIFT support is limited to simple multiline multiple-choice blocks with `=` for the correct option and `~` for distractors (`QuestionImportExportService::parseGift`).
- **Admin account creation** — The admin UI manages existing accounts. Public registration creates students and seeders provision showcase accounts (`routes/api.php`, `CreateNewUser`, `ShowcaseSeeder`).
- **Multi-tenancy** — Each deployment serves one institution. The profile institution field is descriptive and does not partition records or permissions (`UserProfile`, course and submission policies).
- **Data** — Demo Academy uses fictional accounts and data. Manual reset discards demo changes. Use sample data only and keep real personal information out of the showcase (`demo:reset`).
