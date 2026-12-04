<?php
/**
 * Edit screen controls: the editor box, and the block editor panel for hiding a page and describing it.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Admin;

use AgentWelcome\Cache\PageStatus;
use AgentWelcome\Content\PageControls;
use AgentWelcome\Content\PostTypes;
use AgentWelcome\Contracts\Hookable;
use AgentWelcome\Settings\Options;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** The AgentWelcome box shows the state of the page. The hide and description choices are in the box in the classic editor, and in a sidebar panel in the block editor. */
final class MetaBox implements Hookable {

	/** Nonce action of the box. */
	private const NONCE_ACTION = 'agentwelcome_save_post';
	/** Name of the nonce field. */
	private const NONCE_NAME = 'agentwelcome_nonce';

	/**
	 * @param PostTypes  $post_types Post types that are served.
	 * @param Options    $options    Saved settings.
	 * @param PageStatus $status     Describes the state of a page.
	 */
	public function __construct(
		private PostTypes $post_types,
		private Options $options,
		private PageStatus $status
	) {}

	/**
	 * @return void
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_panel' ) );
	}

	/**
	 * Adds the box to the post types that are served, unless the setting or a filter hides it.
	 *
	 * @return void
	 */
	public function add(): void {
		$types = $this->types();

		if ( empty( $types ) ) {
			return;
		}

		// In the block editor the sidebar panel already has the plugin name, so the box says what it is left with.
		$title = $this->in_block_editor() ? __( 'AgentWelcome status', 'agentwelcome' ) : __( 'AgentWelcome', 'agentwelcome' );

		add_meta_box( 'agentwelcome', $title, array( $this, 'render' ), $types, 'side' );
	}

	/**
	 * Post types that show the controls.
	 *
	 * @return string[] Post type names.
	 */
	private function types(): array {
		$setting = (bool) $this->options->get( 'show_meta_box', true );

		return array_values(
			array_filter(
				$this->post_types->enabled(),
				static fn( string $type ): bool => (bool) apply_filters( 'agentwelcome_show_meta_box', $setting, $type )
			)
		);
	}

	/**
	 * Whether the page is being edited in the block editor.
	 *
	 * @return bool True in the block editor.
	 */
	private function in_block_editor(): bool {
		$screen = get_current_screen();

		return null !== $screen && $screen->is_block_editor();
	}

	/**
	 * Loads the sidebar panel in the block editor of a page.
	 *
	 * @return void
	 */
	public function enqueue_panel(): void {
		$screen = get_current_screen();

		// The same hook runs in the site and widgets editors, which edit no single page.
		if ( null === $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, $this->types(), true ) ) {
			return;
		}

		$file    = 'assets/js/editor-panel.js';
		$strings = array(
			'title'       => __( 'AgentWelcome', 'agentwelcome' ),
			'hide'        => __( 'Hide this page from AgentWelcome', 'agentwelcome' ),
			'description' => __( 'Description for llms.txt', 'agentwelcome' ),
			'help'        => __( 'When empty, the meta description of the page is used, then the excerpt. The page content is never used.', 'agentwelcome' ),
		);

		wp_enqueue_script( 'agentwelcome-editor-panel', AGENTWELCOME_URL . $file, array( 'wp-plugins', 'wp-edit-post', 'wp-components', 'wp-data', 'wp-element' ), Assets::version( $file ), true );
		wp_add_inline_script( 'agentwelcome-editor-panel', 'window.agentwelcomePanel = ' . wp_json_encode( $strings ) . ';', 'before' );
	}

	/**
	 * Loads the box script on the edit screen.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function enqueue( string $hook ): void {
		// A new page is saved in place by the block editor, so its box needs the script as well.
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		Assets::style();
		wp_enqueue_script( 'agentwelcome-editor', AGENTWELCOME_URL . 'assets/js/editor.js', array( 'wp-api-fetch' ), Assets::version( 'assets/js/editor.js' ), true );
	}

	/**
	 * Prints the box.
	 *
	 * @param WP_Post $post The page being edited.
	 * @return void
	 */
	public function render( WP_Post $post ): void {
		// The block editor saves the box after the panel, so fields here would put the old values back.
		$with_fields = ! $this->in_block_editor();

		if ( $with_fields ) {
			wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		}

		View::render(
			'metabox',
			array_merge(
				PageControls::read( $post->ID ),
				array(
					'post'        => $post,
					'with_fields' => $with_fields,
					'status'      => $this->status->for_post( $post ),
					'verify_url'  => current_user_can( 'manage_options' ) ? VerifyPage::url( array( 'url' => (string) get_permalink( $post ) ) ) : '',
				)
			)
		);
	}

	/**
	 * Saves the hide and description choices when the page is saved.
	 *
	 * @param int $post_id Page ID.
	 * @return void
	 */
	public function save( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		PageControls::save_hidden( $post_id, ! empty( $_POST['agentwelcome_exclude'] ) );
		PageControls::save_description( $post_id, isset( $_POST['agentwelcome_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['agentwelcome_description'] ) ) : '' );
	}
}
