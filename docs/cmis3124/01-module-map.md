# Phase 1 · Module map (CMIS 3124)

**Source:** every lesson note in `01. Lessons`, folders 00–06 and 09–15, read in full.

**Out of scope:** Lesson 07 (ReactJS) and Lesson 08 (Bootstrap). They are not scored, recommended or used as a reason anywhere.

**Learning outcomes.** The notes state outcomes for the whole module only, in `01.00 Evolution of the Web.md`: "use multimedia
for web design; identify web development tools; describe the legal and regulatory aspects of e-commerce; design e-enabled dynamic
websites." No single lesson states its own, so every lesson outcome below is **Inferred**.

**Marks.** The same file gives: continuous assessment 10%, mini-project and presentation 30%, final theory exam 60%. I found **no marking
guide and no brief that asks for a shopping cart** in the notes folder. If your lecturer gave you one on paper or on the LMS, please share it.

**Types:** **Build** = shown in the code · **Document** = shown in a report or policy page · **Theory** = know it for the viva and exam only.

| Lesson | Concepts and skills (file) | Type | Good evidence in a website |
|---|---|---|---|
| **00 HTML and CSS Foundations** | Page structure and semantic tags (00.02, 00.06) | Build | One `h1`, real landmarks, valid HTML |
| Outcome (Inferred): write valid, meaningful HTML and maintainable CSS | Tables and figures (00.03, 00.04) | Build | Tables only for data, with headers and captions |
| | Forms, GET and POST, validation (00.05, 00.09) | Build | Labels, clear errors, the server checks everything again |
| | CSS variables, selectors, cascade (00.07, 00.08) | Build | Design tokens, few overrides |
| **01 Evolution of the Web** | Web 1.0 to 4.0, blogs, wikis, RSS, bookmarking, browsers (01.01, 01.02, 01.04, 01.05, 01.07–01.11) | Theory | – |
| Outcome (Inferred): explain how the web became participatory | Web 2.0 participation (01.03) | Build | Members create, share, like and rate |
| | Mashups (01.06) | Build | Data from an outside API joined with your own, with credit |
| **02 Web Architecture** | Three-tier architecture (02.06) | Build | Browser, PHP and MySQL with clear jobs |
| Outcome (Inferred): explain and build a dynamic web application | URLs and HTTP (02.03, 02.04) | Build | Clean addresses, right methods and status codes |
| | Sessions and cookies (02.05) | Build | Safe cookie settings, real logout |
| | Web services, JSON, AJAX (02.07, 02.09) | Build | JSON endpoints, Back button still works |
| | Load balancer, CDN, CMS, language history (02.01, 02.02, 02.08, 02.10) | Theory | – |
| **03 Web Engineering** | Process: communication, planning, modelling, construction, deployment (03.02) | Document | Plan, decisions and small commits |
| Outcome (Inferred): plan, build and test a web application in steps | Design goals and quality (03.03) | Document | Requirements, wireframes, a design system |
| | Kinds of testing (03.04) | Document | A test table: content, interface, navigation, component, configuration, security, performance |
| | Web against software engineering (03.01) | Theory | – |
| **04 Web Design Principles** | CARP: contrast, alignment, repetition, proximity (04.01) | Build | Consistent cards and spacing |
| Outcome (Inferred): design pages that look ordered and read easily | Colour (04.02) | Build | A small palette with a purpose, good contrast |
| | Typography and graphics (04.03) | Build | Few fonts, clear scale, right image formats |
| | Usable design and writing (04.04) | Build | Short, true, consistent words |
| **05 HCI in Web Design** | Navigation (05.07) | Build | Where am I, where can I go, how do I get back |
| Outcome (Inferred): design for real users and test with them | UI principles, layout (05.05, 05.08) | Build | Feedback, undo, error prevention |
| | Cognitive load (05.09) | Build | Small steps, nothing important hidden |
| | Personas and scenarios (05.04) | Document | Named user types and their tasks |
| | Usability testing (05.10) | Document | Real people, real tasks, results and changes |
| | UI against UX, HCI goals, affordance, localisation (05.01–05.03, 05.06) | Theory | – |
| **06 Responsive Web Design** | Mobile first, grids, media queries (06.03–06.05) | Build | Works from 320 px upward |
| Outcome (Inferred): build fast pages for every screen size | Responsive images (06.04, 06.06) | Build | `srcset`, modern formats, set sizes |
| | Performance (06.07) | Build | Compression, few blocking files |
| | HTTP caching and ETags (06.08) | Build | `Cache-Control` with versioned files |
| | Testing on devices (06.06) | Document | Results from a real phone |
| | History of layouts (06.01, 06.02) | Theory | – |
| **09 Web Accessibility** | WCAG techniques (09.02, 09.03) | Build | Text alternatives, contrast, structure, keyboard use |
| Outcome (Inferred): make pages usable by everyone | Five rules of ARIA, when to use it (09.04–09.06) | Build | Native HTML first, little ARIA, all of it correct |
| | Accessible tabs (09.07) | Build | A correct tab widget, or plain links when that is better |
| | Why it matters (09.01) | Theory | – |
| **10 E-Commerce** | Types and platform features (10.04, 10.05) | Build | C2C listings, search, filters, trust |
| Outcome (partly stated at module level: legal and regulatory aspects of e-commerce) | Cart and order flow (10.06) | Build | Save, request, track, complete |
| | Authentication (10.07) | Build | Strong login; recovery |
| | Recommendation engines (10.08) | Build | Simple suggestions with a visible reason |
| | Ethics and trust (10.09) | Build | Ratings that cannot be abused |
| | GDPR (10.10) | Build | Consent, privacy notice, deletion, time limits |
| | Consumer rights (10.11) | Document | Terms in plain words |
| | Definitions, benefits, e-business, PCI DSS (10.01–10.03, 10.11) | Theory | – |
| **11 Social Media and Web Influence** | On-page SEO (11.06) | Build | Own title and description per page |
| Outcome (Inferred): make a site easy to find and share | Off-page SEO (11.07) | Build | Sitemap and robots file |
| | Social integration (11.04) | Build | Good previews when a link is shared |
| | Influencers, content marketing, search stages (11.01–11.03, 11.05, 11.08) | Theory | – |
| **12 Ethics and Policies** | Ethical practice (12.02) | Build | The site does what it says |
| Outcome (Inferred): design honestly and within the law | Dark patterns (12.06) | Build | None present |
| | Compliance and copyright (12.07) | Document | Credits; rules for member content |
| | Principles, impact, challenges (12.01, 12.03–12.05) | Theory | – |
| **13 Security and Cyber Threats** | SQL injection (13.03), XSS and CSP (13.07), code injection (13.08) | Build | Prepared statements, escaping, CSP, safe uploads |
| Outcome (Inferred): protect a site against common attacks | DoS and rate limits (13.09) | Build | Limits on costly actions |
| | Best practices (13.10) | Build | Hashing, CSRF, HTTPS, careful errors |
| | Phishing, malware, AI in security, Zero Trust, DevSecOps, IoT (13.01, 13.02, 13.04–13.06, 13.11–13.14) | Theory | – |
| **14 AI in Web Development** | AI that helps users (14.02) | Build | One real problem solved, with a fallback |
| Outcome (Inferred): use AI usefully and honestly | Ethics and limits (14.05) | Build | Labels, confidence, the user decides |
| | Automation, performance, trends (14.01, 14.03, 14.04) | Theory | – |
| **15 Future Trends** | Progressive web apps (15.03) | Build (optional) | Manifest, icons, offline page; no private page stored |
| Outcome (Inferred): describe where the web is going | Web 3.0, native apps, blockchain, AR and VR (15.01, 15.02, 15.04, 15.05) | Theory | – |

**Exam emphasis** (`Exam Revision/High Priority Topics.md`) is strongest on responsive design, security, e-commerce, accessibility, SEO,
ethics and dark patterns, CARP and cognitive load. Blockchain, Zero Trust and AR/VR are also examined, but they are viva and exam
knowledge; adding them to a plant website would be forced.
