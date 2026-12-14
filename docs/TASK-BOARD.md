# CLC website: task board

The live copy of this board is the Novamira skill **`clc-task-board`** on the staging site. Update the skill
(not just this file) when you start or finish a task. Format: status, owner, date (UTC), notes.

Statuses: **To do** · **In progress (agent, date)** · **Waiting on owner** · **Done (agent, date)**

## Phase 1: Shared setup

| # | Task | Status | Notes |
|---|---|---|---|
| 1.1 | GitHub repo ljroller/clc-website with clc-classic theme, mockups, release workflow | Done (Claude Code, 2026-12-13) | |
| 1.2 | Handbook + task board as Novamira skills | Done (Claude Code, 2026-12-13) | |
| 1.3 | First deploy of clc-classic from a GitHub release (proves the pipeline; needs owner approval of the GitHub download address) | To do | Use the snippet in handbook section 6 with tag `clc-classic-v1.0.2`. Expect an approval request |

## Phase 2: Content reorganisation (staging; clc-classic stays active)

| # | Task | Status | Notes |
|---|---|---|---|
| 2.1 | Produce the post-to-section mapping as a reviewable list (counts per section, every Uncategorized post individually, the two test posts flagged) | To do | Read only. Send the owner the list; do not move anything yet |
| 2.2 | Owner approves mapping | Waiting on owner (after 2.1) | |
| 2.3 | `clc-core` plugin: register the Church Year taxonomy and a redirect map for old category URLs | To do | Code in `plugins/clc-core/` via GitHub. Can run in parallel with 2.1 |
| 2.4 | Create the 10 sections and assign posts per the approved mapping; keep old categories until 2.6 | To do (after 2.2, 2.3) | Batch by section; report counts after each |
| 2.5 | Move church-year day categories into the Church Year taxonomy | To do (after 2.3) | |
| 2.6 | Fill the redirect map, then remove the old categories and empty tags | To do (after 2.4, 2.5) | Ask owner before deleting; spot-check 20 old category URLs redirect |

## Phase 3: New theme `clc` (Option B design)

| # | Task | Status | Notes |
|---|---|---|---|
| 3.1 | Theme scaffold from the mockup: tokens, fonts, header (emblem, church-year line, search), menu, footer, subscribe strip | To do | Port church-year logic from clc-classic `inc/church-year.php` (verified against the old plugin) |
| 3.2 | Home page "four doors" with live data (latest devotion, belief links, library links, congregations) | To do | |
| 3.3 | Devotion reading page + `/today` address + church-year browsing | To do | |
| 3.4 | The Concordia Lutheran library: browse by decade/year | To do | Needs 2.4 |
| 3.5 | Outlines book reader (table of contents, previous/next chapter) | To do | |
| 3.6 | Hymnal index, doctrine, history, seminary, congregations section pages | To do | |
| 3.7 | Search including PDF text | To do | Decide approach with owner first |
| 3.8 | Front-end "New devotion" form + editable home page areas (hybrid editing) | To do | |
| 3.9 | Phone, accessibility and speed checks; owner review on staging | To do | |

## Phase 4: Switch-over (owner approval required at each step)

| # | Task | Status | Notes |
|---|---|---|---|
| 4.1 | Fresh backup of the live site; import content added since 12 Dec 2026 | To do | Server-side from the new backup; no old plugins |
| 4.2 | Switch-over plan: domain, DNS, rewrite staging links to the final domain, redirects | To do | Owner decides timing |
| 4.3 | Clean-up: delete backup zips, `clc-preview/`, Claude Code's local scratch database | To do | Ask owner first |

## Phase 5: Membership area (copied from the St. Luke's church site)

Plan, choices and porting rules: `docs/MEMBERSHIP-PLAN.md`. Lee chose the features on 2026-12-14.
Tasks marked "needs Lee" wait on an answer or a setup step only Lee can do (see the plan and the questions
asked on 2026-12-14).

