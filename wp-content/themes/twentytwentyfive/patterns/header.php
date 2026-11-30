<?php
/**
 * Title: Header
 * Slug: twentytwentyfive/header
 * Categories: header
 * Block Types: core/template-part/header
 * Description: Digital Marketing For Business site header.
 */

$dmb_home = home_url( '/' );
$dmb_nav  = array(
	'b2b-marketing'           => 'B2B Marketing',
	'lead-generation'         => 'Lead Generation',
	'sales-funnels'           => 'Sales Funnels',
	'conversion-optimization' => 'Conversion',
	'growth-strategy'         => 'Growth Strategy',
);

// Highlight the section the visitor is in (category archive, or the first category of a post).
$dmb_current = '';
if ( function_exists( 'is_category' ) && is_category() ) {
	$dmb_current = get_queried_object()->slug ?? '';
} elseif ( function_exists( 'is_singular' ) && is_singular( 'post' ) ) {
	$dmb_cats    = get_the_category( get_queried_object_id() );
	$dmb_current = $dmb_cats ? $dmb_cats[0]->slug : '';
}
$dmb_is_home = function_exists( 'is_front_page' ) && ( is_front_page() || is_home() );
?>
<!-- wp:html -->
<a class="dmb-skip-link" href="#dmb-main">Skip to content</a>
<header class="dmb-header" id="dmb-header">
	<div class="dmb-header-inner">
		<a href="<?php echo esc_url( $dmb_home ); ?>" class="dmb-brand" aria-label="Digital Marketing For Business — home">
			<img src="<?php echo esc_url( home_url( '/wp-content/uploads/dmb-logo-mark.png' ) ); ?>" alt="" class="dmb-brand-mark" width="44" height="44" />
			<span class="dmb-brand-text">
				<span class="dmb-brand-title">Digital Marketing</span>
				<span class="dmb-brand-sub">For Business</span>
			</span>
		</a>

		<nav class="dmb-nav" id="dmb-nav" aria-label="Main">
			<ul class="dmb-nav-list">
				<li><a href="<?php echo esc_url( $dmb_home ); ?>"<?php echo $dmb_is_home ? ' aria-current="page"' : ''; ?>>Home</a></li>
				<?php foreach ( $dmb_nav as $dmb_slug => $dmb_label ) : ?>
				<li><a href="<?php echo esc_url( $dmb_home . 'category/' . $dmb_slug . '/' ); ?>"<?php echo $dmb_current === $dmb_slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $dmb_label ); ?></a></li>
				<?php endforeach; ?>
				<li class="dmb-nav-mobile-only"><a href="<?php echo esc_url( $dmb_home . 'about-us/' ); ?>">About</a></li>
				<li class="dmb-nav-mobile-only"><a href="<?php echo esc_url( $dmb_home . 'contact-us/' ); ?>">Contact</a></li>
			</ul>
			<form class="dmb-nav-search" role="search" method="get" action="<?php echo esc_url( $dmb_home ); ?>">
				<label class="screen-reader-text" for="dmb-search-mobile">Search articles</label>
				<input id="dmb-search-mobile" type="search" name="s" placeholder="Search articles…" />
			</form>
		</nav>

		<div class="dmb-header-actions">
			<a class="dmb-icon-btn" href="<?php echo esc_url( $dmb_home . '?s=' ); ?>" aria-label="Search">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
			</a>
			<a class="dmb-btn dmb-btn-primary dmb-header-cta" href="<?php echo esc_url( $dmb_home . 'about-us/' ); ?>">About</a>
			<button class="dmb-menu-toggle" type="button" aria-controls="dmb-nav" aria-expanded="false" aria-label="Open menu"
				onclick="var h=document.getElementById('dmb-header'),o=h.classList.toggle('is-open');this.setAttribute('aria-expanded',o);this.setAttribute('aria-label',o?'Close menu':'Open menu');">
				<span></span><span></span><span></span>
			</button>
		</div>
	</div>
</header>
<!-- /wp:html -->
