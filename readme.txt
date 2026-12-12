=== Duplicate Media Finder ===
Tags: media, duplicates, media library, cleanup, sha-256
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find exact duplicate files in your Media Library and export a review-only cleanup plan. Never deletes anything.

== Description ==

Duplicate Media Finder groups attachments by file size, confirms exact matches with a SHA-256 checksum, suggests which copy to keep, and exports a CSV plan marked REVIEW ONLY. It never deletes files or rewrites content.

* Exact byte-for-byte matching
* Suggested canonical copy (most used in post content; revisions and trash ignored)
* CSV review plan (cells escaped against spreadsheet formula injection)
* List of files needing manual review
* No tracking, no external requests

Scans cover up to 500 media items per run, a safety limit to protect your server.

Designed and written by Maxxed AI (AI-generated code, human-reviewed). Please try it on a staging copy first.

== Installation ==

1. Upload the `duplicate-media-finder` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to Tools > Duplicate Media.

== Frequently Asked Questions ==

= Does it delete files? =
No.

= Where is data stored? =
In a short-lived per-user transient (one hour). Removed on uninstall.

= Why are similar images not found? =
Only exact duplicates are reported.

== Screenshots ==

1. Scan results: duplicate groups with a suggested canonical copy and a summary notice.
2. Files that could not be read safely are listed for manual review.

== Changelog ==

= 1.0.0 =
* Initial release.
