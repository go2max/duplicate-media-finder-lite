# Changelog

## Unreleased

- Fix: usage counts no longer include revisions, autosaves, trashed posts or auto-drafts, so an old draft can no longer make the wrong copy the "Suggested canonical".
- Fix: CSV export neutralises cells starting with `=`, `+`, `-`, `@`, tab or CR (spreadsheet formula injection via attachment titles).
- Fix: `DMF_Files::within()` refuses an empty path (previously `realpath('')` resolved to the current directory).
- New: after a scan, a notice summarises what was found, including "no exact duplicates found" (previously the page looked unchanged).
- New: `DMF_Report` helper class with unit tests; translatable scan button and manual-review count.
- Dev: GitHub Actions CI (PHP lint + PHPUnit on PHP 7.4, 8.1, 8.3); `tests/run.php` now runs every test file.

## 1.0.0

- Initial public release.
- Exact-duplicate detection (size grouping, then SHA-256).
- Suggested canonical copy based on detected usage.
- Review-only CSV export.
- Manual-review list for unreadable or out-of-bounds files.
- About page under Tools.
- Clean uninstall of cached scan results.
