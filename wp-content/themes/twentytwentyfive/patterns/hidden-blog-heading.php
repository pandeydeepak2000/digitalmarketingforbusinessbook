<?php
/**
 * Title: Hidden blog heading
 * Slug: twentytwentyfive/hidden-blog-heading
 * Description: Home page introduction for Digital Marketing For Business.
 * Inserter: no
 */

$dmb_home   = home_url( '/' );
$dmb_count  = (int) wp_count_posts()->publish;
$dmb_paged  = function_exists( 'get_query_var' ) ? max( 1, (int) get_query_var( 'paged' ) ) : 1;
$dmb_topics = array(
	'b2b-marketing'           => 'B2B Marketing',
	'lead-generation'         => 'Lead Generation',
	'sales-funnels'           => 'Sales Funnels',
	'conversion-optimization' => 'Conversion Optimization',
	'growth-strategy'         => 'Growth Strategy',
);
?>
<!-- wp:html -->
<?php if ( 1 === $dmb_paged ) : ?>
<section class="dmb-hero">
	<div class="dmb-hero-inner">
		<p class="dmb-eyebrow">Independent marketing guides for business</p>
		<h1 class="dmb-hero-title">Practical digital marketing for <em>growing businesses</em></h1>
		<p class="dmb-hero-lead">Step-by-step guides for small businesses and B2B teams on strategy, local search, email, lead generation, sales funnels and growth metrics — clear explanations, worked examples and checklists, without the hype.</p>
		<div class="dmb-hero-actions">
			<a class="dmb-btn dmb-btn-primary" href="#dmb-latest">Browse the latest guides</a>
			<a class="dmb-btn dmb-btn-ghost" href="<?php echo esc_url( $dmb_home . 'digital-marketing-strategy-for-small-business/' ); ?>">Start with the strategy guide</a>
		</div>
		<ul class="dmb-topic-chips" aria-label="Topics">
			<?php foreach ( $dmb_topics as $dmb_slug => $dmb_label ) : ?>
			<li><a href="<?php echo esc_url( $dmb_home . 'category/' . $dmb_slug . '/' ); ?>"><?php echo esc_html( $dmb_label ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<div class="dmb-section-head" id="dmb-latest">
	<h2 class="dmb-section-title"><?php echo 1 === $dmb_paged ? 'Latest guides' : 'More guides'; ?></h2>
	<span class="dmb-section-meta"><?php echo esc_html( sprintf( _n( '%d article', '%d articles', $dmb_count ), $dmb_count ) ); ?></span>
</div>
<!-- /wp:html -->
