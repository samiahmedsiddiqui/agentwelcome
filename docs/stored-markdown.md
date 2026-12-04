# Stored Markdown

How the generated Markdown is stored, refreshed and removed.

Generated Markdown is stored in a `{prefix}agentwelcome_pages` table. Each paginated view of a list page, such as `/blog/page/2/`, has its own row. There is no expiry: a copy stays until the page changes or you clear it. After an install or an update, every page is generated once in the background, because `llms.txt` lists only pages that have been generated.

- Saving, trashing, unpublishing or password-protecting a page updates or removes its copy. A refresh runs in the background (WP-Cron) a few seconds after the save, so fields saved by ACF or a page builder are included.
- Publishing, changing or taking down a post also marks the blog page out of date, with all its `/page/N/` views, and in WooCommerce a product does the same for the shop page. The first view is refreshed in the background and the others when they are next requested, so many posts changed at once do not queue a render for every view. Other list pages, such as one with its own template, are not detected. Name them under AgentWelcome > Settings > Content > **List pages**, or add them with the `agentwelcome_list_pages` filter ([example](hooks.md#list-pages)).
- A page with no copy is generated while the request waits. If another request is already generating it, the request waits up to 5 seconds and then answers `503` with `Retry-After: 10`.
- An out-of-date copy is still served while a new one is built. Copies built by an older plugin version are rebuilt on the next request.
- Changing the content selector, the excluded elements or the HTTP Basic credentials marks every copy out of date and rebuilds them in the background.
- Saving an ACF options page marks every copy out of date and rebuilds them in the background. Saving a page in Elementor refreshes that page, and saving an Elementor saved template refreshes every page.
- Changing the SEO meta description of a page (Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework) refreshes that page, because the new `<meta name="description">` feeds `llms.txt` and the metadata block.
- Switching the theme, updating the active theme or saving the Customizer marks every copy out of date and rebuilds them in the background, and a notice on the AgentWelcome pages says so. Activating, deactivating or updating other plugins only shows a notice that points to Check all pages, because plugin updates are frequent. Dismiss a notice with its link. Nothing is recorded while the plugin is inactive.
- Responses carry `X-AgentWelcome-Cache: HIT`, `STALE` or `MISS`.
- Hosts, CDNs and browsers can keep `.md` and `llms.txt` for a few minutes (the plugin allows 5, with `Cache-Control: max-age=300`). If a change does not show yet, add a query string such as `/about.md?t=123`. Query strings are ignored when the page is found.
- If the page could not be fetched within 30 seconds or at all, a copy that was read from the rendered page is kept and still served, even if the page has changed since. A page that was left out as restricted stays left out. Otherwise the post content is used. In each case the page is tried again about 5 minutes later.

Refresh by hand from the **Status** column (**Regenerate all**, **Clear cache**), the AgentWelcome box on the edit screen (**Regenerate now**, **Clear**), the **Regenerate Markdown** row action and bulk action in the post lists, or WP-CLI:

```bash
wp agentwelcome cache status
wp agentwelcome cache clear
wp agentwelcome cache regenerate 42 57
wp agentwelcome cache regenerate --all
```

Uninstalling always drops the table and clears any saved HTTP Basic credentials. Your other settings, the per-page choices and the llms.txt capability are removed too only if "Delete all data on uninstall" is ticked.
