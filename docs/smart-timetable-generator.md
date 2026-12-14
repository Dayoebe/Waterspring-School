# Smart Timetable Generator

The timetable builder now supports deterministic automatic generation and assisted period suggestions. It generates one selected class at a time and treats every other class timetable as a read-only conflict reference.

## Required setup

Before generating a class timetable:

1. Assign subjects to the class in Subject Management.
2. Assign at least one eligible teacher to every scheduled subject, either for the selected class or as a general subject teacher.
3. Open the class timetable and set the exact weekly period allocation for each subject.
4. Optionally mark core/morning subjects, enable double periods, set the maximum periods per day, avoid days, and define teacher availability.

The generator never invents subjects, teachers, or weekly allocations. Missing setup is reported as an unscheduled reason.

## Generation workflow

Choose one regeneration mode every time:

- **Replace selected class:** builds a new proposal and replaces only that timetable when the administrator saves it.
- **Preserve locked periods:** keeps approved locked cells and schedules around them.
- **Fill empty periods:** leaves every existing cell untouched and fills only free cells.

Click **Generate Timetable with AI** (or **Regenerate Timetable**) to create a preview. The scheduling result is not written or published automatically. Review its grid, validation report, and unscheduled allocation report, then choose **Save Draft**. Publishing is a separate action and is blocked while mandatory errors or incomplete allocations remain.

Natural-language instructions are optional. The existing resilient AI provider translates supported instructions into editable preferences only. If AI is unavailable, a local interpreter handles common subject, morning, double-period, and avoid-day instructions. The deterministic scheduler and validator remain fully functional offline.

## Enforced rules

- No teacher can occupy overlapping periods in different classes.
- Only teachers assigned to the subject and selected class can be used.
- Teacher availability is mandatory.
- The default parallel-class policy prevents the same subject at the same time within the same named year, such as Year 7 Tulip and Year 7 Lilly.
- Double-period blocks contain exactly two adjacent lesson slots and never cross a break.
- Weekly allocations must match exactly before publication.
- Locks survive preserve-locked regeneration.
- An optimistic timetable revision prevents an old preview from overwriting a newer administrator update.
- Saves use transactions and lock the selected timetable row. Other class cells are never deleted or updated.

## Manual and assisted editing

Select any non-break cell to change its subject and eligible teacher, clear it, request ranked suggestions, lock/unlock it, or begin a move/swap and click a destination cell. Manual allocations pass through the same mandatory conflict validator used by automatic generation.

## Audit information

Every generation preview records its class, term, creator, settings, base revision, previous cells, proposed cells, and validation result in `timetable_generation_runs`. Timetables retain draft/published status, revision, generation settings, validation results, publisher, and publication time.
