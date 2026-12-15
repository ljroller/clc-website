# CLC website: working handbook

This handbook is for any Claude working on the Concordia Lutheran Conference (CLC) website: Claude Code
or Claude Duet. The same text is stored on the staging site as the Novamira skill **`clc-redesign-handbook`**.
The live task list is the Novamira skill **`clc-task-board`**. If this file and the skill differ, the skill
on the site is newer.

## 1. The project in one paragraph

The CLC's old WordPress site (www.concordialutheranconf.com) ran years-old plugins and crashed when restored
on a modern server. Its content has been moved to the staging site **https://conference.stlukes-clc.com** and
the old look recreated as the theme `clc-classic`. We are now **redesigning** the site. Nothing here touches the
live site until the owner approves the switch-over.

## 2. Decisions already made by the owner (do not reopen)

| Topic | Decision |
|---|---|
| Home page | **Option B, "four equal doors"**: Daily Devotion, What We Believe, The Library, Find a Congregation. Mockup: https://conference.stlukes-clc.com/clc-preview/option-b.html |
| Audience | Equal balance between daily devotion readers, newcomers, and pastors/researchers |
| Style | Traditional and reverent: EB Garamond (serif) + Source Sans 3 (labels), navy `#1d3150`, deep navy `#142339`, burgundy `#7c2330`, paper `#faf7f0`, rule `#ddd3bf`, ink `#2b2721`. Fonts are self-hosted (no Google Fonts links). Lamp emblem: `/wp-content/uploads/2015/10/cropped-lge_conf_logo1.png` |
| Editing | Hybrid: coded theme for structure, a simple front-end form for posting devotions, editable home page areas |
| Structure | Full reorganisation into 10 sections (below). **Every existing post address must keep working.** |
| Code | Lives in the public GitHub repo **ljroller/clc-website**. No secrets in it, ever |
| Sign-in and roles | Lee decided on 2026-12-15: one shared sign-in with the congregation sites, every congregation member can reach the site, roles only for officers (built-in Conference admin plus an Access roles screen). The 2026-12-14 membership-area plan is scrapped. Plan: `docs/SIGN-IN-PLAN.md`; tasks: Phase 5 |

### The 10 sections (approved category plan)

