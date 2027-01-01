# Phase 4 · Improvement plan

**Status: approved and built on 1 January 2027.** Your decisions: contact only after Accept · no cart · delete unsaved photos · no contact email · no push yet · P0, P1 and P2. Results: [`06-final-report.md`](06-final-report.md).

**Goal:** fix what is unsafe or untrue, then strengthen the weak lecture topics, without redesigning a site that already looks and works well.
**Based on:** the findings in `02-project-audit.md` and the scores in `03-coverage-matrix.md`.
**Date to watch:** `docs/ROADMAP.md` puts the final regression, report and release in the week of 18–24 January 2027. If the real date is earlier, build P0 and P1 only.

## 1. Rules for every item

- Plain PHP, PDO, MySQL, hand-written CSS and vanilla JavaScript. No framework, package or build step.
- Same folders, addresses, names, colours, fonts and tokens.
- Prepared statements, `e()`, a CSRF token and an ownership check in every new write. Core tasks work without JavaScript.
- Database backup first. Each schema change is its own file in `database/migrations/`, with the matching change in `schema.sql` and `data-dictionary.md`. Each file ends with the SQL that undoes it, as a comment.
- One logical change per commit, on a new branch `feature/cmis3124-improvements` made from the current one. No push or merge without your yes.

## 2. Ideas checked against the site

| Idea | Already there? | Decision | Reason |
|---|---|---|---|
| Listing type, condition, size, town | Yes | **Keep** | Complete and clear |
| Availability | Only open or closed | **Improve** | IMP-05 adds "Reserved" |
| Search, filters, sort, Load more | Yes | **Keep** | Works without JavaScript too |
| Saved listings | No | **Add** | IMP-10, the honest equal of a wishlist |
| Tracked requests | Partly: new, seen, withdrawn | **Improve** | IMP-05 |
| Trust signals | Yes, but can be abused | **Improve** | IMP-05 |
| Similar listings | No | **Add** | IMP-09, covers recommendation engines (10.08) |
| Safe-trading advice | Yes, on each listing | **Keep** | Links to the guidelines |
| Report a listing | No; the guidelines promise removal | **Add** | IMP-12 |
| Terms and privacy pages | No | **Add** | IMP-03 |
| Cart and checkout | No | **Option A** (section 3) | |
| Landing page | Strong: one message, one main button | **Keep** | Only the AI example changes (IMP-02) |
| Cards, spacing, forms, toasts, empty states | Consistent | **Keep** | Small faults only (IMP-04) |
| Skeleton screens | No | **Reject** | Pages arrive complete from the server, so there is nothing to wait for |
| Motion with `prefers-reduced-motion` | Yes, plus Pause motion | **Keep** | |
| Dark mode | No | **Reject** | Every badge, drawing and the evening wall would need new checks; high risk so near the end |
| Responsive images, WebP, caching | Landing hero only | **Improve** | IMP-11 |
| Security headers and CSP | Three headers, no CSP | **Improve** | IMP-12 |
| SEO data, sitemap, sharing | Titles only | **Add** | IMP-08 |
| Basic PWA | No | **P3** | Optional topic; needs HTTPS |
| Improve the three AI tools | – | **Improve** | IMP-01, IMP-02 |
| A new AI feature | – | **Reject** | No user problem asks for one; honesty about the existing three matters more |

## 3. Cart: option A or B?

**I recommend A, stay exchange-only.** Saved listings plus tracked requests show the same skills as a cart: choose, keep, request, follow, complete.

- I found no brief or marking guide in your notes that asks for a cart. Your submitted proposal describes swapping and giving away.
- Your own guideline 3 says "Swap or give, never sell" and that listings asking for money are removed. A checkout, even a simulated one, would contradict it.
- In the viva, `10.06 Shopping Carts.md` can be answered by comparing each cart function with its exchange equivalent.

Choose B only if your lecturer requires a cart.

## 4. Priority

Priority = (module + user + impact) ÷ (effort + risk), each scored 1–5. P0 comes first whatever its score.

