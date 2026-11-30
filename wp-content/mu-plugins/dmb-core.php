<?php
/**
 * Plugin Name: Digital Marketing For Business — Site Core
 * Description: Google AdSense + Analytics (Consent Mode v2), SEO meta and structured data, theme shortcodes (byline, breadcrumbs, related posts, contact form), security hardening and legacy redirects.
 * Version: 1.0.0
 * Author: Deepak Pandey
 *
 * Must-use plugin: WordPress loads it automatically and it cannot be deactivated from wp-admin.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * 1. Site constants
 * ---------------------------------------------------------------------- */
const DMB_GA4_ID         = 'G-SNDLMK8H9E';
const DMB_ADSENSE_CLIENT = 'ca-pub-5847188368436681';
const DMB_GSC_TOKEN      = 'hqGQLKOd7hV2OFJhYRwpBaDiI2hc_aXdP3DdLmOjMrg';
const DMB_LOGO_PATH      = '/wp-content/uploads/dmb-nav-logo.jpg';
const DMB_AUTHOR_NAME    = 'Deepak Pandey';

/* -------------------------------------------------------------------------
 * 2. <head>: Search Console, GA4 with Consent Mode v2, Google AdSense
 * ---------------------------------------------------------------------- */
add_action(
	'wp_head',
	static function () {
		echo '<meta name="google-site-verification" content="' . esc_attr( DMB_GSC_TOKEN ) . '" />' . "\n";
	},
	1
);

/**
 * Consent Mode v2: visitors in the EEA, UK and Switzerland start with all storage denied
 * until they answer the consent message (Google's certified CMP in AdSense → Privacy & messaging).
 * Everyone else defaults to granted (disclosed in the Privacy Policy).
 */
add_action(
	'wp_head',
	static function () {
		$regions = array( 'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IS', 'IE', 'IT', 'LV', 'LI', 'LT', 'LU', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'GB', 'CH' );
		$track   = ! ( is_user_logged_in() && current_user_can( 'edit_posts' ) ); // Keep editor traffic out of Analytics.
		?>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('consent', 'default', {ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied', analytics_storage:'denied', region:<?php echo wp_json_encode( $regions ); ?>});
gtag('consent', 'default', {ad_storage:'granted', ad_user_data:'granted', ad_personalization:'granted', analytics_storage:'granted'});
<?php if ( $track ) : ?>
gtag('js', new Date());
gtag('config', '<?php echo esc_js( DMB_GA4_ID ); ?>');
<?php endif; ?>
</script>
<?php if ( $track ) : ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo rawurlencode( DMB_GA4_ID ); ?>"></script>
<?php endif; ?>
		<?php
	},
	2
);

/**
 * Google AdSense. Placement is controlled by Auto ads in the AdSense dashboard.
 * Loaded for everyone so the code can be verified in the page source — never click your own ads.
 */
add_action(
	'wp_head',
	static function () {
		if ( is_404() || is_search() ) {
			return; // No ads on pages without publisher content.
		}
		printf(
			'<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=%s" crossorigin="anonymous"></script>' . "\n",
			esc_attr( DMB_ADSENSE_CLIENT )
		);
	},
	3
);

/* Favicon / app icons (only when no Site Icon is set in wp-admin). */
add_action(
	'wp_head',
	static function () {
		if ( has_site_icon() ) {
			return;
		}
		$base = home_url( '/wp-content/uploads/' );
		echo '<link rel="icon" href="' . esc_url( $base . 'dmb-favicon-32.png' ) . '" sizes="32x32" />' . "\n";
		echo '<link rel="icon" href="' . esc_url( $base . 'dmb-site-icon-512.png' ) . '" sizes="512x512" />' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $base . 'dmb-apple-touch-icon.png' ) . '" />' . "\n";
		echo '<meta name="theme-color" content="#0f2a52" />' . "\n";
	},
	4
);

/* -------------------------------------------------------------------------
 * 3. SEO meta: description, Open Graph, Twitter, home canonical
 *    (WordPress core already prints the <title> and rel=canonical on posts/pages.)
 * ---------------------------------------------------------------------- */
function dmb_meta_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28, '…' );
	} elseif ( is_category() ) {
		$text = term_description() ? term_description() : single_cat_title( '', false ) . ' guides from ' . get_bloginfo( 'name' ) . '.';
	} else {
		$text = 'Practical guides to B2B marketing, lead generation, sales funnels, conversion optimization and growth metrics for founders and marketing teams.';
	}
	return trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );
}

