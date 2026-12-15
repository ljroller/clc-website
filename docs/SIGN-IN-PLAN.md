# Conference sign-in and officer roles (plan, 2026-12-15)

This replaces the membership-area plan of 2026-12-14 (`docs/MEMBERSHIP-PLAN.md`, removed), which Lee scrapped on
2026-12-15. The conference site does **not** get member profiles, families, a directory, events, potluck, ushers or text
messages. It gets only what is listed here.

## What Lee decided (2026-12-15)

1. **One sign-in for every site.** The conference and each congregation site share one Keycloak realm, so a member signs in
   to the conference with the same account they use for their congregation's site. No second account.
2. **The sign-in page gets a neutral name and its own address later.** For now it stays at `login.stlukes-clc.com`; the
   new name and address are still to be chosen and will move every site at once.
3. **Every congregation member can reach the conference site.** The conference keeps roles only for its officers.
4. **One built-in role, "Conference admin"**, plus an Access roles screen where a Conference admin makes more roles, as on
   the St. Luke's church site.
5. **A screen for officers.** A member given the "Assign officers" power can put people in and out of officer roles without
   being an administrator.
6. **Each site has its own copies of the plugins it needs.** Every church site is its own WordPress install; St. Luke's-only
   features (such as the signage boards) stay there. Rewriting the church plugins so they install easily on new sites is a
   separate piece of work, not this plan.
7. **This adds to the conference work already done** (phases 1 to 4 keep going as they are).

## The pieces

| Piece | Where | What it does |
|---|---|---|
| Keycloak realm changes | private St. Luke's repo, `deploy/keycloak/` | Adds the `clc-conference` sign-in client and its helper client, the "Conference site" and "Conference admins" groups, and gives every congregation member access to the conference |
| `plugins/clc-keycloak` | this repo | The conference's own copy of the Keycloak sign-in plugin. Makes a WordPress account the first time an allowed member signs in, and keeps their conference roles in step with Keycloak |
| `plugins/clc-access` | this repo | The front-end screen at `/manage/roles/`: Conference admins make roles and choose their powers; a member with "Assign officers" gives and takes officer roles. See `docs/ACCESS-ROLES.md` |

Secrets never go in this repo: they are written into the site's `wp-config.php` by Lee from the VPS.

Tasks: `docs/TASK-BOARD.md`, Phase 5.
