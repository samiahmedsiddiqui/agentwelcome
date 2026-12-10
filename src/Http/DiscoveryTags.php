<?php
/**
 * Adds the rel="alternate" Markdown link to the page head.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Http;

use AgentWelcome\Cache\Store;
use AgentWelcome\Content\Eligibility;
use AgentWelcome\Contracts\Hookable;
use AgentWelcome\Environment\Environment;
use AgentWelcome\Settings\Options;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Adds a link in the page head and a Vary header that point to the Markdown version of the page. */
final class DiscoveryTags implements Hookable {

	/**
	 * @param Eligibility $eligibility Decides whether a page is served.
	 * @param Urls        $urls        Builds the addresses.
	 * @param Environment $environment Tells whether the plugin is running on this site.
	 * @param Store       $store       Stored copies, which hold whether a page is noindex or restricted.
	 * @param Options     $options     Saved settings.
	 */
	public function __construct(
		private Eligibility $eligibility,
		private Urls $urls,
		private Environment $environment,
		private Store $store,
		private Options $options
	) {}

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_head', array( $this, 'render' ), 2 );
		add_action( 'template_redirect', array( $this, 'send_vary' ) );
	}

	/**
	 * Adds Vary: Accept to the HTML of a page that can also be answered as Markdown, so a cache keeps the two apart.
	 *
	 * @return void
	 */
	public function send_vary(): void {
		if ( ! $this->options->get( 'markdown_by_accept' ) || headers_sent() || null === $this->negotiable_post() ) {
			return;
		}

		header( 'Vary: Accept', false );
	}

	/**
	 * Prints the link tag on single pages and the blog page, and on their paginated views.
	 *
	 * @return void
	 */
	public function render(): void {
		$post = $this->negotiable_post();

		if ( null === $post ) {
			return;
		}

		// Later views of a static homepage use another query variable, and have no Markdown address.
		if ( is_front_page() && (int) get_query_var( 'page' ) > 1 ) {
			return;
		}

		// The number in /page/2/. A page split with the nextpage tag has one Markdown file, so it keeps the page's own link.
		$paged = max( 1, (int) get_query_var( 'paged' ) );

		// A page with no stored copy yet keeps the link, as its Markdown address generates it on request.
		if ( $this->eligibility->hides( $this->store->get( $post->ID, false, $paged ) ) ) {
			return;
		}

		if ( $paged > 1 && ! $this->has_view( $post, $paged ) ) {
			return;
		}

		$url = $this->urls->markdown_url( $post, $paged );

		if ( null !== $url ) {
			printf( '<link rel="alternate" type="text/markdown" href="%s" />' . "\n", esc_url( $url ) );
		}
	}

	/**
	 * The page of this request when it is a single page or the blog page that the plugin serves.
	 *
	 * @return WP_Post|null The page, or null.
	 */
	private function negotiable_post(): ?WP_Post {
		$blog_page = is_home() && ! is_front_page();

		if ( ( ! is_singular() && ! $blog_page ) || ! $this->environment->is_active() ) {
			return null;
		}

		$post = get_queried_object();

		return $post instanceof WP_Post && $this->eligibility->is_eligible( $post ) ? $post : null;
	}

	/**
	 * Whether a paginated view can have a Markdown address. The number of views is not known before the page itself is generated.
	 *
	 * @param WP_Post $post  The page.
	 * @param int     $paged Number of the view, 2 or more.
	 * @return bool True when the view is within the known number, or the number is not known yet.
	 */
	private function has_view( WP_Post $post, int $paged ): bool {
		return null === $this->store->get( $post->ID, false ) || $paged <= $this->urls->view_count( $post );
	}
}
