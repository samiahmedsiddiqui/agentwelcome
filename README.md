![AgentWelcome](https://raw.githubusercontent.com/samiahmedsiddiqui/agentwelcome/main/.github/assets/banner.png)

Serves an llms.txt index and a clean Markdown version of every page, so AI agents can read your content.

[![WordPress.org version](https://img.shields.io/wordpress/plugin/v/agentwelcome)](https://wordpress.org/plugins/agentwelcome/)
[![CI](https://github.com/samiahmedsiddiqui/agentwelcome/actions/workflows/ci.yml/badge.svg)](https://github.com/samiahmedsiddiqui/agentwelcome/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/samiahmedsiddiqui/agentwelcome)](LICENSE)
[![Downloads](https://img.shields.io/wordpress/plugin/dt/agentwelcome)](https://wordpress.org/plugins/agentwelcome/)

[WordPress.org](https://wordpress.org/plugins/agentwelcome/) · [Support forum](https://wordpress.org/support/plugin/agentwelcome/)

## How it works

AgentWelcome builds a Markdown version of each page from its rendered output, so ACF fields, Gutenberg blocks, Elementor layouts and classic editor content are all included, whatever the theme. It serves an `llms.txt` index of your pages and a `.md` version of each one, for example `/about.md`. Drafts, private and password-protected content are never exposed.

More detail is in [How it works](docs/how-it-works.md).

## Quick start

1. Make sure Settings > Permalinks is not set to "Plain".
2. Activate the plugin.
3. Open `/llms.txt`, and any page URL with `.md` added, to check the output.
4. Use **AgentWelcome > Verify & Preview** to compare a page with its stored Markdown.

## Features

- `/llms.txt`, a Markdown index of your pages. Write your own text instead, or put it above the generated list.
- Optional `/llms-full.txt`, the Markdown of every page in one file.
- Optional comment lines in `robots.txt` that point to these files.
- A `.md` version of every page, for example `/about.md`.
- All public post types enabled by default, with a setting to exclude any of them.
- Hide individual pages from the editor, or exclude by ID, URL pattern or taxonomy term. Pages whose source says noindex, and pages that visitors cannot read (HTTP 401 or 403, or a redirect to a login page), are left out by default.
- Per-page description for `llms.txt`. When empty it uses the meta description of the rendered page (as printed by your SEO plugin or theme), then the excerpt. The page content is never used, so a page without any of these is listed without a description.
- Verify & Preview: checks that the stored Markdown matches the page, shows a rendered preview and the changes, and updates it in one click.
- Check all pages: a background scan that lists every stored page that has drifted from its live page.
- Works behind HTTP Basic authentication.
- Generated Markdown is stored and refreshed when a page is saved, so agents get a fast answer.
- Runs on production by default. Staging, development and local are opt-in, and a URL allow-list and a `wp-config.php` kill switch keep copied sites quiet.

## Requirements

PHP 8.0+ with the DOM extension, and WordPress 6.0+. Pretty permalinks are required: plain permalinks (`?p=123`) are not supported, so nothing is served for them.

## Installation

- **WordPress:** Plugins > Add New, search for "AgentWelcome".
- **Composer (WPackagist):** `composer require wpackagist-plugin/agentwelcome`
- **Manually:** copy the plugin folder to `wp-content/plugins/agentwelcome` and activate it.

## Documentation

- [How it works](docs/how-it-works.md): the addresses it serves, how a page becomes Markdown, Custom Permalinks and noindex pages.
- [Settings and pages](docs/settings.md): the Settings, llms.txt and Verify & Preview pages, and who can manage the llms.txt files.
- [Environments](docs/environments.md): where the plugin runs, allowed URLs, and what happens when a site is copied or moved.
- [Stored Markdown](docs/stored-markdown.md): how the Markdown is stored and refreshed, WP-CLI commands, and uninstall.
- [Hooks](docs/hooks.md): filters and code examples.

## Troubleshooting

- **A page returns 404 as Markdown:** check that it is not excluded in the settings and that permalinks are not "Plain".
- **The `.md` or `llms.txt` shows old text:** open Verify & Preview and update the stored Markdown, then clear your page, host and CDN caches.
- **Nothing happens on a staging site:** the plugin runs on production by default. Allow other environments in the settings.
- **The site asks for a username and password:** add the HTTP Basic credentials in the settings.

More answers in the [FAQ](https://wordpress.org/plugins/agentwelcome/#faq).

## Development

Requirements: PHP 8.0+ and Composer, Node 22.13+, and Docker for the wp-env tests.

```bash
composer install
npm ci
```

| Command | What it does |
|---|---|
| `composer lint` | PHP coding standards (WPCS, PHPCompatibility) |
| `composer format` | Fix coding standards automatically |
| `composer analyse` | PHPStan |
| `composer test` | PHPUnit unit tests |
| `npm run lint` | Stylelint and ESLint |
| `npm run build` | Build the assets |
| `npm run env:start` | Start WordPress in Docker with `@wordpress/env` |
| `node ../brand-kit/bin/images.mjs .` | Render the WordPress.org icons and banners, the README banner and the GitHub social preview from `design/symbol.svg` and `.brand-kit.json` (see [brand-kit](https://github.com/trunkcode/brand-kit/blob/main/docs/images.md)). |

CI runs through the shared workflows in [wp-plugin-tools](https://github.com/samiahmedsiddiqui/wp-plugin-tools), configured in `.wp-plugin-tools.json`. Publishing a GitHub release deploys to WordPress.org. More in [docs/development.md](docs/development.md).

## Bug reports

Bug reports are welcome in [GitHub issues](https://github.com/samiahmedsiddiqui/agentwelcome/issues). For questions and help, please use the [support forum](https://wordpress.org/support/plugin/agentwelcome/).

## Author

[Sami Ahmed Siddiqui](https://www.linkedin.com/in/sami-ahmed-siddiqui/)

## License

GPLv2 or later. See [LICENSE](LICENSE).
