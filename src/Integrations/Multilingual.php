<?php
/**
 * What the WPML and Polylang support have in common.
 *
 * @package AgentWelcome
 */

declare(strict_types=1);

namespace AgentWelcome\Integrations;

use AgentWelcome\Content\Language;
use AgentWelcome\Contracts\Hookable;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Serves the Markdown pages and llms.txt in each language, on sites where every language has its own directory or domain. */
abstract class Multilingual implements Hookable {

	/** @var array<string, string>|null Home address by language code, the default language first. */
	private ?array $homes = null;

	/** @var string Address of the request as it arrived. */
	private string $uri = '';

	/**
	 * Name of the translation plugin, as used in the debug headers.
	 *
	 * @return string The name.
	 */
	abstract protected function name(): string;

	/**
	 * Home address of every active language, in any order.
	 *
	 * @return array<string, string> Address by language code.
	 */
	abstract protected function read_homes(): array;

	/**
	 * @return string Code of the default language of the translation plugin.
	 */
	abstract protected function read_default(): string;

	/**
	 * @return string Code of the language that is active, or an empty string.
	 */
	abstract protected function current(): string;

	/**
	 * @return array<string, string> Name of each language, in that language, by code.
	 */
	abstract protected function names(): array;

	/**
	 * @param string $post_type Post type.
	 * @return bool Whether the post type has translations.
	 */
	abstract protected function translates( string $post_type ): bool;

	/**
	 * @param WP_Post $post The page.
	 * @return string Code of the language saved for the page, or an empty string.
	 */
	abstract protected function own_language( WP_Post $post ): string;

	/**
	 * @param WP_Post $post     The page.
	 * @param string  $language Language code of the page.
	 * @return string Locale of the page, such as ar or zh_CN, or an empty string.
	 */
	abstract protected function locale( WP_Post $post, string $language ): string;

	/**
	 * @param int    $id       ID of a post or term.
	 * @param string $type     Post type or taxonomy.
	 * @param string $language Language code.
	 * @return int ID of the translation, or 0 when there is none.
	 */
	abstract protected function translation( int $id, string $type, string $language ): int;

	/**
	 * Makes a language active.
	 *
	 * @param string $language Language code.
	 * @return void
	 */
	abstract public function switch_to( string $language ): void;

	/**
	 * Goes back to the language that was active before the last switch.
	 *
	 * @return void
	 */
	abstract public function restore(): void;

	/**
	 * @return void
	 */
	public function register(): void {
		// Kept now, because the language directory may be removed from it later in the request.
		$this->uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		add_filter( 'agentwelcome_site_address', array( $this, 'site_address' ) );
		add_filter( 'agentwelcome_request', array( $this, 'request' ) );
		add_filter( 'agentwelcome_url_language', array( $this, 'url_language' ), 10, 2 );
		add_filter( 'agentwelcome_post_language', array( $this, 'post_language' ), 10, 2 );
		add_action( 'agentwelcome_switch_language', array( $this, 'switch_to' ) );
		add_action( 'agentwelcome_restore_language', array( $this, 'restore' ) );
		add_filter( 'agentwelcome_languages', array( $this, 'languages' ) );
		add_filter( 'agentwelcome_home_url', array( $this, 'home_url' ), 10, 2 );
		add_filter( 'agentwelcome_front_page_id', array( $this, 'translate_page_id' ) );
		add_filter( 'agentwelcome_resolve_post', array( $this, 'resolve_post' ) );
		add_filter( 'agentwelcome_is_eligible', array( $this, 'is_eligible' ), 10, 2 );
		add_filter( 'agentwelcome_excluded_terms', array( $this, 'excluded_terms' ), 10, 2 );
		add_filter( 'agentwelcome_page_count', array( $this, 'page_count' ), 5, 2 );
		// Late, so that pages added by other filters are translated too.
		add_filter( 'agentwelcome_list_pages', array( $this, 'list_pages' ), 20 );
		add_filter( 'agentwelcome_front_matter_language', array( $this, 'front_matter_language' ), 10, 2 );
		add_filter( 'agentwelcome_debug_headers', array( $this, 'debug_headers' ) );
		add_filter( 'allowed_redirect_hosts', array( $this, 'redirect_hosts' ) );
	}

