=== AgentWelcome – llms.txt & Markdown for AI Agents ===
Contributors: sasiddiqui
Tags: llms-txt, markdown, ai, llm, seo
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Serves an llms.txt index and a clean Markdown version of every page, so AI agents can read your content.

== Description ==

AgentWelcome builds a Markdown version of each page from its rendered output, so ACF fields, Gutenberg blocks, Elementor layouts and classic editor content are all included, whatever theme you use.

= Why AgentWelcome =

* **Reads the finished page.** Content from your theme, custom fields and page builders reaches AI agents without extra setup. Content added by JavaScript is not included.
* **Lets you check the result.** Compare the Markdown with the live page, see what changed or was lost, and scan every stored page for differences.
* **Puts you in control of the output.** Choose the content area, remove elements and write elements as headings, so the Markdown follows your page hierarchy.
* **Lets you roll out in steps.** Leave out post types, pages, URL patterns or terms, for example to start with pages and add blog posts later.
* **Keeps private content out.** Drafts, private and password-protected content are never exposed. Pages set to noindex and pages that visitors cannot read are left out by default.
* **Is careful with copies of your site.** It runs on production by default and pauses itself on a copied or moved site, so a copy does not serve content to AI agents.
* **Lets you write your own llms.txt.** Use the generated list, your own text, or both.

= Features =

* `/llms.txt`, a Markdown index of your pages. Write your own text instead, or put it above the generated list.
* Optional `/llms-full.txt`, the Markdown of every page in one file.
* Optional comment lines in `robots.txt` that point to these files.
* A `.md` version of every page, for example `/about.md`. The homepage is `/index.md`.
* All public post types are served by default, with a setting to exclude any of them.
* Hide individual pages from the editor, or exclude by ID, URL pattern or taxonomy term.
* Per-page description for `llms.txt`. When empty it uses the meta description of the page, then the excerpt. The page content is never used.
* Verify & Preview: checks that the stored Markdown matches the page, shows a rendered preview and the changes, and updates it in one click. A scan checks every stored page in the background.
* Works on sites protected with HTTP Basic authentication.
* Generated Markdown is stored and refreshed when a page is saved.
* Runs on production by default. Staging, development and local sites are opt-in.
* Drafts, private and password-protected content are never exposed.

**Pretty permalinks are required.** Plain permalinks such as `?p=123` are not supported: no Markdown pages or `llms.txt` are served, and the settings page shows a notice.

= How it works =

When an agent requests `/about.md`, AgentWelcome reads the public page `/about/` the same way a visitor would, keeps the main content, removes navigation, scripts and forms, and converts the result to Markdown with a short metadata header. Each Markdown response carries a canonical link to the HTML page and a `noindex` header, so search engines do not treat it as duplicate content.

= Stored Markdown =

The generated Markdown is stored in its own database table and refreshed in the background when you save a page, and the blog page also when a post changes. You can regenerate or clear it from the settings page, the edit screen, the post lists and WP-CLI.

= Source code =

The source code, the tests and the issue tracker are on GitHub: https://github.com/samiahmedsiddiqui/agentwelcome

== Installation ==

1. Upload the plugin to `/wp-content/plugins/agentwelcome`, or install it from the Plugins screen.
2. Activate the plugin.
3. Make sure Settings > Permalinks is not set to "Plain".
4. Open `/llms.txt` and any page URL with `.md` added to check the output, or use AgentWelcome > Verify & Preview.

== Frequently Asked Questions ==

= What is llms.txt? =

A plain text file at `/llms.txt` that lists the pages of your site with a short description, written in Markdown for AI tools to read. AgentWelcome builds it for you and also serves a Markdown version of each page at its address plus `.md`.

= Does it make my site show up in ChatGPT, Claude or Perplexity? =

No. Nothing guarantees that. These tools decide for themselves whether to read llms.txt, and AgentWelcome cannot make them. It only makes your content easy to read for the ones that do.

= What are the Markdown URLs? =

Add `.md` to the page URL without the trailing slash: `/about/` becomes `/about.md` and `/services/web/` becomes `/services/web.md`. The homepage is `/index.md`. `/about/index.html.md`, `/about/index.md` and `/index.html.md` also work. You can choose `/index.html.md` as the homepage URL under AgentWelcome > Settings > Content > Homepage; the chosen one is listed in llms.txt.

= Are paginated pages such as /blog/page/2/ available as Markdown? =

Yes: `/blog/page/2.md` returns the Markdown of `/blog/page/2/`, for the blog page and for any page that links to its own `/page/2/`. A number beyond the last page gets a 404. llms.txt lists the list page once, not each of its pages. When a list loads its pages another way, return the number of pages from the `agentwelcome_page_count` filter.

