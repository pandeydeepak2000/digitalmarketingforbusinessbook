<?php
/**
 * Title: Footer
 * Slug: twentytwentyfive/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: Digital Marketing For Business site footer.
 */

$dmb_home = home_url( '/' );
?>
<!-- wp:html -->
<footer class="dmb-footer">
	<div class="dmb-footer-inner">
		<div class="dmb-footer-grid">
			<div class="dmb-footer-about">
				<a href="<?php echo esc_url( $dmb_home ); ?>" class="dmb-brand dmb-brand-footer">
					<img src="<?php echo esc_url( home_url( '/wp-content/uploads/dmb-logo-mark.png' ) ); ?>" alt="" class="dmb-brand-mark" width="44" height="44" loading="lazy" />
					<span class="dmb-brand-text">
						<span class="dmb-brand-title">Digital Marketing</span>
						<span class="dmb-brand-sub">For Business</span>
					</span>
				</a>
				<p>Practical, plain-English guides to B2B marketing, lead generation, sales funnels and growth metrics — written for founders and marketing teams at small and mid-sized businesses.</p>
				<p class="dmb-footer-contact">Questions or corrections? <a href="<?php echo esc_url( $dmb_home . 'contact-us/' ); ?>">Contact us</a>.</p>
			</div>

			<div>
				<h2 class="dmb-footer-heading">Topics</h2>
				<ul class="dmb-footer-list">
					<li><a href="<?php echo esc_url( $dmb_home . 'category/b2b-marketing/' ); ?>">B2B Marketing</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'category/lead-generation/' ); ?>">Lead Generation</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'category/sales-funnels/' ); ?>">Sales Funnels</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'category/conversion-optimization/' ); ?>">Conversion Optimization</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'category/growth-strategy/' ); ?>">Growth Strategy</a></li>
				</ul>
			</div>

			<div>
				<h2 class="dmb-footer-heading">Company</h2>
				<ul class="dmb-footer-list">
					<li><a href="<?php echo esc_url( $dmb_home . 'about-us/' ); ?>">About Us</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'contact-us/' ); ?>">Contact Us</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'editorial-policy/' ); ?>">Editorial Policy</a></li>
				</ul>
			</div>

			<div>
				<h2 class="dmb-footer-heading">Legal</h2>
				<ul class="dmb-footer-list">
					<li><a href="<?php echo esc_url( $dmb_home . 'privacy-policy/' ); ?>">Privacy Policy</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'terms-of-service/' ); ?>">Terms of Service</a></li>
					<li><a href="<?php echo esc_url( $dmb_home . 'disclaimer/' ); ?>">Disclaimer</a></li>
				</ul>
			</div>
		</div>

		<div class="dmb-footer-bottom">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Digital Marketing For Business. All rights reserved.</p>
			<p>Content is for general information and education, not professional advice.</p>
		</div>
	</div>
</footer>
<!-- /wp:html -->
