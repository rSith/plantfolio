# Decisions made during the overnight build

Ranshitha asked me to work without stopping for questions and to choose the simplest sensible option, writing each
choice here. Each entry: the question, what I chose, and why. Change any of them by telling me.

| # | Question | Choice | Why |
|---|---|---|---|
| D1 | Where do the tracking files go? | `PROGRESS.md`, `DECISIONS.md`, `REVIEW.md` at the repo root | Asked for by name; files (not folders) at the root follow the "no new top-level folders" rule |
| D2 | May tests change the demo data? | No. Write tests use throwaway members (`test.*` usernames) that the tests create and delete. `seed.sql` is never run, because it empties every table | "Don't delete my existing data" (your account `rsith99` is in the database) |
| D3 | Obsidian notes during the night? | One summary note at the end instead of a work-log entry per step | Notes are for you to study; writing them per step would halve the work done tonight. REVIEW.md lists everything they will need |
| D4 | Collection rename and privacy change (CORE-13) | Not built | My Garden has no button or form for them; building them means designing new UI, which is your call. Create, add plants and delete are wired |
