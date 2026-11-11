# Decisions made during the overnight build

Ranshitha asked me to work without stopping for questions and to choose the simplest sensible option, writing each
choice here. Each entry: the question, what I chose, and why. Change any of them by telling me.

| # | Question | Choice | Why |
|---|---|---|---|
| D1 | Where do the tracking files go? | `PROGRESS.md`, `DECISIONS.md`, `REVIEW.md` at the repo root | Asked for by name; files (not folders) at the root follow the "no new top-level folders" rule |
| D2 | May tests change the demo data? | No. Write tests use throwaway members (`test.*` usernames) that the tests create and delete. `seed.sql` is never run, because it empties every table | "Don't delete my existing data" (your account `rsith99` is in the database) |
| D3 | Obsidian notes during the night? | One summary note at the end instead of a work-log entry per step | Notes are for you to study; writing them per step would halve the work done tonight. REVIEW.md lists everything they will need |
| D4 | Collection rename and privacy change (CORE-13) | Not built | My Garden has no button or form for them; building them means designing new UI, which is your call. Create, add plants and delete are wired |
| D5 | GD (PHP's image library) is switched off in php.ini, so uploads cannot be resized | Uploads are still checked fully (finfo type, 5 MB, readable dimensions, at most 40 megapixels) and saved under random names; the resize to 1600 px runs by itself once GD is on (`extension_loaded('gd')`). I did not edit php.ini | php.ini is your machine's configuration and needs an Apache restart. To switch GD on: in `C:/xampp/php/php.ini` remove the `;` before `extension=gd` (line 931), then restart Apache in XAMPP |
| D6 | Where uploaded photos go | `public/uploads/avatars/`, `plants/`, `stories/`, `listings/`, made on first use; the database stores e.g. `plants/<32 hex>.jpg`. `photo_url()` sends `mock/…` paths to `assets/img/`, so the demo rows keep their drawings | One folder per kind keeps clean-up simple; a random name cannot be guessed or chosen |
| D8 | Changing a plant's health on the Edit page | Saved, and it adds a Story note "Health changed to Thriving on the Edit page." | `plants.health_status` is defined as the status of the newest Story entry with one (data dictionary); without the entry the two would disagree |
| D9 | Several plants added at once ("How many?") share one uploaded photo | One file, used by every row; files are deleted only when nothing uses them any more (`forget_photo()` counts uses across plants, photos, story entries, listings and avatars) | Copying the file 20 times wastes space; counting uses also covers a plant's photo that is still in its first Story entry |
| D10 | A plant saved with no photo | The species' sample drawing if the species is known, else a new neutral `assets/img/no-photo.svg` (`photo_url(null)`) | `plants.photo` may be NULL, and an empty `src` would show a broken image |
| D7 | A second lock on the uploads folder | `public/uploads/.htaccess`: PHP switched off, script-like file names refused, no folder listing. Committed (`.gitignore` now un-ignores it) | If a bad file ever got past the checks, Apache still would not run it. Tested: a `.php` file there gives 403; PHP code inside a `.jpg` comes back as plain bytes |
