# Duplicate Media Finder

A gentle WordPress plugin that finds **exact duplicate files** in your Media Library and gives you a review-only plan to tidy them up. It looks, it reports, and it never deletes or rewrites anything.

## Why this exists

Media Libraries fill up with copies: the same photo uploaded three times, a PDF re-attached to every new post. Cleaning up is scary because deleting the wrong file breaks pages. This plugin takes the cautious route. It proves two files are byte-for-byte identical, suggests which copy to keep, and then hands the decision to you.

## Features

- Finds exact duplicates (same bytes), not "similar-looking" images.
- Two-step check: group by file size first, then confirm with a SHA-256 checksum.
- Suggests a "canonical" copy to keep (the one used in the most posts, ties go to the oldest).
- Exports a CSV review plan; every row says `REVIEW ONLY`.
- Lists files it could not safely read so you can check them by hand.
- Read-only: no deleting, moving, renaming, or editing content.
- No tracking, no external requests, no custom database tables.

## Quick start

1. Copy this folder into `wp-content/plugins/` (name it `duplicate-media-finder`) and activate it.
2. Go to **Tools > Duplicate Media**.
3. Click **Scan up to 500 media items**.
4. Review the groups, then click **Export review plan** if you want a CSV checklist.

## Install

See [docs/INSTALLATION.md](docs/INSTALLATION.md). Requires WordPress 6.2+ and PHP 7.4+.

## Usage walkthrough

1. Open **Tools > Duplicate Media** (you need the `upload_files` capability, which Authors and above have).
2. Press the scan button. The page reloads with your results.
3. Each group is a set of identical files. The row marked **Suggested canonical** is the copy the plugin would keep; the others say **Review replacement**.
4. Click an attachment title to open it in the Media Library editor.
5. Use the CSV as a checklist and replace or remove duplicates yourself, using your usual tools.

More detail in [docs/USER_GUIDE.md](docs/USER_GUIDE.md).

## How it works under the hood

1. Fetch up to 500 attachments (oldest IDs first).
2. For each, confirm the file is inside the uploads folder, is a real file (not a symlink), and is readable.
3. Bucket files by size. Different sizes cannot be identical.
4. Only buckets with two or more files get a SHA-256 hash (streamed, so big files are fine).
5. Files with the same hash form a duplicate group. Usage is estimated by searching post content for each file's URL.
6. Results are cached in a per-user transient for one hour.

Architecture and file map: [docs/HOW_IT_WORKS.md](docs/HOW_IT_WORKS.md).

## Privacy and safety

**Reads:** attachment records, the files in your uploads folder (to checksum them), and post content (to count URL mentions).
**Writes:** one temporary transient per user (`dmf_results_{user_id}`), removed on uninstall. The CSV goes straight to your browser and is not saved on the server.
**Never:** deletes or modifies media, edits posts, runs in the background, or contacts any outside server.
Every action checks the `upload_files` capability and a security nonce.

## Limitations

- One scan looks at the first 500 attachments only (a safety limit to protect your server). On larger libraries, later uploads are not scanned.
- Exact matches only: resized or re-compressed copies are different files.
- Usage counts are a text search of post content. They miss page-builder data, widgets, theme settings and featured images, so treat them as a hint.
- Results expire after an hour.

## FAQ

Short version below; see [docs/FAQ.md](docs/FAQ.md).

- **Will it delete my files?** No.
- **Why is nothing found?** Either there are no exact duplicates in the first 500 items, or files differ by even one byte.
- **Can I raise the limit?** It is the `DMF_SCAN_LIMIT` constant in the main plugin file. Higher values mean slower scans.

## Running tests

```
php tests/run.php        # no dependencies needed
composer install && vendor/bin/phpunit   # if you prefer PHPUnit
```

The tests cover the file-safety helpers (path containment, symlinks, checksums).

## Contributing

Welcome. See [docs/CONTRIBUTING.md](docs/CONTRIBUTING.md).

Want to try it on a real site first? Follow the hands-on checklist in [docs/TESTING.md](docs/TESTING.md).

## About / Built with AI

This plugin was designed and written by **Maxxed AI**. The code is AI-generated, with human review and direction. It has a small test suite and has been linted, but it has not been through a formal security audit. Please read the code and try it on a staging copy (with a backup) before using it on a production site.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
