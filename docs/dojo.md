# Watersprings Dojo

Watersprings Dojo is the school's integrated positive-recognition module. It records academic achievement and positive character while reusing existing House membership and Face of the Week records.

Dojo is the single user-facing points programme. The former House Points page is retired and redirects to Dojo. Existing House memberships and historical House ledger records are retained, while new Dojo transactions produce the House standings shown inside Dojo.

## Access

Open **Student Life → Watersprings Dojo**. Teachers can score only students in classes assigned through the existing ClassPilot access rules. Students can see their own profile. A parent can see only children connected through an active, verified parent record with academic access. Principals and authorised administrators manage rules, reviews, reports and weekly nominations.

## Scoring and audit rules

- Every award has one student, class, category, reason, staff member, timestamp and optional private evidence file.
- High-value categories may require approval by a second authorised staff member.
- Approved points create an immutable ledger transaction. An error is reversed with a separate correction transaction; the original is retained.
- Duplicate requests are protected by a deterministic key and a short application lock.
- House totals use the student's House membership captured at the award date, so later membership changes do not rewrite history.
- Category access can be limited to selected teachers.

## Weekly class winner workflow

The scheduled `dojo:calculate-weekly` command calculates each class independently from approved ledger entries. The school can configure its start/close day and time, minimum qualifying points and consecutive-winner rule. Ties are never broken automatically.

An authorised reviewer approves or rejects each proposal. Tie and override choices require a recorded reason. Approval creates a draft in the existing Face of the Week workflow; public publication remains a separate human approval. Public score display is controlled in Dojo settings.

The scheduler runs the calculation hourly so each school's own close time is honoured. Repeated runs are idempotent and never replace an approved or rejected decision.

## Badges and reports

Threshold badges are awarded automatically from approved net ledger points. Authorised staff may also award a badge manually with a required reason. The overview exports a school-scoped CSV ledger and supports the selected class filter.

## Operations

Run migrations and refresh role permissions after deployment:

```bash
php artisan migrate --force
php artisan permissions:sync-matrix
```

Ensure the standard Laravel scheduler and queue worker are running. Evidence files remain private application storage and should follow the school's retention policy.
