# Media from Remote
This must-use plugin for WordPress enables the site to load media files from a remote URL, bypassing the need for syncing local media files (e.g. using rsync) in development or staging environments.

It automatically adjusts media URLs if the file is not found locally by replacing the local development domain with the production domain. This ensures images and other media assets are always accessible—even if they haven't been copied to the local server.

> 💡 This is especially useful in development environments like [Lando](https://lando.dev/) (`project.lndo.site`) where you don’t want to keep syncing media libraries.

---

## Features

- Overrides `wp_get_attachment_url()` to fallback to a remote domain.
- Updates `srcset` values from `wp_calculate_image_srcset()` to match the fallback URL.
- Rewrites images inside post content, including their `srcset`.
- Keeps the local URL for files that do exist locally, on Bedrock and multisite too.
- Eliminates the need to copy media locally during development or staging.

---

## Usage

1. Add `media-from-remote.php` to the `mu-plugins` directory: `wp-content/mu-plugins/`, or `web/app/mu-plugins/` on Bedrock.
2. Set `$remoteDomain` at the top to the production domain, including `www.` if the site uses it.

Use it on local and staging copies only. Keep it out of the project's repository, so it never reaches production.
