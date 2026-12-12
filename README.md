# Duplicate Media Finder

[![CI](https://github.com/go2max/duplicate-media-finder-lite/actions/workflows/ci.yml/badge.svg)](https://github.com/go2max/duplicate-media-finder-lite/actions/workflows/ci.yml)
![WordPress 6.2+](https://img.shields.io/badge/WordPress-6.2%2B-21759b)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

**Find byte-identical copies in your WordPress Media Library and get a suggestion for which one to keep, without the plugin ever deleting or editing anything.**

![Scan results: five duplicate groups, each with a suggested canonical copy](assets/screenshots/scan-results.png)

<sub>Real screenshot of the plugin running on WordPress 7.2 (Playground) with seeded demo uploads.</sub>

## Features

- **Exact matches only.** Groups files by size, then confirms with a streamed SHA-256 checksum. No "looks similar" guesses.
- **Suggested canonical copy.** The copy used in the most posts wins; ties go to the oldest upload. Revisions and trashed posts are ignored.
- **Review-only CSV plan.** One row per file, every row marked `REVIEW ONLY`, safe to open in a spreadsheet.
- **Manual-review list.** Missing, unreadable, symlinked or out-of-uploads files are listed instead of silently skipped.
- **Read-only and private.** No deletes, no content edits, no custom tables, no tracking, no external requests.

## Install

**From a zip**

1. Build a zip from this repo (development files are excluded via `.gitattributes`):
   ```sh
   git archive --prefix=duplicate-media-finder/ -o duplicate-media-finder.zip HEAD
   ```
   GitHub's **Code > Download ZIP** also works.
2. In WordPress go to **Plugins > Add New > Upload Plugin**, upload the zip, and **Activate**.

**From source**

```sh
cd wp-content/plugins
git clone https://github.com/go2max/duplicate-media-finder-lite.git duplicate-media-finder
```

Then activate **Duplicate Media Finder** on the Plugins screen. More detail: [docs/INSTALLATION.md](docs/INSTALLATION.md).

## Usage

1. Open **Tools > Duplicate Media** (needs the `upload_files` capability: Authors and up).
2. Click **Scan up to 500 media items**. A notice tells you how many groups and redundant copies were found.
3. In each group, the **Suggested canonical** row is the copy to keep; the others say **Review replacement**. Click a title to open it in the Media Library.
4. Click **Export review plan** for a CSV checklist, then replace or remove copies yourself with your usual tools.

Files the scanner could not safely read appear in a collapsible list at the bottom:

![Last duplicate group and the manual-review list](assets/screenshots/manual-review.png)

Excerpt of the exported CSV from the same demo site:

```csv
SHA-256,"Recommended Canonical ID","Attachment ID",Title,File,Bytes,"Uploaded GMT","Detected Uses",Action
bd408a95b656…,9,9,"Team offsite 2025 (re-upload)",team-offsite-2025.jpg,54739,"2025-06-20 16:00:00",2,"REVIEW ONLY"
bd408a95b656…,9,4,"Team offsite 2025",team-offsite-2025.jpg,54739,"2025-03-04 10:00:00",0,"REVIEW ONLY"
bd408a95b656…,9,15,IMG_team_offsite,team-offsite-2025.jpg,54739,"2026-01-09 08:20:00",0,"REVIEW ONLY"
```

Step-by-step guide: [docs/USER_GUIDE.md](docs/USER_GUIDE.md). How the scan works internally: [docs/HOW_IT_WORKS.md](docs/HOW_IT_WORKS.md).

## FAQ

**Will it delete my files?** No. Nothing in the code deletes, moves, renames or rewrites media or posts.

**Why are resized or re-compressed copies not found?** They are different bytes. This plugin only reports exact duplicates.

**How are "Uses" counted?** A text search of post content for each file's URL. It misses page-builder data, widgets, theme settings and featured images, so treat it as a hint.

**My library has more than 500 items.** One scan covers the first 500 attachments (oldest first) to protect shared servers. Raise `DMF_SCAN_LIMIT` in `duplicate-media-finder.php` if your server can take it.

**What does it store?** One per-user transient (`dmf_results_{user_id}`) that expires after an hour and is removed on uninstall. The CSV is streamed to your browser, not saved.

More: [docs/FAQ.md](docs/FAQ.md).

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer
- A user with the `upload_files` capability

## Contributing

Issues and pull requests are welcome; the one hard rule is that the plugin stays read-only. Run the checks before opening a PR:

```sh
composer install && vendor/bin/phpunit   # PHPUnit 9
php tests/run.php                        # same tests, no dependencies
```

CI runs PHP lint and PHPUnit on PHP 7.4, 8.1 and 8.3. See [docs/CONTRIBUTING.md](docs/CONTRIBUTING.md), the hands-on [docs/TESTING.md](docs/TESTING.md) checklist, and the [changelog](docs/CHANGELOG.md).

The code is AI-generated with human review; please try it on a staging copy first.

## License

[GPL-2.0-or-later](LICENSE). Project page: [techmaxxed.com](https://techmaxxed.com/wordpress-plugins/duplicate-media-finder/).