1. Daily Devotions (from "3 DAILY DEVOTIONS", id 16, and its church-year day categories)
2. The Concordia Lutheran (all issue categories incl. CL1994-CL2017, OL1954, President's Column, Around the World; years become a filter)
3. Outlines of Doctrinal Theology (id 338, plus loose chapters in Uncategorized)
4. The Lutheran Hymnal (id 362)
5. Doctrine & Confession (id 2 and children, plus "1 BIBLE VERSES")
6. History & Conventions (id 20 and children)
7. Seminary (id 95 and children)
8. Congregations (id 8)
9. Meditations & Bible Studies (from Uncategorized)
10. News & Announcements (from Uncategorized)

- The 213 church-year day categories ("8-Trinity---Tuesday" etc.) become a separate **Church Year** taxonomy
  (registered in the `clc-core` plugin, not the theme).
- 16 posts are only in Uncategorized; two are "test" posts. **List them for the owner before moving or deleting.**
- Empty initials tags (DTM, PEB, ...) are removed; meaningful tags stay.
- Old category addresses (e.g. `/category/cl2012/`) get 301 redirects to their new section.

## 3. Ground rules

1. **Staging only.** Never change www.concordialutheranconf.com.
2. **Approvals belong to the owner.** Novamira may hold a call for approval in AI Activity. Tell the owner the
   link and wait. Never approve or reject a request yourself.
3. **Ask before deleting** any post, page, media file or category, even on staging. List what you would delete.
4. **New pages and posts are drafts** until the owner says to publish.
5. **Code changes go through GitHub**, never by editing theme or plugin files on the server (they would be
   overwritten by the next deploy). Content and settings changes go through Novamira directly.
6. **One agent at a time.** Before starting, mark your task "In progress (Claude Code)" or "(Duet)" with the
   date on the task board. If another agent has a task in progress, do not touch it.
7. Use one Novamira `request_id` per task, a clear `review.summary` on every change, and finish each task
   with `novamira/describe-changes`.
8. Plain language with the owner. Explain what a step does and why, not tool names or ratings.

## 4. Start-of-session checklist

1. Read this handbook (`novamira/skill-get` slug `clc-redesign-handbook`) and the task board (`clc-task-board`).
2. Check for approvals still waiting: `novamira-confirmation-status` with no arguments.
3. Look at recent work: `novamira/list-changes` (and the GitHub repo's recent commits and pull requests).
4. Pick the next "To do" task (or the one the owner names), mark it In progress on the board.

## 5. End-of-session checklist

1. Update the task board: status, what was done, exact next step, anything half-finished or waiting on the owner.
2. `novamira/describe-changes` with the task's `request_id` and one sentence.
3. If code changed: make sure it is merged to `main` and the release exists (see section 6).
4. Tell the owner, in plain words, what changed and what is next.

## 6. How to deploy a theme or plugin from GitHub

1. Change the code in the repo on a branch, **bump the `Version:`** in `themes/<slug>/style.css` (or
   `plugins/<slug>/<slug>.php`), open a pull request, merge to `main`.
2. The GitHub Action "Release packages" checks PHP syntax and publishes a release named `<slug>-v<version>`
   with `<slug>.zip` and `<slug>.zip.sha256`.
3. Install it on staging with `novamira/execute-php` using the snippet below (fill in the three values). The
   first download from a new address waits for the owner's approval.

```php
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/misc.php';
require_once ABSPATH . 'wp-admin/includes/theme.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$kind = 'theme';            // 'theme' or 'plugin'
$slug = 'clc-classic';
$tag  = 'clc-classic-v1.0.2';
$base = 'https://github.com/ljroller/clc-website/releases/download/' . $tag . '/' . $slug;
$sum  = wp_remote_get( $base . '.zip.sha256' );
if ( is_wp_error( $sum ) ) { return $sum->get_error_message(); }
$expected = trim( wp_remote_retrieve_body( $sum ) );
$file = download_url( $base . '.zip' );
if ( is_wp_error( $file ) ) { return $file->get_error_message(); }
if ( hash_file( 'sha256', $file ) !== $expected ) { unlink( $file ); return 'checksum mismatch'; }
$skin = new WP_Ajax_Upgrader_Skin();
$up   = 'theme' === $kind ? new Theme_Upgrader( $skin ) : new Plugin_Upgrader( $skin );
$r    = $up->install( $file, array( 'overwrite_package' => true ) );
if ( file_exists( $file ) ) { unlink( $file ); }
return array( 'result' => is_wp_error( $r ) ? $r->get_error_message() : $r, 'messages' => $skin->get_error_messages() );
```

Installing does not activate. Activating a theme (`switch_theme`) changes every page: only do it when the
task says so. Never upload code with `novamira/write-file` outside the sandbox.

## 7. Site facts

| Thing | Value |
|---|---|
| Staging | https://conference.stlukes-clc.com (WordPress 7.2, PHP 8.3, Hostinger) |
| Active theme | `clc-classic` (recreation of the old look). New design theme will be `clc` |
| Permalinks | `/%year%/%monthnum%/%day%/%postname%/` (same as the old site; do not change) |
| Devotions | category id 16 (`devotions`), tag id 330 (`devotions`) |
| Outlines | category id 338 (`graebners-outlines`), 185 chapters |
| Top menu | nav menu id 332, location `top-menu` |
| Home page | page id 224 "About us..." |
| Authors | 11 name-only users (ids 2-15) with no role and no password; do not give them roles |
| Old backup | UpdraftPlus files from 12 Dec 2026 in a hidden folder under `public_html/` (exact name in the Novamira copy of this handbook; web access denied by .htaccess). Do not restore it whole: old plugins crash PHP 8 |
| Mockups | `public_html/clc-preview/` (static files; source in `mockups/` here) |
| Not carried over (on purpose) | WooCommerce, GTranslate, cookie banner, StatCounter, PDF full-text search, ~20 old plugins |

## 8. Things that will bite you

- The WordPress installer empties `wp-content/upgrade/` before unpacking; never put a package there.
- In `execute-php`, **do not call closures or functions through variables** (`$fn()`, `call_user_func`), even
  in read-only code: Novamira cannot check them in advance, so the call waits for the owner's approval. Write
  loops and helpers out inline instead.
- The new theme `clc` can be previewed before it is activated: add `?clc_preview=<key>` to any staging address
  (the key is in the task board skill on the site, never in this repo).
- Staging content stops at the 12 Dec 2026 backup. The live site still gets a devotion every day, so a fresh
  content catch-up is needed just before switch-over (task board, Phase 4).
- The Hostinger CDN caches files; add `?v=N` when checking a changed file from outside.
- Links inside post content were rewritten from the old domain to `https://conference.stlukes-clc.com` on
  import; they must be rewritten to the final domain at switch-over.

## 9. Save tokens: use smaller models where they fit

The owner asked (2026-12-13) that both Claude Code and Claude Duet hand suitable sub-work to cheaper models.
If your environment can start sub-agents or choose a model, use this guide; if it cannot, just work efficiently.

| Model | Good for | Examples in this project |
|---|---|---|
| **Haiku** | Mechanical or read-only work with a clear, checkable output | Check a list of old URLs returns 200 or redirects; list posts in a category; count posts per section; pull the opening verse from 50 devotions; screenshot/overflow sweeps |
| **Sonnet** | Well-specified building that follows an existing pattern | A new listing template modelled on `index.php`; CSS fixes; applying the approved mapping section by section; writing docs; reviewing a small pull request |
| **Main model (Opus)** | Judgement and anything risky | Planning, design decisions, talking with the owner, anything that bulk-changes or deletes content, security, confusing bugs |

Rules: give the smaller model a complete brief (it knows nothing of this conversation: paste the relevant
handbook rules, ids and the exact expected output), check what it returns before reporting it as done, and
do not delegate tiny tasks where explaining costs more than doing. A sub-agent follows the same ground rules
(section 3): staging only, no deleting without the owner, no approving its own requests.
