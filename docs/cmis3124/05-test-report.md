# Phase 6 · Test report

**Date:** 1 January 2027 · **Code tested:** branch `feature/cmis3124-improvements` · **Where:** my own copy of the project
(Apache 2.4, PHP 8.3, MariaDB, headless Chromium), never your database.

**Result:** 227 of 227 scripted checks pass, and every journey of the baseline still works. **Not tested:** Firefox, Safari, Edge, a real phone,
people who do not know the site, and real answers from Pl@ntNet and Ollama (I used a stand-in that sends the same JSON).

The tests found **four faults in my own new code or near it**, all fixed: the deadlock in N-06, the endless "Generating…" in N-02, the 320 px
overflow in L-02, and usernames that broke in the middle in the new request list.

*Evidence* names the script. The scripts are kept outside the project, as agreed: no test framework was added.

## Functional: the journeys of the baseline

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| F-01 | Register, log in, log out; open `logout.php` as a plain link | Each works; the plain link logs nobody out | As expected | Pass | t11 |
| F-02 | Add a plant with a photo, edit it, delete the account | Saved, changed, and every row and photo gone | As expected; the rating the member gave stays, without a name | Pass | t11 |
| F-03 | Mark a weekly reminder done, then Undo | 1 Jan → 8 Jan → 1 Jan | As expected | Pass | t11 |
| F-04 | Identify a plant, then add it to the garden | Match shown; nothing added until Save | As expected (stand-in service) | Pass | t11 |
| F-05 | Health Check, then save to the Story | "Possible match"; one Story entry, only after Save | As expected (stand-in service) | Pass | t11 |
| F-06 | Search each Community tab: a hit and no hit | Results, or a friendly empty state | As expected | Pass | t11 |
| F-07 | List a plant, ask for it, accept, hand over, confirm, rate | Each step only in its turn | As expected, 39 checks | Pass | t04, t11 |

## Functional: the new features

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| N-01 | Regenerate the care guide: success, Ollama off, bad answer, not the owner | The old guide goes only when a complete new one is here | As expected. At the baseline the guide was lost | Pass | t01 |
| N-02 | Care guide of a new species with Ollama off | A message after a few seconds | As expected. At the baseline it said "Generating…" forever (found during this work) | Pass | t01 |
| N-03 | Unsaved AI photo: 6 days old, 8 days old; saved photo; shared photo | Only the unsaved 8-day-old one is deleted | As expected | Pass | t02 |
| N-04 | Edit a collection: new name, same name, empty, 61 letters, name in use | Saved, or a clear message | As expected | Pass | t03 |
| N-05 | Phone number: save, share, remove, remove while it is the only contact | Saved; removing stops the sharing; the only contact is kept | As expected | Pass | t03 |
| N-06 | Two Accept clicks at the same moment, from two browsers, 60 times | One is accepted; nobody sees an error | As expected after a fix. The first version showed an error page to one of the two owners in 17 of 60 tries (a database deadlock) | Pass | t10 |
| N-07 | Similar listings: same species, shared category, nothing in common | Best first with a reason; no own, closed or reserved listing; hidden when empty | As expected | Pass | t05 |
| N-08 | Save a listing: twice, own, closed, deleted, as guest | One row; refused; marked; gone; Log in first | As expected | Pass | t06 |
| N-09 | Report a listing: no reason, twice, own, as guest | One report per member; the owner is not told | As expected | Pass | t09 |
| N-10 | Titles, descriptions, canonical addresses, sitemap, robots | Own text on each public page; no private page in the sitemap; every address opens | As expected | Pass | t07 |
| N-11 | Share button on a listing and a plant | The link is copied, or the phone's menu opens | Copying works. The phone's menu is **Not tested** | Pass | b07 |

## Access control

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| A-01 | Guest opens 8 private pages | Sent to Log in | As expected | Pass | t11 |
| A-02 | Change the id: another member's Edit page, plant, listing, AI result, request | 404, refused or ignored | As expected; nothing changed | Pass | t11, t04 |
| A-03 | Open another member's private plant | 404 for members and guests | As expected | Pass | t11 |
| A-04 | Contact details: guest, other member, waiting, accepted, after the swap | Only the accepted member, until the swap is finished | As expected | Pass | t04, t11 |

## Security (my copy only)

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| S-01 | `' OR '1'='1` in search | 0 plants | As expected | Pass | t11 |
| S-02 | `<script>` as nickname, search text, report note, listing title | Shown as text | As expected | Pass | t11, t07, t09 |
| S-03 | POST without a token, 14 pages and 3 endpoints | 403 | As expected | Pass | t11 |
| S-04 | PHP code named `x.jpg`; a 6 MB photo; a 3000 × 2000 photo with GPS data | Refused; "larger than 5 MB"; saved at 1600 × 1067 without GPS | As expected. The 5 MB message is now tested with XAMPP's own upload limit (40 MB) | Pass | t11 |
| S-05 | Six wrong passwords | Locked | As expected | Pass | t11 |
| S-06 | Script put into an open page | The browser refuses to run it | Refused and reported. 28 pages give 0 false alarms | Pass | b09, b10 |
| S-07 | Change the password while a second browser is logged in | The second browser is logged out | As expected. Failed at the baseline | Pass | t09 |
| S-08 | 32 sign-ups from one address; 21 AI photos in an hour | The 31st sign-up and the 21st photo get a friendly message | As expected. Failed at the baseline | Pass | t09 |
| S-09 | `.git`, `config.php`, `schema.sql`, migrations, docs, `ml-service` in the browser | 403 or 404 | As expected, 15 addresses | Pass | t11 |
| S-10 | Strange addresses such as `id[]=1`, `u=%FF` | No PHP warning | As expected, 10 addresses | Pass | t11 |