| Group | Item | Module | User | Impact | Effort | Risk | Priority |
|---|---|---|---|---|---|---|---|
| P0 | **IMP-01** Safe Regenerate for the AI care guide | 3 | 4 | 2 | 1 | 1 | (3+4+2) ÷ (1+1) = **4.50** |
| P0 | **IMP-02** Honest and limited photo handling for the AI tools | 5 | 4 | 2 | 2 | 2 | (5+4+2) ÷ (2+2) = **2.75** |
| P1 | **IMP-04** Accessibility and small visible faults | 5 | 4 | 3 | 2 | 1 | (5+4+3) ÷ (2+1) = **4.00** |
| P1 | **IMP-06** Usability test, phone test and matching documents | 5 | 3 | 3 | 2 | 1 | (5+3+3) ÷ (2+1) = **3.67** |
| P1 | **IMP-03** Privacy page, terms page and a real contact | 5 | 3 | 2 | 2 | 1 | (5+3+2) ÷ (2+1) = **3.33** |
| P1 | **IMP-07** Finish two member controls | 2 | 4 | 2 | 2 | 1 | (2+4+2) ÷ (2+1) = **2.67** |
| P1 | **IMP-05** Tracked exchange requests | 5 | 5 | 5 | 4 | 3 | (5+5+5) ÷ (4+3) = **2.14** |
| P2 | **IMP-09** Similar listings | 5 | 4 | 4 | 2 | 1 | (5+4+4) ÷ (2+1) = **4.33** |
| P2 | **IMP-08** SEO and sharing | 5 | 2 | 3 | 2 | 1 | (5+2+3) ÷ (2+1) = **3.33** |
| P2 | **IMP-10** Saved listings | 4 | 4 | 4 | 2 | 2 | (4+4+4) ÷ (2+2) = **3.00** |
| P2 | **IMP-11** Faster pages: caching, compression, smaller photos | 5 | 3 | 2 | 2 | 2 | (5+3+2) ÷ (2+2) = **2.50** |
| P2 | **IMP-12** Security and safety hardening | 5 | 3 | 2 | 3 | 2 | (5+3+2) ÷ (3+2) = **2.00** |
| P3 | P3-1 Remove the old sample data from `mock-data.php` | 3 | 1 | 2 | 3 | 3 | **1.00** |
| P3 | P3-2 Basic PWA | 3 | 2 | 3 | 3 | 3 | **1.33** |
| P3 | P3-3 Download my data | 3 | 2 | 1 | 2 | 2 | **1.50** |
| P3 | P3-4 Free hosted AI as a switchable second provider | 3 | 3 | 3 | 3 | 3 | **1.50** |

**Build order:** 01 → 02 → stop → 04 → 03 → 07 → 05 → 06 → stop → 09 → 08 → 10 → 11 → 12 → stop.
It differs from the score in one place: 06 comes after 05, so that the test users try the new request flow.

## 5. The 12 items

### P0 · Fix

#### IMP-01 Safe Regenerate for the AI care guide
- **Purpose:** never lose a saved guide (FUN-01). The new guide is written and checked first, then replaces the old one in one step. If Ollama is off, the old guide stays and a message says so.
- **Lessons:** 14.02, 05.08 · **Database:** none
- **Files:** `public/plant.php`, `includes/care-guide.php`, `public/api/care-guide.php`, `public/assets/js/care-guide.js`
- **Done when:** with Ollama off, Regenerate leaves the number of rows in `care_guides` the same and shows "Couldn't write a new guide. The saved one is kept."
- **Tests:** Ollama off; slow; broken JSON; four of the five sections; valid answer; a non-owner sends the request.
- **Undo:** revert the commit · **Depends on:** nothing

#### IMP-02 Honest and limited photo handling for the AI tools
- **Purpose:** say truthfully what happens to a photo, and keep less (ETH-01, ETH-03, FUN-07, FUN-08).
  1. Beside each upload button: "Your photo is sent to Pl@ntNet to find a match. If you don't save the result, we delete it after 7 days."
  2. Correct the sentences on the landing page and Health Check, and name Pl@ntNet on the Identifier.
  3. Delete unsaved scans older than the limit, with their result rows, and photos left over when Flask failed. This runs on a later visit, so no scheduler is needed.
  4. The landing page no longer shows a result level that the current service cannot give.
  5. Pet safety can say "not known"; "Unknown parasitic pathogen" becomes "Not sure".
