# Website CMS plan: Meridian School Kompally

Updated 2026-12-08. This file lives in `private/`, so it is never served to visitors.

## Approach
Extend the existing PHP admin (`/admin`, MySQL on GoDaddy cPanel). Staff edit content in forms, preview it,
and **Publish**, which writes ordinary static `index.html` files. Pages stay fast and fully readable by Google, and the site keeps working if the database is down.

Studied for comparison: the Meridian Uppal CMS (React admin + .NET API + Amazon S3 + Angular site). It works like
this plan: one generic form driven by a list of section types (122 of them), all stored in one table. Ideas taken from it are marked *(Uppal)*.
Avoided from it: no alt text, images served at full size (no resizing or WebP), no draft or preview,
numbered section types, and three separate applications to maintain.

## How it works
- **Field lists drive the forms.** Each template (and site settings) declares its fields: `text`, `textarea`, `url`, `email`,
  `tel`, `image (+alt, crop ratio)`, `link`, `document`, `toggle`, and `list` (repeating items). One generic form renderer and
  one validator handle them all (`private/cms.php`).
- **Draft → Preview → Publish → Rollback.** Each save creates a version. Publish renders the PHP template to `index.html`
  (written to a temp file, then renamed in one step) and updates `sitemap.xml`. Any earlier version can be published again.
- **Site settings** (phone, WhatsApp, email, address, socials, admissions year, parent login) are stored once and used in the
  shared header/footer of every published page.

## Roles
`admin` (everything), `staff` (enquiries and careers only), `editor` (website content only, no enquiries). Every change is
written to the existing `activity` log.

## Images and documents
Upload → check type and size → re-encode to WebP at 640 and 1280 px (PHP GD) → **alt text required** → stored in
`/assets/uploads/` with random names, PHP execution blocked there. Each image slot has a fixed crop ratio and a crop tool at
upload *(Uppal)*. PDFs for newsletters, circulars and the CBSE **mandatory public disclosure** *(Uppal)*.

## Reusable section shapes *(Uppal)*
Question/answer list (FAQs), person card (photo, name, designation), age-eligibility table (class, cut-off date, minimum age),
document list. Every list item has an **on/off switch** to hide it without deleting it *(Uppal)*.

## Phases
| # | Phase | Status |
|---|---|---|
| 0 | Hosting check: PHP version, GD + WebP, file write access, upload limits | Built as **Website → System check** (run it on GoDaddy) |
| 1 | Foundation: `editor` role, `cms_settings` table, Website section, generic form engine, site settings | **Built** |
| 2 | Pages as templates with field lists (`private/site/fields/`): edit form, draft, preview, publish, bring back a version (`cms_pages`, `cms_revisions`). Settings save republishes every page. Covers home, about, leadership, admissions, contact, thank-you; Google title/description per page included | **Built** 2026-12-10 |
| 3 | Media library (`private/media.php`, admin **Photos & files**, `cms_media`): photo upload made into 640/1280 WebP (camera data removed, phone rotation fixed), required description, PDF documents in assets/docs, delete only when unused, "Choose photo" picker in every photo field (banners, section photos, list items, post covers). No cropping: photos fill their frames with object-cover | **Built** 2026-12-10 |
| 4 | Blog: **built** 2026-12-10. Posts are pages (template `post`, path `blog/<slug>`) in `cms_pages`/`cms_revisions`, so draft, preview, publish and bring-back work the same; no `cms_posts` table. The 10 old articles are imported as starting values in `private/site/posts/`. Markdown-style body (`md()` in site.php), auto contents list, next/previous, "Keep reading", share image, BlogPosting data. "Show on the website" hides a post; an unpublished new post can be deleted. Publishing a post rewrites the blog page, home cards and sitemap blog entries. Still to do: gallery albums (`cms_gallery`) | Blog **built**; gallery to do |
| 5 | Inner pages as templates, as each is redesigned; FAQ/person/eligibility/document shapes; disclosure page | |
| 6 | Per-page Google title, description and share image; link check before publish | |

Tables are added when the phase that uses them lands (through `install_schema()`, run from **Database update**).

## Open decisions
1. Confirm index6 as the home design (Phase 2 depends on it).
2. Who edits, and whether publishing needs approval (default: any editor can publish, and everything can be rolled back).
3. Extra content types: notices/circulars, events, staff directory, testimonials.
