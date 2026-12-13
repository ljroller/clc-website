# Category mapping (task 2.1)

Produced 2026-12-13 by Claude Code from the staging database. **Status: APPROVED by the owner on 2026-12-13 (task 2.2).** The six "Owner decides" posts are settled and applied on staging (see the table). Section moves (task 2.4) not done yet. Machine-readable version: `category-mapping.json`.

## Summary

1,310 posts (published, drafts and pending). Every post has at least one category. Posts that belong to two
sections keep both (10 posts, e.g. an essay that is both History and The Concordia Lutheran).

| # | Section | Published | Drafts / pending | Built from (old category ids) |
|---|---|---|---|---|
| 1 | Daily Devotions | 628 | 3 | 16 and all its children (church-year days, weeks, Advent, Epiphany, Christmas, New Year, Introduction, Zorn biography, etc.) |
| 2 | The Concordia Lutheran | 334 | 8 | 342 and children (decades, CL years, OL1954, President's Column, Around the World, Statement of Purpose), 409 |
| 3 | Outlines of Doctrinal Theology | 189 | 0 | 338 |
| 4 | The Lutheran Hymnal | 90 | 0 | 362 |
| 5 | Doctrine & Confession | 17 | 2 | 2 and children (constitution, sketch, preamble, LC-MS errors, orthodox practice, ...), 366 and children (Bible verses) |
| 6 | History & Conventions | 23 | 0 | 20 and children (essays, convention proceedings, 1952 special convention, ...) |
| 7 | Seminary | 3 | 0 | 95 and children |
| 8 | Congregations | 1 | 0 | 8 and child 9 |
| 9 | Meditations & Bible Studies | new | | from Uncategorized (below) |
| 10 | News & Announcements | new | | from Uncategorized (below) |

Existing top categories are **renamed and kept** (same id, same address) rather than recreated, so most
section addresses do not change: `/category/devotions/`, `/category/graebners-outlines/`,
`/category/the-lutheran-hymnal-tlh/`, `/category/doctrine/`, `/category/history/`, `/category/seminary/`,
`/category/cl-issues/`, `/category/directory/`. Only the child categories go away (with redirects, task 2.6).

Church-year day categories (213, e.g. "8-Trinity---Tuesday") are copied into the new **Church Year** index
(task 2.5) before being removed.

The empty category "CLCA" (id 368, no posts) is removed.

## The 23 posts that are only in "Uncategorized"

| Post | Status | Title | Proposed | Why |
|---|---|---|---|---|
| 12 | draft | Scriptural Publications Catalog | News & Announcements (stays draft) | Link to the Fall 2014 catalog PDF |
| 15 | draft | Archives | History & Conventions (stays draft) | Index of archive files |
| **30** | draft | **test** | **Done:** kept as draft, retitled, Doctrine & Confession | Actually 9,483 words of Mueller's *Christian Dogmatics* (1934). Suggest: keep as draft, retitle |
| 2453 | publish | 1/1 - Family Altar | Meditations & Bible Studies | Family Altar reading |
| **2577** | publish | **test** | **Done:** retitled "§ 124 – Christ Our Only High Priest", Doctrine & Confession | 565 words: "§ 124 Christ Our Only High Priest" (doctrinal outline). Suggest: retitle, Doctrine & Confession |
| 2684 | publish | CLCA | **Done:** unpublished (draft) | Only "HMD PRO PEK BOD" (5 words). Suggest: unpublish |
| 3105 | publish | (no title) | **Done:** unpublished (draft) | Not empty: a thumbnail link to the Easter Week – Thursday PDF |
| 5187 | draft | (no title) | Daily Devotions (stays draft) | Epiphany (January 6) devotion text |
| 5329 | publish | FA - 1/15 - 1/21 | Meditations & Bible Studies | Family Altar week |
| 7039 | publish | Sample Questions for Confirmation Examination | Doctrine & Confession | |
| 7688 | publish | Installation at St. Mark's | News & Announcements | |
| 7694 | publish | Why the Doctrine of the Trinity Is Fundamental to Salvation | Doctrine & Confession | Essay by Rev. E. J. Worley (2003) |
| **8815** | publish | **test** | **Done:** unpublished (draft); test copy of #5204 | 498-word devotion on 1 Corinthians 2:13 starting "test here." Suggest: unpublish |
| 9865 | draft | Family Devotions and Prayers | Meditations & Bible Studies (stays draft) | |
| 10225 | publish | Rightly Judging the Lutheran Church— Missouri Synod - CL Sept-Oct 2006 | The Concordia Lutheran | CL issue article |
| 10410 | publish | The Tabellary Harmony of the Gospel Story | Meditations & Bible Studies | Kretzmann gospel harmony |
| 10461 | publish | The God of the Bible - CL Jan - Sept 1970 | The Concordia Lutheran | CL issue article |
| 10728 | publish | I Shared an Easter Message | Meditations & Bible Studies | Sunday School Easter bookmark page (QR code target, keep address) |
| 10781 | publish | Psalm 1 | Meditations & Bible Studies | |
| 10904 | publish | Reel-To-Reel Project | News & Announcements | |
| 10932 | publish | Advent | Meditations & Bible Studies | Advent sermon (1969) with audio and study guide |
| 11002 | draft | Calendar | **Done:** trashed | Empty draft. Suggest: delete |
| 11068 | draft | (no title) | News & Announcements (stays draft) | Embeds the December 2025 PDF with the old PDF-viewer shortcode |

## Tags

Keep: Devotions (617 posts), Doctrine (68), Concordia Lutheran (9), seminary (5), and the single-post tags
that are real topics (john 16:13, LCMS - Lutheran Church Missouri Synod, Missouri Synod, Vol. XXXX).
Remove (empty or initials only): PEK, BOD, HDM, COR, dev, DPM, DJM, WAM, MLN, PEB, DTM, PRB, RJL, EJW, and the
empty topic tags WELS - Wisconsin Synod, OLC - Orthodox Lutheran Conference, Definitions/Encyclopedia,
PDF Available, Comparative Symbolics, Apologetics. (PEK, BOD and HDM each have one post; those posts keep
their sections.)