- **Lessons:** 10.10, 12.02, 14.05, 01.06 · **Database:** no schema change. Old unsaved scan rows and files are deleted (your decision 3)
- **Files:** `public/index.php`, `identify.php`, `health-check.php`, `plant-form.php`, `includes/ml-client.php`, `includes/garden-data.php`, `includes/helpers.php`
- **Done when:** every upload place shows the notice; an 8-day-old unsaved scan is gone after the next visit; a saved scan, or a photo used by a plant, is never deleted.
- **Tests:** scans aged 6 and 8 days; saved and unsaved; a photo shared by two rows; Flask off.
- **Undo:** revert the commit; deleted photos come back only from the backup made first · **Depends on:** decision 3

### P1 · Strengthen

#### IMP-03 Privacy page, terms page and a real contact
- **Purpose:** legal basics in plain words (ETH-02, ETH-04, FUN-03). What is stored, why, for how long, who receives it (Pl@ntNet, Google Fonts), your rights; who owns member photos; swaps are between members.
- **Lessons:** 10.10, 10.11, 12.07 · **Database:** none
- **Files:** new `public/privacy.php` and `public/terms.php`; `includes/footer.php`, `public/register.php`, `login.php`, `about.php`, `settings.php`
- **Done when:** both pages are in the footer and on Sign up; every statement matches the code; no `.example` address is left.
- **Tests:** compare each sentence with the code; links; axe; 375 px.
- **Undo:** revert · **Depends on:** IMP-02, and the contact address (decision 4)

#### IMP-04 Accessibility and small visible faults
- **Purpose:** A11Y-01 to 03, UX-01, UX-03, FUN-06, HTML-01 and the table caption.
- **Lessons:** 09.03, 09.04, 05.09, 04.04, 00.04 · **Database:** none
- **Files:** `components.css`, `dashboard.css`, `header.php`, `dashboard.php`, `listing.php`, `my-exchanges.php`, `partials/rating.php`, the pages with the word "Explore" or an empty preview image
- **Done when:** axe shows 0 serious issues on the 27 page states; targets are at least 24 px everywhere and 44 px for main controls on phones; all due tasks are visible or counted; the HTML checker shows 0 errors on the 16 pages.
- **Tests:** axe, HTML checker, keyboard-only pass, before/after images at three widths.
- **Undo:** revert · **Depends on:** nothing

#### IMP-05 Tracked exchange requests
- **Purpose:** a fair exchange that both people can follow (FUN-02, SEC-01).

  `Requested → Accepted or Declined → Handed over (owner) → Received (other member) → both may rate`

  Accepting one request marks the listing "Reserved". The owner can cancel the reservation. Other people see "Reserved" or "Not chosen". If the receiver never confirms, no rating opens, and the owner can cancel. Contact details appear when decision 1 says.
- **Lessons:** 10.05, 10.06, 10.09, 05.08 · **Database:** migration 001: `listing_interests.status` also allows `accepted` and `declined`; new `responded_at`. "Handed over" uses the existing `exchanged_with`; `exchanged_at` stays empty until the receiver confirms. Finished exchanges keep working because their `exchanged_at` is already filled
- **Files:** `includes/exchange-data.php`, `public/listing.php`, `my-exchanges.php`, `community.php`, `partials/listing-card.php`, `my-exchanges.css`, database files
- **Done when:** nobody can be rated without confirming; only one request per listing can be accepted, even with two clicks at once; a declined member cannot re-open the request by sending it again; every old exchange and rating still shows.
- **Tests:** every step as owner, chosen member, another member and guest; changed IDs; withdraw after accept; delete an account in the middle; the migration on a copy of your data.
- **Undo:** the undo SQL (accepted → seen, declined → withdrawn), then revert · **Depends on:** decision 1 and a backup

