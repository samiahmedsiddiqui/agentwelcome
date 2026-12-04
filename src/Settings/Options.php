<?php
/**
 * Reads plugin settings with defaults applied.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Settings;

defined( 'ABSPATH' ) || exit;

/** Main settings of the plugin, saved as one option. */
final class Options {

	/** Option name. */
	public const KEY = 'agentwelcome_settings';

	/** Selectors tried, in order, to find the main content of a page. An empty setting means these are used. */
	public const DEFAULT_SELECTOR = 'main, [role="main"], #content, #main, .site-content, article';

	/**
	 * Default values of the settings.
	 *
	 * @return array<string, mixed> Settings by name.
	 */
	public static function defaults(): array {
		return array(
			'excluded_post_types'  => array(),
			'excluded_posts'       => '',
			'excluded_terms'       => array(),
			'list_pages'           => '',
			'exclude_noindex'      => true,
			'exclude_restricted'   => true,
			'content_selector'     => '',
			'strip_selectors'      => '',
			'heading_selectors'    => '',
			'title_source'         => 'page',
			'title_strip_site'     => true,
			'show_meta_box'        => true,
			'http_auth_enabled'    => false,
			'http_auth_user'       => '',
			'http_auth_password'   => '',
			'home_markdown_url'    => 'index.md',
			'markdown_by_accept'   => false,
			'allowed_environments' => array(),
			'allowed_urls'         => '',
			'delete_data'          => false,
		);
	}

	/**
	 * Saved settings, filled in with the defaults.
	 *
	 * @return array<string, mixed> Settings by name.
	 */
	public function all(): array {
		$saved = get_option( self::KEY, array() );

		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Reads one setting.
	 *
	 * @param string $key      Setting name.
	 * @param mixed  $fallback Value to return when the setting does not exist.
	 * @return mixed The saved value, or the fallback.
	 */
	public function get( string $key, mixed $fallback = null ): mixed {
		$all = $this->all();

		return $all[ $key ] ?? $fallback;
	}

	/**
	 * Selector that was set for the main content.
	 *
	 * @return string The saved selector, or an empty string to detect it automatically.
	 */
	public function content_selector(): string {
		$selector = trim( (string) $this->get( 'content_selector', '' ) );

		return self::DEFAULT_SELECTOR === $selector ? '' : $selector;
	}

	/**
	 * Whether the HTTP Basic credentials are set in wp-config.php.
	 *
	 * @return bool True when both constants are defined.
	 */
	public function http_auth_from_constants(): bool {
		return defined( 'AGENTWELCOME_HTTP_AUTH_USER' ) && defined( 'AGENTWELCOME_HTTP_AUTH_PASSWORD' );
	}

	/**
	 * Credentials for a site that is protected with HTTP Basic authentication.
	 *
	 * @return array{user: string, password: string}|null The credentials, or null when the option is off or no user is set.
	 */
	public function http_auth(): ?array {
		if ( ! $this->get( 'http_auth_enabled' ) ) {
			return null;
		}

		if ( $this->http_auth_from_constants() ) {
			$user     = (string) constant( 'AGENTWELCOME_HTTP_AUTH_USER' );
			$password = (string) constant( 'AGENTWELCOME_HTTP_AUTH_PASSWORD' );
		} else {
			$user     = (string) $this->get( 'http_auth_user', '' );
			$password = Secret::decrypt( (string) $this->get( 'http_auth_password', '' ) );
		}

		if ( '' === $user ) {
			return null;
		}

		return array(
			'user'     => $user,
			'password' => $password,
		);
	}
}
