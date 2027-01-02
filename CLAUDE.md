# CLAUDE.md — PlantFolio project guide

PlantFolio is a mobile-responsive web platform where plant lovers build a profile for every plant,
track its health, swap plants and diagnose problems from a photo. It is our group coursework for the
**Plant Care & Exchange Community** brief (B.Sc. (Hons) Computer Science, Wayamba University of Sri Lanka),
extended with two ML features: plant species recognition and plant disease detection, plus an
AI care guide on each plant's profile, written by a local LLM.

**Who you're working with:** Ranshitha, the team leader and lead developer. I build every module with
your help; six teammates (no web experience) review, test and present. I'm a beginner at web
development, so teach as you build.

---

## Where we are now

| | |
|---|---|
| **Done** | Week 0: proposal · wireframes · Figma · repo. **Stage F** (11 Nov 2026): every page UI. **Stage B** (12 Nov): all pages wired to PHP + MySQL (18 tables). **Stage M** (12 Nov): Identifier and Health Check on the Pl@ntNet API through Flask (D26, D27), AI care guide with Ollama. Full QA pass, 16 bugs fixed ([`QA_REPORT.md`](QA_REPORT.md)); release cleanup (stage F previews and Vercel files removed). **CMIS 3124 improvements** (1 Jan 2027, branch `feature/cmis3124-improvements`): audit, 12 improvements, reports in [`docs/cmis3124/`](docs/cmis3124/06-final-report.md) |
| **Current stage** | **D — test, report, submit**: real phones and usability test ([`docs/usability-test.md`](docs/usability-test.md)), report, hosting on ProFreeHost ([`docs/SETUP.md`](docs/SETUP.md)) |
| **Next stages** | Release `v1.0` · own disease model only if time allows |
| **Build order** | [`docs/ROADMAP.md`](docs/ROADMAP.md) — follow it week by week |
| **Task definitions** | PlantFolio Task Sheet (IDs like `CORE-14`, `COM-07`, `ML-12`) |

> Update this table when a stage finishes, so every new session starts from the right place.

---

## Tech stack (locked)

| Layer | Use | Notes |
|---|---|---|
| Pages | **Plain PHP 8+**, one `.php` file per page in `public/` | No framework (no Laravel/CodeIgniter) |
| Styling | **Hand-written CSS** with custom properties (design tokens) | No Bootstrap or Tailwind — our design system is custom |
| Scripts | **Vanilla JavaScript** (ES6, `fetch()`) | No React, Vue, jQuery or build tools |
| Fonts & icons | Lora + Poppins (Google Fonts) · Lucide icons | |
| Database | **MySQL** (InnoDB, utf8mb4) through **PDO** prepared statements | No ORM |
| Local server | **XAMPP** (Apache + PHP + MySQL) | |
| ML service | **Python 3.10+, Flask, TensorFlow/Keras**, trained on Google Colab | Separate service, called from PHP with cURL |
| AI care guide (LLM) | **Ollama** running locally, model `llama3.2` | Free, no API key. Called from PHP with cURL (`includes/llm-client.php`); answers are cached in `care_guides` |
| Version control | Git + GitHub — `main` ← `develop` ← `feature/*` | See [CONTRIBUTING.md](CONTRIBUTING.md) |

**Do not use:** Flask/Jinja/SQLAlchemy for the website (Python is *only* for the ML service), Node.js,
npm build steps, Composer packages, Docker, MongoDB, or any CSS/JS framework — unless I approve it first.
Ollama is approved (11 Nov 2026) only for the AI care guide. No paid LLM APIs and no API keys in the code.

---

## How the system fits together

```
Browser ──HTTP──▶ PHP pages (public/*.php)
                     │  require includes/  (db, auth, header, flash)  ·  render partials/
                     ├──PDO──▶ MySQL (25 tables)
                     ├──saves──▶ public/uploads/  (resized photos)
                     ├──cURL──▶ Flask ML service (localhost:5000)  /predict/species · /predict/disease
                     └──cURL──▶ Ollama LLM (localhost:11434)  /api/generate  → AI care guide
```