	/**
	 * Finds the language of an address by comparing it with the home address of each language. The longest matching directory wins.
	 *
	 * @param string                $host  Host of the address, or an empty string when unknown.
	 * @param string                $path  Path of the address.
	 * @param array<string, string> $homes Home address by language code, the default language first.
	 * @return array{language: string, path: string}|null The language and the path below its home, or null when the address is under none.
	 */
	public static function match( string $host, string $path, array $homes ): ?array {
		$path  = trim( (string) preg_replace( '#^/?index\.php(/|$)#', '/', $path ), '/' );
		$host  = self::host( $host );
		$found = null;
		$best  = array( -1, -1 );

		foreach ( $homes as $language => $home ) {
			$parts  = (array) wp_parse_url( $home );
			$prefix = trim( (string) ( $parts['path'] ?? '' ), '/' );

			if ( '' !== $prefix && $path !== $prefix && ! str_starts_with( $path, $prefix . '/' ) ) {
				continue;
			}

			// A matching host counts before the length of the directory.
			$score = array( (int) ( self::host( (string) ( $parts['host'] ?? '' ) ) === $host ), strlen( $prefix ) );

			if ( $score > $best ) {
				$best  = $score;
				$found = array(
					'language' => (string) $language,
					'path'     => trim( substr( $path, strlen( $prefix ) ), '/' ),
				);
			}
		}

		return $found;
	}

	/**
	 * Writes percent escapes in lower case, as WordPress does in permalinks.
	 *
	 * @param string $path Path.
	 * @return string Path.
	 */
	public static function lower_escapes( string $path ): string {
		return (string) preg_replace_callback( '/%[0-9A-F]{2}/i', static fn( array $found ): string => strtolower( $found[0] ), $path );
	}

	/**
	 * Host without a port or "www.", in lower case.
	 *
	 * @param string $host Host.
	 * @return string Host.
	 */
	private static function host( string $host ): string {
		return (string) preg_replace( '/^www\.|:\d+$/', '', strtolower( $host ) );
	}

	/**
	 * Home address of every active language.
	 *
	 * @return array<string, string> Address by language code, the default language first. Empty when addresses do not tell the language.
	 */
	protected function homes(): array {
		if ( null !== $this->homes ) {
			return $this->homes;
		}

		$found   = $this->read_homes();
		$default = $this->read_default();
		$homes   = array();

		if ( isset( $found[ $default ] ) ) {
			$found = array( $default => $found[ $default ] ) + $found;
		}

		foreach ( $found as $code => $home ) {
			// An address with a query argument means a format that is not supported.
			if ( '' !== $home && ! str_contains( $home, '?' ) ) {
				$homes[ (string) $code ] = untrailingslashit( $home );
			}
		}

		if ( array() !== $homes ) {
			$this->homes = $homes;
		}

		return $homes;
	}

	/**
	 * Code of the default language.
	 *
	 * @return string The code, or an empty string.
	 */
	protected function default_language(): string {
		return (string) ( array_key_first( $this->homes() ) ?? '' );
	}

	/**
	 * The address of the site itself, which stays the same in every language.
	 *
	 * @return string The saved home address.
	 */
	public function site_address(): string {
		return (string) get_option( 'home' );
	}

	/**
	 * Reads the language and the path of the current request.
	 *
	 * @param array<string, mixed> $request The request as WordPress read it.
	 * @return array<string, mixed> The request with the language, and the path below the home of that language.
	 */
	public function request( array $request ): array {
		$homes = $this->homes();
		$host  = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$found = self::match( $host, (string) wp_parse_url( $this->uri, PHP_URL_PATH ), $homes );

		if ( null === $found ) {
			return $this->unmatched( $request );
		}

		$default = $this->default_language();
		$source  = 'address';
		$removed = $found['language'] === $default ? $this->removed_language() : '';

		if ( '' !== $removed ) {
			$found['language'] = $removed;
			$source            = strtolower( $this->name() );
		}

		$other = $found['language'] !== $default;

		return array_merge(
			$request,
			array(
				'path'      => self::lower_escapes( $found['path'] ),
				'language'  => $found['language'],
				'source'    => $source,
				// The llms files exist once, for the default language.
				'index_url' => $other && 'address' === $source ? $this->index_home() : '',
				'shared'    => ! $other,
			)
		);
	}

