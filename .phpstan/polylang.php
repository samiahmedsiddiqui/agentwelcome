<?php
/**
 * Minimal Polylang declarations for static analysis.
 *
 * @package AgentWelcome
 */

namespace {
	function PLL(): ?object {}
	function pll_default_language( string $field = 'slug' ) {}
	function pll_is_translated_post_type( string $post_type ) {}
	function pll_get_post_language( int $post_id, string $field = 'slug' ) {}
	function pll_get_post( int $post_id, string $lang = '' ) {}
	function pll_get_term( int $term_id, string $lang = '' ) {}
}