- The browser only ever talks to PHP. PHP sends photos to Flask, stores the JSON reply in `ml_predictions`.
- If Flask is offline, pages fall back to manual entry — the site must never break because of ML.
- **AI care guide:** one guide per species. `care_guide_species()` picks the name (scientific name, or the
  typed `custom_species`), `normalise_species()` makes the cache key. If `care_guides` has a row, show it;
  if not, the card shows "Generating", `care-guide.js` calls `public/api/care-guide.php`, which asks Ollama
  for JSON with exactly five keys (`light`, `soil_fertilizer`, `watering`, `disease_control`,
  `structure_pruning`) and saves it only when all five are present. Ollama offline or a bad answer shows a
  friendly card (states `offline`, `invalid`, `no-species`) and saves nothing. Every AI sentence is printed with `e()`.
- Ollama runs only on my laptop, so the care guide works on XAMPP, not on a hosted copy. Keep the
  provider, URL and model name in `config/config.php` so a free hosted API (e.g. Gemini) could be swapped in later.
- Pages are **server-rendered**. Forms POST normally first; `fetch()` is added later only where the
  wireframes ask for no-reload actions (username check, Mark done, likes).

---

## Folder structure (locked)

```
PlantFolio/
├── public/                 # Web root — the only folder Apache should serve
│   ├── index.php … settings.php   # one file per page (table below)
│   ├── styleguide.php      # component gallery (dev only, week 1)
│   ├── api/                # small JSON endpoints for fetch() (e.g. check-username.php, care-guide.php)
│   ├── assets/
│   │   ├── css/            # variables.css (tokens) · components.css · layout.css · one file per page (plant.css …)
│   │   ├── js/             # app.js (shared) · one file per page that needs it (plant.js, community.js, care-guide.js)
│   │   └── img/            # logo, icons, mock/ photos for the frontend stage
│   └── uploads/            # user photos (git-ignored)
├── includes/               # shared PHP logic — not web-accessible
│   ├── mock-data.php       # frontend stage only: arrays shaped like DB rows
│   ├── header.php · footer.php · flash.php · helpers.php
│   ├── care-guide.php · community-data.php · reminder-form.php   # page logic shared between pages
│   ├── garden-data.php · exchange-data.php   # every query: one function per question
│   ├── db.php · auth.php · upload.php · limits.php · ml-client.php · llm-client.php   # backend + ML stages
├── partials/               # reusable UI pieces (plant-card.php, listing-card.php …)
├── config/                 # config.example.php (committed) · config.php (git-ignored)
├── database/               # schema.sql · seed.sql · migrations/ (changes for a database that has data) · data-dictionary.md
├── ml-service/             # Flask app, notebooks/, models/ (git-ignored)
├── docs/                   # proposal, wireframes, ROADMAP, conventions, report drafts
└── .github/                # pull-request template
```

Don't add top-level folders or move files without asking — teammates' READMEs and PRs depend on these paths.

### Pages (from the wireframes, p8–p22)

| Code | Page | File | Access | Wireframe | Style |
|---|---|---|---|---|---|
| P01 | Landing | `index.php` | Public | p8 | Warm |
| P02 | Sign up / Log in | `register.php`, `login.php`, `logout.php` | Public | p9 | Warm |
| P03 | Dashboard | `dashboard.php` | Login | p10 | Functional |
| P04 | My Garden | `garden.php` | Login | p11 | Both |
| P05 | Plant Profile | `plant.php?id=` | Login · public read | p12 | Both |
| P06 | Add / Edit Plant | `plant-form.php` | Login | p13 | Functional |
| P07 | Plant Identifier ✦AI | `identify.php` | Login | p14 | Functional |
| P08 | Health Check ✦AI | `health-check.php` | Login | p15 | Functional |
| P09 | Community: Plants and People tabs (was Explore) | `community.php?tab=plants\|people&q=` | Public | p16 | Both |
| P10 | Community: Exchange tab (was Exchange Marketplace) | `community.php?tab=exchange` | Public | p17 | Both |
| P11 | Listing Detail | `listing.php?id=` | Public · interest needs login | p18 | Both |
| P12 | Create Listing | `listing-form.php` | Login | p19 | Functional |
| P13 | My Exchanges | `my-exchanges.php` | Login | p20 | Functional |
| P14 | Public Profile | `user.php?u=` | Public | p21 | Warm |
| P15 | Settings | `settings.php` | Login | p22 | Functional |
| — | Messages (private chat, 2 Jan 2027) | `messages.php?id=` · `?to=` · `?listing=` | Login · only its two members | not in the wireframes | Functional |
| — | About · Community guidelines · Help | `about.php` | Public | not in the wireframes | Warm |
| — | Privacy · Terms | `privacy.php`, `terms.php` | Public | not in the wireframes | Warm |
| — | For search engines | `sitemap.php` (`/sitemap.xml`), `robots.php` (`/robots.txt`) | Public | — | — |

