# Phase 3 · Coverage matrix

> **This is the picture before the work.** The scores after it are in [`06-final-report.md`](06-final-report.md).

> This is **my own assessment**, made to guide the work. It is **not an official mark** and not a forecast of one.

**Scores:** 0 absent · 1 weak · 2 adequate · 3 strong and easy to demonstrate. Finding IDs are in `02-project-audit.md`, IMP numbers in `04-improvement-plan.md`.

## 1. Result

| | Now | Expected after P0 to P2 |
|---|---|---|
| Points | 105 of 156 | 144 of 156 |
| **Coverage** | **67.3%** | **92.3%** |
| Topics at 3 / 2 / 1 / 0 | 20 / 19 / 7 / 6 | 42 / 9 / 0 / 1 |

**How it is calculated:** 52 Build and Document topics × 3 points = 156. Now: 105 ÷ 156 = 67.3%. Expected: 144 ÷ 156 = 92.3%.
Every topic counts the same. Theory topics and Lessons 07 and 08 are left out.

**Two of the expected gains depend on you**, not on code: the usability test and the real-phone check. Without them the figure would be
139 ÷ 156 = 89.1%. The expected scores are estimates; they are scored again at the end with the same method.

## 2. By lesson

| Lesson | Now | Expected | Maximum |
|---|---|---|---|
| 00 HTML and CSS | 11 | 12 | 12 |
| 01 Evolution of the Web | 5 | 6 | 6 |
| 02 Web Architecture | 14 | 14 | 15 |
| 03 Web Engineering | 4 | 6 | 6 |
| 04 Design Principles | 11 | 12 | 12 |
| 05 HCI | 11 | 15 | 15 |
| 06 Responsive Design | 8 | 14 | 15 |
| 09 Accessibility | 9 | 11 | 12 |
| 10 E-Commerce | 10 | 18 | 21 |
| 11 Social Media and SEO | 1 | 8 | 9 |
| 12 Ethics and Policies | 6 | 9 | 9 |
| 13 Security | 11 | 13 | 15 |
| 14 AI | 4 | 6 | 6 |
| 15 Future Trends | 0 | 0 | 3 |
| **Total** | **105** | **144** | **156** |

**Weakest now:** Social Media and SEO (1 of 9), E-Commerce (10 of 21), Responsive Design details (8 of 15).

## 3. Full matrix

