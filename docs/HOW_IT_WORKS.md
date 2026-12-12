# How It Works

## File map

| File | Role |
|---|---|
| `duplicate-media-finder.php` | Plugin header, constants, loads the includes and boots them |
| `includes/class-dmf-core.php` | `Duplicate_Media_Finder`: menu, scan, CSV export, page rendering |
| `includes/class-dmf-files.php` | `DMF_Files`: `within()` path-safety check and `fingerprint()` size+SHA-256 |
| `includes/class-dmf-report.php` | `DMF_Report`: canonical ranking, CSV cell escaping, scan summary (no WordPress dependencies) |
| `includes/class-dmf-settings.php` | `DMF_Settings`: About page and Plugins-screen link |
| `assets/admin.css` | Minimal styling for the admin page |
| `uninstall.php` | Deletes cached scan transients on uninstall |
| `tests/` | Tests for `DMF_Files` |

## Data flow

1. **Scan click** posts to `admin-post.php?action=dmf_scan` with a nonce.
2. `scan()` checks `upload_files` and the nonce, then loads up to `DMF_SCAN_LIMIT` attachments (`get_posts`, ordered by ID ascending).
3. Each file is checked with `DMF_Files::within()` (real path under uploads, not a symlink) and bucketed by `filesize()`.
4. Buckets of 2+ are hashed with `DMF_Files::fingerprint()`; equal hashes form a group.
5. Usage = published/draft/private posts (not revisions, trash or auto-drafts) whose content contains the attachment URL. Rows are sorted by usage (descending) then ID via `DMF_Report::rank()`; the first becomes `canonical`.
6. Results `{created, groups, errors}` are stored with `set_transient( 'dmf_results_{user_id}', ..., HOUR_IN_SECONDS )` and the user is redirected back.
7. **Export** reads the same transient and streams CSV via `php://output`; every cell passes through `DMF_Report::csv_cell()` to block spreadsheet formula injection.

## Options and hooks

- No options and no custom tables.
- Transient: `dmf_results_{user_id}` (1 hour).
- Constants: `DMF_VERSION`, `DMF_SCAN_LIMIT`, `DMF_DIR`, `DMF_URL`, `DMF_PLUGIN_BASENAME`.
- Actions used: `admin_menu`, `admin_enqueue_scripts`, `admin_post_dmf_scan`, `admin_post_dmf_export`.
- Filter used: `plugin_action_links_{basename}`.
- The plugin defines no hooks of its own for others to use.
- Capability: `upload_files`. Nonces: `dmf_scan`, `dmf_export`.

## Safety decisions

- Paths are resolved with `realpath()` and must sit under the uploads base dir; symlinks are refused.
- Hashing streams the file, keeping memory use low.
- Nothing in the code calls a delete, rename, or write function on media.