#### IMP-06 Usability test, phone test and matching documents
- **Purpose:** the only Document topics at 0 (UX-02, DOC-01).
- **Lessons:** 05.10, 06.06, 03.02, 03.04 · **Database:** none
- **Files:** new `docs/usability-test.md` (script, tasks from wireframe p5, blank result table); `README.md`, `CLAUDE.md`, `docs/ROADMAP.md`
- **Done when:** 5 people have tried the three main tasks, and real results are written down with at least one change made because of them; one real phone is checked; documents name the real fonts, colours and features. **I prepare it. You run it. I will not invent results.**
- **Tests:** compare each technical claim in the documents with the code.
- **Undo:** revert · **Depends on:** IMP-05; five volunteers

#### IMP-07 Finish two member controls
- **Purpose:** rename a collection or change its privacy (FUN-05); add, change or remove an optional phone number (FUN-04).
- **Lessons:** 05.08, 10.10 · **Database:** none; the columns exist
- **Files:** `public/garden.php`, `settings.php`, `includes/garden-data.php`
- **Done when:** both save and survive a reload; duplicate names and bad phone numbers get a clear message; removing the phone stops sharing it on open listings.
- **Tests:** empty, too long, duplicate, another member's collection id, private to public and back.
- **Undo:** revert · **Depends on:** nothing

### P2 · Enhance

#### IMP-09 Similar listings
- **Purpose:** up to three open listings under a listing, each with its reason, for example "Same species · Kurunegala". A simple points rule (species, then category, type, town). No AI.
- **Lessons:** 10.08, 14.02 · **Database:** none
- **Files:** `includes/exchange-data.php`, `public/listing.php`, `partials/listing-card.php`, `listing.css`
- **Done when:** it never shows the same listing, the viewer's own, a closed or a reserved one; the section disappears when nothing matches.
- **Tests:** no match; one match; equal points; listing without a species.
- **Undo:** revert · **Depends on:** IMP-05 (Reserved)

#### IMP-08 SEO and sharing
- **Purpose:** SEO-01. Own description per public page, canonical address, Open Graph tags, `robots.txt`, a sitemap from the database, structured data on listings and breadcrumbs, a Share button (copies the link where sharing is not supported).
- **Lessons:** 11.04, 11.06, 11.07, 14.04 · **Database:** none
- **Files:** `includes/header.php`, public pages, new `public/robots.txt` and `public/sitemap.php`, `app.js`
- **Done when:** private plants and member pages are never in the sitemap; empty searches are `noindex`; `styleguide.php` is closed outside development.
- **Tests:** private plant; special characters in names; valid XML. Real previews can be checked only after hosting, and search engines read `robots.txt` only at the top of a domain.
- **Undo:** revert · **Depends on:** IMP-03

#### IMP-10 Saved listings
- **Purpose:** a Save button on listings and a "Saved" tab in My exchanges.
- **Lessons:** 10.05, 10.06 · **Database:** migration 002: table `saved_listings` (`user_id`, `listing_id`, `created_at`, both ids together as the key)
- **Files:** `includes/exchange-data.php`, `public/listing.php`, `community.php`, `my-exchanges.php`, `partials/listing-card.php`
- **Done when:** it works without JavaScript; a closed listing stays in the tab marked "No longer available"; guests are asked to log in and come back.
- **Tests:** save twice; own listing; deleted listing; empty tab.
- **Undo:** drop the table, revert · **Depends on:** IMP-05

#### IMP-11 Faster pages
- **Purpose:** PERF-01 and PERF-02. Long caching for versioned files, compression, and a 640 px WebP copy of new photos, with the JPG as fallback.
- **Lessons:** 06.04, 06.06, 06.07, 06.08 · **Database:** none
- **Files:** `public/.htaccess`, `includes/upload.php`, `includes/helpers.php`, the card partials
- **Done when:** a second visit loads CSS, JavaScript and images from the browser's cache; HTML pages are never cached; cards use the small copy; old photos still show.
- **Tests:** headers before and after; change a CSS file and see it at once; PNG with transparency; delete a plant and both files go.
- **Undo:** revert; the small copies can be deleted safely · **Depends on:** the Apache modules for compression may be off in XAMPP. I would show you the lines; you change them

