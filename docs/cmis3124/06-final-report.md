# Phase 7 · Final report

**Date:** 1 January 2027 · **Branch:** `feature/cmis3124-improvements`, made from `3820163` · **Not pushed, not merged.**

**In short:** the 12 approved items are built and tested, except that IMP-06 waits for you: **nobody outside the project has used the site yet,
and no real phone has been tried.** My own coverage score rose from 67.3% to **89.1%**. All three High faults in the code are fixed. The fourth High finding stays open:
your work is still on one computer only (REL-01).

## 1. Coverage, before and after

> This is my own assessment with the method of `03-coverage-matrix.md`. It is not an official mark.

| | Before | After | Expected in the plan |
|---|---|---|---|
| Points | 105 of 156 | **139 of 156** | 144 of 156 |
| Coverage | 67.3% | **89.1%** | 92.3% |
| Topics at 3 / 2 / 1 / 0 | 20 / 19 / 7 / 6 | 40 / 9 / 1 / 2 | 42 / 9 / 0 / 1 |

The five missing points need people, not code: the usability test (2), a real phone (2), and results from other browsers (1).

| Lesson | Before | After | Maximum |
|---|---|---|---|
| 00 HTML and CSS | 11 | 12 | 12 |
| 01 Evolution of the Web | 5 | 6 | 6 |
| 02 Web Architecture | 14 | 14 | 15 |
| 03 Web Engineering | 4 | 5 | 6 |
| 04 Design Principles | 11 | 12 | 12 |
| 05 HCI | 11 | 13 | 15 |
| 06 Responsive Design | 8 | 12 | 15 |
| 09 Accessibility | 9 | 11 | 12 |
| 10 E-Commerce | 10 | 18 | 21 |
| 11 Social Media and SEO | 1 | 8 | 9 |
| 12 Ethics and Policies | 6 | 9 | 9 |
| 13 Security | 11 | 13 | 15 |
| 14 AI | 4 | 6 | 6 |
| 15 Future Trends | 0 | 0 | 3 |

**Every topic whose score or evidence changed:**