add_action(
	'wp_head',
	static function () {
		if ( is_404() ) {
			return;
		}
		$site  = get_bloginfo( 'name' );
		$desc  = dmb_meta_description();
		$image = home_url( DMB_LOGO_PATH );
		$type  = 'website';
		$title = $site;
		$url   = home_url( '/' );

		if ( is_singular() ) {
			$post  = get_queried_object();
			$title = wp_strip_all_tags( get_the_title( $post ) );
			$url   = get_permalink( $post );
			$type  = is_singular( 'post' ) ? 'article' : 'website';
			if ( has_post_thumbnail( $post ) ) {
				$image = get_the_post_thumbnail_url( $post, 'full' );
			}
		} elseif ( is_category() ) {
			$title = single_cat_title( '', false ) . ' — ' . $site;
			$url   = get_category_link( get_queried_object() );
		}

		echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
		if ( is_front_page() && ! is_paged() ) {
			echo '<link rel="canonical" href="' . esc_url( home_url( '/' ) ) . '" />' . "\n";
		} elseif ( is_category() && ! is_paged() ) {
			echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
		}
		echo '<meta property="og:locale" content="en_US" />' . "\n";
		echo '<meta property="og:type" content="' . esc_attr( $type ) . '" />' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( $site ) . '" />' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
		echo '<meta property="og:image" content="' . esc_url( $image ) . '" />' . "\n";
		if ( is_singular( 'post' ) ) {
			echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c' ) ) . '" />' . "\n";
			echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c' ) ) . '" />' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
	},
	5
);

/* Keep thin archive types out of the index (search results are already noindex in core). */
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( is_author() || is_date() || is_tag() || is_attachment() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);

/* -------------------------------------------------------------------------
 * 4. Structured data (JSON-LD)
 * ---------------------------------------------------------------------- */
add_action(
	'wp_head',
	static function () {
		$org_id = home_url( '/#organization' );
		$graph  = array();

		if ( is_front_page() ) {
			$graph[] = array(
				'@type'       => 'Organization',
				'@id'         => $org_id,
				'name'        => get_bloginfo( 'name' ),
				'url'         => home_url( '/' ),
				'logo'        => array( '@type' => 'ImageObject', 'url' => home_url( DMB_LOGO_PATH ) ),
				'founder'     => array( '@type' => 'Person', 'name' => DMB_AUTHOR_NAME ),
				'email'       => get_option( 'admin_email' ),
			);
			$graph[] = array(
				'@type'           => 'WebSite',
				'@id'             => home_url( '/#website' ),
				'url'             => home_url( '/' ),
				'name'            => get_bloginfo( 'name' ),
				'description'     => get_bloginfo( 'description' ),
				'publisher'       => array( '@id' => $org_id ),
				'inLanguage'      => 'en-US',
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => home_url( '/?s={search_term_string}' ),
					'query-input' => 'required name=search_term_string',
				),
			);
		}

		if ( is_singular( 'post' ) ) {
			$post      = get_queried_object();
			$url       = get_permalink( $post );
			$cats      = get_the_category( $post->ID );
			$cat       = $cats ? $cats[0] : null;
			$published = get_the_date( 'c', $post );
			$modified  = get_the_modified_date( 'c', $post );
			if ( strtotime( $modified ) < strtotime( $published ) ) {
				$modified = $published;
			}
			$article = array(
				'@type'            => 'BlogPosting',
				'@id'              => $url . '#article',
				'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
				'description'      => dmb_meta_description(),
				'datePublished'    => $published,
				'dateModified'     => $modified,
				'inLanguage'       => 'en-US',
				'mainEntityOfPage' => $url,
				'wordCount'        => str_word_count( wp_strip_all_tags( $post->post_content ) ),
				'author'           => array( '@type' => 'Person', 'name' => DMB_AUTHOR_NAME, 'url' => home_url( '/about-us/' ) ),
				'publisher'        => array(
					'@type' => 'Organization',
					'@id'   => $org_id,
					'name'  => get_bloginfo( 'name' ),
					'logo'  => array( '@type' => 'ImageObject', 'url' => home_url( DMB_LOGO_PATH ) ),
				),
			);
			if ( has_post_thumbnail( $post ) ) {
				$article['image'] = get_the_post_thumbnail_url( $post, 'full' );
			}
			if ( $cat ) {
				$article['articleSection'] = $cat->name;
			}
			$graph[] = $article;
		}

		if ( is_singular() || is_category() ) {
			$items = array( array( 'Home', home_url( '/' ) ) );
			if ( is_singular( 'post' ) ) {
				$cats = get_the_category( get_queried_object_id() );
				if ( $cats ) {
					$items[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
				}
				$items[] = array( wp_strip_all_tags( get_the_title() ), get_permalink() );
			} elseif ( is_singular() ) {
				$items[] = array( wp_strip_all_tags( get_the_title() ), get_permalink() );
			} else {
				$items[] = array( single_cat_title( '', false ), get_category_link( get_queried_object() ) );
			}
			if ( ! is_front_page() ) {
				$list = array();
				foreach ( $items as $i => $item ) {
					$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1] );
				}
				$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
			}
		}

		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode(
				array( '@context' => 'https://schema.org', '@graph' => $graph ),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			) . "</script>\n";
		}
	},
	20
);