| Lesson | Concept | Type | Evidence in project | Score 0–3 | Gap | Recommended action |
|---|---|---|---|---|---|---|
| 00 | Document structure and semantic HTML (00.02, 00.06) | Build | One `h1` per page, `header/nav/main/footer`, skip link, breadcrumbs. W3C checker on 16 pages: one repeated error only (empty preview `<img>`) | **3** | 6 preview images have no `src` (HTML-01) | Small fix in IMP-04 |
| 00 | Forms and validation, browser and server (00.05, 00.09) | Build | `public/listing-form.php:185-245` repeats every browser check; errors tied to fields with `aria-describedby` | **3** | None important | Keep |
| 00 | CSS tokens, selectors, cascade (00.07, 00.08) | Build | `public/assets/css/variables.css`; `:has()`, `:focus-visible`, custom properties used everywhere | **3** | None | Keep |
| 00 | Tables and figures (00.03, 00.04) | Build | List view in `public/garden.php:473` has a caption and `scope`; `figure` in `partials/auth-panel.php` | **2** | The interests table (`public/my-exchanges.php:329`) has no caption | IMP-04 |
| 01 | Web 2.0 participation (01.03) | Build | Member profiles, plant stories, likes, listings, ratings | **3** | None | Keep |
| 01 | Mashup: combining outside data (01.06) | Build | Pl@ntNet results joined with our own species care data (`public/identify.php`) | **2** | The Identifier page never names Pl@ntNet as the source | IMP-02 |
| 02 | Three-tier architecture (02.06) | Build | Browser, PHP, MySQL; SQL lives in `includes/`, not in the HTML | **2** | All 17 pages load `includes/mock-data.php`, which reads whole tables and filters in PHP (CODE-01) | P3 clean-up; explain honestly in the viva |
| 02 | URLs, GET/POST, status codes (02.03, 02.04) | Build | Filters in the address, Post/Redirect/Get, real 302/403/404 answers (tested) | **3** | None | Keep |
| 02 | Sessions and cookies (02.05) | Build | `includes/auth.php:11-27`, new session id at login, HttpOnly and SameSite, hashed remember-me tokens | **3** | Other open sessions survive a password change (SEC-04) | IMP-12 |
| 02 | Web services and JSON (02.07) | Build | PHP to Flask to Pl@ntNet; PHP to Ollama; four JSON endpoints in `public/api/` | **3** | None | Keep |
| 02 | AJAX with a fallback (02.09) | Build | `public/assets/js/community.js` uses `fetch()` and `history.pushState`; the page also works with JavaScript off (tested) | **3** | None | Keep |
| 03 | WebE process and planning (03.02, 03.03) | Document | Proposal, wireframes, ROADMAP, DECISIONS, 229 commits of history | **2** | CLAUDE.md, README and proposal no longer match the code (DOC-01) | IMP-06 |
| 03 | Testing types (03.04) | Document | `QA_REPORT.md` (16 bugs fixed) and this audit | **2** | No written test table by type; no browser or phone results | IMP-06 and `05-test-report.md` |
| 04 | CARP layout (04.01) | Build | Consistent cards, grid and spacing tokens across all pages (baseline images) | **3** | None | Keep |
| 04 | Colour and contrast (04.02) | Build | Small green palette; axe found no contrast failure at 375 or 1280 px; evening hero checked | **3** | None | Keep |
| 04 | Typography and graphics (04.03) | Build | One family (Yaldevi) with a clear scale; original SVG plant drawings | **3** | None | Keep |
| 04 | Clear, usable content (04.04) | Build | Short labels, verbs on buttons, honest empty states | **2** | Old name "Explore", "from 1 ratings", "Species ()", sample contact text | IMP-03, IMP-04 |
| 05 | Navigation (05.07) | Build | Top bar, phone bottom bar, breadcrumbs, `aria-current`, every area one click away | **3** | None | Keep |
| 05 | UI principles: feedback, undo, error prevention (05.08) | Build | Undo after Mark done (tested), named delete dialogs, toasts | **3** | None | Keep |
| 05 | Personas and scenarios (05.04) | Document | Wireframes PDF p3 (Tharushi, Dinesh, Amaya) and p5 (four journeys) | **3** | None | Reuse in the usability test |
| 05 | Cognitive load (05.09) | Build | Long listing form is split into four short steps; calm Dashboard | **2** | Dashboard hides the 4th due task; the only clue is the "4 due" count (UX-01) | IMP-04 |
| 05 | Usability testing (05.10) | Document | Planned (ROADMAP week 15, TST-08) but not done | **0** | No test with real users | IMP-06; you run the sessions |
| 06 | Mobile first, fluid grids, media queries (06.03-06.05) | Build | Base styles for phones, 768 and 1024 px steps; no sideways scroll on 81 page and width checks, nor at 320 px | **3** | None | Keep |
| 06 | Responsive images (06.04, 06.06) | Build | Landing hero uses WebP with `srcset`; all images have width and height; uploads are cut to 1600 px | **2** | Member photos are served at up to 1600 px for a 300 px card, JPG only (PERF-02) | IMP-11 |
| 06 | Performance techniques (06.07) | Build | Lighthouse mobile performance 92-99 on my clean copy; lazy loading | **2** | No compression; 3-4 CSS files plus Google Fonts block drawing (PERF-01) | IMP-11 |
| 06 | HTTP caching and ETags (06.08) | Build | Apache sends ETag; `asset_url()` adds a version to each file | **1** | No `Cache-Control`, so browsers ask again for every file | IMP-11 |
| 06 | Testing on real devices (06.06) | Document | Only emulated widths so far (`QA_REPORT.md:106`) | **0** | No real phone result | IMP-06; you do this check |
| 09 | WCAG basics: text alternatives, structure, contrast (09.02, 09.03) | Build | Lighthouse accessibility 95-100; axe: two rules fail | **2** | Inline links without underline (A11Y-01); small targets (A11Y-03) | IMP-04 |
| 09 | Keyboard and focus (09.03) | Build | Skip link, visible 2 px focus ring on every stop I tabbed through, native `dialog` | **3** | Full keyboard journey still to be done by hand | Keep |
| 09 | ARIA used only when needed; live regions (09.04-09.06) | Build | Native elements first; `role="alert"`, `aria-live`, `aria-describedby` | **2** | Account menu name does not include its visible text (A11Y-02) | IMP-04 |
| 09 | Accessible tabs (09.07) | Build | Community tabs are links with `aria-current`, a deliberate choice explained at `public/community.php:402` | **2** | No ARIA tab widget; links are the right choice here | Keep; explain in the viva |
| 10 | C2C platform features (10.04, 10.05) | Build | Listings with type, town, size, condition; search, filters, sort, distance, Load more | **3** | None | Keep |
| 10 | Cart and order flow (10.06) | Build | "I'm interested", My exchanges, Mark as exchanged | **1** | No saved listings, no accept or decline, no confirmation by the receiver (FUN-02) | IMP-05, IMP-10 |
| 10 | Authentication (10.07) | Build | Hashed passwords, 5-try lock, remember-me | **2** | No password recovery, no second factor (FUN-03) | Say so honestly (IMP-03); real recovery needs email |
| 10 | Recommendation engine (10.08) | Build | None | **0** | Absent | IMP-09 Similar listings |
| 10 | E-commerce trust and ethics (10.09) | Build | Ratings only after a closed exchange; "Safe swapping" panel | **2** | An owner can close with anyone and rate them (FUN-02) | IMP-05 |
| 10 | GDPR: consent, rights, retention (10.10) | Build | Unticked consent box, real account deletion, private plants | **1** | No privacy notice, no retention rule, no data export, hidden third party (ETH-01, ETH-02) | IMP-02, IMP-03 |
| 10 | Consumer rights and terms (10.11) | Document | Community guidelines in `public/about.php` | **1** | No terms page | IMP-03 |
| 11 | On-page SEO (11.06) | Build | Good titles, headings and alt text | **1** | Same description on every page, no canonical address (SEO-01) | IMP-08 |
| 11 | Off-page SEO: sitemap, robots (11.07) | Build | None | **0** | Both files answer 404 | IMP-08 |
| 11 | Social sharing (11.04) | Build | None | **0** | No Open Graph tags, no share button | IMP-08 |
| 12 | Ethical practice: privacy and transparency (12.02) | Build | Honest confidence words, AI labels, live real counts | **1** | "Nothing is saved" is not true; photos go to Pl@ntNet without notice (ETH-01) | IMP-02, IMP-03 |
| 12 | No dark patterns (12.06) | Build | Equal Cancel and Save, easy deletion, no fake urgency or fake reviews in the code | **3** | None | Keep |
| 12 | Copyright and member content (12.07) | Document | Image credits with licences (`public/about.php`, `docs/credits.md`) | **2** | Nothing says who owns photos members upload | IMP-03 |
| 13 | SQL injection (13.03) | Build | PDO prepared statements, emulation off; `' OR '1'='1` returned no rows (tested) | **3** | None | Keep |
| 13 | XSS and CSP (13.07) | Build | `e()` on output; `<script>` as nickname and search text was shown as text (tested) | **2** | No Content-Security-Policy (SEC-02) | IMP-12 |
| 13 | Code injection and uploads (13.08) | Build | `finfo`, random names, image re-drawn by GD; a PHP file named .jpg was refused (tested) | **3** | None | Keep |
| 13 | DoS and rate limits (13.09) | Build | Login lock only | **1** | 15 of 15 accounts created in a row; AI pages have no limit (SEC-03) | IMP-12 |
| 13 | Best practices: hashing, CSRF, errors, HTTPS (13.10) | Build | CSRF on every form (403 without it), ownership in SQL, errors hidden outside development | **2** | No HTTPS locally; server version shown (SEC-05) | IMP-12; HTTPS when hosted |
| 14 | AI for the user experience (14.02) | Build | Identifier, Health Check, care guide, all with fallbacks | **2** | Regenerate can delete a guide (FUN-01); needs the laptop's Flask and Ollama | IMP-01 |
| 14 | AI ethics and limits (14.05) | Build | "AI-generated guidance", "Not sure", "not a diagnosis" | **2** | No notice of the outside service; landing shows High 92%, which Health Check can no longer give (ETH-03) | IMP-02 |
| 15 | Progressive web app (15.03) | Build | None | **0** | No manifest, icons or offline page | P3, optional |