| Lesson | Concept | Before | After | Evidence now |
|---|---|---|---|---|
| 00 | Document structure and semantic HTML (00.02, 00.06) | 3 | **3** | 25 pages, 0 HTML errors |
| 00 | Tables and figures (00.03, 00.04) | 2 | **3** | Requests table has a caption (`my-exchanges.php`) |
| 01 | Mashup: combining outside data (01.06) | 2 | **3** | Pl@ntNet is named at every upload (`partials/photo-notice.php`) and on Privacy |
| 02 | Sessions and cookies (02.05) | 3 | **3** | Password change ends other sessions |
| 03 | WebE process and planning (03.02, 03.03) | 2 | **3** | README, CLAUDE.md, ROADMAP and table plan match the code; decisions D29 to D35 |
| 03 | Testing types (03.04) | 2 | **2** | Written test table by type (`05-test-report.md`). Still no Firefox, Safari or phone result |
| 04 | Clear, usable content (04.04) | 2 | **3** | "Explore", "1 ratings", "Species ()" and the sample contact are gone |
| 05 | Cognitive load (05.09) | 2 | **3** | Dashboard shows every due task |
| 05 | Usability testing (05.10) | 0 | **1** | Ready to run (`docs/usability-test.md`), but **no person has tried the site yet** |
| 06 | Responsive images (06.04, 06.06) | 2 | **3** | 640 px WebP copy for each new upload, used on cards (`upload.php`) |
| 06 | Performance techniques (06.07) | 2 | **3** | Compression, lazy loading, small copies; Dashboard 280 → 114 KB |
| 06 | HTTP caching and ETags (06.08) | 1 | **3** | A year for versioned files, never for pages (`public/.htaccess`) |
| 06 | Testing on real devices (06.06) | 0 | **0** | Checklist ready, **no phone tested yet** |
| 09 | WCAG basics: text alternatives, structure, contrast (09.02, 09.03) | 2 | **3** | axe: 0 issues in 102 checks; Lighthouse 100 |
| 09 | ARIA used only when needed; live regions (09.04-09.06) | 2 | **3** | Account menu name now starts with the visible initials |
| 10 | Cart and order flow (10.06) | 1 | **3** | Save, request, accept, hand over, confirm, rate (`exchange-data.php`) |
| 10 | Recommendation engine (10.08) | 0 | **3** | Similar listings, each with its reason |
| 10 | E-commerce trust and ethics (10.09) | 2 | **3** | Rating only after the receiver confirms; reports |
| 10 | GDPR: consent, rights, retention (10.10) | 1 | **2** | Privacy page, 7-day rule, real deletion. Still no data download |
| 10 | Consumer rights and terms (10.11) | 1 | **2** | Terms page. Written by students, not checked by a lawyer |
| 11 | On-page SEO (11.06) | 1 | **3** | Own description, canonical address and structured data per public page |
| 11 | Off-page SEO: sitemap, robots (11.07) | 0 | **3** | `/sitemap.xml` from the database, `/robots.txt` |
| 11 | Social sharing (11.04) | 0 | **2** | Link previews and a Share button. Previews need a public address to be seen |
| 12 | Ethical practice: privacy and transparency (12.02) | 1 | **3** | The pages say where a photo goes and when it is deleted, and it is true |
| 12 | Copyright and member content (12.07) | 2 | **3** | Terms say members keep their photos |
| 13 | XSS and CSP (13.07) | 2 | **3** | CSP on every page; an injected script did not run |
| 13 | DoS and rate limits (13.09) | 1 | **2** | Hourly limits. Username checks are not limited; a flood from many addresses is not stopped |
| 14 | AI for the user experience (14.02) | 2 | **3** | Regenerate never loses a guide; all three tools have tested fallbacks |
| 14 | AI ethics and limits (14.05) | 2 | **3** | Outside service named; the landing page shows only answers the tool can give |

The other 23 topics keep their score and evidence.

**Build and Document topics still below 2, with the reason**

- **Usability testing (1) and real devices (0):** they need real people and a real phone. I will not invent results.
- **Progressive web app (0):** optional in Lesson 15. It needs HTTPS and could store private pages by mistake, so it was left as P3.

## 2. What was done

| Item | Result | Problem → now |
|---|---|---|
| IMP-01 Safe Regenerate | **Done** | The guide was deleted first → it is replaced only by a complete new one |
| IMP-02 Honest photos | **Done** | "Nothing is saved" → each upload says the photo goes to Pl@ntNet and is deleted after 7 days if unsaved |
| IMP-03 Privacy and terms | **Done** | No pages, a fake email → two plain pages and an honest Help section |
| IMP-04 Accessibility | **Done** | 34 axe issues → 0 |
| IMP-05 Tracked requests | **Done** | Contact details at once, rating without consent → request, accept, hand over, confirm, rate |
| IMP-06 Testing and documents | **Partly** | The documents match the code and the test pack is ready. The tests themselves are yours |
| IMP-07 Member controls | **Done** | Collections can be edited; a phone number can be added |
| IMP-08 SEO and sharing | **Done** | Nothing → descriptions, sitemap, robots, link previews, Share |
| IMP-09 Similar listings | **Done** | Nothing → up to three, each with its reason |
| IMP-10 Saved listings | **Done** | Nothing → Save for later and a Saved tab |
| IMP-11 Speed | **Done** | No caching → caching, compression, small photos |
| IMP-12 Security | **Done, one change** | No CSP, no limits → both, and reports. **30** sign-ups an hour per address, not 5: a computer lab shares one address, so 5 would have blocked your class in a demo |

**Deferred (P3):** remove the old sample arrays from `mock-data.php`; PWA; download my data; a hosted AI.
**Rejected:** shopping cart (your decision), dark mode, skeleton screens, a new AI feature. The reasons are in `04-improvement-plan.md`.

