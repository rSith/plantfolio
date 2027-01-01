# Phase 2 · Project audit

**In short:** PlantFolio is a strong, finished coursework site. Its security basics, accessibility and responsive layout are well above average.
There is no Critical issue. The weak spots are **honesty about data** (what happens to photos), **fairness in the exchange**, and
three lecture topics that are almost missing: **SEO and sharing, recommendations, and testing with real users**.

`QA_REPORT.md` (12 November 2026) was checked first. Its 16 fixed bugs are not repeated. Open notes from it that still apply are marked *(known)*.

**Count:** 0 Critical · 4 High · 14 Medium · 13 Low. Evidence labels: **V** Verified · **I** Inferred.

## 1. Strengths to keep (all Verified)

- **Database safety:** prepared statements everywhere, `ATTR_EMULATE_PREPARES` off, and the owner's id inside the SQL of each write I read (for example `includes/exchange-data.php:238-247`).
- **Login:** hashed passwords, one general error message, 5-try lock, new session id at login, hashed remember-me tokens (`includes/auth.php`).
- **Uploads:** type checked by content, random names, image re-drawn. A photo with GPS data came out without it. All 50 images in your own uploads folder are free of location data.
- **AI that fails safely:** with Flask or Ollama off, every page still works and says so plainly.
- **Honest AI wording:** "Not sure", "Possible match", "AI-generated guidance. May not be fully accurate."
- **Works without JavaScript**, filters live in the address, Undo after Mark done, delete dialogs name the item.
- **Responsive:** no sideways scroll in any of 81 checks; accessibility 95–100 in Lighthouse.
- **Real numbers only:** the landing page counts come from the database. I found no invented statistics or testimonials in the code.
- **Visual design:** one clear identity. The landing page already has one message and one main button. It does not need a redesign.

## 2. High