## 4. Build topics that may stay below 2

- **Progressive web app (0):** an optional extra in Lesson 15. It needs HTTPS for its full effect and brings a risk of storing private pages. It is P3, so it starts only if everything else is finished and you want it.

## 5. Theory topics, not scored

Know these for the viva and the exam. Nothing is built for them.

| Lesson | Topics |
|---|---|
| 01 Evolution of the Web | Web 1.0, blogs, wikis, RSS, social bookmarking, Web 2.5 to 4.0, browsers (01.01, 01.02, 01.04, 01.05, 01.07-01.11) |
| 02 Web Architecture | Load balancer, CDN, job queue and other large-scale parts (02.08); CMS (02.10); language history (02.01, 02.02) |
| 03 Web Engineering | WebE compared with software engineering (03.01) |
| 05 HCI | UI against UX, HCI goals, Norman's doors, localisation (05.01-05.03, 05.06) |
| 06 Responsive Design | History of layouts, fixed against fluid (06.01, 06.02) |
| 09 Accessibility | Why accessibility matters (09.01) |
| 10 E-Commerce | Definitions, benefits, e-business framework (10.01-10.03); PCI DSS (10.11), because PlantFolio takes no payments |
| 11 Social Media and SEO | Social commerce, influencers, content marketing, how search engines work (11.01-11.03, 11.05, 11.08) |
| 12 Ethics and Policies | Principles, impact, challenges (12.01, 12.03-12.05) |
| 13 Security | Threat terms, phishing, viruses, spyware, AI in security, Zero Trust, DevSecOps, IoT (13.01, 13.02, 13.04-13.06, 13.11-13.14) |
| 14 AI | AI for automation, performance and trends (14.01, 14.03, 14.04) |
| 15 Future Trends | Web 3.0, native apps, blockchain, AR and VR (15.01, 15.02, 15.04, 15.05) |

**Out of scope:** Lesson 07 ReactJS and Lesson 08 Bootstrap. Not scored.