**Found and fixed on the way:** a care guide that said "Generating…" forever with Ollama off; a listing closed without a swap was called "Exchanged" and counted as a
swap; a database deadlock when an owner accepted two people at the same moment.

## 3. Pictures and numbers

Each picture shows 375, 768 and 1280 px side by side, in `baseline/` and `after/` under the same file name.

| Page | Before | After | Look at |
|---|---|---|---|
| Listing | [before](baseline/listing.jpg) | [after](after/listing.jpg), [as a member](after/m-listing.jpg) | Save, Share, when contact is shown, Report, Similar listings |
| My exchanges | [before](baseline/myex-received.jpg) | [after](after/myex-received.jpg), [sent](after/myex-sent.jpg), [saved](after/myex-saved.jpg) | Accept and Decline, the Saved tab |
| Dashboard | [before](baseline/dashboard.jpg) | [after](after/dashboard.jpg) | All due tasks; the Exchanges box |
| Landing | [before](baseline/landing.jpg) | [after](after/landing.jpg) | The Health Check example |
| Identifier | [before](baseline/identify.jpg) | [after](after/identify.jpg) | The note about the photo |
| Privacy | none | [after](after/privacy.jpg) | New page |

| Measure | Before | After |
|---|---|---|
| axe issues | 34 | 0 |
| HTML checker errors | 6 on 16 pages | 0 on 25 pages |
| Dashboard, size | 280 KB | 114 KB |
| Landing, size | 215 KB | 119 KB |
| Lighthouse, lowest score on a public page | 95 | 99 |
| Sign-ups allowed from one address in an hour | no limit | 30 |
| Scripted checks that pass | none written down | 227 of 227 |

## 4. Known limits

- **Only on your laptop:** the Identifier and Health Check (Flask) and the care guide (Ollama). On free hosting they show their "can't reach" message.
- **Not tested:** Firefox, Safari, Edge, a real phone, real people, and real Pl@ntNet and Ollama answers after the change.
- **No password recovery.** It needs email. The site says so.
- **Reports are read in phpMyAdmin** (`listing_reports`). There is no admin page.
- **Old photos** have no small copy; only new uploads get one.
- **Link previews** in WhatsApp or Facebook appear only when the site has a public address.
- **The 7-day clean-up runs when someone opens an AI tool.** If nobody does, old photos wait.
- **`includes/mock-data.php`** is still loaded by most pages and reads whole lists. That is fine for hundreds of members, not for many thousands.
- **The proposal says something else** on two points: it shows contact details at once, and it names Bootstrap. Explain both in your report (D29).
- **Before hosting:** set `app_env` to `production` and use a database user with a password.

## 5. Files, database, settings, and how to go back

**Files:** 20 new, 61 changed, none deleted (`docs/` not counted). No library, framework or build step was added.
New code: `includes/limits.php`, `public/privacy.php`, `terms.php`, `sitemap.php`, `robots.php`, `partials/contact-list.php`, `photo-notice.php`, `share-button.php`.

**Database:** 18 → 21 tables, 26 → 30 foreign keys, in three files in `database/migrations/`.

**Settings:** nothing new in `config/config.php`. For compression, switch on `mod_deflate` in XAMPP (optional).

**Set up:** back up, update the files, run the migrations in order, log in again. Steps are in `docs/SETUP.md` → "Update a PlantFolio that already has data".

**Go back:**

1. `git switch feature/ui-living-plants` brings back the old code. Your old branch was not touched.
2. Then run the "To undo" lines at the end of the migration files, in the order 003, 002, 001. Or import your backup.
3. One item only: `git revert <commit>`. Each item is its own commit (`git log --oneline`).

**State of your computer (1 January 2027, Verified):**