#### IMP-12 Security and safety hardening
- **Purpose:** SEC-02 to SEC-05 and "Report this listing".
- **Lessons:** 13.07, 13.09, 13.10, 10.09 · **Database:** migration 003: `listing_reports`, `request_limits`, and `users.session_version`
- **Files:** `includes/helpers.php`, `auth.php`, `public/register.php`, `public/api/*`, the AI pages, `listing.php`, database files
- **Done when:** a tested CSP is active with no console errors on all pages; the 6th sign-up in an hour from one address and the 21st AI request in an hour from one member get a friendly message; a password change ends other sessions; one report per member per listing.
- **Tests:** all baseline security tests again; a shared address (a computer lab) must still allow normal use; report-only mode first.
- **Undo:** remove one header line; undo SQL; revert · **Depends on:** IMP-11

### P3 · Optional, only when P0 to P2 are complete

| Item | Note |
|---|---|
| P3-1 Remove old sample data from `mock-data.php` | Good for the viva, but it touches 17 pages for no visible gain. Until then, be ready to explain the file |
| P3-2 Basic PWA | Manifest, icons, offline page; never store private pages |
| P3-3 Download my data | Completes the GDPR story |
| P3-4 Free hosted AI as a second provider | Makes the care guide work when hosted. I would check the current free limits and ask you first |

## 6. Rejected ideas

| Idea | Why not |
|---|---|
| Cart and checkout | Contradicts "swap or give, never sell"; no brief asks for it |
| Chat assistant or any new AI feature | No clear user problem |
| Dark mode | High checking cost, little marking value |
| Skeleton screens | Nothing to wait for on server-made pages |
| Redesign of the landing page | It is already the strongest page |
| In-site messages between members | Large feature; email after acceptance is enough |
| Two-factor login, password reset by email | Need a mail service that the local setup does not have |
| Real-time notifications, infinite scrolling | More complexity, no lesson gained |
| Moving filters into SQL now | 0.095 s even with 5,000 plants; not needed |

## 7. Test strategy

No test framework is added. Test scripts stay outside the project.

| Level | What | How |
|---|---|---|
| Rules (many, quick) | Points for Similar listings, age limit for scans, limits, valid care guide | Small PHP scripts run from the command line |
| Database | Each migration and its undo, `schema.sql` + `seed.sql` from zero | On a separate test database and a copy of your data |
| Journeys | Every baseline journey, as guest, owner, chosen member and other member | HTTP scripts and a real browser |
| Quality | `php -l`, HTML checker, axe, Lighthouse, 375/768/1280 px images | Compared with `00-baseline.md` |
| By hand | Keyboard only, 200% zoom, Firefox, Edge, a real phone | Checklist; some steps are yours |

**Cases most likely to go wrong, so each has its own test:** two Accept clicks at the same moment (05); an account deleted in the middle of an exchange (05);
a photo used in two places being cleaned up (02); a whole class signing up from one address (12); an old cached page after a code change (11).

## 8. Decisions I need from you

| # | Question | My recommendation |
|---|---|---|
| 1 | When does a member see the owner's contact details? **(a)** at once, as in your proposal, or **(b)** after the owner accepts | **(b)**. Better privacy and a clear story for the viva. It changes feature 7 of the submitted proposal, so mention it in the report |
| 2 | Cart: option A or B? | **A** |
| 3 | Unsaved AI photos: delete after 7 days, including old ones in your `scans` folder? | **Yes**, after a backup. If you need the results for your report, tell me first |
| 4 | Which contact email may the site show? | A group address, not a personal one |
| 5 | May I push the current branch to GitHub as a backup? | **Yes**, push only, no merge |
| 6 | How far should I go? | **P0 and P1 first**, then decide on P2 together |

After approval, each item gets its own short step list just before it is built, with the failing check written first.
