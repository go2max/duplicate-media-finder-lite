# FAQ

**Does it delete or move files?** No. It only reads files and produces a CSV you act on yourself.

**Why aren't my similar-looking images flagged?** Only exact byte-for-byte matches are reported. Resized, cropped or re-compressed images are different files.

**Where are results stored?** In a per-user transient (`dmf_results_{user_id}`) that expires after one hour. No custom tables.

**Why only 500 items?** It is a safety limit that keeps a scan from overloading a shared server. It scans the oldest 500 attachments. The limit is the `DMF_SCAN_LIMIT` constant in `duplicate-media-finder.php`; raising it is at your own risk (slower scans, possible timeouts).

**Does it send data anywhere?** No. No analytics, no remote requests.

**What happens on uninstall?** Only the cached scan transients are removed.

**Why does a file show up under "need manual review"?** It is missing from disk, unreadable, a symlink, or outside the uploads folder.

**How accurate is the "Uses" count?** It counts posts whose content contains the file's URL. It cannot see page-builder data, widgets, theme settings or featured images.