	/**
	 * A request that is not under the home of any language.
	 *
	 * @param array<string, mixed> $request The request as WordPress read it.
	 * @return array<string, mixed> The request.
	 */
	protected function unmatched( array $request ): array {
		return $request;
	}

	/**
	 * Language of a request whose language directory was taken out of the address before it was read.
	 *
	 * @return string The code, or an empty string when nothing was taken out.
	 */
	protected function removed_language(): string {
		return '';
	}

	/**
	 * Home address that serves the llms files.
	 *
	 * @return string The address.
	 */
	protected function index_home(): string {
		return $this->homes()[ $this->default_language() ] ?? '';
	}

	/**
	 * @param mixed $language Language found so far.
	 * @param mixed $url      Full address or path.
	 * @return mixed Language of the address.
	 */
	public function url_language( mixed $language, mixed $url = '' ): mixed {
		$parts = (array) wp_parse_url( (string) $url );
		$host  = (string) ( $parts['host'] ?? wp_parse_url( (string) get_option( 'home' ), PHP_URL_HOST ) );
		$found = self::match( $host, (string) ( $parts['path'] ?? '' ), $this->homes() );

		return null === $found ? $language : $found['language'];
	}

	/**
	 * @param mixed $language Language found so far.
	 * @param mixed $post     The page.
	 * @return mixed Language of the page. Content that is not translated belongs to the default language.
	 */
	public function post_language( mixed $language, mixed $post = null ): mixed {
		if ( ! $post instanceof WP_Post ) {
			return $language;
		}

		$code = $this->translates( $post->post_type ) ? $this->own_language( $post ) : '';

		return '' !== $code ? $code : $this->default_language();
	}

	/**
	 * @return array<string, string> Name of each language, in that language, the default one first.
	 */
	public function languages(): array {
		$all   = $this->names();
		$names = array();

		foreach ( array_keys( $this->homes() ) as $code ) {
			$names[ $code ] = $all[ $code ] ?? (string) $code;
		}

		return $names;
	}

	/**
	 * @param mixed $url  Home address so far.
	 * @param mixed $path Path below the home address.
	 * @return mixed Home address of the active language.
	 */
	public function home_url( mixed $url, mixed $path = '' ): mixed {
		$home = $this->homes()[ $this->current() ] ?? null;

		if ( null === $home ) {
			return $url;
		}

		return '' === (string) $path ? $home : $home . '/' . ltrim( (string) $path, '/' );
	}

	/**
	 * @param mixed $id Page ID.
	 * @return int ID of the translation in the active language, or 0 when there is none.
	 */
	public function translate_page_id( mixed $id ): int {
		$language = $this->current();

		if ( ! isset( $this->homes()[ $language ] ) || (int) $id <= 0 ) {
			return (int) $id;
		}

		return $this->translation( (int) $id, 'page', $language );
	}

	/**
	 * Replaces each list page with its translation in the active language.
	 *
	 * @param mixed $ids Page IDs.
	 * @return mixed Page IDs, without the pages that have no translation.
	 */
	public function list_pages( mixed $ids ): mixed {
		$language = $this->current();

		if ( ! is_array( $ids ) || ! isset( $this->homes()[ $language ] ) ) {
			return $ids;
		}

		return array_map(
			function ( mixed $id ) use ( $language ): int {
				$type = (string) get_post_type( (int) $id );

				return $this->translates( $type ) ? $this->translation( (int) $id, $type, $language ) : (int) $id;
			},
			$ids
		);
	}

