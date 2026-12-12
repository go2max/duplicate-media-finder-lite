# Installation

## Requirements

- WordPress 6.2 or newer
- PHP 7.4 or newer
- A user with the `upload_files` capability (Author, Editor, Administrator)

## Install by upload

1. Build a zip that contains a single `duplicate-media-finder/` folder. From a clone of this repo:
   `git archive --prefix=duplicate-media-finder/ -o duplicate-media-finder.zip HEAD`
   (tests, docs and CI files are left out via `.gitattributes`).
2. In WordPress go to **Plugins > Add New > Upload Plugin**, choose the zip, and install.
3. Click **Activate**.

## Install by hand

Copy the folder to `wp-content/plugins/duplicate-media-finder/` (via SFTP or the shell) and activate it on the **Plugins** screen.

## Check it works

Open **Tools > Duplicate Media**. You should see a scan button.

## Uninstall

Deactivate, then **Delete**. This removes only the temporary cached scan results. Your media is never touched.
