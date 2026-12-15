# Access roles and officers (plugin `clc-access`)

Lee's plan (2026-12-15): every member of every congregation may sign in to the conference site, but only officers get
roles. The site has one built-in role, **Conference admin**, and a screen where roles for officers are made and given
to people, without Keycloak's console or wp-admin. It is the conference copy of the pickle site's Access roles tab.

The screen is at **https://conference.stlukes-clc.com/manage/roles/**. It works on a phone.

## Who can do what

| Person | What they can do on the screen |
|---|---|
| Administrator, or anyone with **Conference admin** | Everything: make roles, choose what they may do, delete them, and give or take away any role, Conference admin included |
| Someone holding a made role with **Assign officers** | Give and take away the roles made on the screen. Not Conference admin, not administrator. They cannot make, delete or change roles, and they cannot give a role to themselves |
| Everyone else | The screen is not for them: visitors are sent to the sign-in, signed-in members go to the home page |

Safety rules that always hold:
- Administrators are never changed here, and the administrator role is never given or taken.
- Nobody can take away the role that lets **themselves** use this screen, and nobody can take away the last person who
  can use it.
- A role made here can only do the four things below. Running the site, making or deleting pages, and people's accounts are never offered.
- A role can only be deleted once nobody holds it. Roles cannot be renamed (delete and make again).

## What a made role can do

| Power | What it gives |
|---|---|
| Assign officers | Opens this screen to give and take away the roles made here |
| Write posts | The Manage area's Devotions, Posts and Files tabs: write devotions and posts and save them as drafts or ask for them to be published, and upload files (WordPress: `edit_posts`, `upload_files`) |
| Publish posts | Schedule and publish devotions and posts, and change published ones, anyone's (`publish_posts`, `edit_published_posts`, `edit_others_posts`). Ticking it also ticks Write posts |
| Change pages | The Manage area's Pages tab: change the words on the site's existing pages, and upload files (`edit_pages`, `edit_published_pages`, `edit_others_pages`, `edit_private_pages`, `read_private_pages`, `upload_files`). Pages cannot be made, published or deleted there |

Only administrators see the WordPress toolbar or `/wp-admin/`. Everyone else who has a Manage tab is sent to
**/manage/** (see [MANAGE.md](MANAGE.md)); everyone else goes to the home page.
After signing in, everyone goes back to the page they came from, or to the home page.

## How to use it

1. **Make a role:** Access roles > Make a role. Type a name (for example "Secretary" or "Devotion writers"), tick
   what it may do, and press Make the role.
2. **Give it to people:** open the role, press Give it to people, then either
   - **Add by email** for someone who has never signed in here: type the email they sign in with. The screen looks
     them up in Keycloak, checks they are allowed to sign in to the conference site (a member of a congregation, or
     let into "Conference site"), makes their account here if they have none, and gives them the role; or
   - **Pick from people who have signed in**: type part of a name to filter the list, tick people, press Add.
3. **Take it away:** open the role and press Remove beside the person.
4. **"Only in Keycloak" / "only on this site":** the two places disagree for that person (for example after a change
   made in Keycloak's console). Press **Fix** to give them the role in both places, or Remove to take it from both.

Changes work at once: the screen changes the person's Keycloak group and their WordPress role together.

## How it works (for whoever looks after the site)

- Conference admin is the WordPress role `clc_conference-admin`. It holds `clc_manage_access_roles` and
  `clc_assign_officers` (administrators get both too). Its Keycloak group is "Conference admins", and clc-keycloak's
  role sync keeps it in step at each sign-in.
- A role made here is the WordPress role `conference_<name>` plus a top-level Keycloak group
  "Conference access: <Name>" carrying the attribute `conference-access-role` (the WordPress role). The list is the
  option `clc_access_roles`. Role sync learns these roles through the `kcsso_role_map` filter as
  `group:<group name>`.
- All Keycloak calls go through the sign-in plugin (`clc-keycloak` 1.0.0: `kcsso_access_*`,
  `kcsso_person_has_site_access()`, `kcsso_create_local_user()`) and its provisioning client
  (`wp-provisioner-conference`). That plugin refuses any group that is not the conference's own.
- Without the sign-in plugin set up (or without the provisioning client in wp-config.php), the screen shows the
  roles, changes nothing, and says why at the top.
- Tests: `php tests/php/clc-access/run.php` (who may give which role, the lockout guard, naming, powers). They run
  in the "Release packages" checks.