= Why do I get a 404 for a page? =

The page is not published, is password protected, belongs to an excluded post type, is hidden in the editor, matches an exclusion rule, is set to noindex by an SEO plugin, or has no pretty permalink. Verify & Preview tells you which.

= Does it work with Custom Permalinks? =

Yes. Pages, posts and custom post types that have a custom URL set by the Custom Permalinks plugin get their `.md` version at that URL plus `.md`, for example `/company/about-us.md`. A request for the original WordPress URL plus `.md`, for example `/about.md`, is redirected to it. Pages with default WordPress permalinks work as usual.

= Why does /llms.txt show a different file than I expected? =

A real llms.txt file in the site root, for example one written by Yoast SEO, is served by the web server before WordPress runs. See "I already have an llms.txt file on my server" below.

= Is content added by JavaScript or AJAX included? =

No. AgentWelcome reads the page as the server sends it, so text, products or lists that a script adds after the page loads are not in the Markdown.

= Does it work with multilingual sites such as WPML or Polylang? =

WPML and Polylang are supported when each language has its own directory (such as `/ar/`) or its own domain. Every translation has its own Markdown address (`/ar/about.md`, `/ar/index.md`), and the one `/llms.txt` at the root lists the default language first, then each other language. A page without a translation gets a 404 under that language. Addresses that add the language as a query argument (`?lang=ar`) are not supported. When Polylang takes the language from the content, so that addresses do not show it, `llms.txt` is not grouped by language.

= Does it work with plain permalinks? =

No. Pages that use `?p=123` style URLs are never converted. Choose another structure in Settings > Permalinks.

= Why does AgentWelcome do nothing on my staging site? =

It only runs on production by default. Open AgentWelcome > Settings > Environment and tick your environment, or define `WP_ENVIRONMENT_TYPE` as `production`. To limit it to certain domains, set "Allowed URLs", or define `AGENTWELCOME_ALLOWED_URLS` in `wp-config.php`. `define( 'AGENTWELCOME_ENABLED', false );` switches it off completely.

= How do I purge my host or CDN cache when the Markdown changes? =

Hook into the `agentwelcome_markdown_updated` action, which runs with the post ID and the Markdown address when a page's stored Markdown changes or is removed, and `agentwelcome_cache_cleared`, which runs once when every stored copy is cleared. Call your host's or CDN's purge from them. An example is in `docs/hooks.md` in the GitHub repository.

= Are WooCommerce pages included? =

The cart, checkout, My account and terms pages are left out, because they are different for each visitor. The shop page and products are included. The `agentwelcome_woocommerce_excluded_pages` filter changes the list.

= How do I know the stored Markdown matches my page? =

Open AgentWelcome > Verify & Preview, enter the page address and press Check page. It builds fresh Markdown from the live page and tells you whether the stored copy is in sync, shows a preview and the changes, and checks that the text on the page is in the Markdown. If the copy is out of date, press Update stored copy. The All pages tab does the same check for every stored page in the background and lists the ones that differ. If your site disables WP-Cron, that tab runs the scan itself while it stays open.

= I changed a page but the .md or llms.txt still shows the old text. =

Your host, a CDN or the browser may be keeping the file for a few minutes. AgentWelcome allows 5 minutes. Add a query string to the address, for example `/about.md?t=123` or `/llms.txt?t=123`, to skip that cache. Also check that the page was saved: it is refreshed in the background a few seconds after saving.

= Why did AgentWelcome pause itself after I copied or moved my site? =

AgentWelcome remembers a hash of your site address. When the address changes, as on a staging copy or after a move to a new domain, it pauses so a copy does not serve Markdown and llms.txt to AI agents. A banner on its pages has a "Resume on this address" button for administrators. If you set `AGENTWELCOME_ALLOWED_URLS` in `wp-config.php`, that overrides this check. Developers can turn it off with the `agentwelcome_check_site_address` filter.

= Can I write my own llms.txt? =

Yes. Open AgentWelcome > llms.txt and choose Custom to serve exactly your text, or Hybrid to serve your text followed by the list of pages AgentWelcome builds. You can type the text or load it from a .txt or .md file. Automatic keeps the generated file.

= What is llms-full.txt? =

An optional file with the Markdown of every page in one place, for agents that prefer a single download. Turn it on under AgentWelcome > llms.txt. It has the same modes as llms.txt (Automatic, Custom and Hybrid) with its own text. It uses the stored copies, so generate any missing pages first. It stops at 5 MB and says how many pages were left out.

= I already have an llms.txt file on my server. =

