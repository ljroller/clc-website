# The Manage area (plugin `clc-manage`)

Lee's decision (2026-12-15): the people who post on the conference site never see the WordPress dashboard. They use
our own screens at **https://conference.stlukes-clc.com/manage/**, which work on a phone. Only administrators keep
wp-admin and the WordPress toolbar.

## The tabs

| Tab | Who sees it | What it does |
|---|---|---|
| Devotions | Write posts (`edit_posts`) | Coming-up list with gaps by date, all devotions with search, and the devotion form: date (always 12:01 AM), Church Year day (follows the date), picture, opening verse, text, files |
| Posts | Write posts | Every other post with section and status filters, and the same form with a Section choice (Meditations & Bible Studies, News & Announcements, The Concordia Lutheran with its issue year and month, and the rest) |
| Files | Upload files (`upload_files`) | Upload PDFs, sound files and pictures, and copy their links |
| Pages | Change pages (`edit_pages`) | Change the title and words of existing pages. Not the home page, not pages built with Elementor or the block editor, not shop pages. No new pages |
| Roles | Assign officers | The CLC Access screen at /manage/roles/ |

What a post looks like is kept the same as the posts already on the site: picture centred at the top, the verse
centred in bold italic with its reference, the text, a row of file links (Sermon Audio · Sermon Text ·…), and a PDF
shown on the page with the PDF viewer shortcode when "Show it on the page" is ticked. The plugin marks these parts with
classes (`clc-m-picture`, `clc-m-verse`, `clc-m-files`, `clc-m-embed`) so the form can open them again. Older posts
that do not have the marks open with everything in the text box, unchanged.

## Buttons

- With **Publish posts**: Publish (Schedule for its date when the date is ahead), Save as draft; on a post already on
  the site, Save changes and Take it off the site.
- With only **Write posts**: Ask to publish (WordPress "pending review") and Save as draft. They can change their own
  drafts; a published post stays published if they save it.

Nothing is ever deleted from these screens.

## How it works (for whoever looks after the site)

- Addresses are rewrite rules (`manage/…`) handled like CLC Access's screen: no 404, no canonical redirect, noindex,
  the theme's header and footer.
- `/wp-admin/` sends everyone without `manage_options` to /manage/ (or the home page if they have no tab). Admin-ajax,
  admin-post, async-upload, cron and WP-CLI are left alone. The old `/new-devotion/` page sends people to
  /manage/devotions/new/. Edit links on the site point to the Manage screens for non-administrators.
- Saving checks a nonce and WordPress's own `edit_post`/`publish_posts` capabilities, so the roles decide everything.
- Uploads go through `media_handle_upload` and only allow PDF, MP3, M4A, JPEG, PNG, GIF and WebP.
- Tests: `php tests/php/clc-manage/run.php` (addresses, tabs, statuses, building and reading back a post). They run in
  the "Release packages" checks.
