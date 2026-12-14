# Membership area: plan (Phase 5)

Recreate on conference staging the membership features built for the St. Luke's church site
(stlukes-clc.com). Lee chose the features on 2026-12-14 from the checklist "Church site features for
conference staging". This file is the plan; the task list is Phase 5 of `docs/TASK-BOARD.md` and of the
`clc-task-board` skill on staging (the skill is the live copy).

Read `docs/HANDBOOK.md` first. Every ground rule there applies: staging only, code through GitHub with a
`Version:` bump, no secrets in this public repo, ask before deleting, new pages are drafts until Lee says
to publish, one agent at a time, mark the task In progress on the board.

## 1. What Lee chose

| Area | Chosen | Not chosen |
|---|---|---|
| Sign-in and accounts | Member accounts (Ultimate Member); sign-ups wait for approval; phone code check at sign-up (Twilio Verify); Keycloak single sign-on; new members added to Keycloak automatically; "Change your password or sign-in settings" button; land on Member Home after login; reliable email over SMTP | |
| Profiles and directory | Member profiles and members-only directory; family links; households; confirmation and wedding verses; link profile to login; members edit their own profile; yearly "Is your directory information up to date?" card | Printable directory PDF |
| Roles and permissions | Site roles for members; a staff admin role that is not a full administrator; role list on profiles (Pastor, Elder ...); menu items shown by role; members never see wp-admin | |
| Member home page | Member Home made of cards; Events card; Usher and cleaning-crew schedule cards | "Books you have out" card |
| Text messages | Opt-in on sign-up and account; one-time notice popup; public Text Messages / Privacy Policy / Terms / SMS opt-in pages; sending through Twilio with STOP/START/HELP, delivery reports and log; "Text every opted-in member" form | |
| Front-end admin | Admin Dashboard hub; People waiting to join; Accounts and profiles; Member profiles editor; Households; Roles; Mail log; Text messages screen | |
| Other | Events and locations with member photo galleries and photo approvals; Potluck and contest sign-ups; Ushers, cleaning crews and attendance | Event documents; lobby screens; library; Church Archive; Request a change; Site expenses |

Also due here, from the task board (Lee, 2026-12-13): the New devotion form (3.8) moves into the front-end
admin area once it exists.

## 2. Where the church code is, and how it comes over

The church features are WordPress plugins on the church server (not in any repo this project can reach).
Read them through the church site's Novamira connection (`novamira/read-file`, under
`wp-content/plugins/<slug>/`). The church site's Novamira memories hold the design notes and traps; the
useful ones are 2102 (Church Members), 2131 (front-end admin hub), 2134 (access flow), 2155 (events),
2283, 3011, 3014, 3015 (texts and Twilio), 2138 (mail log), 2148 (a parse_query fatal to avoid).