/* -------------------------------------------------------------------------
 * 5. Theme shortcodes (used in the block templates)
 * ---------------------------------------------------------------------- */
function dmb_reading_minutes( $post = null ) {
	$post  = get_post( $post );
	$words = $post ? str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) : 0;
	return max( 1, (int) ceil( $words / 220 ) );
}

function dmb_initials() {
	$parts = preg_split( '/\s+/', DMB_AUTHOR_NAME );
	return strtoupper( substr( $parts[0], 0, 1 ) . ( isset( $parts[1] ) ? substr( $parts[1], 0, 1 ) : '' ) );
}

add_shortcode(
	'dmb_reading_time',
	static function () {
		return '<span class="dmb-rt">' . esc_html( dmb_reading_minutes() ) . ' min read</span>';
	}
);

add_shortcode(
	'dmb_byline',
	static function () {
		$post      = get_post();
		$published = get_the_date( 'M j, Y', $post );
		$updated   = get_the_modified_date( 'M j, Y', $post );
		$show_upd  = ( strtotime( $post->post_modified ) - strtotime( $post->post_date ) ) > DAY_IN_SECONDS;
		$dates     = $show_upd
			? 'Updated <time datetime="' . esc_attr( get_the_modified_date( 'c', $post ) ) . '">' . esc_html( $updated ) . '</time>'
			: 'Published <time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( $published ) . '</time>';
		return '<div class="dmb-byline">'
			. '<span class="dmb-byline-avatar" aria-hidden="true">' . esc_html( dmb_initials() ) . '</span>'
			. '<span class="dmb-byline-text"><strong>By <a href="' . esc_url( home_url( '/about-us/' ) ) . '">' . esc_html( DMB_AUTHOR_NAME ) . '</a></strong>'
			. '<span>' . $dates . '<span class="dmb-byline-sep">·</span>' . esc_html( dmb_reading_minutes( $post ) ) . ' min read</span></span>'
			. '</div>';
	}
);

