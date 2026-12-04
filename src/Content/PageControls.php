<?php
/**
 * The per-page choices: hidden from AgentWelcome, and the description for llms.txt.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Content;

defined( 'ABSPATH' ) || exit;

/** Reads and saves the per-page choices, so the classic editor box and the block editor panel store the same values. */
final class PageControls {

	/**
	 * Reads the choices of a page.
	 *
	 * @param int $post_id Page ID.
	 * @return array{exclude: bool, description: string} The choices.
	 */
	public static function read( int $post_id ): array {
		return array(
			'exclude'     => (bool) get_post_meta( $post_id, PostMeta::EXCLUDE, true ),
			'description' => (string) get_post_meta( $post_id, PostMeta::DESCRIPTION, true ),
		);
	}

	/**
	 * Saves whether a page is hidden.
	 *
	 * @param int  $post_id Page ID.
	 * @param bool $exclude True to hide it.
	 * @return void
	 */
	public static function save_exclude( int $post_id, bool $exclude ): void {
		if ( $exclude ) {
			update_post_meta( $post_id, PostMeta::EXCLUDE, 1 );
		} else {
			delete_post_meta( $post_id, PostMeta::EXCLUDE );
		}
	}

	/**
	 * Saves the description of a page. An empty one is removed.
	 *
	 * @param int    $post_id     Page ID.
	 * @param string $description Description without added slashes.
	 * @return void
	 */
	public static function save_description( int $post_id, string $description ): void {
		$description = sanitize_textarea_field( $description );

		if ( '' === $description ) {
			delete_post_meta( $post_id, PostMeta::DESCRIPTION );
		} else {
			update_post_meta( $post_id, PostMeta::DESCRIPTION, wp_slash( $description ) );
		}
	}
}