| Church plugin (version on 2026-12-14) | Conference plugin in this repo | What to leave out |
|---|---|---|
| Church Members 1.16.3 (`church-members`) | `plugins/clc-members` | Directory PDF screen (`public/directory-pdf.php`) |
| Member Dashboard 1.10.2 (`stlukes-dashboard`) | `plugins/clc-member-home` | Nothing; the library card lives in the library plugin, which is not coming |
| Keycloak Sign-in 0.2.3 (`keycloak-sso`) | `plugins/clc-keycloak` | Nothing; it is already written for several sites |
| Church Mail 1.0.1 (`stlukes-mail`) | `plugins/clc-mail` | Nothing |
| Church Text Messages 1.2.0 (`stlukes-texts`) | `plugins/clc-texts` | Its `*.bak-*` files |
| Church Events 1.15.0 (`stlukes-events`) | `plugins/clc-events` | Signage: `signage*.php`, `wall-screen.php`, `mascot-screen.php`, `photo-wall.php` and its Elementor widget, the signage QR route; `*.bak-*` files |
| Church Potluck Sign-ups 2.13.0 (`church-potluck`) | `plugins/clc-potluck` | `migrate.php` (Chili Challenge migration) and the signage QR hook |
| Church Ushers 1.32.0 (`church-ushers`) | `plugins/clc-ushers` | `communion-feed.php` (feeds the church's Communion Tables app), `signage.php`, `clean-signage.php` |

Porting rules:

1. **Keep the code prefixes** (`slm_`, `sld_`, `kcsso_`, `slt_`, `sle_`, `cpl_`, `chu_`/`chc_`), option
   names, meta keys and table names exactly as the church has them. Only the plugin folder, the plugin header
   and what people read change. That keeps a fix on one site easy to carry to the other with a diff.
2. **Change every St. Luke's word people can read**: "church" becomes "conference" where it names this
   organisation, St. Luke's names, addresses, phone numbers, the church email address, the church Twilio
   wording. Leave "church role" style wording only where Lee keeps it (see questions).
3. **Restyle to the clc theme** (handbook section 2: EB Garamond + Source Sans 3, navy `#1d3150`,
   burgundy `#7c2330`, paper `#faf7f0`, rule `#ddd3bf`). The church screens use the church theme's colours and
   Playfair; replace those in each plugin's CSS. Admin screens are designed for a phone first, checked at 390px.
4. **No secrets in the repo.** Keycloak client secrets, SMTP password, Twilio token: in the server's
   `wp-config.php` (Lee adds them; give Lee numbered step-by-step instructions) or, for Twilio, on the
   Text messages screen, which stores the token sealed. Check every ported file for addresses and keys before
   committing.
5. **PHP 8.1+, `php -l` clean, no `eval` / `create_function`** (CI checks this). The church plugins declare
   PHP 7.4; set `Requires PHP: 8.1`.
6. **Each plugin is released and installed like the others** (handbook section 6): bump `Version:`, PR, merge
   on green checks, install the release zip on staging with the snippet. Start each at `1.0.0`.
7. **Pages are drafts** until Lee says to publish. Plugins that create pages on first run (Directory,
   Admin Dashboard, Member Home, potluck pages, the texts pages) must create them as drafts here, or be
   published only after Lee looks.
8. **Test with throwaway accounts at `@example.com`** and delete them afterwards. Ultimate Member sends
   approval emails straight away: wrap tests in `add_filter( 'pre_wp_mail', '__return_false' )`. Never call
   `wp_signon()` inside execute-php (church memory 2131 has the safe way to act as a test user).

## 3. Decisions made in this plan (Lee can change them)

- **Addresses.** Member Home at `/member-home/`, the member directory at `/member-home/directory/` with profiles
  at `/members/<slug>/` and the admin tools at `/members/manage/` (the Admin Dashboard page itself at
  `/member-home/admin-dashboard/`, as on the church). The church uses `/directory/` for profiles and tools,
  but on conference staging `/directory/` is the published Directory page (227, congregations and officers),
  so the rewrite base must change. Make the base one setting in `clc-members` rather than editing each rule.
  `/members/`, `/member-home/`, `/login/`, `/register/` and `/account/` are all free on staging (checked
  2026-12-14).
- **Existing users.** The 11 name-only author users (ids 2-15) stay as they are, with no role (handbook
  section 7). Member profiles are separate records and are not made for them.
- **Ultimate Member** (free, wordpress.org) does accounts, login, registration and role gating, as on the
  church. Registration is turned on only when 5.1 is finished and approval is required, so nobody can join
  before the approval step exists.
- **Elementor** is not used for the member pages; the `clc` theme draws them. The texts notice popup is the
  one Elementor piece (Elementor Pro is active on staging).

## 4. Order of work

Tasks 5.1-5.14 on the task board. The short version:

1. Foundations: Ultimate Member, roles, approval, email (5.1, 5.2)
2. Profiles and directory, then the admin hub (5.3, 5.4)
3. Member Home and login landing (5.5)
4. Keycloak (5.6), once Lee has made the conference client
5. Events, potluck, ushers (5.7-5.9)
6. Text messages: consent and pages, then Twilio (5.10, 5.11); sending waits on the conference's own
   texting registration
7. New devotion form into the admin hub (5.12), full test (5.13), Lee's review (5.14)

## 5. Things that bit the church build (avoid them here)

- A rewrite-served URL gets flagged 404 again after `parse_query`; clear `is_404` on `wp` with
  `status_header(200)`, and filter `redirect_canonical` off for those URLs. Anything hooked to `parse_query`
  must use the query object it is handed, not `get_query_var()` (church memory 2148: this once broke every
  wp-admin page).
- The `clc` theme may have its own `button[type="submit"]` rules; outlined buttons may need a two-class
  selector (church memory 2131).
- A `-webkit-box` line clamp inside a grid card widens the card off a phone screen; cards need
  `min-width: 0`.
- Ultimate Member's registration role is `subscriber`; "Require Admin Review" must be set on that role
  (`um_role_subscriber_meta`), not only on the member role (church memory 2134).
- The login-landing hook must run at priority 99 on `um_on_login_before_redirect`, or Ultimate Member never
  records the last-login time (Member Dashboard 1.3.1).
- The church once synced users to the softball and pickleball sites with WP Remote Users Sync; that plugin
  is gone. Do not install it here.