Explore and Exchange were merged into one page, **Community**, on 11 Nov 2026; `explore.php` and `exchange.php` now only
redirect (301) to it, keeping their query string.

**Plant Profile (P05) decisions, 11 Nov 2026** (these replace the wireframe where they differ):
- No tabs. Order: photo, Quick facts and Reminders on the left; name, buttons and the AI care guide on the
  right; the Story full width below (timeline at most 760 px).
- No health status badge in the header; each Story entry shows its own status.
- Owner buttons: **Edit** (primary, opens `plant-form.php?id=`), Health check, List for exchange.
  There is no "Log update" button any more.
- Story updates use the **"Add to <name>'s story"** popup on `plant.php` (opened by "+ Add to story" next to the
  Story heading, or by `plant.php?id=…&story=1` from Edit plant). Kinds: care tasks, Note, Milestone; optional photo and status.
- Story entries look different by `health_logs.type` (`note`, `photo`, `care`, `health_check`, `milestone`),
  drawn by `partials/story-entry.php`. Reminders have **Done**, which adds a `care` entry and moves the next date on.

**Exchange (P10–P13) decisions, 1 Jan 2027** (these replace the wireframe where they differ):
- "I'm interested" is a request. Nobody sees contact details until the owner **accepts**; one request per listing can be accepted.
- `listing_interests.status`: `new`, `seen`, `accepted`, `declined` (final), `withdrawn`. An open listing with an accepted request shows **Reserved**.
- The owner presses **Handed over**, the receiver confirms, and only then is `exchanged_at` set and can both rate.
- Exchange only: no cart, no prices, no payment. Saved listings are the "for later" list.

`about.php` is an extra page: the footer links (wireframe p4) and the sign-up checkbox (p9) need somewhere to
lead. It has three sections, `#about`, `#guidelines` and `#contact` (Help). There is no contact email, by decision (1 Jan 2027).

Shared states S1–S6 (empty garden, analysing, low confidence, rate modal, log-update modal,
confirm + toast) are on wireframe p24; mobile layouts on p23. The log-update modal (S5) is now the
"Add to story" popup on P05.

---

## Build approach: frontend first, then wire

1. **Stage F (weeks 1–7): every page is a real `.php` file** that uses `header.php`, `footer.php` and
   the partials, but reads its data from `includes/mock-data.php`. No database, no sessions yet.
2. **Mock data = future database rows.** Shape each array exactly like the row a future query will
   return, using the real column names from [`database/README.md`](database/README.md) — including
   joined columns — so wiring later means swapping the data source, not redesigning the page:
   ```php
   // includes/mock-data.php — replaced by PDO queries in stage B
   $mock_plants = [
     ['id' => 42, 'nickname' => 'Monty', 'health_status' => 'thriving', 'photo' => 'mock/monty.svg',
      'scientific_name' => 'Monstera deliciosa', 'common_name' => 'Swiss cheese plant', // from plant_species
      'collection_name' => 'Living room',                                                 // from collections
      'task' => 'water', 'interval_days' => 7, 'next_due' => '2026-09-30'],              // from care_reminders
   ];
   ```
3. **Use the wireframe sample content** (Nimali / @nimali.grows, Monty, Goldie, Tommy, Kurunegala …)
   so pages can be compared side by side with the PDF and the Figma prototype.