add_shortcode(
	'dmb_page_updated',
	static function () {
		$slugs = array( 'privacy-policy', 'terms-of-service', 'disclaimer', 'editorial-policy' );
		$post  = get_post();
		if ( ! $post || ! in_array( $post->post_name, $slugs, true ) ) {
			return '';
		}
		return '<p class="dmb-updated">Last updated: ' . esc_html( get_the_modified_date( 'F j, Y', $post ) ) . '</p>';
	}
);

add_shortcode(
	'dmb_breadcrumbs',
	static function () {
		$crumbs = array( array( 'Home', home_url( '/' ) ) );
		if ( is_singular( 'post' ) ) {
			$cats = get_the_category( get_queried_object_id() );
			if ( $cats ) {
				$crumbs[] = array( $cats[0]->name, get_category_link( $cats[0] ) );
			}
			$crumbs[] = array( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ), '' );
		} elseif ( is_singular() ) {
			$crumbs[] = array( wp_strip_all_tags( get_the_title( get_queried_object_id() ) ), '' );
		} elseif ( is_category() ) {
			$crumbs[] = array( single_cat_title( '', false ), '' );
		} else {
			return '';
		}
		$html = '<nav class="dmb-breadcrumbs" aria-label="Breadcrumb"><ol>';
		foreach ( $crumbs as $c ) {
			$html .= $c[1]
				? '<li><a href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . '</a></li>'
				: '<li><span aria-current="page">' . esc_html( $c[0] ) . '</span></li>';
		}
		return $html . '</ol></nav>';
	}
);

add_shortcode(
	'dmb_author_box',
	static function () {
		return '<aside class="dmb-author-box" aria-label="About the author">'
			. '<span class="dmb-byline-avatar" aria-hidden="true">' . esc_html( dmb_initials() ) . '</span>'
			. '<div><p class="dmb-author-name">Written by ' . esc_html( DMB_AUTHOR_NAME ) . '</p>'
			. '<p>' . esc_html( DMB_AUTHOR_NAME ) . ' is the founder and editor of Digital Marketing For Business. He is a software developer and web practitioner based in India who has built and run websites and web applications since 2019, and he writes every guide on this site from official platform documentation and established marketing practice.</p>'
			. '<p class="dmb-author-links"><a href="' . esc_url( home_url( '/about-us/' ) ) . '">About this site</a> · <a href="' . esc_url( home_url( '/editorial-policy/' ) ) . '">Editorial policy</a> · <a href="' . esc_url( home_url( '/contact-us/' ) ) . '">Report a correction</a></p>'
			. '</div></aside>';
	}
);

add_shortcode(
	'dmb_related',
	static function () {
		$post_id = get_queried_object_id();
		$cats    = wp_get_post_categories( $post_id );
		$args    = array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'post__not_in'        => array( $post_id ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$related = new WP_Query( $cats ? $args + array( 'category__in' => $cats ) : $args );
		if ( $related->post_count < 3 ) {
			$related = new WP_Query( $args );
		}
		if ( ! $related->have_posts() ) {
			return '';
		}
		$html = '<section class="dmb-related" aria-labelledby="dmb-related-title"><div class="dmb-section-head"><h2 class="dmb-section-title" id="dmb-related-title">Keep reading</h2></div><ul class="dmb-grid">';
		foreach ( $related->posts as $p ) {
			$cat   = get_the_category( $p->ID );
			$html .= '<li><article class="dmb-card">';
			if ( has_post_thumbnail( $p ) ) {
				$html .= '<figure class="dmb-card-media"><a href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">'
					. get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ) . '</a></figure>';
			}
			$html .= '<div class="dmb-card-body">';
			if ( $cat ) {
				$html .= '<div class="dmb-card-cat"><a href="' . esc_url( get_category_link( $cat[0] ) ) . '">' . esc_html( $cat[0]->name ) . '</a></div>';
			}
			$html .= '<h3 class="dmb-card-title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</a></h3>'
				. '<div class="dmb-card-meta"><span>' . esc_html( get_the_date( 'M j, Y', $p ) ) . '</span><span class="dmb-rt">' . esc_html( dmb_reading_minutes( $p ) ) . ' min read</span></div>'
				. '</div></article></li>';
		}
		return $html . '</ul></section>';
	}
);

