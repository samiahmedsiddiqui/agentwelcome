<?php
/**
 * REST field that the block editor panel reads and saves.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Rest;

use AgentWelcome\Content\PageControls;
use AgentWelcome\Content\PostTypes;
use AgentWelcome\Contracts\Hookable;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Adds the per-page choices to the REST routes of the served post types, so they are saved together with the page. */
final class PageControlsField implements Hookable {

	/** Name of the field. */
	public const NAME = 'agentwelcome';

	/**
	 * @param PostTypes $post_types Post types that are served.
	 */
	public function __construct( private PostTypes $post_types ) {}

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'add' ) );
	}

	/**
	 * Registers the field. It is only given to requests with the edit context, which needs the right to edit the page.
	 *
	 * @return void
	 */
	public function add(): void {
		register_rest_field(
			$this->post_types->enabled(),
			self::NAME,
			array(
				'get_callback'    => array( $this, 'get' ),
				'update_callback' => array( $this, 'update' ),
				'schema'          => array(
					'description' => __( 'AgentWelcome choices for this page.', 'agentwelcome' ),
					'type'        => 'object',
					'context'     => array( 'edit' ),
					'properties'  => array(
						'exclude'     => array( 'type' => 'boolean' ),
						'description' => array( 'type' => 'string' ),
					),
				),
			)
		);
	}

	/**
	 * Reads the field.
	 *
	 * @param array<string, mixed> $page The prepared page.
	 * @return array{exclude: bool, description: string} The choices.
	 */
	public function get( array $page ): array {
		return PageControls::read( (int) ( $page['id'] ?? 0 ) );
	}

	/**
	 * Saves the field, after WordPress has checked that the user may edit the page. A choice that is not sent is kept.
	 *
	 * @param mixed   $value Submitted choices.
	 * @param WP_Post $post  The page.
	 * @return void
	 */
	public function update( mixed $value, WP_Post $post ): void {
		if ( ! is_array( $value ) ) {
			return;
		}

		if ( isset( $value['exclude'] ) ) {
			PageControls::save_exclude( $post->ID, rest_sanitize_boolean( $value['exclude'] ) );
		}

		if ( isset( $value['description'] ) ) {
			PageControls::save_description( $post->ID, (string) $value['description'] );
		}
	}
}