A real file in the site root is served by the web server before WordPress runs, so AgentWelcome cannot replace it. The llms.txt page shows a notice when it finds llms.txt or llms-full.txt there. Delete or rename the file to use the one AgentWelcome generates.

= What does the robots.txt option do? =

It adds comment lines that point to llms.txt (and llms-full.txt when it is on). They add no allow or disallow rules. It does nothing if a real robots.txt file exists on the server or if the site asks search engines not to index it.

= How do I refresh the stored Markdown? =

Pages refresh in the background when you save them. To refresh by hand use "Regenerate now" in the AgentWelcome box on the edit screen, "Regenerate all" or "Clear cache" on the settings page, the "Regenerate Markdown" action in the post lists, or `wp agentwelcome cache regenerate --all`.

= Who can edit llms.txt? =

Administrators, through the `agentwelcome_manage_files` capability that they get automatically. You can give that capability to any role or user with a role editor plugin, and those users see a menu with the llms.txt page only. Settings, Verify & Preview and the cache buttons stay with administrators. A tool that signs in with an application password can read and change the same settings through the REST API, for a user who has that capability. Editors can still hide a page or set its description on the edit screen of pages they can edit.

= How do I let a script or an AI tool update llms.txt? =

Use the REST route `/wp-json/agentwelcome/v1/llms`. Create a user, give only that user the `agentwelcome_manage_files` capability (for example with `wp user add-cap USERNAME agentwelcome_manage_files`, or with a role editor plugin), and create an application password for it under Users > Profile. Then send a GET request to read the settings, or a POST request with `mode`, `custom`, `full`, `full_mode`, `full_custom` or `robots_line` to change them. Fields you do not send keep their value. A 200 response means it works, a 403 means the user does not have the capability, and a 401 means the login is wrong. Do not upload a real llms.txt file to the server for this, because the web server would serve it instead of the plugin.

= What is removed when I delete the plugin? =

The stored Markdown table is always removed, and so are any saved HTTP Basic credentials. Your other settings and the choices saved on pages are removed only if you tick "Delete all data on uninstall" on the Environment tab. The llms.txt capability is removed from all roles and users in the same case.

= My site asks for a username and password. =

Tick "This site is protected with HTTP Basic authentication" in AgentWelcome > Settings and enter the credentials. They are stored encrypted and only sent to your own site. You can also define `AGENTWELCOME_HTTP_AUTH_USER` and `AGENTWELCOME_HTTP_AUTH_PASSWORD` in `wp-config.php`.

= My staging site asks for a username and password and background refreshes never run. =

Save the credentials in AgentWelcome > Settings > Rendering > Site access. AgentWelcome then sends them with the page request and with WordPress's own background request, so scheduled refreshes run. Without them, WP-Cron cannot reach the site.

= What happens if the page cannot be fetched? =

AgentWelcome keeps the last Markdown it read from the page and tries again later. For a page it has not read yet, it falls back to the post content. That output is thinner, because fields printed by your theme are missing. Verify & Preview shows when this happens and why.

= Why is a page I can see in the browser missing from llms.txt? =

If the page says noindex, AgentWelcome leaves it out by default. It reads the robots meta tag and the X-Robots-Tag header of the page, so a post type that your SEO plugin sets to noindex is left out too. The AgentWelcome box on the edit screen and Verify & Preview say so. To include such pages, untick "Leave out pages set to noindex" under AgentWelcome > Settings > Content > Exclusions.

If visitors cannot read the page, AgentWelcome leaves it out as well. This is the case when a membership or access-control plugin answers a logged-out visitor with HTTP 401 or 403, or sends the visitor to a login page. Verify & Preview and the edit screen box give the reason. To include such pages, untick "Leave out pages that visitors cannot read" under AgentWelcome > Settings > Content > Exclusions, or return false from the `agentwelcome_is_restricted` filter for a single page.

A page that has not been generated yet is not listed either. After an install or an update the plugin generates every page in the background, so the list fills in over a few minutes.

= Do the stored copies update when I change my theme, ACF options or Elementor templates? =

Yes. Switching the theme, updating the active theme, saving the Customizer, saving an ACF options page or saving an Elementor saved template marks the stored Markdown out of date and rebuilds it in the background. Saving a page in Elementor refreshes that page. Activating, deactivating or updating other plugins only shows a notice, because those are frequent; use Verify & Preview > All pages to see whether anything drifted.

= Can I exclude pages with code? =

Yes. Use the `agentwelcome_is_eligible` filter to leave out a single post, `agentwelcome_excluded_post_types` to leave out post types, and `agentwelcome_show_meta_box` to hide the box on the edit screen. Examples are in the plugin's GitHub README.

= Can I hide the AgentWelcome box on the edit screen? =

