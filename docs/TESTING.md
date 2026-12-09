# Manual test checklist

A hands-on checklist for trying **Duplicate Media Finder** on a real WordPress site before you rely on it. The automated tests cover the plugin's logic; this list covers what they can't: activation, the admin screens, saving, exporting and uninstalling.

> Use a throwaway site (LocalWP, Docker, or a staging copy), never a live one. Tick each box as you go and note anything odd.

**Environment:** WordPress ______  PHP ______  Theme ______  Date ______

## 1. Install and activate
- [ ] Copy the plugin folder into `wp-content/plugins/` (or upload the ZIP) and activate it.
- [ ] Activation shows no PHP warnings or notices (turn on `WP_DEBUG` and check `wp-content/debug.log`).
- [ ] The plugin appears in the Plugins list with the right name, version and author.
- [ ] Activating a second time, or alongside other plugins, causes no errors.

## 2. Menu and permissions
- [ ] **Tools → Duplicate Media** appears for a user who can upload files (Author and above), not for Subscribers.
- [ ] Log in as a user *without* the required capability: the screen is hidden and a direct link is refused.

## 3. Main workflow
- [ ] Upload the same image twice under different names, plus one different image. Run a scan.
- [ ] The two identical files are grouped as duplicates; the different one is not.
- [ ] Rename or re-save one copy in an editor so its bytes change, re-scan, and confirm it is no longer a duplicate.
- [ ] **Nothing is deleted or changed**: check Media Library counts before and after.
- [ ] Settings / About page shows the scan limit and loads without errors.

## 4. Export
- [ ] Export the duplicates list as CSV; file names with spaces and accents come through intact.

## 5. Edge cases
- [ ] With more than 500 attachments, the scan stops at its limit and tells you.
- [ ] A missing file (attachment record exists, file deleted from disk) doesn't crash the scan.
- [ ] Large files and non-image types (PDF, ZIP) are handled.

## 6. Uninstall
- [ ] Deactivate, then delete the plugin from the Plugins screen.
- [ ] No errors appear. Plugin options, if any, are removed:
  - [ ] Look for leftover `dmf_` entries in `wp_options` and transients.
- [ ] Your own content (posts, pages, media, users) is untouched.

## 7. Accessibility and security quick pass
- [ ] You can reach every control with the keyboard alone, and the focus outline is visible.
- [ ] Every form field has a label, and messages are readable without relying on colour.
- [ ] Forms use nonces: submitting a saved form after logging out is rejected.
- [ ] Odd input (`<script>alert(1)</script>`, very long text, emoji) is shown as plain text, never run.

## Results
| Section | Pass / Fail | Notes |
|---|---|---|
| Install | | |
| Permissions | | |
| Workflow | | |
| Export | | |
| Edge cases | | |
| Uninstall | | |
| Accessibility / security | | |

Found a bug? Open an issue and include your WordPress and PHP versions, the steps, and what you expected.

---
*Written by Maxxed AI. The plugin and these docs are AI-generated, so please check results yourself.*
