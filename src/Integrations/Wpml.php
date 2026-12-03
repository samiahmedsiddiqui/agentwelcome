<?php
/**
 * Serves the Markdown pages and llms.txt in each language of a WPML site.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Integrations;

use AgentWelcome\Content\Language;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Works with the language directory and domain-per-language formats of WPML. The query argument format is not supported. */
final class Wpml extends Multilingual {

	/** @var array<int, mixed> Languages that were active before each switch. */
	private array $previous = array();

	/**
	 * @return void
	 */
	public function register(): void {
		if ( ! defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return;
		}

		parent::register();

		add_filter( 'agentwelcome_permalink', array( $this, 'permalink' ), 10, 2 );
	}

	/**
	 * Moves an address under the home of a language, when it is under the home of another one.
	 *
	 * @param string                $url      Address.
	 * @param string                $language Language code.
	 * @param array<string, string> $homes    Home address by language code, the default language first.
	 * @return string The address, unchanged when it already belongs to the language or to none.
	 */
	public static function localise( string $url, string $language, array $homes ): string {
		$parts = (array) wp_parse_url( $url );
		$path  = (string) ( $parts['path'] ?? '' );
		$found = self::match( (string) ( $parts['host'] ?? '' ), $path, $homes );

		if ( null === $found || $found['language'] === $language || ! isset( $homes[ $language ] ) ) {
			return $url;
		}

		$slash = str_ends_with( $path, '/' ) ? '/' : '';

		return $homes[ $language ] . ( '' === $found['path'] ? $slash : '/' . $found['path'] . $slash );
	}

	/**
	 * @return string The name.
	 */
	protected function name(): string {
		return 'WPML';
	}

	/**
	 * @return array<string, string> Address by language code.
	 */
	protected function read_homes(): array {
		$homes = array();

		foreach ( array_keys( $this->active() ) as $code ) {
			$home = apply_filters( 'wpml_permalink', trailingslashit( (string) get_option( 'home' ) ), $code, true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.

			if ( is_string( $home ) ) {
				$homes[ (string) $code ] = $home;
			}
		}

		return $homes;
	}

	/**
	 * @return string Code of the default language.
	 */
	protected function read_default(): string {
		return (string) apply_filters( 'wpml_default_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
	}

	/**
	 * Active languages as WPML describes them.
	 *
	 * @return array<string, array<string, mixed>> Details by language code.
	 */
	private function active(): array {
		$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.

		return is_array( $active ) ? $active : array();
	}

	/**
	 * @return string The language that WPML has active, or an empty string.
	 */
	protected function current(): string {
		return (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
	}

	/**
	 * The directory may already be taken out of the address, so ask WPML which language it was.
	 *
	 * @return string The code, or an empty string.
	 */
	protected function removed_language(): string {
		$current = $this->current();

		return $current !== $this->default_language() && isset( $this->homes()[ $current ] ) ? $current : '';
	}

	/**
	 * @return array<string, string> Native name by language code.
	 */
	protected function names(): array {
		$names = array();

		foreach ( $this->active() as $code => $details ) {
			$names[ $code ] = (string) ( $details['native_name'] ?? $code );
		}

		return $names;
	}

	/**
	 * @param string $post_type Post type.
	 * @return bool False only when WPML says it does not translate the post type.
	 */
	protected function translates( string $post_type ): bool {
		return false !== apply_filters( 'wpml_is_translated_post_type', null, $post_type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
	}

	/**
	 * @param WP_Post $post The page.
	 * @return string Language code, or an empty string.
	 */
	protected function own_language( WP_Post $post ): string {
		$code = $this->details( $post )['language_code'] ?? '';

		return is_string( $code ) ? $code : '';
	}

	/**
	 * @param WP_Post $post     The page.
	 * @param string  $language Language code of the page.
	 * @return string Locale, or an empty string.
	 */
	protected function locale( WP_Post $post, string $language ): string {
		return (string) ( $this->details( $post )['locale'] ?? $this->active()[ $language ]['default_locale'] ?? '' );
	}

	/**
	 * @param WP_Post $post The page.
	 * @return array<string, mixed> What WPML says about the language of the page.
	 */
	private function details( WP_Post $post ): array {
		$details = apply_filters( 'wpml_post_language_details', null, $post->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.

		return is_array( $details ) ? $details : array();
	}

	/**
	 * @param int    $id       ID of a post or term.
	 * @param string $type     Post type or taxonomy.
	 * @param string $language Language code.
	 * @return int ID of the translation, or 0.
	 */
	protected function translation( int $id, string $type, string $language ): int {
		return (int) apply_filters( 'wpml_object_id', $id, $type, false, $language ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
	}

	/**
	 * @param string $language Language code.
	 * @return void
	 */
	public function switch_to( string $language ): void {
		$this->previous[] = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.

		do_action( 'wpml_switch_language', $language ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
	}

	/**
	 * @return void
	 */
	public function restore(): void {
		do_action( 'wpml_switch_language', array_pop( $this->previous ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.
	}

	/**
	 * @param mixed $url  Permalink so far.
	 * @param mixed $post The page.
	 * @return mixed Permalink in the language of the page.
	 */
	public function permalink( mixed $url, mixed $post = null ): mixed {
		if ( ! is_string( $url ) || ! $post instanceof WP_Post ) {
			return $url;
		}

		$language = Language::of( $post );
		$home     = $this->homes()[ $language ] ?? null;

		if ( null === $home ) {
			return $url;
		}

		if ( 'page' === get_option( 'show_on_front' ) && $this->translate_page_id( (int) get_option( 'page_on_front' ) ) === $post->ID ) {
			return trailingslashit( $home );
		}

		// An address that already belongs to the language is left as WordPress built it.
		if ( self::localise( $url, $language, $this->homes() ) === $url ) {
			return $url;
		}

		$converted = apply_filters( 'wpml_permalink', $url, $language, true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.

		// WPML can return the default language address for some pages.
		return self::localise( is_string( $converted ) && '' !== $converted ? $converted : $url, $language, $this->homes() );
	}
}
