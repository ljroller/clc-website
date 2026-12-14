# clc-website

Code for the Concordia Lutheran Conference website (WordPress), being rebuilt on the staging site
https://conference.stlukes-clc.com.

| Folder | What it is |
|---|---|
| `themes/clc-classic/` | Recreation of the old site's look (Responsive 3.40 styles) with PHP 8 code. Active on staging now |
| `themes/clc/` | The redesign theme (to be built) |
| `plugins/` | Site plugins, e.g. `clc-core` for the Church Year taxonomy and redirects (to be built) |
| `mockups/` | Static HTML design mockups (published at `/clc-preview/` on staging) |
| `docs/HANDBOOK.md` | How to work on this project: decisions, rules, deploy steps |
| `docs/TASK-BOARD.md` | Task list (the live copy is a Novamira skill on the staging site) |
| `docs/MEMBERSHIP-PLAN.md` | Plan for the membership area copied from the St. Luke's church site (Phase 5) |

Changing a theme or plugin: bump its `Version:` header, merge to `main`; the "Release packages" workflow
publishes an installable zip as a GitHub release, which is installed on staging through Novamira
(see `docs/HANDBOOK.md`, section 6).

Licensing: the themes are GPL-2.0-or-later. `themes/clc-classic/assets/css/style.min.css` and
`responsive.min.css` come from the Responsive theme by CyberChimps (GPL). Font Awesome 4.7 font files are
under the SIL OFL 1.1, its CSS under MIT. Bibly is by John Dyer (MIT). The mockup fonts EB Garamond and
Source Sans 3 are under the SIL OFL 1.1 (`mockups/fonts/OFL.txt`).
