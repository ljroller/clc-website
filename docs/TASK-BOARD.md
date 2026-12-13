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