| ID | Issue and evidence | Effect on users | Fix | Lesson |
|---|---|---|---|---|
| **FUN-01** | **"Regenerate" can lose a care guide for everyone.** `public/plant.php:62-70` deletes the shared guide before a new one exists. Test with Ollama off: 8 guides before, 7 after, answer `{"state":"offline"}`. **V** | One click by any owner of that species removes the guide from all plants of that species. On a hosted copy Ollama is always off, so the guide never comes back | Write the new guide first; replace the old one only if the new one is valid | 14.02 |
| **FUN-02** | **An owner can close an exchange alone and rate the other person.** `mark_exchanged()` and `rate_exchange()` (`includes/exchange-data.php:238-275`) need nothing from the receiver. Test: owner marked "exchanged" with a member who never agreed, then gave 1 star. It was saved. **V** | Trader ratings, the site's main trust signal, can be abused. Other interested members are never told they were not chosen | Request, accept or decline, handed over, receiver confirms; ratings open only after that | 10.06, 10.09 |
| **ETH-01** | **The site says nothing is saved, but photos are, and they leave your computer.** The landing page (`public/index.php:170`) says "nothing is saved until you press Save". Health Check (`public/health-check.php:430`) says "Nothing is saved until you choose to". In fact each photo is stored in `uploads/scans/` and logged (`identify.php:50`, `health-check.php:69`), then sent to Pl@ntNet. The Identifier page never mentions Pl@ntNet. Your scans folder holds 47 photos, one of them 13 times. **V** | People decide to upload based on a false statement | Say it plainly beside the upload button; delete unsaved photos after a fixed time; correct the sentences | 10.10, 12.02, 14.05 |
| **REL-01** | **Your newest work exists on one computer only.** The branch is 57 commits ahead of `origin/develop` and is not on GitHub. That includes the database stage, the AI stage and the new design. **V** (from your computer's last view of GitHub) | A disk failure would lose weeks of work just before submission | Push the branch. I will not do this without your yes | 03.02 |

## 3. Medium

| ID | Issue and evidence | Effect on users | Fix | Lesson |
|---|---|---|---|---|
| **SEC-01** | Contact details appear the moment anyone presses "I'm interested" (`listing_contact()`, `exchange-data.php:193`). This is the planned design (decision D17, wireframe journey C). With unlimited sign-ups, one person could collect every shared email. **V** | Less privacy than members may expect | Reveal after the owner accepts (your decision 1) | 10.10 |
| **SEC-02** | No Content-Security-Policy *(known)*. My sweep found no inline scripts and at most 5 `style=` attributes on a page, so adding one is low risk. **V** | No second wall if an XSS bug ever appears | Add a CSP; start in report-only mode | 13.07 |
| **SEC-03** | No limit on sign-ups, username checks or AI requests *(known)*. 15 of 15 accounts created in a row. **V** | Spam accounts; the free Pl@ntNet quota could be used up | Simple limits per member and per address | 13.09 |
| **FUN-03** | "Forgot password?" leads to a sample contact, `hello@plantfolio.example` (`login.php:99`, `about.php:85`). **V** | A member who forgets the password is locked out for good | Real contact, honest text. True recovery needs email, which XAMPP does not have | 10.07 |
| **FUN-04** | A phone number can never be entered. `listing-form.php:587-594` offers "Phone", but neither Sign up nor Settings has the field; only demo members have one. **V** | New members see an option that is always switched off | Add an optional phone field to Settings | 05.08 |
| **FUN-05** | A collection cannot be renamed or changed between public and private after it is made *(known, D4)*. **V** | The only way to hide a collection is to delete it | Add an Edit popup | 05.08 |
| **UX-01** | The Dashboard hides due tasks. With 4 due, 3 rows show on desktop and 2 on a phone. The rest scroll inside the box with no scrollbar drawn; the only clue is the "4 due" count (`dashboard.php`, `.scroll-quiet`; box 218 px, content 291 px). **V** | A late plant can be missed. It breaks the project's own rule, "care at a glance" | Let the list grow, or add "1 more due" | 05.09 |
| **UX-02** | No usability test has been done (planned as TST-08). **V** | Nobody knows if newcomers can finish the main tasks | Test with 5 students | 05.10 |
| **ETH-02** | No privacy page and no terms page, though the site stores email, town, photos and contact details. Members are not told who owns the photos they upload. **V** | Missing legal information, a stated module outcome | Two short, plain pages | 10.10, 10.11, 12.07 |
| **ETH-03** | The landing page shows a Health Check result of "High 92%" from the demo data. Real Pl@ntNet results are only ever "Possible match" or "Not sure" (decision D28). **V** on your site | Promises more than the tool can give | Show only results from the current service, or label it as an example | 12.02, 14.05 |
| **A11Y-01** | Links inside sentences look like normal text: contrast against the text is 1.03:1 and there is no underline (Sign up 1, About 5). WCAG 1.4.1. **V** | People with low vision or colour blindness cannot find them | Underline links in text | 09.03 |
| **PERF-01** | CSS, JavaScript and images have no `Cache-Control` and no compression, although `asset_url()` already gives each file a version. **V** on your site | Slower repeat visits on mobile data | Cache and compress through `.htaccess` | 06.07, 06.08 |
| **SEO-01** | No sitemap, robots file, canonical address or Open Graph tags; the same description on every page (`includes/header.php:52`); empty search pages can be indexed. **V** | A shared plant link has no picture or summary | SEO and sharing package | 11.04, 11.06, 11.07 |
| **DOC-01** | Documents and code disagree. CLAUDE.md and README say Lora and Poppins with the old greens; the code uses Yaldevi and new greens. The submitted proposal says Bootstrap and a Dashboard with "recent health changes" and "new exchange requests"; the site has hand-written CSS, and requests appear only in the bell. **V** | An examiner may ask about a feature that is not there | Update the documents; prepare one sentence for each difference | 03.02 |

## 4. Low

| ID | Issue and evidence | Fix | Lesson |
|---|---|---|---|
| **CODE-01** | `includes/mock-data.php` (891 lines) is loaded by 17 pages. Most of it is old sample data that the database replaces at once *(known)*. A guest page runs about 13 queries, a member page about 23. **V** | Remove the sample arrays later (P3) | 02.06 |
| **PERF-03** | Lists are loaded whole and cut in PHP (`community.php:348-354`). With 500 members, 5,000 plants and 2,000 listings the server took 0.095 s instead of 0.005 s. **V** That is fine for this project | Explain it in the viva; fix only if the site grows | 02.06 |
| **PERF-02** | The landing hero uses WebP and `srcset`, but member photos are sent at up to 1600 px for a 300 px card. **V** | Small WebP copy at upload | 06.06 |
| **A11Y-02** | The account button shows "NP" but its name is "Account menu" (`header.php:109`). WCAG 2.5.3. **V** | Include the initials or hide them from the name | 09.04 |
| **A11Y-03** | Some targets are under 24 px high: "Forgot password?" 23, stack label 21, email row in Settings 22 *(known)*. **V** | Padding | 09.03 |
| **HTML-01** | Six preview images have no `src` (Identifier, Health Check, Add plant, Settings, two on Plant). **V** | Create the image only when needed | 00.02 |
| **FUN-06** | A plant with a typed species gives a listing that says "Mystery fern ()" (`listing.php:332-339`). **V** | Print the brackets only when there is a name | 04.04 |
| **FUN-07** | Unknown pet safety would show as "Toxic to cats and dogs" (`identify.php:238`). No species has an unknown value today. **V** code, **I** effect | Three answers: safe, toxic, not known | 14.05 |
| **FUN-08** | Pl@ntNet's "Unknown parasitic pathogen" shows as a possible match *(known)*. **V** the code has no rule for it | Treat it as "Not sure" | 14.05 |
| **UX-03** | The old name "Explore" is still shown in `plant.php:346`, `plant-form.php:707`, `settings.php:468`; a screen reader hears "from 1 ratings" (`partials/rating.php:8`). **V** | Use "Community"; fix the plural | 04.04 |
| **ETH-04** | Settings says ratings are deleted with the account (`settings.php:519`), but reviews the member wrote stay, as "Former member" (`settings.php:62`). **V** | Say so | 10.10 |
| **SEC-04** | A password change leaves other open sessions logged in *(known)*. **V** | End them | 02.05 |
| **SEC-05** | The server announces `PHP/8.2.12`; local `app_env` is `development`; the local database user is `root`; `styleguide.php` is public. **V** | Change before the demo or hosting | 13.10 |

## 5. Notes that are not faults

- **Google Fonts** sends each visitor's address to Google. Name it on the privacy page, or host the font yourselves.
- **Sign up** tells people when an email already has an account. This is a common trade-off; be ready to explain it.
- **Community tabs are links, not an ARIA tab widget.** That is the right choice, because each tab has its own address.
- In my automated browser, page changes sometimes logged a view-transition message. It did not appear in your browser.

## 6. After the work: status and corrections (1 January 2027)

**Fixed:** every High and Medium finding except the two below, and every Low finding except CODE-01, PERF-03 and part of SEC-05. Of SEC-03, username checks stay unlimited: usernames are public anyway.

| Open | Why |
|---|---|
| **REL-01** (High) | The work is not on GitHub. You asked me not to push yet |
| **UX-02** (Medium) | The usability test needs real people. The material is ready |
| **CODE-01, PERF-03** (Low) | P3; no effect at this size |
| **SEC-05** (Low, in part) | `app_env` and the `root` database user are right for a laptop and must change before hosting. The PHP version is no longer announced |

**Where this audit was wrong**

- **SEC-05:** `styleguide.php` is not public. It answers 404 unless `app_env` is `development`.
- **A11Y-03:** the @username links and the stack button already had a larger invisible area to tap.

**Found later, and fixed**

- **FUN-09:** with Ollama off, the care guide of a new species said "Generating…" forever.
- **FUN-10:** a listing closed without a swap was called "Exchanged" and counted as a swap.