	/**
	 * Replaces a page of another language with its translation, so default language content is never served under a language.
	 *
	 * @param mixed $post The page found for the path.
	 * @return mixed The page in the active language, or null when it has no translation.
	 */
	public function resolve_post( mixed $post ): mixed {
		$language = $this->current();

		if ( ! $post instanceof WP_Post || ! isset( $this->homes()[ $language ] ) || Language::of( $post ) === $language ) {
			return $post;
		}

		$id = $this->translation( $post->ID, $post->post_type, $language );

		if ( $id <= 0 ) {
			return null;
		}

		$translation = get_post( $id );

		return $translation instanceof WP_Post && Language::of( $translation ) === $language ? $translation : null;
	}

	/**
	 * Leaves out pages of a language that is not active or has no address of its own.
	 *
	 * @param mixed $eligible Whether the page is served so far.
	 * @param mixed $post     The page.
	 * @return mixed False for such a page, otherwise the value unchanged.
	 */
	public function is_eligible( mixed $eligible, mixed $post = null ): mixed {
		if ( ! $eligible || ! $post instanceof WP_Post || array() === $this->homes() ) {
			return $eligible;
		}

		return isset( $this->homes()[ Language::of( $post ) ] );
	}

	/**
	 * Adds the translations of the excluded terms.
	 *
	 * @param mixed $terms Term IDs.
	 * @param mixed $post  The page.
	 * @return mixed Term IDs.
	 */
	public function excluded_terms( mixed $terms, mixed $post = null ): mixed {
		if ( ! is_array( $terms ) || ! $post instanceof WP_Post ) {
			return $terms;
		}

		$language = Language::of( $post );
		$all      = $terms;

		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			foreach ( $terms as $term ) {
				$all[] = $this->translation( (int) $term, $taxonomy, $language );
			}
		}

		return array_values( array_unique( array_filter( $all ) ) );
	}

	/**
	 * Counts the views of the blog page from the posts of its language only.
	 *
	 * @param mixed $count Number of views so far.
	 * @param mixed $post  The page.
	 * @return mixed Number of views.
	 */
	public function page_count( mixed $count, mixed $post = null ): mixed {
		if ( ! $post instanceof WP_Post || $this->translate_page_id( (int) get_option( 'page_for_posts' ) ) !== $post->ID ) {
			return $count;
		}

		$posts = new \WP_Query(
			array_merge(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
				),
				$this->query_args()
			)
		);

		return max( 1, (int) ceil( $posts->found_posts / max( 1, (int) get_option( 'posts_per_page' ) ) ), (int) get_post_meta( $post->ID, \AgentWelcome\Content\PostMeta::VIEWS, true ) );
	}

	/**
	 * Query arguments that limit a query to the active language, for plugins that do not do it by themselves.
	 *
	 * @return array<string, string> Arguments.
	 */
	protected function query_args(): array {
		return array();
	}

	/**
	 * @param mixed $language Language of the site.
	 * @param mixed $post     The page.
	 * @return mixed Language of the page, such as ar or zh-CN.
	 */
	public function front_matter_language( mixed $language, mixed $post = null ): mixed {
		if ( ! $post instanceof WP_Post ) {
			return $language;
		}

		$code   = Language::of( $post );
		$locale = $this->locale( $post, $code );
		$own    = '' === $locale ? $code : str_replace( '_', '-', $locale );

		return '' === $own ? $language : $own;
	}

	/**
	 * @param array<string, string> $headers Debug headers.
	 * @return array<string, string> Debug headers with what the translation plugin says.
	 */
	public function debug_headers( array $headers ): array {
		$headers[ $this->name() . '-Current' ]   = $this->current();
		$headers[ $this->name() . '-Languages' ] = implode( ', ', array_map( static fn( string $code, string $home ): string => $code . '=' . $home, array_keys( $this->homes() ), $this->homes() ) );

		return $headers;
	}

	/**
	 * Allows redirects to the domain of each language.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[] Allowed hosts.
	 */
	public function redirect_hosts( array $hosts ): array {
		foreach ( $this->homes() as $home ) {
			$hosts[] = (string) wp_parse_url( $home, PHP_URL_HOST );
		}

		return $hosts;
	}
}
