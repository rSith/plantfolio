# Skills guide for Claude Code

`CLAUDE.md` loads this file in every session. It tells Claude Code which skills to use, so that Ranshitha never has to name them.

## The rule

On every request, before acting:

1. Match the request to the table below, even if it mentions no skill or plugin.
2. Load the matching skills with the Skill tool. Use the smallest set that covers the work, usually one to three.
3. Say in one line which skills you are using and why.
4. Do the work, then run the checks in "Before you say it is done".

Simple questions, explanations and tiny edits (a typo, one colour value) need no skill. If she names a skill, use that one.

## Which skill for which request

| She asks for something like | Use | How |
|---|---|---|
| "Add a feature", "I have an idea" | `superpowers:brainstorming`, then `superpowers:writing-plans` | Agree on what to build, then plan it. Skip brainstorming when the request is already clear |
| "Make it beautiful", "modern", "redesign", a new page or section | `frontend-design:frontend-design` | Any visible design work |
| A new theme, colours, fonts or overall style | `website-design:design-system` | Write the approved direction in `docs/DESIGN.md` before changing CSS |
| The landing page | `website-design:landing-page` + `frontend-design:frontend-design` | Real content only: no invented numbers or reviews |
| "Make it smooth", animation, hover, loading, buttons, popups, messages | `smooth-ux:smooth-ux` | Its examples are for React. Use the ideas in plain PHP, CSS and vanilla JavaScript |
| "What is wrong with this page?", "how does it look?" | `website-design:review-page` | Quick review, most important problem first |
| Full UX check, or after a redesign | `ux-ui-audit:ux-ui-audit` | Measured evidence from the running site |
| Accessibility, contrast, keyboard | `design:accessibility-review` | WCAG 2.2 AA |
| Button labels, error messages, empty states, page text | `design:ux-copy` | Simple, friendly English |
| A bug, an error, "not working" | `superpowers:systematic-debugging` | Find the cause before changing code |
| Login, forms, uploads, database, chat or contact details | `engineering:code-review` after the change | Check it against "Security rules" in `CLAUDE.md` |
| "Test it", a test plan | `engineering:testing-strategy` | Manual and scripted checks, no test framework |
| Google search, page titles, sharing | `marketing:seo-audit` | Public pages only |
| A chart or statistics | `dataviz` | Hand-written SVG or CSS, no chart library |
| README, setup guide, report text | `engineering:documentation` | Match what the code really does |

**Common combinations**

- **New page:** writing-plans → frontend-design → smooth-ux → checks
- **Redesign a page:** review-page → frontend-design → smooth-ux → checks
- **New feature with data:** brainstorming → writing-plans → frontend-design → code-review → checks

## Before you say it is done

Use `superpowers:verification-before-completion` for every code change, and report only what you really tested.

For a visible change, open the page in a browser (Claude in Chrome, Playwright or the app's browser) and check:

- 375, 768 and 1280 px, with no sideways scrolling
- mouse, keyboard and visible focus
- empty, loading, error and success states
- `prefers-reduced-motion`
- no console errors and no PHP warnings

If no browser is available, say so and give her short steps to check it herself.

## What an outstanding page means here

- It looks made for PlantFolio, not like a template. The plants are the star.
- One clear main action in each area, strong hierarchy and generous, consistent space.
- It uses the tokens in `variables.css` and the existing partials before anything new.
- Motion has a purpose, animates mainly `transform` and `opacity`, and never blocks reading or scrolling.
- Photos are sharp, compressed, licensed and listed in `docs/credits.md`.
- It is fast, accessible and equally good on a phone.

## Limits

- **`CLAUDE.md` wins over any skill.** That includes the locked stack, folder structure, security rules, Git rules and "plan before code, wait for my OK".
- **Design source:** follow `docs/DESIGN.md` if it exists. Otherwise follow "Design system" in `CLAUDE.md`. Change the theme only when she asks for it.
- A skill never gives permission to add a library, framework, npm, Composer or build step. Ask first.
- Work in this folder, not in a Git worktree or copy, so that she can watch the changes on localhost.
- Do not use Vercel, Lovable or other deployment skills: this is a PHP and XAMPP project.
- Do not add `ui-ux-behaves` or `vectorlab-ux-skills` on top of the skills above. They cover the same ground and can give conflicting advice.
- If a skill is not installed, say so once, follow its row here by hand and continue.
