# Overnight backend build: progress

Branch `backend-overnight` (from `feature/garden` at `9863492`). Started 12 Nov 2026.
Decisions are in [DECISIONS.md](DECISIONS.md); the final summary will be in REVIEW.md.

## Plan
| Step | What | Status |
|---|---|---|
| 3.2 | Collections save: new, add plants, delete (CORE-13) | done |
| 3.3 | Secure uploads `includes/upload.php` + Settings avatar (CORE-17) | done (no resizing until GD is on, D5) |
| 3.4 | Add / Edit plant saves (CORE-16) | done |
| 3.5 | Plant profile reads story, photos, care guide, likes (CORE-18, CORE-21) | done |
| 3.6 | Add to story, delete plant (CORE-19, CORE-20) | done |
| 3.7 | Reminders: add, Done, Undo (CORE-22, CORE-23) | done |
| 3.8 | Dashboard and Landing counts, Phase 3 test pass (CORE-24/25/27/28) | in progress |
| 4.x | Community and exchange from the database (COM-01 … COM-15) | to do |
| 5 | AI care guide with Ollama (`llm-client.php`, `api/care-guide.php`) | to do |
| 6 | ML: PHP client with offline fallback (`ml-client.php`) | to do |
| 7 | Security pass over everything built | to do |

## Log
- Setup: branch created. PHP has curl, fileinfo, mbstring, pdo_mysql; **GD is not loaded** (php.ini line 931 `;extension=gd`). Ollama answers on :11434. Flask (:5000) is not running and `ml-service/` has no code yet.
- 3.2 done: `create_collection()` (transaction), `move_plants_into_collection()`, `delete_collection()` in garden-data.php, all with `AND user_id = ?`. garden.php checks the CSRF token on every POST. Every "CSRF token goes here" placeholder in the project became `csrf_field()`. Mock collection functions and their session overlays removed. Tested: no token 403; empty/61-char/duplicate names; other members' plants and collections refused; delete keeps plants; a failing INSERT leaves nothing; all pages for visitor and Nimali without PHP errors. Test data removed (6 users, 23 plants, 12 collections, as before).
- 3.3 done (`60c8ab5`): `includes/upload.php` (`save_upload()`, `delete_upload()`, `resize_image()` used only with GD), `public/uploads/.htaccess`, `photo_url()` splits mock/ and uploads/. Settings saves, replaces and removes the avatar; old files are deleted; a failed save leaves no orphan file. Tested: PHP named .jpg, PHP behind a JPEG header, GIF, SVG, 6 MB, a 50000x50000 PNG header: all refused; a real PNG is saved, served as image/png and shown in the header; `delete_upload()` refuses mock/ and ../ paths. (Windows Defender blocked one test file that looked like a web shell; the same check passed with harmless PHP code.)
- 3.4 done: `add_plants()` (transaction: plants, reminders, first Story entry) and `update_plant()` (ownership + health note) in garden-data.php; `forget_photo()` deletes a file only when nothing uses it; plant-form.php saves for real with CSRF, photo upload, custom species; `photo_url(null)` shows `no-photo.svg`; `mock_add_plants()` and its overlay removed. Tested: all field errors, GIF refused, one plant with photo/reminder/story, three at once (numbered, 6 reminders), custom species escaped, edit with health note and photo swap, Monty not editable by others (404). To do in 3.5: show the 'Saved <name>' toast that Edit puts in `$_SESSION['plant_toast']`.
- 3.5 done: `plant_story()` and `plant_photos()` (garden-data.php), `care_guide_get()` + `care_guide_clean()` (care-guide.php, a cached guide counts only with all five sections); plant.php reads them; the Edit page's 'Saved <name>' toast shows once; story-entry.php copes with a NULL note. Likes were already real counts (3.1); the Like button itself is Phase 4. Tested: Monty's story, AI line, gallery, cached guide; Tommy's health check; Penny shows Generating; visitor read-only view, private plant 404; a new member's plant and its edit toast.
- 3.6 done: plant.php saves Add to story (form=story: note, milestone, care with the reminder moved on, optional photo, status refreshes the plant's health) and Add photo (form=photo, plant_photos); garden.php deletes plants with `delete_plant()` (rows by CASCADE, files with `forget_photo()`). plant.js now lets both popups submit (checks only) and its fake-entry code is gone; unused templates removed. mock_delete_plant() and its overlay removed. Tested: empty note, escaped HTML note, care line moves the reminder (+5 days) without touching health, future date clamped, unknown kind -> note, GIF refused, gallery with and without file, other members cannot post to or delete Monty, deleting a plant removes its rows and its 3 photo files. Fixed: the toast printed task_name() HTML; it now uses task_label().
- 3.7 done: reminder-form.php saves through garden-data.php: `save_reminder()` (INSERT … ON DUPLICATE KEY UPDATE), `find_reminder()`, `remove_reminder()`, `mark_reminder_done()` (reminder moves on or one-off deleted + Story care line, one transaction), `reminder_done()` (ownership by SELECT, since rowCount() counts only changed rows). repeat_days come back as lists (`reminder_row()`). Dashboard checks CSRF. The last session-only plant functions (mock_add_reminder, mock_add_health_log, mock_remove_health_log, mock_undo_reminder) and their overlays are gone; mock-data.php now only fakes the exchange (Phase 4). Tested on Dashboard and plant page: field errors, add/replace/undo, daily/days/interval/once, mark done (+care line), undo (line removed), one-off finished and restored, another member cannot add to or mark Monty's reminders.
