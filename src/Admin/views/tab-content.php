<?php
/**
 * Content tab: post types, exclusions, list pages and the editor box.
 *
 * @package AgentWelcome
 */

use AgentWelcome\Admin\View;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template-local variables.

$name    = $vars['name'];
$options = $vars['options'];
?>
<section class="agentwelcome-card">
	<h2><?php esc_html_e( 'Exclusions', 'agentwelcome' ); ?></h2>
	<p class="agentwelcome-intro"><?php esc_html_e( 'Leave out whole post types, specific pages, or pages in a taxonomy term. You can also hide one page from its own editor screen.', 'agentwelcome' ); ?></p>
	<div class="agentwelcome-field">
		<span class="agentwelcome-label"><?php esc_html_e( 'Post types', 'agentwelcome' ); ?></span>
		<p class="description"><?php esc_html_e( 'Every public post type is served by default. Tick the ones to leave out.', 'agentwelcome' ); ?></p>
		<div class="agentwelcome-types">
			<?php foreach ( $vars['types'] as $item ) : ?>
				<label class="agentwelcome-type">
					<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[excluded_post_types][]" value="<?php echo esc_attr( $item['slug'] ); ?>" <?php checked( $item['excluded'] ); ?> />
					<span class="agentwelcome-type-name"><?php echo esc_html( $item['label'] ); ?></span>
					<span class="agentwelcome-type-meta"><?php echo esc_html( $item['published'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="agentwelcome-field">
		<label for="agentwelcome-excluded-posts"><?php esc_html_e( 'IDs and URL patterns', 'agentwelcome' ); ?></label>
		<textarea id="agentwelcome-excluded-posts" name="<?php echo esc_attr( $name ); ?>[excluded_posts]" rows="4" class="large-text code" placeholder="42&#10;checkout/*&#10;privacy"><?php echo esc_textarea( (string) $options->get( 'excluded_posts', '' ) ); ?></textarea>
		<p class="description"><?php esc_html_e( 'One per line. A number is a post ID. Anything else is a path where * matches anything.', 'agentwelcome' ); ?></p>
	</div>
	<?php View::render( 'partials/terms', $vars ); ?>
	<div class="agentwelcome-field">
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[exclude_noindex]" value="1" <?php checked( (bool) $options->get( 'exclude_noindex', true ) ); ?> />
			<?php esc_html_e( 'Leave out pages set to noindex', 'agentwelcome' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'Skips pages whose source says noindex, in llms.txt, llms-full.txt and as Markdown. It reads the robots meta tag and the X-Robots-Tag header of the page, so a whole post type that your SEO plugin sets to noindex is left out too.', 'agentwelcome' ); ?></p>
	</div>
	<div class="agentwelcome-field">
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[exclude_restricted]" value="1" <?php checked( (bool) $options->get( 'exclude_restricted', true ) ); ?> />
			<?php esc_html_e( 'Leave out pages that visitors cannot read', 'agentwelcome' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'Skips pages that answer a logged-out visitor with HTTP 401 or 403, or send the visitor to another page such as a login page, in llms.txt, llms-full.txt and as Markdown. Membership and access-control plugins do this.', 'agentwelcome' ); ?></p>
	</div>
</section>

<section class="agentwelcome-card">
	<h2><?php esc_html_e( 'List pages', 'agentwelcome' ); ?></h2>
	<p class="agentwelcome-intro"><?php esc_html_e( 'A page that lists other content is refreshed when that content changes. The blog page and the WooCommerce shop page are already covered.', 'agentwelcome' ); ?></p>
	<div class="agentwelcome-field">
		<label for="agentwelcome-list-pages"><?php esc_html_e( 'Other list pages', 'agentwelcome' ); ?></label>
		<textarea id="agentwelcome-list-pages" name="<?php echo esc_attr( $name ); ?>[list_pages]" rows="3" class="large-text code" placeholder="42&#10;/events/"><?php echo esc_textarea( (string) $options->get( 'list_pages', '' ) ); ?></textarea>
		<p class="description"><?php esc_html_e( 'One per line, as a page ID or address. These pages are refreshed when any published post, page or custom post type changes.', 'agentwelcome' ); ?></p>
	</div>
</section>

<section class="agentwelcome-card">
	<h2><?php esc_html_e( 'Homepage', 'agentwelcome' ); ?></h2>
	<p class="agentwelcome-intro"><?php esc_html_e( 'Choose the Markdown URL of the homepage when a static page is set as the front page. Both URLs keep working. The one chosen here is listed in llms.txt and in the page head.', 'agentwelcome' ); ?></p>
	<div class="agentwelcome-field">
		<?php foreach ( $vars['home_urls'] as $file => $home_url ) : ?>
			<label>
				<input type="radio" name="<?php echo esc_attr( $name ); ?>[home_markdown_url]" value="<?php echo esc_attr( $file ); ?>" <?php checked( $file, (string) $options->get( 'home_markdown_url', 'index.md' ) ); ?> />
				<code><?php echo esc_html( $home_url ); ?></code>
				<?php if ( 'index.md' === $file ) : ?>
					<span class="description"><?php esc_html_e( '(default)', 'agentwelcome' ); ?></span>
				<?php endif; ?>
			</label><br />
		<?php endforeach; ?>
		<?php if ( $vars['home_collision'] ) : ?>
			<p class="description"><strong><?php esc_html_e( 'A page with the slug "index" exists, so /index.md would be ambiguous. /index.html.md is used until that page is renamed.', 'agentwelcome' ); ?></strong></p>
		<?php endif; ?>
	</div>
</section>

<section class="agentwelcome-card">
	<h2><?php esc_html_e( 'Accept header', 'agentwelcome' ); ?></h2>
	<p class="agentwelcome-intro"><?php esc_html_e( 'Let a client get the Markdown from the normal page address.', 'agentwelcome' ); ?></p>
	<div class="agentwelcome-field">
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[markdown_by_accept]" value="1" <?php checked( (bool) $options->get( 'markdown_by_accept', false ) ); ?> />
			<?php esc_html_e( 'Return Markdown when a client asks for it', 'agentwelcome' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'A request for a page with an Accept header that prefers text/markdown over text/html gets the same Markdown as the .md address. Browsers are not affected. The answer is marked as not cacheable and sends Vary: Accept.', 'agentwelcome' ); ?></p>
	</div>
</section>

<section class="agentwelcome-card">
	<h2><?php esc_html_e( 'Editor', 'agentwelcome' ); ?></h2>
	<p class="agentwelcome-intro"><?php esc_html_e( 'Choose whether editors see AgentWelcome on the edit screen.', 'agentwelcome' ); ?></p>
	<div class="agentwelcome-field">
		<label>
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_meta_box]" value="1" <?php checked( (bool) $options->get( 'show_meta_box', true ) ); ?> />
			<?php esc_html_e( 'Show the AgentWelcome box on the edit screen', 'agentwelcome' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'The box lets editors hide a page, write its llms.txt description and refresh its Markdown. In the block editor, hiding a page and its description are in an AgentWelcome panel of the page sidebar. Turning this off removes the box and the panel, but nothing already saved on a page.', 'agentwelcome' ); ?></p>
	</div>
</section>
