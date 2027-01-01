# Usability test and real-phone check (TST-05, TST-08)

**Status: not done yet.** Every result cell below is empty on purpose. Fill it in only with what you see in a real test.
Plan: 5 people, one at a time, about 25 minutes each. The people are students who have never seen PlantFolio, and not
members of the team.

---

## 1. Before you start

- [ ] Import `database/schema.sql` and `seed.sql` into a **copy** of the database, or accept that test accounts stay in yours.
- [ ] Open the site on the phone or laptop the person will use. For a phone, see section 5.
- [ ] Start Flask and Ollama if you test tasks 2 and 3. Without them, tell the person that the AI tools are off and skip both.
- [ ] Have two plant photos ready: one clear leaf, one sick leaf.
- [ ] One person reads the script; another writes notes and times the tasks.

**Protect the people who help you.** Ask first, and write no names: use P1 to P5. Give them a made-up email such as
`p1@example.com`, and delete the accounts afterwards (Settings → Delete account).

## 2. What to say

> Thank you for helping. We are testing the website, not you. If something is hard, that is our mistake and exactly what
> we want to find. Please say out loud what you are looking for and what you expect. I can't help during a task, but you
> can stop at any time. I will write notes without your name. Is that all right?

Do not explain the site, point, or say "click there". If the person is stuck for two minutes, write "gave up", help, and go on.

## 3. Tasks

Read only the task aloud. The middle column is for you.

| # | Task | It worked when | Journey (wireframe p5) |
|---|---|---|---|
| 1 | "You heard about this site from a friend. Find out what it is for, then make an account." | They can say in one sentence what it is for, and they reach the Dashboard | D · First visit |
| 2 | "You have this plant but don't know its name. Add it to your garden." (clear leaf photo) | The plant is in My Garden with a species they chose themselves | A · Unknown plant |
| 3 | "This leaf looks bad. Find out what may be wrong, and what to do." (sick leaf photo) | They read the answer and can say how sure the site is | B · Sick plant |
| 4 | "You want to be reminded to water your plant every week. Then pretend you have just watered it." | The reminder exists, and Mark done was used | D |
| 5 | "You would like a new plant. Find one near Kurunegala, and ask for it." | A request is sent, and they can say when they will see the contact details | C · Swap |
| 6 | "You have changed your mind about one you liked. Keep another one to look at later, and find it again." | It is on the Saved tab | C |
| 7 | "You don't want strangers to see one of your plants. Change that." | The plant is private | Privacy |

For the owner's half of a swap, log in as `ruwan.roots` in a second browser after task 5. Accept the request, then ask the
person: "Something has happened with your request. What would you do now?" It worked when they reach the contact details.

## 4. Results

Write **Yes** (alone), **Hard** (alone, but with wrong turns) or **No** (gave up or needed help), and the time.

| Task | P1 | P2 | P3 | P4 | P5 | Yes or Hard, out of 5 |
|---|---|---|---|---|---|---|
| 1 Understand and sign up | | | | | | |
| 2 Unknown plant | | | | | | |
| 3 Sick plant | | | | | | |
| 4 Reminder | | | | | | |
| 5 Ask for a plant | | | | | | |
| 5b After the owner accepts | | | | | | |
| 6 Save for later | | | | | | |
| 7 Make private | | | | | | |

**After the tasks, ask:** What was the hardest part? What did you expect that was not there? Would you trust the plant
name the site gave you, and why? Then the ten SUS statements (System Usability Scale), each from 1 to 5.
*SUS score = (sum of odd answers − 5 + 25 − sum of even answers) × 2.5.* With 5 people the average is only a rough guide.

| | P1 | P2 | P3 | P4 | P5 | Average |
|---|---|---|---|---|---|---|
| SUS score | | | | | | |
| Device and browser | | | | | | – |

### Problems found

| # | What happened (not why) | How many people | Serious? (High, Medium, Low) | What we changed | Commit |
|---|---|---|---|---|---|
| | | | | | |

**Goal:** at least 4 of 5 people finish each task alone, and no High problem stays open. Report the numbers even when
they miss the goal: a problem you found and fixed is the best thing this test can give the report.

## 5. Real phones

The automatic tests used a desktop browser at phone width. That cannot show touch, the real camera, the phone's own
keyboard or the Share menu.

**Open your laptop's copy on a phone:** put both on the same Wi-Fi and run `ipconfig` on the laptop to find its IPv4
address (for example 192.168.1.20). In `config/config.php`, set `base_url` to `http://192.168.1.20/plantfolio/public`, and
open that address on the phone. If it does not load, allow Apache in the Windows Firewall for **private** networks. Set
`base_url` back to `localhost` afterwards. Do this only on a network you trust.

| Check | Android (Chrome) | iPhone (Safari) |
|---|---|---|
| Model and version | | |
| Sign up: the right keyboard for email, the password can be seen | | |
| Add plant: the camera opens, the photo is the right way up | | |
| A photo over 5 MB gives a clear message | | |
| Popups: Add a reminder scrolls, and the buttons can be reached with the keyboard open | | |
| Bottom bar does not cover the last button on a page | | |
| Community: filters open and close, no sideways scrolling | | |
| Listing: Share opens the phone's menu (needs https; on plain http it may not show) | | |
| Turned sideways: every page can still be used | | |
| Text size at the largest phone setting: nothing is cut off | | |
