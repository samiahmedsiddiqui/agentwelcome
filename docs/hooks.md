# Hooks

Filters and examples for changing what the plugin does from code.

`llms.txt` and `llms-full.txt` are kept for up to five minutes, so a filter that changes which pages they list or how they read can take that long to show.

| Filter | Purpose |
| --- | --- |
| `agentwelcome_is_eligible` | Exclude a post programmatically. Receives `$eligible` and the `WP_Post`. |
| `agentwelcome_is_restricted` | Whether a page that visitors cannot read is left out. Starts as `true`. Receives the result, the `WP_Post` and a reason code: `http_401`, `http_403` or `redirect`. Return `false` to include the page on purpose. |
| `agentwelcome_page_count` | Number of paginated views of a page, served as `page/2.md` and so on. Starts as the number of views of the blog posts page, or the highest `/page/N/` that the rendered page links to. Receives the count and the `WP_Post`. |
| `agentwelcome_list_pages` | IDs of the list pages that are marked out of date when a published post changes. Starts as the blog page for a post, the WooCommerce shop page for a product, and the pages named in the List pages setting. Receives the IDs and the `WP_Post` that changed. |
| `agentwelcome_is_noindex` | Whether a page counts as noindex. Starts as what its robots meta tag and `X-Robots-Tag` header say. Receives the result and the `WP_Post`. |
| `agentwelcome_excluded_post_types` | Add or remove excluded post types in code. |
| `agentwelcome_show_meta_box` | Show or hide the editor box and the block editor sidebar panel. Receives the setting and the post type. |
| `agentwelcome_resolve_post` | Map a request path to a post. |
| `agentwelcome_use_loopback` | Return `false` to skip fetching the page and use the post content. |
| `agentwelcome_loopback_timeout` | Seconds to wait for the page request (default 15). |
| `agentwelcome_files_capability` | Capability that is checked for the llms.txt page (default `agentwelcome_manage_files`). |
| `agentwelcome_max_concurrent_renders` | Pages that may be rendered at the same time for visitors (default 3). |
| `agentwelcome_strip_selectors` | CSS selectors for elements to remove. |
| `agentwelcome_markdown` | Final Markdown for a page. |
| `agentwelcome_description` | The description used in the metadata and `llms.txt`, after the editor box, the page's meta description and the excerpt were tried in that order. |
| `agentwelcome_check_site_address` | Return `false` to turn off the automatic pause when the site address changes. |
| `agentwelcome_compare_ignore` | Regular expressions for text that Verify & Preview and the scan leave out when comparing. |
| `agentwelcome_title_site_names` | Site names removed from page titles, as a list of strings. Defaults to the Site Title and the page's `og:site_name`. Receives the list and the `WP_Post`. |
| `agentwelcome_llms_txt` | Final `llms.txt` content. |
| `agentwelcome_llms_full_txt` | Final `llms-full.txt` content. |
| `agentwelcome_llms_full_max_bytes` | Size limit of `llms-full.txt` (default 5,000,000 bytes). |
| `agentwelcome_llms_max_items` | Entries per post type in `llms.txt` (default 500). |
| `agentwelcome_content_type` | Content type of the Markdown response. |
| `agentwelcome_answer_unserved_md` | Return `false` to stop the plugin from answering a `.md` address that is not served with its own 404, and leave it to WordPress. Receives the route and the requested path. |
| `agentwelcome_response_headers` | Response headers. |
| `agentwelcome_ai_crawlers` | User agents of the AI crawlers that Verify & Preview checks against robots.txt (GPTBot, ClaudeBot, PerplexityBot and others by default). |
| `agentwelcome_woocommerce_excluded_pages` | WooCommerce pages that are left out: `cart`, `checkout`, `myaccount` and `terms` by default. Return a shorter list to include one. |

### Translation plugins

These are the points the WPML and Polylang support use. With no translation plugin they leave everything unchanged.

| Hook | Purpose |
| --- | --- |
| `agentwelcome_site_address` | Home address of the site, the same on every request. Used to notice a moved or copied site. |
| `agentwelcome_request` | How a request is read: `path` below the home of its language, `language`, `source`, `index_url` (home that serves the llms files instead) and `shared` (whether a built llms file may be saved). |
| `agentwelcome_url_language` | Language code of an address. Receives the code and the address. |
| `agentwelcome_post_language` | Language code of a page. Receives the code and the `WP_Post`. |
| `agentwelcome_switch_language` | Action: make a language active. Receives the code. |
| `agentwelcome_restore_language` | Action: go back to the language that was active before. |
| `agentwelcome_languages` | Languages listed in `llms.txt`, as name by code with the default first. |
| `agentwelcome_home_url` | Home address of the active language. Receives the address and the path. |
| `agentwelcome_permalink` | Permalink of a page, with its language active. Receives the address and the `WP_Post`. |
| `agentwelcome_front_page_id` | ID of the static homepage in the active language. |
| `agentwelcome_excluded_terms` | Excluded term IDs that apply to a page. Receives the IDs and the `WP_Post`. |
| `agentwelcome_front_matter_language` | `language` value of the metadata block. Receives the value and the `WP_Post`. |
| `agentwelcome_debug_headers` | Headers sent when `AGENTWELCOME_DEBUG` is true. |

### Excluding from code

```php
// Leave out one page.
add_filter( 'agentwelcome_is_eligible', function ( $eligible, $post ) {
	return 'private-docs' === $post->post_name ? false : $eligible;
}, 10, 2 );

// Leave out a whole post type.
add_filter( 'agentwelcome_excluded_post_types', function ( $types ) {
	return array_merge( $types, array( 'product' ) );
} );

// Hide the editor box and sidebar panel for everyone.
add_filter( 'agentwelcome_show_meta_box', '__return_false' );
```

### List pages

The blog page and the WooCommerce shop page are refreshed when what they show changes. Other pages that list posts, such as one with its own list template, can be named under AgentWelcome > Settings > Content > **List pages**. Those are refreshed when any content changes. Use the filter to choose which content refreshes a page:

```php
add_filter( 'agentwelcome_list_pages', function ( $ids, $post ) {
	if ( 'event' === $post->post_type ) {
		$ids[] = 42; // ID of the page that lists the events.
	}

	return $ids;
}, 10, 2 );
```

With WPML or Polylang the translation of that page in the language of the post is used.

## Actions

| Action | Purpose |
| --- | --- |
| `agentwelcome_markdown_updated` | The stored Markdown of a page changed, or was removed because the page is no longer served. Receives the post ID and the Markdown address. It does not fire when a refresh produces the same Markdown. |
| `agentwelcome_cache_cleared` | Every stored copy was cleared. It fires once, with no arguments, not once per page. |

### Purging a host or CDN cache

Servers and CDNs may keep a `.md` address for a few minutes. Purge it when it changes:

```php
add_action( 'agentwelcome_markdown_updated', function ( $post_id, $url ) {
	my_cdn_purge( array( $url ) );
}, 10, 2 );

add_action( 'agentwelcome_cache_cleared', function () {
	my_cdn_purge_everything();
} );
```

The action runs while the page is being stored, so keep the callback fast or queue the purge. A refresh of the whole site fires it once for each page whose Markdown changed.

### WooCommerce

When WooCommerce is active, its cart, checkout, My account and terms pages are not listed in `llms.txt` and are not served as Markdown, because they are different for each visitor. The shop page and products are not affected. To include one of them:

```php
add_filter( 'agentwelcome_woocommerce_excluded_pages', function ( $pages ) {
	return array_diff( $pages, array( 'terms' ) );
} );
```
