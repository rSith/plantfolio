# Phase 0 · Baseline (before any change)

**Date:** 1 January 2027 · **Commit tested:** `3820163` on `feature/ui-living-plants` · **Working tree:** clean

This is the "before" picture. After each batch of work, the same checks are run again and compared with this page.
Labels: **Verified** = I ran it or read it in the code. **Inferred** = a conclusion from the code. **Not tested** = I could not check it.

## 1. Where each check ran

| Place | Used for | Why |
|---|---|---|
| **Your site** (`localhost/plantfolio`, XAMPP) | Pages load, response headers, blocked files, landing content, screenshots of four pages | It is the real setup |
| **My copy** (the committed files, own empty database filled from `seed.sql`, PHP 8.3, MariaDB 10.11) | Anything that writes data, security tests, axe, Lighthouse, the 375/768/1280 px screenshots | Your data stays untouched (decision D2) |

My copy uses `seed.sql`, so its counts (5 members, 8 listings) differ from yours (8 members, 9 listings). My copy could not load the Yaldevi font, so its
screenshots show a fallback font. Your real site does load Yaldevi.

## 2. Services (Verified)

| Service | State on 1 January 2027 |
|---|---|
| Apache 2.4.58, PHP 8.2.12, MySQL | Running; the site opens |
| Flask (port 5000) | Not running |
| Ollama (port 11434) | Not running |

So real answers from Pl@ntNet and Ollama are **Not tested** in this audit. I tested the "service is off" states, and the
success path with a small stand-in that returns the same JSON as Flask.

## 3. Git and secrets (Verified)

- 229 commits. The branch is 57 commits ahead of `develop`, and it is **not on GitHub**. The last commit on
  `origin/develop`, as your computer last saw it, is from 11 November 2026 (finding REL-01).
- `config/config.php` and `ml-service/.env` hold secrets. Both are ignored by Git and were never committed.
- `database/backup_before_qa.sql` is ignored by Git and answers 404 in the browser.

## 4. System map

| Part | Content |
|---|---|
| Pages | 19 files in `public/` (two are redirects: `explore.php`, `exchange.php`; one is the developer `styleguide.php`) |
| JSON endpoints | `public/api/`: `care-guide`, `check-username`, `disease-guide`, `species-about` |
| Shared PHP | `includes/`: `helpers`, `db`, `auth`, `header`, `footer`, `upload`, `garden-data`, `exchange-data`, `community-data`, `mock-data`, `care-guide`, `disease-guide`, `llm-client`, `ml-client`, `reminder-form` |
| UI pieces | 27 files in `partials/` |
| Database | 18 tables, 26 foreign keys. `schema.sql` + `seed.sql` import cleanly, twice in a row |
| Styles and scripts | `variables`, `components` (3,062 lines, 76 KB), `layout`, one CSS file per page; 8 plain JavaScript files |
| Outside services | Google Fonts; Flask, then the Pl@ntNet API; Ollama |

## 5. Main journeys

| Journey | Result | Where |
|---|---|---|
| Register, log in, log out | Pass | Copy |
| Add, edit, delete a plant (with photo) | Pass; its logs are removed too | Copy |
| Complete a reminder, then Undo | Pass: 30 Dec → 6 Jan → back to 30 Dec | Copy |
| Identify a plant, save it to the garden | Pass with the stand-in; offline state also passes | Copy |
| Health check | Pass with the stand-in: 22% shown as "Possible match" | Copy |
| Search and filter the community; no results | Pass, with and without JavaScript | Copy |
| Create a listing, show interest | Pass | Copy |
| Mark exchanged, rate | Works, but see FUN-02 | Copy |
| Regenerate the care guide with Ollama off | **Fail**: the saved guide is deleted (FUN-01) | Copy |
| Delete account | Pass: rows and plant photos are removed | Copy |

## 6. Security tests (my copy only)

| Test | Result |
|---|---|
| `' OR '1'='1` in search | Pass: no rows, shown as text |
| `<script>alert(1)</script>` as nickname and in search | Pass: shown as text |
| POST without a CSRF token | Pass: 403 |
| Open another member's Edit page; delete their plant | Pass: 404; nothing deleted |
| Another member's private plant | Pass: 404 |
| PHP code named `x.jpg` | Pass: "Use a JPG or PNG photo." |
| 6 MB file | Pass: refused. The message said "Choose a photo of your plant first", because my server's own limit cut it first. Check the message on XAMPP |
| Photo with GPS data, 3000 × 2000 px | Pass: saved at 1600 × 1067 px with the GPS data gone |
| Five wrong passwords | Pass: the 6th try says "Too many attempts" |
| 15 sign-ups in a row | **Fail**: all 15 accounts were created (SEC-03) |
| Second browser after a password change | **Fail**: still logged in (SEC-04, already in `QA_REPORT.md`) |
| Strange addresses (`id[]=1`, `u=%FF`, `page=99999`) | Pass: no PHP warnings |
| `.git/config`, `seed.sql`, `config.php`, `includes/` in the browser | Pass: 403 or 404, on your site |

## 7. Lighthouse, mobile (my copy, PHP's small test server)

Performance on your XAMPP will differ. Use these numbers only to compare before and after on the same copy.

| Page | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|
| Landing | 97 | 100 | 96 | 100 |
| Log in | 98 | 100 | 96 | 100 |
| Sign up | 98 | 96 | 96 | 100 |
| About | 99 | 95 | 96 | 100 |
| Community | 97 | 100 | 96 | 100 |
| Listing | 97 | 100 | 96 | 100 |
| Public profile | 98 | 100 | 96 | 100 |
| Dashboard | 97 | 100 | 96 | 100 |
| My Garden | 96 | 100 | 100 | 100 |
| Plant profile (owner) | 92 | 100 | 100 | 100 |
| Add plant | 98 | 100 | 100 | 100 |
| My exchanges | 98 | 100 | 100 | 100 |
| Identifier | 98 | 100 | 100 | 100 |
| Settings | 98 | 100 | 100 | 100 |

All pages already meet the targets in the brief. The 96 comes from the missing site icon (`favicon.ico`, 404). *(Corrected on 1 January 2027: I first blamed the blocked font.)* Lighthouse gives SEO 100 even
though there is no sitemap, robots file or sharing data: it checks only a few basics, so do not use that 100 as proof.

## 8. Accessibility and layout

- **axe**, 27 page states at 375 and 1280 px: two rules failed, `link-in-text-block` (Sign up, About) and
  `label-content-name-mismatch` (the account menu, on every member page). At 375 px on the Dashboard, axe could not decide the contrast of 4 elements.
- **Layout**, 27 page states at 375, 768 and 1280 px: no sideways scroll and no broken image. Also none at 320 px on seven public pages.
- **W3C HTML checker**, 16 pages: 6 errors, all the same one (a preview `<img>` with no `src`).
- **W3C CSS checker**: complaints only about newer CSS that it does not know yet (`@container`, `@starting-style`). Not faults.
- **Not tested:** a real phone, Firefox, Edge, a screen reader, a full keyboard-only journey, OWASP ZAP (not installed).

## 9. Baseline screenshots

`baseline/` has one image per page, with the three widths side by side (long pages are cut). On tall images the phone's
bottom bar appears in the middle: that is how full-page capture draws a fixed bar, not a fault.