## Layout, browsers and accessibility

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| L-01 | 30 page states at 375, 768 and 1280 px | No sideways scroll, no broken image | 0 problems in 90 checks | Pass | sweep |
| L-02 | 28 pages at 320 px (the same as 400% zoom) | No sideways scroll | As expected after a fix on Edit plant (12 px too wide) | Pass | b11 |
| L-03 | Touch targets at 375 px | Main controls at least 44 px | As expected after a fix: three kinds of control were 32 to 40 px. Links inside text are smaller; WCAG allows that | Pass | script |
| L-04 | axe, every rule, 102 page checks | No serious or critical issue | 0 issues of any kind (the baseline sweep had 34) | Pass | axeall |
| L-05 | Tab through 28 pages | Every stop visible, no trap | As expected | Pass | b11 |
| L-06 | Popup: open with Enter, close with Esc | Focus returns to the button | As expected | Pass | b11 |
| L-07 | Reduced motion | Nothing moves | 0 running animations | Pass | b11 |
| L-08 | W3C HTML checker, 25 pages | 0 errors | 0 errors (6 at the baseline) | Pass | vnu |
| L-09 | JavaScript off: 16 pages, search, report form | Still usable | As expected | Pass | b11 |
| L-10 | Chrome (Chromium) | Works | Works; no console error | Pass | all |
| L-11 | Firefox, Safari | Works | – | **Not tested** | – |
| L-12 | Edge | Works | Same engine as Chrome, so I expect the same | **Not tested** | – |
| L-13 | A real phone | Works | – | **Not tested** | docs/usability-test.md |

## Resilience

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| R-01 | Flask off; Ollama off | A plain message and the manual way | As expected | Pass | t01, t11 |
| R-02 | A service that does not answer | The page gives up and says so | As expected, after 10 seconds | Pass | t12 |
| R-03 | A broken answer, or no match | No error page, no invented answer | As expected | Pass | t12, t01 |
| R-04 | A photo file is missing | The page still works | As expected, 4 pages | Pass | t12 |
| R-05 | The receiver's account is deleted in the middle of a swap | Page works; the owner can open the listing again | As expected | Pass | t04 |

## Database

| ID | Steps | Expected | Actual | Result | Evidence |
|---|---|---|---|---|---|
| D-01 | Import `schema.sql` and `seed.sql` into an empty database, twice | No error | 21 tables, 30 foreign keys | Pass | reset |
| D-02 | Run migrations 001 to 003 on a database of the old version with data | Same structure as a new install; no old exchange or rating lost | Identical structure; 6 exchanges and 10 ratings kept | Pass | mig |
| D-03 | Run the undo part of each migration | The old structure | As expected | Pass | mig |

## Lighthouse, mobile

Both versions ran on the same server, one after the other. Each number is the middle one of three runs. *Before → after.*

| Page | Performance | Accessibility | Best practices | SEO | Size, KB |
|---|---|---|---|---|---|
| Landing | 99 → 99 | 100 → 100 | 96 → 100 | 100 → 100 | 215 → 119 |
| Community, Exchange | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 100 | 58 → 55 |
| Community, Plants | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 100 | 188 → 90 |
| Listing | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 100 | 38 → 44 |
| Plant, public | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 100 | 48 → 46 |
| Sign up | 100 → 100 | 96 → 100 | 96 → 100 | 100 → 100 | 38 → 40 |
| About | 100 → 100 | 95 → 100 | 96 → 100 | 100 → 100 | 33 → 34 |
| Dashboard *(private)* | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 63 | 280 → 114 |
| My Garden *(private)* | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 63 | 289 → 121 |
| Plant, owner | 99 → 99 | 100 → 100 | 96 → 100 | 100 → 100 | 180 → 219 |
| Add plant *(private)* | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 60 | 39 → 41 |
| Identifier *(private)* | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 60 | 39 → 42 |
| My exchanges *(private)* | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 63 | 46 → 45 |
| Settings *(private)* | 100 → 100 | 100 → 100 | 96 → 100 | 100 → 60 | 39 → 41 |

- **Targets** (Accessibility 95, Best practices 90, Performance 85 everywhere; SEO 90 on public pages): all met.
- **SEO 60 to 63 on private pages is on purpose.** They now tell search engines "do not show this". Lighthouse counts that as a fault.
- **Performance was already excellent**, so the gain is in size: the Landing page is 45% lighter and the Dashboard 59%. The owner's Plant page is
  39 KB **heavier**, because it loads the full photo and also a small copy for the thumbnail. It pays off once a plant has several photos.
- **These numbers are for my server.** It compresses files; XAMPP does so only after you switch that on (`docs/SETUP.md`).
- **Best practices rose from 96 to 100** because the site now has an icon. My baseline blamed the blocked font; that was wrong.
- The web font could not load in my test browser, so the real pages are a little heavier than both columns say.

## Left behind

Nothing. All test members, plants and photos were made on my copy and deleted there.
