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

## Phase 5: Shared sign-in and officer roles

Plan and Lee's choices: `docs/SIGN-IN-PLAN.md` (2026-12-15). It replaces the 2026-12-14 membership-area plan, which Lee
scrapped. Tasks marked "needs Lee" wait on a step only Lee can do.

| # | Task | Status | Notes |
|---|---|---|---|
| 5.1 | Keycloak: `clc-conference` sign-in client, its helper client, "Conference site" and "Conference admins" groups, every congregation member gets conference access | In progress (Duet, 2026-12-15) | Pull request in the private St. Luke's repo; Lee reviews and applies it |
| 5.2 | `clc-keycloak` 1.0.0: conference copy of the sign-in plugin, accounts made at first sign-in, conference roles kept in step | In progress (Duet, 2026-12-15) | Pull request in this repo |
| 5.3 | `clc-access` 1.0.0: Access roles and officers screen at `/manage/roles/` | In progress (Duet, 2026-12-15) | Pull request in this repo, after 5.2 |
| 5.4 | Lee applies the realm, saves the two secrets and pastes the sign-in lines into the conference `wp-config.php` | To do; needs Lee | Steps in the private repo's `docs/keycloak/CONFERENCE-SIGN-IN.md`. After 5.1 is merged |
| 5.5 | Install `clc-keycloak` and `clc-access` on staging from their release zips | To do (after 5.2, 5.3, 5.4) | Through Novamira, each on Lee's yes |
| 5.6 | Test with throwaway accounts: a congregation member signs in, a non-member is refused, Conference admin, make a role, give and take an officer role, phone widths | To do (after 5.5) | `@example.com` accounts in Keycloak, deleted afterwards |
| 5.7 | Give the current officers their roles; decide what happens to the 11 existing author accounts | To do; needs Lee | Officers are on the Directory page |
| 5.8 | Turn on "replace the login page" | Waiting on owner (after 5.6) | One `wp-config.php` line |
| 5.9 | Neutral name and new address for the sign-in page, for every site at once | Waiting on owner | Lee chooses the name and address |