- The branch is checked out in `C:\xampp\htdocs\plantfolio`, and migrations 001 to 003 have run: 21 tables, 30 foreign keys, no member, request, exchange or rating lost.
- 17 pages as a guest and 16 as `nimali.grows` open without an error. Private files answer 403 or 404.
- The first clean-up deleted 45 unsaved AI photos. The 2 that are in use stayed.
- **Backups:** the database `plantfolio_backup_20270101` in phpMyAdmin, and your uploads in `database/dumps/uploads_before_cmis3124/` (not in Git).
  They hold members' emails and photos, so delete both when you no longer need them.
- `mod_deflate` is still off in XAMPP, so pages are not compressed there yet.

## 6. Viva guide

| Feature | Lesson | Where | Say this |
|---|---|---|---|
| Tracked exchange | 10.06 | `includes/exchange-data.php:355`, `:416`, `:428` | A request moves through fixed states: new, accepted, handed over, confirmed. It does the job of an order in a shop, but without money. |
| Contact only after Accept | 10.10 | `exchange-data.php:211` | The SQL itself returns the email only to the accepted member. So a changed address or a hand-made request cannot show it. |
| Two Accepts at once | 02.06 | `exchange-data.php:355` | `SELECT … FOR UPDATE` locks the listing, so the second click waits. Then it sees that the listing is already reserved. |
| Similar listings | 10.08 | `exchange-data.php:234` | It is a content-based recommendation: points for the same species and categories. It needs no data about what other people do, and each card says why it is there. |
| Saved listings | 10.06 | `exchange-data.php:318` | The primary key is member plus listing, so saving twice is impossible. It is our wishlist. |
| Honest AI photos | 12.02 | `includes/ml-client.php:90`, `partials/photo-notice.php` | We say that the photo goes to Pl@ntNet before the member uploads it. Unsaved photos are deleted after 7 days, and the page reads that number from the same constant as the clean-up. |
| Safe care guide | 14.02 | `includes/care-guide.php:71` | The new guide is checked first and then replaces the old one in one SQL statement. If the AI is off, nothing changes. |
| Content-Security-Policy | 13.07 | `includes/helpers.php:70` | `e()` is the first wall against XSS, and the CSP is the second. The browser runs only script files from our own site. |
| Hourly limits | 13.09 | `includes/limits.php:20` | One row per person and action counts the hour. An address is stored only as a hash and deleted after a day. |
| Password change | 02.05 | `includes/auth.php:67` | Each session remembers a version number of the account. Changing the password raises the number, so older sessions stop working. |
| SEO | 11.06, 11.07 | `includes/header.php`, `public/sitemap.php` | Each public page has its own description and one true address. The sitemap is made from the database, so a private plant can never be in it. |
| Caching | 06.08 | `public/.htaccess`, `helpers.php:99` | Files with a version in their address are kept for a year. When a file changes, its address changes, so nobody sees an old one. |
| Small photos | 06.06 | `includes/upload.php:86` | A card is about 300 px wide, so it gets a 640 px WebP copy. The full photo is loaded only on the plant's own page. |
| Accessibility | 09.03 | `public/assets/css/components.css` | Links in text are underlined, because colour alone is not enough. Main controls are 44 px high on phones. |

**Questions you may get**

- *Why no cart?* Our guidelines say "swap or give, never sell". Saved listings and tracked requests show the same skills: choose, keep, request, follow, finish.
- *Is the site secure?* It is protected against the attacks of Lesson 13 that we tested. It is not perfect: there is no second factor, and no HTTPS on the laptop.
- *Did you test with users?* Answer with your real results once you have them. Until then: "planned, not done".

## 7. Before you submit

- [ ] Click through one swap with two browsers: ask, accept, hand over, confirm, rate.
- [ ] Start Flask and Ollama, and try each AI tool once with a real photo.
- [ ] Run the usability test with 5 people and fix at least one thing they find (`docs/usability-test.md`).
- [ ] Check one real phone (section 5 of the same file), and open the site once in Firefox and Edge.
- [ ] Read Privacy and Terms. They speak in your group's name.
- [ ] Tell your lecturer or your report about the changes from the proposal (D29, D30).
- [ ] Push to GitHub. Until then a broken laptop would take the whole project with it.
