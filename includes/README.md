# includes/

Shared PHP logic loaded with `require_once`. Not web-accessible (`.htaccess` denies direct requests).

| File | Purpose | Task · Module | Stage |
|---|---|---|---|
| `helpers.php` | `e()` output escaping, date and "due in N days" formatting, status-label helpers | MOD-01 | F (week 1) |
| `mock-data.php` | Arrays shaped like future query results (wireframe sample content). Shrinks as pages are wired; deleted at Gate 2 | MOD-01 | F only |
| `care-guide.php` | AI care guide: the five sections, `care_guide_species()` (which name a plant's guide is for) and `normalise_species()` (the cache key). Stage B adds reading and saving `care_guides` | new, no Task Sheet ID yet | F, then B |
| `reminder-form.php` | Add a reminder: choices, server-side checks and saving (`reminder_form_save()`), Undo and the toast. Shared by the Dashboard and the Plant Profile | CORE-22, CORE-23 | F, then B |
| `header.php` / `footer.php` | Public and logged-in top navigation, mobile bottom bar, footer; active page highlight. Session check added in stage B | CORE-06 · MOD-01 | F → B |
| `flash.php` | Toast messages (with Undo) and inline form errors | CORE-05 · MOD-01 | F → B |
| `db.php` | One shared PDO connection from `config/config.php` (exceptions on, emulated prepares off) | CORE-03 · MOD-01 | B (week 8) |
| `auth.php` | Sessions (`start_session()`), CSRF tokens, `current_user()`, `attempt_login()` with the lockout, `log_in()` / `log_out()`, `require_login()`. Ownership checks come with each page | CORE-09 – CORE-12 · MOD-03 | B |
| `upload.php` | Secure image upload: `finfo` MIME check, 5 MB limit, random names, resize to 1600 px | CORE-17 · MOD-05 | B (week 9) |
| `ml-client.php` | cURL client for the Flask service (multipart image, 10 s timeout, offline fallback) and `ml_predictions` logging | ML-02, ML-11 · MOD-11 | M (week 11+) |

Every page follows the same pattern:
```php
<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';   // stage F — replaced by db.php + auth.php in stage B
$page_title = 'My Garden';
include __DIR__ . '/../includes/header.php';
?>
<!-- page HTML -->
<?php include __DIR__ . '/../includes/footer.php'; ?>
```

## Logging in to preview the site

Since CORE-09 the login is real (`auth.php`): a new browser is a **visitor**. Log in as Nimali with `nimali.grows` and
the demo password from [`database/README.md`](../database/README.md) to see her full mock garden, or **Create account**
to see the site as a brand-new member with no plants. **Log out** (account menu) makes the browser a visitor again.
The old `?member` and `?guest` shortcuts are gone: they let anyone see a member's pages without a password.

| Add | You see |
|---|---|
| `?empty` | While logged in as Nimali: her pages as a brand-new member with no plants yet (state S1) |