Yes. Untick "Show the AgentWelcome box on the edit screen" in AgentWelcome > Settings. This also hides the sidebar panel of the block editor. Anything already saved on a page, such as hiding it or its description, keeps working.

= Can I change what counts as the main content? =

Yes. Set the content selector in AgentWelcome > Settings. The default tries `main`, `[role="main"]`, `#content`, `#main`, `.site-content` and `article`, then the whole body.

= Can I remove parts of a page from the Markdown? =

Yes. Add CSS selectors, one per line, under "Elements to exclude". They are removed in addition to the built-in list (navigation, sidebars, forms, scripts, hidden elements, and any site-level header or footer). Headers and footers inside an article are kept. Verify & Preview lets you try selectors without saving them.

= How is this plugin developed? =

Developed with AI coding tools and maintained by Sami Ahmed Siddiqui. Every change is reviewed by the author and checked with automated tests, PHPCS, PHPStan and Plugin Check before release.

== Screenshots ==

1. The settings page: what is left out, the status of the stored Markdown and system information.
2. The llms.txt page in Hybrid mode, with a preview of the file.
3. Verify & Preview checks a page against its stored Markdown and previews it.
4. The scan of all pages reports which ones have drifted from their stored copy.

== Changelog ==

= 1.2.0 =
* New: WPML support for sites with a directory or a domain per language: Markdown pages and discovery tags for every translation, one llms.txt with a part for each language, and the page's own language in the front matter.
* New: the same support for Polylang, with a directory, a subdomain or a domain per language.
* New: in the block editor, "Hide this page from AgentWelcome" and the llms.txt description are in an AgentWelcome panel of the page sidebar, saved together with the page. The status in the AgentWelcome box is updated after each save. The classic editor keeps them in the AgentWelcome box.
* Change: the plugin waits up to 30 seconds, instead of 15, when it loads a page to build its Markdown, and says when a page took too long.
* Fix: publishing, changing or removing a post now refreshes the blog page and its later pages, and a product refreshes the WooCommerce shop page. Name other list pages under Settings > Content > List pages, or with the `agentwelcome_list_pages` filter.
* Fix: when a page cannot be loaded, the last Markdown read from it is kept instead of being replaced with the post content alone, and a restricted page stays left out.
* Fix: on `/page/2/` and later of a list page, the Markdown link in the head points to that page instead of the first one, and the blog page now has the link too.
* Fix: pages set to noindex and pages that visitors cannot read no longer get the Markdown link in their head, and are no longer returned as Markdown to clients that send `Accept: text/markdown`.
* Fix: Verify & Preview finds a page with a non-Latin slug, such as Arabic or Chinese, when its percent-encoded address is entered.

= 1.1.0 =
* New: the pages of the blog page and other list pages, such as `/blog/page/2/`, are available as Markdown at `/blog/page/2.md`, each stored and refreshed on its own.
* New: pages that visitors cannot read, because a membership or access-control plugin answers with HTTP 401 or 403 or redirects to a login page, are left out of llms.txt, llms-full.txt and the Markdown pages. A setting and the `agentwelcome_is_restricted` filter include them.
* Change: noindex is read from the page's robots meta tag and X-Robots-Tag header instead of from SEO plugin settings, so a whole post type or a theme setting is respected. llms.txt lists only pages that have been generated, and every page is generated in the background after an update.
* Change: the title in the Markdown, llms.txt and llms-full.txt is now the page's own title without the site name. A setting switches back to the WordPress post title.
* New: an optional setting returns the Markdown from the normal page address when a client sends `Accept: text/markdown`.
* New: the actions `agentwelcome_markdown_updated` and `agentwelcome_cache_cleared`, so a host or CDN cache can be purged when the Markdown changes.
* New: Verify & Preview warns when robots.txt blocks AI crawlers such as GPTBot or ClaudeBot from llms.txt and the Markdown pages.
* New: more answers in the FAQ.
* New: WooCommerce cart, checkout, My account and terms pages are left out of llms.txt and the Markdown pages.
* Change: the description in llms.txt and the Markdown uses the page's meta description, then the excerpt, instead of reading the SEO plugins' saved descriptions.
* Fix: a `.md` address that is not served now gets a plain text 404 from the plugin, so another plugin or a host rule can no longer redirect it to the homepage.
* Fix: links that the page builds from its own address, such as pagination links, no longer carry the `agentwelcome_render` argument into the Markdown.
* Fix: on later pages of a list the site name is removed from a title such as "Blog - Site - Page 2", and the page number is kept.
* Fix: links that touch in the HTML, such as pagination numbers, now have a space between them in the Markdown.

= 1.0.0 =
* Initial release.