/*
 * Reading time next to the date on article cards. Card markup comes from a block pattern, and
 * WordPress runs shortcodes before patterns render, so this is added with a block filter instead.
 */
add_filter(
	'render_block_core/post-date',
	static function ( $html, $block, $instance ) {
		if ( false === strpos( $block['attrs']['className'] ?? '', 'dmb-date-rt' ) || empty( $instance->context['postId'] ) ) {
			return $html;
		}
		return $html . '<span class="dmb-rt">' . esc_html( dmb_reading_minutes( $instance->context['postId'] ) ) . ' min read</span>';
	},
	10,
	3
);

/* Card excerpts end with an ellipsis instead of " [&hellip;]". */
add_filter(
	'excerpt_more',
	static function () {
		return '…';
	}
);

/* -------------------------------------------------------------------------
 * 6. Contact form  [dmb_contact_form]
 *    Emails the message to the site admin address with wp_mail(); nothing is stored.
 *    Protected by nonce, honeypot, minimum fill time and a per-IP rate limit.
 * ---------------------------------------------------------------------- */
add_shortcode(
	'dmb_contact_form',
	static function () {
		$status   = isset( $_GET['dmb_contact'] ) ? sanitize_key( wp_unslash( $_GET['dmb_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$messages = array(
			'sent'    => array( 'ok', 'Thank you — your message has been sent. We aim to reply within a few business days.' ),
			'invalid' => array( 'err', 'Please enter your name, a valid email address and a message of at least 20 characters.' ),
			'error'   => array( 'err', 'Sorry, the message could not be sent right now. Please email ' . get_option( 'admin_email' ) . ' directly.' ),
			'wait'    => array( 'err', 'Too many messages were sent from your connection. Please try again later or email us directly.' ),
		);
		$notice = isset( $messages[ $status ] )
			? '<p class="dmb-form-notice dmb-form-' . $messages[ $status ][0] . '" role="' . ( 'ok' === $messages[ $status ][0] ? 'status' : 'alert' ) . '">' . esc_html( $messages[ $status ][1] ) . '</p>'
			: '';
		ob_start();
		?>
<form class="dmb-contact-form" id="dmb-contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>
	<input type="hidden" name="action" value="dmb_contact">
	<input type="hidden" name="dmb_ts" value="<?php echo esc_attr( time() ); ?>">
	<?php wp_nonce_field( 'dmb_contact', 'dmb_nonce' ); ?>
	<p aria-hidden="true" style="position:absolute;left:-9999px;"><label>Leave this field empty <input type="text" name="dmb_website" tabindex="-1" autocomplete="off"></label></p>
	<p><label for="dmb-name">Name</label><input id="dmb-name" type="text" name="dmb_name" required maxlength="100" autocomplete="name"></p>
	<p><label for="dmb-email">Email</label><input id="dmb-email" type="email" name="dmb_email" required maxlength="190" autocomplete="email"></p>
	<p><label for="dmb-subject">Subject</label><input id="dmb-subject" type="text" name="dmb_subject" maxlength="150"></p>
	<p><label for="dmb-message">Message</label><textarea id="dmb-message" name="dmb_message" required minlength="20" maxlength="5000" rows="7"></textarea></p>
	<p class="dmb-form-privacy">Your name, email address and message are sent to us by email and are not stored on this website. See our <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a>.</p>
	<p><button type="submit" class="dmb-btn dmb-btn-primary">Send message</button></p>
</form>
		<?php
		return ob_get_clean();
	}
);

function dmb_contact_form_handle() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/contact-us/' );
	$back = remove_query_arg( 'dmb_contact', $back );
	$go   = static function ( $code ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'dmb_contact', $code, $back ) . '#dmb-contact', 303 );
		exit;
	};

	if ( ! isset( $_POST['dmb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dmb_nonce'] ) ), 'dmb_contact' ) ) {
		$go( 'error' );
	}
	$ts = isset( $_POST['dmb_ts'] ) ? (int) $_POST['dmb_ts'] : 0;
	if ( ! empty( $_POST['dmb_website'] ) || ( time() - $ts ) < 3 ) {
		$go( 'sent' ); // Bot: pretend success.
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['dmb_name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['dmb_email'] ?? '' ) );
	$subject = sanitize_text_field( wp_unslash( $_POST['dmb_subject'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['dmb_message'] ?? '' ) );
	if ( '' === $name || ! is_email( $email ) || strlen( $message ) < 20 ) {
		$go( 'invalid' );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key = 'dmb_contact_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		$go( 'wait' );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$sent = wp_mail(
		get_option( 'admin_email' ),
		'[Contact] ' . ( $subject ? $subject : 'Message from ' . $name ),
		"Name: {$name}\nEmail: {$email}\n\n{$message}\n\n— Sent from " . home_url( '/contact-us/' ),
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);
	$go( $sent ? 'sent' : 'error' );
}
add_action( 'admin_post_nopriv_dmb_contact', 'dmb_contact_form_handle' );
add_action( 'admin_post_dmb_contact', 'dmb_contact_form_handle' );

/* -------------------------------------------------------------------------
 * 7. Security hardening
 * ---------------------------------------------------------------------- */
add_filter( 'xmlrpc_enabled', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// Block username enumeration (?author=N and /author/ archives) on the front end.
add_action(
	'template_redirect',
	static function () {
		if ( ( isset( $_GET['author'] ) || is_author() ) && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/about-us/' ), 301 );
			exit;
		}
	},
	0
);

// Hide the users REST endpoints from anonymous visitors.
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);
add_filter(
	'wp_sitemaps_add_provider',
	static function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

// Comments are not used: close them everywhere.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 20 );
add_filter( 'feed_links_show_comments_feed', '__return_false' );

// The theme is customised in place: never let WordPress auto-update it over these changes.
add_filter(
	'auto_update_theme',
	static function ( $update, $item ) {
		return ( isset( $item->theme ) && 'twentytwentyfive' === $item->theme ) ? false : $update;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * 8. Front-end performance
 * ---------------------------------------------------------------------- */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_dequeue_style( 'wp-emoji-styles' );
		if ( ! is_admin_bar_showing() ) {
			wp_dequeue_style( 'dashicons' );
		}
	},
	100
);

/* -------------------------------------------------------------------------
 * 9. Legacy URL redirects (only when the request would otherwise 404)
 * ---------------------------------------------------------------------- */
function dmb_legacy_redirect_map() {
	return array(
		'/sample-page/'                                           => '/',
		'/hello-world/'                                           => '/',
		'/category/uncategorized/'                                => '/',
		'/b2b-digital-marketing-strategy-growth-playbook-2024/'   => '/b2b-digital-marketing-strategy-growth-playbook/',
		'/high-converting-sales-funnels-cold-traffic-guide-2024/' => '/high-converting-sales-funnels-cold-traffic-guide/',
		'/high-ticket-b2b-lead-generation-retainer-clients-2024/' => '/high-ticket-b2b-lead-generation-retainer-clients/',
		'/b2b-saas-seo-high-intent-keyword-strategy-2024/'        => '/b2b-saas-seo-high-intent-keyword-strategy/',
	);
}

add_action(
	'template_redirect',
	static function () {
		if ( ! is_404() ) {
			return;
		}
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		$path = trailingslashit( '/' . ltrim( $path, '/' ) );
		$map  = dmb_legacy_redirect_map();
		if ( isset( $map[ $path ] ) ) {
			wp_safe_redirect( home_url( $map[ $path ] ), 301 );
			exit;
		}
	},
	1
);
