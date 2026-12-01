<?php
/**
 * Serves the Markdown pages and llms.txt in each language of a Polylang site.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Integrations;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Works with Polylang when each language has its own directory, subdomain or domain. When Polylang takes the language
 * from the content, addresses do not tell it, so only the front matter language and the homepage are handled.
 * Polylang already puts each page's address under its language, so permalinks are left alone.
 */
final class Polylang extends Multilingual {

	/** Value of the force_lang option when the language comes from the content. */
	private const FROM_CONTENT = 0;
	/** Value of the force_lang option when the language is a directory of the address. */
	private const DIRECTORY = 1;

	/** @var array<int, mixed> Languages that were active before each switch. */
	private array $previous = array();

	/**
	 * @return void
	 */
	public function register(): void {
		if ( ! defined( 'POLYLANG_VERSION' ) || defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return;
		}

		$polylang = $this->polylang();

		if ( null === $polylang ) {
			return;
		}

		if ( self::FROM_CONTENT === (int) $polylang->options['force_lang'] ) {
			add_filter( 'agentwelcome_front_matter_language', array( $this, 'front_matter_language' ), 10, 2 );
			add_filter( 'agentwelcome_front_page_id', array( $this, 'default_page_id' ) );

			return;
		}

		parent::register();
	}

	/**
	 * Without an address of its own for each language, only the default language homepage is at /index.md.
	 *
	 * @param mixed $id Page ID, which Polylang may have translated.
	 * @return int ID of the page in the default language.
	 */
	public function default_page_id( mixed $id ): int {
		$default = (int) pll_get_post( (int) $id, (string) pll_default_language() );

		return $default > 0 ? $default : (int) $id;
	}

	/**
	 * The Polylang object, once it is set up with at least one language.
	 *
	 * @return object|null The object, or null.
	 */
	private function polylang(): ?object {
		$polylang = function_exists( 'PLL' ) ? PLL() : null;

		return is_object( $polylang ) && isset( $polylang->model, $polylang->links_model ) ? $polylang : null;
	}

	/**
	 * @return string The name.
	 */
	protected function name(): string {
		return 'Polylang';
	}

	/**
	 * @return array<string, string> Address by language code.
	 */
	protected function read_homes(): array {
		$polylang = $this->polylang();

		if ( null === $polylang ) {
			return array();
		}

		$homes = array();

		foreach ( $polylang->model->get_languages_list() as $language ) {
			if ( false !== ( $language->active ?? true ) ) {
				$homes[ (string) $language->slug ] = (string) $polylang->links_model->home_url( $language );
			}
		}

		return $homes;
	}

	/**
	 * @return string Code of the default language.
	 */
	protected function read_default(): string {
		return (string) pll_default_language();
	}

	/**
	 * @return string The language that Polylang has active, or an empty string.
	 */
	protected function current(): string {
		$polylang = $this->polylang();

		return null === $polylang ? '' : (string) ( $polylang->curlang->slug ?? '' );
	}

	/**
	 * When the default language has a directory too, the root of the site belongs to it.
	 * Without this Polylang would pick a language from the browser or a cookie.
	 *
	 * @param array<string, mixed> $request The request as WordPress read it.
	 * @return array<string, mixed> The request.
	 */
	protected function unmatched( array $request ): array {
		$default = $this->default_language();

		return '' === $default ? $request : array_merge(
			$request,
			array(
				'language' => $default,
				'source'   => 'default',
			)
		);
	}

	/**
	 * With language directories, the llms files stay at the root of the site even when the default language has a directory.
	 *
	 * @return string The address.
	 */
	protected function index_home(): string {
		$polylang = $this->polylang();

		return null !== $polylang && self::DIRECTORY === (int) $polylang->options['force_lang']
			? untrailingslashit( (string) get_option( 'home' ) )
			: parent::index_home();
	}

	/**
	 * @return array<string, string> Name by language code.
	 */
	protected function names(): array {
		$polylang  = $this->polylang();
		$languages = null === $polylang ? array() : $polylang->model->get_languages_list();
		$names     = array();

		foreach ( $languages as $language ) {
			$names[ (string) $language->slug ] = (string) $language->name;
		}

		return $names;
	}

	/**
	 * @param string $post_type Post type.
	 * @return bool Whether Polylang translates the post type.
	 */
	protected function translates( string $post_type ): bool {
		return (bool) pll_is_translated_post_type( $post_type );
	}

	/**
	 * @param WP_Post $post The page.
	 * @return string Language code, or an empty string.
	 */
	protected function own_language( WP_Post $post ): string {
		return (string) pll_get_post_language( $post->ID );
	}

	/**
	 * Works in background tasks too, where the locale of WordPress is not the language of the page.
	 *
	 * @param WP_Post $post     The page.
	 * @param string  $language Language code of the page.
	 * @return string Locale, or an empty string.
	 */
	protected function locale( WP_Post $post, string $language ): string {
		$code = $this->translates( $post->post_type ) ? $this->own_language( $post ) : '';
		$code = '' === $code ? $language : $code;
		$own  = '' === $code ? null : $this->polylang()?->model->get_language( $code );

		return $own ? (string) $own->get_locale( 'display' ) : '';
	}

	/**
	 * @param int    $id       ID of a post or term.
	 * @param string $type     Post type or taxonomy.
	 * @param string $language Language code.
	 * @return int ID of the translation, or 0.
	 */
	protected function translation( int $id, string $type, string $language ): int {
		return (int) ( taxonomy_exists( $type ) ? pll_get_term( $id, $language ) : pll_get_post( $id, $language ) );
	}

	/**
	 * @return array<string, string> Arguments that limit a query to the active language, also in background tasks.
	 */
	protected function query_args(): array {
		return array( 'lang' => $this->current() );
	}

	/**
	 * Makes a language active, with its translations of the site title and tagline.
	 *
	 * @param string $language Language code.
	 * @return void
	 */
	public function switch_to( string $language ): void {
		$polylang = $this->polylang();

		if ( null === $polylang ) {
			return;
		}

		$this->previous[] = $polylang->curlang ?? null;
		$target           = $polylang->model->get_language( $language );

		if ( $target ) {
			$polylang->curlang = $target;
			$polylang->load_strings_translations( $target->locale );
		}
	}

	/**
	 * @return void
	 */
	public function restore(): void {
		$polylang = $this->polylang();

		if ( null === $polylang ) {
			return;
		}

		$previous          = array_pop( $this->previous );
		$polylang->curlang = $previous;

		// Without a previous language, Polylang loads the strings of the locale of the request.
		$polylang->load_strings_translations( (string) ( $previous->locale ?? '' ) );
	}
}
