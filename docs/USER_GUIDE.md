# User Guide

## Running a scan

1. Go to **Tools > Duplicate Media**.
2. Click **Scan up to 500 media items**.
3. The plugin reads each attachment's file, groups files with the exact same size, then confirms real duplicates with a SHA-256 checksum. Only exact matches are reported.

## Reading results

Each group is a set of byte-for-byte identical attachments.

- **Suggested canonical**: the copy with the most detected uses in post content (ties: the lowest attachment ID, i.e. the oldest).
- **Review replacement**: every other copy. It is your call, not the plugin's.
- **Uses**: how many posts' content contain that file's URL.

Files the plugin could not safely scan (missing, unreadable, symlinked, or outside the uploads folder) appear in a "files need manual review" list.

## Exporting a plan

Click **Export review plan** to download a CSV: SHA-256, recommended canonical ID, attachment ID, title, file name, bytes, upload date (GMT), detected uses, and an `Action` column that always says `REVIEW ONLY`. You need a fresh scan with at least one duplicate group first.

## Tips

- Take a backup before removing any media.
- Before deleting a copy, check where it is used: "Uses" does not see page-builder data, widgets, or featured images.
- The scan covers the first 500 attachments only.

## What it does not do

It does not delete files, rewrite post content, or run in the background. Scans happen only when you click.
