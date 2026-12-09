# Watersprings Personalised Learning (WSPL)

Tagline: **Every learner is different. Every learning journey should be different.**

## Architecture decisions

- WSPL extends the existing Laravel 12 and Livewire 3 application; it does not introduce another login, student, parent, staff, payment, notification, storage, assignment, assessment, or AI-provider system.
- All WSPL records are school-scoped. Existing `users`, `student_records`, parent links, classes, academic periods, fee ledgers, audit events, media storage, assignments and ClassPilot providers remain the sources of truth.
- Sensitive support information must be authorised on the server and exposed only to the student, verified guardians, assigned tutors/coordinators, and explicitly authorised school staff.
- AI output is advisory and reviewable. It cannot diagnose learners, assign medical/disability labels, approve enrolment, alter an approved plan, publish formal material, or issue final academic grades without human review.
- Historical requests, consent, plans, baselines, reviews, tutor assignments and progress records will be append-only or versioned where appropriate. Archiving a programme must not erase learning history.
- Group learning uses shared delivery while retaining individual objectives, assessment, attendance and progress records.

## Existing infrastructure reused

- Roles and permissions: Spatie Laravel Permission plus `PermissionMatrix` and `permissions:sync`.
- School and family scope: `User`, `StudentRecord`, `ParentRecord`, `MyClass`, academic-year placement helpers and `StudentRecordAccessService` patterns.
- Accountability: immutable `AuditEvent` records through `AuditTrail`.
- Learning work: existing assignments, CBT, Open Learning, schemes, portfolio and student-support modules.
- Finance: existing fees, invoices, payment attempts, Paystack and Flutterwave services.
- AI: ClassPilot's replaceable Groq, Gemini and OpenRouter provider boundary.
- Files: existing Cloudinary/local storage and protected-download conventions.
- UI: existing dashboard layout, Livewire menu, Tailwind and Alpine.

## Delivery checklist

### Phase 1 — Foundation

- [x] Repository and architecture mapping
- [x] School-scoped pathway and programme schema
- [x] Programme/pathway models and relationships
- [x] Safe incremental migrations
- [x] WSPL permission catalogue and restricted external-tutor role
- [x] Programme policy and server-side authorisation
- [x] Default configurable pathways
- [x] Programme create/edit/activate/deactivate/archive workflow
- [x] Target classes, delivery methods, pricing and approval configuration
- [x] Coordinator assignment
- [x] Audit events for sensitive management changes
- [x] Dashboard route and role-aware navigation
- [ ] Browser acceptance with representative role accounts

### Phase 2 — Enrolment

- [x] Parent, student and teacher-recommended request entry points
- [x] Request status history and confidential observations
- [x] Review, assessment-required, escalation, approval and rejection workflow
- [x] Versioned parent consent and deduplicated status notifications
- [x] Coordinator, administrator and financial-clearance gates
- [x] Approval snapshot and enrolment activation
- [ ] Browser acceptance with representative role accounts

### Phase 3 — Learning plans and tutors

- [x] Versioned individual learning plans and measurable objectives
- [x] Append-only objective progress evidence
- [x] Immutable baseline assessments and progress reviews
- [x] Internal tutor profiles reusing staff accounts
- [x] Restricted external-tutor profiles with verification and approved programmes
- [x] Tutor assignment, reassignment and ending history
- [x] Tutor capacity, availability snapshots and pathway restrictions
- [ ] Browser acceptance with representative manager, tutor, parent and student accounts

### Phase 4 — Courses and learning delivery

- [x] Programme/course/module/lesson/activity hierarchy
- [x] Reviewed resources and protected in-site document viewing
- [x] Individual and group learning arrangements
- [x] Physical, online and self-paced sessions
- [x] Conflict-safe scheduling, attendance history and individual lesson progress
- [x] Deduplicated participant and guardian session reminders
- [x] Participant-only online meeting links and protected course resources
- [x] Student, parent, tutor and coordinator learning dashboards
- [ ] Browser acceptance with representative manager, tutor, parent and student accounts

### Phase 5 — Assessments and progress

- [x] Existing assignment recipient targeting supports whole class, one student and selected student groups
- [x] Link existing assignments/CBT to courses, lessons and learning objectives
- [x] Immutable assessment attempts, history and objective-level evidence
- [x] Versioned parent progress reports with staff-only confidential observations
- [ ] Browser acceptance with representative manager, tutor, parent and student accounts

### Phase 6 — AI learning engine

- [x] Context-limited student tutor with rate limits and conversation ownership
- [x] Teacher resource assistant with mandatory human review
- [x] Advisory progress suggestions that never alter plans automatically
- [x] Usage monitoring, learner feedback and provider-failure handling
- [ ] Live-provider and browser acceptance with representative learner and teacher accounts

### Phase 7 — Finance and advanced features

- [x] Extend existing invoice/payment infrastructure for one-time and installment WSPL pricing
- [x] Scholarships, sponsored places and fee-waiver approval history
- [x] Paid-enrolment clearance derived from shared invoice balances
- [x] Portfolio milestones and completion-controlled certificates
- [x] Downloadable certificate PDFs with public minimal-data verification identifiers
- [x] Filtered programme reporting, CSV export and role-aware operational metrics
- [x] Configurable ClassPilot conversation retention with scheduled pruning
- [x] School-scoped authorisation, row locks, duplicate prevention and audit coverage
- [ ] Browser acceptance with representative finance manager, coordinator, parent and student accounts

## Deployment

Deployment must run the normal incremental migration pipeline and `php artisan permissions:sync-matrix`. Never use `migrate:fresh` or `migrate:refresh`. Configure `CLASS_PILOT_RETENTION_DAYS` (default 90, minimum 7) and keep the Laravel scheduler active for daily conversation pruning. Production role and browser acceptance should be completed after deployment with representative non-sensitive accounts.