| # | Task | Status | Notes |
|---|---|---|---|
| 5.0 | Lee answers the planning questions (roles, member list, who joins, mailbox, Keycloak, Twilio, gallery add-on, code access) | Waiting on owner | Asked 2026-12-14 (Duet). Record the answers in the plan, section 3 |
| 5.1 | Ultimate Member set up: install, login / register / account / password reset / logout pages (drafts), site roles (member, staff admin), sign-ups wait for approval, no wp-admin or top bar for members, menu items by role | To do | Settings through Novamira, not code. Set "Require Admin Review" on `subscriber` (the registration role). Turn registration on last. Needs 5.0 for role names |
| 5.2 | `clc-mail`: send the site's mail through a real mailbox over SMTP | To do; needs Lee | Port `stlukes-mail`. Lee creates the mailbox and adds its settings to wp-config (give numbered steps). Before this, approval emails may land in spam |
| 5.3 | `clc-members` part 1: member profiles, members-only directory, family links, households, verses, link profile to login, members edit their own profile, profile role list | To do (after 5.1) | Port `church-members` without the directory PDF. New route base `/members/` (plan section 3). Roles list from 5.0 |
| 5.4 | `clc-members` part 2: Admin Dashboard hub page and its tools: people waiting to join, accounts and profiles, member profiles editor, households, roles, mail log | To do (after 5.3) | Phone first, clc colours. Staff admin role gets approvals but not account editing, as Church Admin does |
| 5.5 | `clc-member-home`: Member Home page of cards, the yearly "is your information up to date?" card, everyone lands there after login | To do (after 5.3) | Port `stlukes-dashboard`. Login hook at priority 99 |
| 5.6 | `clc-keycloak`: sign in through login.stlukes-clc.com, add approved members to Keycloak, "Change your password" button | To do; needs Lee | Port `keycloak-sso`. Lee makes the conference client and the user-manager client in Keycloak and puts their settings in wp-config. Test before turning on "replace the login page" |
| 5.7 | `clc-events`: events, saved locations, a photo gallery per event that members can add to, photo approvals screen, Events card on Member Home | To do (after 5.4, 5.5); needs Lee for the gallery add-on | Port `stlukes-events` without signage. Needs FooGallery and FooGallery User Uploads |
| 5.8 | `clc-potluck`: potluck and contest sign-ups on events | To do (after 5.7) | Port `church-potluck` without the Chili Challenge migration |
| 5.9 | `clc-ushers`: usher teams and schedule, cleaning crews and schedule, attendance, calendar subscriptions, schedule cards on Member Home | To do (after 5.4, 5.5) | Port `church-ushers` without the communion feed and signage. Profile roles it reads (Usher, Scrub ...) come from 5.0 |
| 5.10 | `clc-texts` part 1: text message opt-in on sign-up and account, consent record, one-time notice popup, Text Messages / Privacy Policy / Terms / SMS opt-in pages | To do (after 5.1) | Port `stlukes-texts`. Pages as drafts; conference wording. Staging already has a draft Privacy Policy (page 3): ask before replacing it |
| 5.11 | `clc-texts` part 2: Twilio sending, STOP/START/HELP, delivery reports, text log, Text messages screen, "text every opted-in member" form, phone code check at sign-up | To do; needs Lee | Texting stays off until Lee's Twilio account and the conference's own texting registration (A2P 10DLC) are approved. The phone code check (Twilio Verify) can go on earlier |
| 5.12 | Move the New devotion form (3.8) into the Admin Dashboard | To do (after 5.4) | Owner decision 2026-12-13 |
| 5.13 | Full check with throwaway accounts: join, approval, login landing, directory, self-edit, staff admin limits, phone widths | To do | `@example.com` accounts, deleted afterwards; mail held during tests |
| 5.14 | Lee reviews the membership area on staging | Waiting on owner (after 5.13) | |