4. **JavaScript in stage F is UI-only**: tabs, modals, toasts, grid/list toggle, client-side
   validation, upload preview. Anything that changes data waits for stage B.
5. A Task Sheet task is **"In progress"** while it is UI-only and **"Done"** only after it is wired,
   tested and merged. Say which half you are doing.
6. **Stage B order** follows the Task Sheet dependencies: schema → db.php → auth → collections →
   plants → uploads → health logs → reminders → community → exchange → ratings (see ROADMAP).

---

## Design system (wireframes p6–p7, Figma "Design system" page)

Put these in `public/assets/css/variables.css` and use the variables everywhere — never hard-code a hex value in a component.

| Token | Hex | Use |
|---|---|---|
| Forest | `#2E4A2B` | Headings, logo, selected states |
| Leaf | `#4A7043` | Primary buttons, links, bars (5.7:1 with white) |
| Sage | `#E4ECDC` | Tags, tints, highlighted areas |
| Cream | `#F7F4EC` | Page background |
| Terracotta | `#B5552F` | Accent, "due today" |
| Ink | `#2B2B28` | Body text |
| Muted | `#6E6C62` | Secondary text |
| Line | `#E6E0D2` | Borders and dividers |

**Health status** (always shown with its word, never colour alone):
Thriving `#2F6E3C` on `#E3F1E4` · Stable `#3F5F84` on `#E4ECF5` · Needs attention `#8A5A0B` on `#FBEFD5` · Sick `#9A3524` on `#F7E0DA`.
Database values: `thriving`, `stable`, `needs_attention`, `sick`. Red is used only for overdue care; terracotta for due today.

- **Type:** Lora 600 for display (46), H1 (32), H2 (24), plant names and italic scientific names ·
  Poppins for everything functional — H3 600/18, body 400/14–15 line-height 1.6, small 12–13, labels 600/12 caps.
- **Layout:** 8-point spacing (4, 8, 12, 16, 24, 32, 48) · corners: inputs 10 px, cards 14 px, badges fully round ·
  12-column grid, 1040 px content, 24 px gutters.
- **Breakpoints (mobile-first):** base styles for phones, `min-width: 768px` tablet, `min-width: 1024px` desktop.
  Mobile has a bottom bar (Home, Garden, +, Community, Profile); touch targets at least 44 × 44 px.
- **Images:** cards 4:3, thumbnails 1:1; uploads resized to 1600 px on the long side; JPG/PNG up to 5 MB.
- **AI confidence words are fixed:** High ≥ 80% (green) · Medium 60–79% (amber) · Not sure < 60% (grey).
  AI suggests, the user decides — nothing is saved until the user presses Save.
- **One primary button per area**; button labels are verbs; destructive actions confirm in a dialog that names the item.

---

## Coding conventions

Until `docs/conventions.md` (task DES-11) is written, follow these:

- **Files:** kebab-case (`plant-form.php`, `listing-card.php`). **PHP functions and variables:** snake_case
  (`require_login()`, `$plant_id`). **JS:** camelCase. **CSS classes:** kebab-case with simple modifiers (`.btn`, `.btn-primary`, `.badge-sick`).
- **Database:** snake_case, plural table names (`care_reminders`), `id` primary keys, `<table>_id` foreign keys.
- Every page starts with the same pattern: `require` config/helpers → (stage B: `require_login()`) →
  load data → set `$page_title` → `include header.php` → HTML → `include footer.php`.
- Escape every value printed into HTML with a helper `e()` (wraps `htmlspecialchars`) — **including mock
  data**, so the habit is there before real user input arrives.
- Keep PHP logic at the top of the file and HTML below it; no SQL inside HTML.
- Scripts load with `defer`; no inline `onclick` handlers; no `console.log` left behind.
- Comment *why*, not *what*. Each file starts with a one-line comment saying what it is and which task ID it belongs to.

---

## Security rules (check these on every change from stage B onward)

