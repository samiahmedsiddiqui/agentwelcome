<?php
/**
 * Leaves the WooCommerce cart, checkout, account and terms pages out, and keeps the shop page current.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Integrations;

use AgentWelcome\Cache\PageCache;
use AgentWelcome\Contracts\Hookable;
use AgentWelcome\Index\OutputCache;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Per-visitor shop pages have nothing for an agent to read, so they are not listed or served. */
final class WooCommerce implements Hookable {

	/** WooCommerce page names that are left out by default. */
	public const PAGES = array( 'cart', 'checkout', 'myaccount', 'terms' );

	/**
	 * @param PageCache $pages Refreshes pages whose status changes.
	 */
	public function __construct( private PageCache $pages ) {}

	/**
	 * @return void
	 */
	public function register(): void {
		add_filter( 'agentwelcome_is_eligible', array( $this, 'filter' ), 10, 2 );
		add_filter( 'agentwelcome_list_pages', array( $this, 'list_pages' ), 5, 2 );

		foreach ( self::PAGES as $page ) {
			add_action( 'update_option_woocommerce_' . $page . '_page_id', array( $this, 'on_page_changed' ), 10, 2 );
		}
	}

	/**
	 * @param mixed $eligible Whether the page is served so far.
	 * @param mixed $post     The page.
	 * @return mixed False for a shop page, otherwise the value unchanged.
	 */
	public function filter( mixed $eligible, mixed $post = null ): mixed {
		if ( ! $eligible || ! $post instanceof WP_Post || ! $this->is_active() ) {
			return $eligible;
		}

		return ! in_array( $post->ID, $this->ids(), true );
	}

	/**
	 * Adds the shop page to the list pages of a product.
	 *
	 * @param mixed $ids  Page IDs.
	 * @param mixed $post The post that changed.
	 * @return mixed Page IDs.
	 */
	public function list_pages( mixed $ids, mixed $post = null ): mixed {
		if ( ! is_array( $ids ) || ! $post instanceof WP_Post || 'product' !== $post->post_type || ! $this->is_active() ) {
			return $ids;
		}

		$ids[] = $this->page_id( 'shop' );

		return $ids;
	}

	/**
	 * Refreshes the pages that gained or lost their shop role, and the llms files.
	 *
	 * @param mixed $old Previous page ID.
	 * @param mixed $current New page ID.
	 * @return void
	 */
	public function on_page_changed( mixed $old, mixed $current ): void {
		$this->pages->queue( array_values( array_filter( array( absint( $old ), absint( $current ) ) ) ) );
		OutputCache::purge();
	}

	/**
	 * @return bool True when WooCommerce is active.
	 */
	private function is_active(): bool {
		return defined( 'WC_VERSION' ) || class_exists( 'WooCommerce' );
	}

	/**
	 * @return int[] IDs of the pages left out.
	 */
	private function ids(): array {
		$pages = (array) apply_filters( 'agentwelcome_woocommerce_excluded_pages', self::PAGES );

		return array_values( array_filter( array_map( fn( mixed $page ): int => $this->page_id( (string) $page ), $pages ) ) );
	}

	/**
	 * Reads a page ID the way WooCommerce does, so translation plugins that filter it are respected.
	 *
	 * @param string $page WooCommerce page name.
	 * @return int The page ID, or 0 when none is set.
	 */
	private function page_id( string $page ): int {
		return absint( apply_filters( 'woocommerce_get_' . $page . '_page_id', get_option( 'woocommerce_' . $page . '_page_id' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- WooCommerce's own filter.
	}
}
