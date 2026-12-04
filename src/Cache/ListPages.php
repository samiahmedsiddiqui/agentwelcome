<?php
/**
 * Keeps the stored copies of list pages in step with the posts they show.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Cache;

use AgentWelcome\Content\Language;
use AgentWelcome\Contracts\Hookable;
use AgentWelcome\Http\Urls;
use AgentWelcome\Settings\Options;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Marks list pages, such as the blog page, out of date when a post that they show changes. */
final class ListPages implements Hookable {

	/**
	 * @param Store     $store   Stored copies.
	 * @param PageCache $pages   Queues refreshes.
	 * @param Options   $options Saved settings.
	 * @param Urls      $urls    Finds the page of an address.
	 */
	public function __construct(
		private Store $store,
		private PageCache $pages,
		private Options $options,
		private Urls $urls
	) {}

	/**
	 * @return void
	 */
	public function register(): void {
		// After the terms, meta and language of the post are saved, which save_post is too early for.
		add_action( 'wp_after_insert_post', array( $this, 'on_saved' ), 10, 4 );
		add_action( 'before_delete_post', array( $this, 'on_delete' ), 10, 2 );
	}

	/**
	 * Handles a post that was published, changed while published, or taken down.
	 *
	 * @param int          $post_id Post ID.
	 * @param WP_Post      $post    The post.
	 * @param bool         $update  Whether the post existed before.
	 * @param WP_Post|null $before  The post as it was, or null for a new one.
	 * @return void
	 */
	public function on_saved( int $post_id, WP_Post $post, bool $update, ?WP_Post $before = null ): void {
		if ( 'publish' === $post->post_status || ( null !== $before && 'publish' === $before->post_status ) ) {
			$this->touch( $post );
		}
	}

	/**
	 * Handles a published post that is deleted without going to the trash first.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    The post.
	 * @return void
	 */
	public function on_delete( int $post_id, WP_Post $post ): void {
		if ( 'publish' === $post->post_status ) {
			$this->touch( $post );
		}
	}

	/**
	 * Marks every view of the lists that show a post out of date. Only the first view is queued, so that many changes at once do not queue a render per view; the others are refreshed when they are next requested.
	 *
	 * @param WP_Post $post The post that changed.
	 * @return void
	 */
	private function touch( WP_Post $post ): void {
		foreach ( $this->of( $post ) as $id ) {
			$list = get_post( $id );

			if ( $id === $post->ID || ! $list instanceof WP_Post || 'publish' !== $list->post_status ) {
				continue;
			}

			$this->store->mark_stale( $id );
			$this->pages->schedule( $id );
		}
	}

	/**
	 * The list pages that show a post.
	 *
	 * @param WP_Post $post The post.
	 * @return int[] Page IDs.
	 */
	private function of( WP_Post $post ): array {
		return Language::run(
			Language::of( $post ),
			function () use ( $post ): array {
				$ids = array();

				if ( 'post' === $post->post_type && 'page' === get_option( 'show_on_front' ) ) {
					$ids[] = (int) get_option( 'page_for_posts' );
				}

				// Menus, templates and other internal types are not shown in lists.
				if ( is_post_type_viewable( $post->post_type ) ) {
					$ids = array_merge( $ids, $this->saved() );
				}

				/**
				 * Filters the list pages that are marked out of date when a published post changes.
				 *
				 * @param int[]   $ids  Page IDs. Starts as the blog page for a post, and the pages named in the settings.
				 * @param WP_Post $post The post that changed.
				 */
				$ids = (array) apply_filters( 'agentwelcome_list_pages', $ids, $post );

				return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
			}
		);
	}

	/**
	 * The list pages named in the settings.
	 *
	 * @return int[] Page IDs. A line that matches no page is left out.
	 */
	private function saved(): array {
		$lines = preg_split( '/[\r\n,]+/', (string) $this->options->get( 'list_pages', '' ) );
		$ids   = array();

		foreach ( (array) $lines as $line ) {
			$line = trim( $line );

			if ( '' !== $line ) {
				$ids[] = ctype_digit( $line ) ? (int) $line : (int) ( $this->urls->resolve_url( $line )->ID ?? 0 );
			}
		}

		return $ids;
	}
}