- **SQL:** PDO prepared statements only, `ATTR_EMULATE_PREPARES` off, exceptions on. Never build SQL by concatenating input.
- **Output:** escape with `e()` everywhere; never echo raw `$_GET`/`$_POST`.
- **Passwords:** `password_hash()` / `password_verify()`; one generic login error; lock for 15 min after 5 failures.
- **Sessions:** `session_regenerate_id(true)` on login; logout destroys the session.
- **CSRF:** a per-session token in every POST form, checked on every POST.
- **Scripts:** the Content-Security-Policy in `helpers.php` runs only our own `.js` files. No inline `<script>`, `onclick` or outside script; a new outside source must be added there on purpose.
- **Limits:** `limits.php` counts sign-ups, AI photos and new care guides per hour. A password change ends all other sessions (`users.session_version`).
- **Access:** `require_login()` on private pages; check **ownership** before every edit or delete (try another user's ID in the URL).
- **Uploads:** check MIME with `finfo` (JPG/PNG), max 5 MB, random file names, resize to 1600 px, never execute uploaded files.
- **Privacy:** contact details appear only after the owner accepts a request (`listing_contact()`), and only the fields the owner chose; private plants return Not found to others.
- **Secrets:** real credentials only in `config/config.php` (git-ignored). Never commit passwords, API keys, uploads, datasets or model files.

---

## Working with me (Claude Code)

1. **I'm a beginner.** Explain what each file does, why it's structured that way, and how it fits the
   architecture. Don't assume I know PHP, CSS layout or JavaScript internals.
2. **One task at a time, in roadmap order.** Work on one Task Sheet ID (or one small step of it) per
   request. Never build ahead into a later week or stage.
3. **Plan before code.** Before writing anything, tell me: the task ID, which files you'll create or change,
   and how they connect to existing code. Wait for my OK.
4. **Explain every change** in plain English: what the file does, why it's built this way, how to test it,
   and which other files it relates to.
5. **Flag uncertainty.** Point out anything you're unsure of or any place the wireframe, proposal and Task
   Sheet disagree — ask me rather than guessing.
6. **Commit after each step** on the current `feature/*` branch, using the team format from CONTRIBUTING.md:
   ```
   feat(garden): build My Garden page with mock data (CORE-14)

   Optional longer explanation of what changed and why.
   ```
   Never commit to `main` or `develop`, and never push, merge or open a PR unless I ask.
7. **The viva rule:** if you don't understand why I made a choice (a file name, a field, a layout), ask me
   before changing it. I must be able to explain every part of this project.

---

## Skills (use them without being asked)

Before acting on any request, choose the matching skills from the guide below and load them with the Skill tool, even when
I don't mention a skill or plugin. Say in one line which ones you use. This file wins if a skill disagrees with it.

If the guide is not already loaded, read `docs/claude-skills.md` first.

@docs/claude-skills.md

---

## Obsidian notes (my study vault)

I keep a progress log and study notes for PlantFolio in my Obsidian vault, so I can review what I built and
explain it in the viva. Keeping them current is part of finishing a step. *(This section applies on my
machine only: the notes are outside the repo, so teammates can ignore it.)*

**Notes folder:** `C:\Users\User\Documents\Code Vault\CS_Vault\05. Projects\plantfolio`

Create and edit notes only in that folder. The rest of the vault (`CS_Vault`) is mine: read it to find notes
to link to, but don't create, edit, move or delete anything there, and never run git commands in the vault.

| Note | Holds | Update |
|---|---|---|
| `PlantFolio - Project Home.md` | Goal, stage plan, links, dated one-line log | Add a log line at the end of each session; tick a week when its tasks are finished |
| `00. PlantFolio Overview.md` | Map of every lesson, summary and week note | Add a row when a lesson note is added |
| `02. Progress/PlantFolio Week NN - <Title>.md` | One roadmap week: its tasks, "done when" and a work log | After each committed step, add that step's section to the work log, before starting the next step |
| `01. Lessons/NN. <Title>/NN.MM <Topic>.md` | Study notes: `NN.00` overview, `NN.01` onwards topic notes, `NN.99` summary | Add a topic note with the next free number when a step needs something no note covers; list it in `NN.00` and the map |

**A work-log step** has, in order: a `> [!important] Goal` callout with the task ID · **What was done** (date,
branch, commit hash) · **Why this way** · the few lines of code that matter · **Problems and fixes** (only if
there were any) · a `> [!tip] What to remember` callout · **Check yourself**, two or three viva-style questions
with the answers in a collapsed `> [!success]- Answers` callout. `PlantFolio Week 01 - Foundation.md` is the model.

**A topic note** explains one topic from the beginning in simple English, in numbered sections: definition ·
why PlantFolio uses it · how it works · syntax · a worked example in this project's style · common mistakes ·
"Exam and viva focus" · a "Related" line of links. Any topic note in `01. Lessons` is a model.

**One source of truth.** Before writing a topic note, search the whole vault. General concepts live in
`04. Concepts`; web theory is in my CMIS 3124 course notes (`02. University`); several tools are already
explained in the lessons of my dengue project. If a note exists, link to it with `[[Note name]]` and write only
what is specific to PlantFolio. Never write a second note on the same concept, and never edit a note outside
the PlantFolio folder.

**Rules**
- Read a note before changing it. I edit them too: keep my text and add to it.
- Record what actually happened, including failed attempts. Tick a task only when it is verified, and say
  "UI built" or "wired", as on the Task Sheet.
- Never copy secrets (`config/config.php` values, passwords) into a note.
- Examples in notes follow this project's locked stack and conventions (plain PHP, PDO, vanilla JS, `e()`).
- Note names must be unique across the vault. Frontmatter: week notes use `type: project-note`,
  `project: PlantFolio` and `status: stub`, then `draft`, then `done`; lesson notes use
  `type: lesson | concept | summary`, `project: PlantFolio`, `lesson: L<N>`, `priority`, `status: complete`
  and `tags: [plantfolio, plantfolio/L<N>]`.
- After updating notes, tell me which notes changed.

---

## Testing

- **Stage F:** the wireframes are a guide, not a spec (decided 23 Oct 2026): compare data and features with them, not exact layout; check 375, 768 and
  1024+ px in DevTools; no horizontal scroll; no console errors; keyboard focus visible.
- **Stage B onward:** run the Test Plan cases for the task (TC-001 … TC-058), then try wrong inputs:
  empty forms, wrong password, oversized or wrong-type files, `<script>` in text fields, `' OR '1'='1` in
  search, and another user's ID in the URL. Log failures in the Task Sheet Issue Log.
- Test on a real phone before a page is called finished.

## Before you run anything

- [ ] XAMPP Apache running (MySQL too from stage B); repo cloned into `C:/xampp/htdocs/plantfolio`
- [ ] `config/config.php` created from `config/config.example.php`
- [ ] Site opens at <http://localhost/plantfolio/public/>
- [ ] Stage B: database `plantfolio` created and `database/schema.sql` + `seed.sql` imported (an older database: back up, then `database/migrations/`)
- [ ] Stage M: `ml-service/venv` created and `pip install -r requirements.txt` done
- [ ] AI care guide (stage B): Ollama running (<http://localhost:11434> shows "Ollama is running") and
      `ollama pull llama3.2` done

## If something breaks

- Paste the **full error message** (browser console, PHP error, Apache log or terminal).
- Say what you were doing when it broke and which page/task you were on.
- I'll ask questions to narrow it down before changing code.

## Key references

| Need | Where |
|---|---|
| Week-by-week build order | [`docs/ROADMAP.md`](docs/ROADMAP.md) |
| Scope, architecture, ML plan, success criteria | `docs/PlantFolio — Project Proposal.pdf` |
| Page layouts, components, states, handoff table | `docs/PlantFolio_Wireframes_UX_Structure.pdf` |
| Clickable prototype | [Figma file](https://www.figma.com/design/el5WGQz2oTerXiAfFiKrPS) |
| Tables and fields | [`database/README.md`](database/README.md) |
| ML API contract | [`ml-service/README.md`](ml-service/README.md) |
| Branches, commits, PRs | [`CONTRIBUTING.md`](CONTRIBUTING.md) |
| Progress log and study notes | My Obsidian vault, see "Obsidian notes" above (outside the repo) |
