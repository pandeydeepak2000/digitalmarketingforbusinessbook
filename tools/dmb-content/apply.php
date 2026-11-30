<?php
/**
 * Applies the site's content and settings from tools/dmb-content/ to the WordPress database.
 *
 *   php tools/dmb-content/apply.php            Dry run: prints what would change, changes nothing.
 *   php tools/dmb-content/apply.php --apply    Applies the changes (saves a JSON backup first).
 *
 * Safe to run repeatedly: unchanged items are skipped. Posts are matched by ID (refreshed
 * articles) or by slug (new articles), pages by slug. Nothing is permanently deleted:
 * the WordPress "Sample Page" is moved to the trash.
 *
 * Command line only. The tools/ folder is also blocked from the web by tools/.htaccess.
 */

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 403 );
	exit;
}

$apply = in_array( '--apply', $argv, true );
$root  = dirname( __DIR__, 2 );
$here  = __DIR__;

$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'digitalmarketingforbusinessbook.com';
$_SERVER['REQUEST_URI'] = '/';
define( 'WP_USE_THEMES', false );
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/post.php';

kses_remove_filters(); // Content is trusted, reviewed HTML from this repository.

$changes = 0;
$backup  = array( 'created' => gmdate( 'c' ), 'options' => array(), 'posts' => array(), 'users' => array(), 'terms' => array() );
$say     = static function ( $msg ) {
	echo $msg, "\n";
};
$change  = static function ( $msg ) use ( &$changes, $say, $apply ) {
	$changes++;
	$say( ( $apply ? '  [apply] ' : '  [would] ' ) . $msg );
};

$say( $apply ? '== APPLY MODE ==' : '== DRY RUN (add --apply to write) ==' );
$say( 'Site: ' . home_url( '/' ) . '   DB prefix: ' . $GLOBALS['wpdb']->prefix );

/* ---------------------------------------------------------------- 1. Options */
$say( "\n-- Settings" );
$siteurl = get_option( 'siteurl' );
$options = array(
	'blogname'               => 'Digital Marketing For Business',
	'blogdescription'        => 'Practical B2B marketing guides for growing businesses',
	'permalink_structure'    => '/%postname%/',
	'default_comment_status' => 'closed',
	'default_ping_status'    => 'closed',
	'default_pingback_flag'  => '0',
	'blog_public'            => '1',
	'show_on_front'          => 'posts',
	'posts_per_page'         => '9',
	'timezone_string'        => 'Asia/Kolkata',
);
// The "home" option is empty in the database dump; WordPress then falls back unpredictably.
if ( '' === (string) get_option( 'home' ) && $siteurl ) {
	$options['home'] = $siteurl;
}
foreach ( $options as $name => $value ) {
	$current = get_option( $name );
	if ( (string) $current !== (string) $value ) {
		$backup['options'][ $name ] = $current;
		$change( "option {$name}: " . var_export( $current, true ) . ' -> ' . var_export( $value, true ) );
		if ( $apply ) {
			update_option( $name, $value );
		}
	}
}

/* ---------------------------------------------------------------- 2. Author */
$say( "\n-- Author" );
$admins = get_users( array( 'role' => 'administrator', 'orderby' => 'ID', 'order' => 'ASC', 'number' => 1 ) );
$author = $admins ? $admins[0] : null;
if ( $author ) {
	$bio  = 'Deepak Pandey is the founder and editor of Digital Marketing For Business, a software developer and web practitioner based in India.';
	$want = array( 'display_name' => 'Deepak Pandey', 'first_name' => 'Deepak', 'last_name' => 'Pandey', 'nickname' => 'Deepak Pandey', 'description' => $bio );
	$diff = array();
	foreach ( $want as $k => $v ) {
		$cur = 'display_name' === $k ? $author->display_name : get_user_meta( $author->ID, $k, true );
		if ( $cur !== $v ) {
			$diff[ $k ] = $v;
			$backup['users'][ $author->ID ][ $k ] = $cur;
		}
	}
	if ( $diff ) {
		$change( 'user #' . $author->ID . ' profile: ' . implode( ', ', array_keys( $diff ) ) );
		if ( $apply ) {
			wp_update_user( array_merge( array( 'ID' => $author->ID ), $diff ) );
		}
	}
}
$author_id = $author ? $author->ID : 1;

/* ---------------------------------------------------------------- 3. Categories */
$say( "\n-- Categories" );
$categories = array(
	'b2b-marketing'           => array( 'B2B Marketing', 'Strategy, positioning, account-based marketing and content for companies that sell to other businesses.' ),
	'lead-generation'         => array( 'Lead Generation', 'Practical guides to generating qualified B2B leads with search ads, LinkedIn, outbound and content.' ),
	'sales-funnels'           => array( 'Sales Funnels', 'Offers, landing pages and email nurture sequences that turn visitors into sales conversations.' ),
	'conversion-optimization' => array( 'Conversion Optimization', 'Checklists and testing methods to turn more of your existing traffic into leads and customers.' ),
	'growth-strategy'         => array( 'Growth Strategy', 'Growth planning and the metrics behind it: CAC, LTV, payback period, attribution and channel mix.' ),
);
$cat_ids = array();
foreach ( $categories as $slug => list( $name, $desc ) ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( ! $term ) {
		$change( "create category {$slug}" );
		if ( $apply ) {
			$r               = wp_insert_term( $name, 'category', array( 'slug' => $slug, 'description' => $desc ) );
			$cat_ids[ $slug ] = is_wp_error( $r ) ? 0 : $r['term_id'];
		}
		continue;
	}
	$cat_ids[ $slug ] = $term->term_id;
	if ( $term->name !== $name || $term->description !== $desc ) {
		$backup['terms'][ $term->term_id ] = array( 'name' => $term->name, 'description' => $term->description );
		$change( "category {$slug}: name/description" );
		if ( $apply ) {
			wp_update_term( $term->term_id, 'category', array( 'name' => $name, 'description' => $desc ) );
		}
	}
}

/* ---------------------------------------------------------------- 4. Cover images */
function dmb_cover_attachment( $slug, $parent, $title, $apply, $change ) {
	$rel  = 'dmb-covers/' . $slug . '.jpg';
	$file = wp_get_upload_dir()['basedir'] . '/' . $rel;
	if ( ! file_exists( $file ) ) {
		return 0;
	}
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_wp_attached_file', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $rel, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	$change( "register cover image {$rel}" );
	if ( ! $apply ) {
		return -1;
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $title,
			'post_status'    => 'inherit',
			'post_parent'    => $parent,
		),
		$file,
		$parent
	);
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $id;
}

/* ---------------------------------------------------------------- 5. Articles */
$say( "\n-- Articles" );
$meta_files = glob( $here . '/posts/*.json' );
// Newest first in the feed: refreshed posts keep their original dates; new ones get staggered dates.
$new_index = 0;
foreach ( $meta_files as $mf ) {
	$m       = json_decode( file_get_contents( $mf ), true );
	$content = trim( file_get_contents( substr( $mf, 0, -5 ) . '.html' ) );
	$cats    = array_values( array_filter( array_map( static fn( $s ) => $cat_ids[ $s ] ?? 0, $m['categories'] ) ) );

	if ( ! empty( $m['id'] ) ) {
		// Refreshed article: only touch the post if its ID still holds this article (old "-2024" or new slug).
		$known = array( $m['slug'], $m['slug'] . '-2024' );
		$post  = get_post( (int) $m['id'] );
		if ( ! $post || 'post' !== $post->post_type || ! in_array( $post->post_name, $known, true ) ) {
			$found = get_posts( array( 'post_name__in' => $known, 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1 ) );
			$post  = $found ? $found[0] : null;
			if ( ! $post ) {
				$say( "  SKIPPED {$m['slug']}: no post with ID {$m['id']} or slug {$known[1]} found. Nothing changed for it." );
				continue;
			}
		}
	} else {
		$found = get_posts( array( 'name' => $m['slug'], 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1 ) );
		$post  = $found ? $found[0] : null;
	}

	if ( ! $post ) {
		$change( "create post {$m['slug']}" );
		if ( $apply ) {
			$date = gmdate( 'Y-m-d H:i:s', time() - ( ++$new_index ) * 3 * HOUR_IN_SECONDS );
			$id   = wp_insert_post(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'post_title'     => $m['title'],
					'post_name'      => $m['slug'],
					'post_excerpt'   => $m['excerpt'],
					'post_content'   => $content,
					'post_author'    => $author_id,
					'post_category'  => $cats,
					'post_date_gmt'  => $date,
					'post_date'      => get_date_from_gmt( $date ),
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				$say( '  ERROR: ' . $id->get_error_message() );
				continue;
			}
			$backup['posts'][ $id ] = array( 'created' => true );
			$img = dmb_cover_attachment( $m['slug'], $id, $m['title'], $apply, $change );
			if ( $img > 0 ) {
				set_post_thumbnail( $id, $img );
			}
		} else {
			dmb_cover_attachment( $m['slug'], 0, $m['title'], $apply, $change );
		}
		continue;
	}

	$current_cats = wp_get_post_categories( $post->ID );
	sort( $current_cats );
	$sorted = $cats;
	sort( $sorted );
	$needs = $post->post_title !== $m['title'] || $post->post_name !== $m['slug'] || $post->post_excerpt !== $m['excerpt']
		|| trim( $post->post_content ) !== $content || $current_cats !== $sorted || 'publish' !== $post->post_status;
	if ( $needs ) {
		$backup['posts'][ $post->ID ] = array(
			'post_title'   => $post->post_title,
			'post_name'    => $post->post_name,
			'post_excerpt' => $post->post_excerpt,
			'post_content' => $post->post_content,
			'post_status'  => $post->post_status,
			'categories'   => $current_cats,
			'thumbnail'    => get_post_thumbnail_id( $post->ID ),
		);
		$change( "update post #{$post->ID} {$post->post_name} -> {$m['slug']}" );
		if ( $apply ) {
			wp_update_post(
				array(
					'ID'             => $post->ID,
					'post_title'     => $m['title'],
					'post_name'      => $m['slug'], // WordPress stores the old slug and 301-redirects it.
					'post_excerpt'   => $m['excerpt'],
					'post_content'   => $content,
					'post_status'    => 'publish',
					'post_category'  => $cats,
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				)
			);
		}
	}
	$img = dmb_cover_attachment( $m['slug'], $post->ID, $m['title'], $apply, $change );
	if ( $img > 0 && (int) get_post_thumbnail_id( $post->ID ) !== $img ) {
		$backup['posts'][ $post->ID ]['thumbnail'] = get_post_thumbnail_id( $post->ID );
		$change( "set cover image on #{$post->ID}" );
		if ( $apply ) {
			set_post_thumbnail( $post->ID, $img );
		}
	}
}

/* ---------------------------------------------------------------- 6. Pages */
$say( "\n-- Pages" );
$pages = array(
	'about-us'         => 'About Us',
	'contact-us'       => 'Contact Us',
	'editorial-policy' => 'Editorial Policy',
	'privacy-policy'   => 'Privacy Policy',
	'terms-of-service' => 'Terms of Service',
	'disclaimer'       => 'Disclaimer',
);
foreach ( $pages as $slug => $title ) {
	$content = trim( file_get_contents( $here . '/pages/' . $slug . '.html' ) );
	$page    = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page ) {
		$found = get_posts( array( 'name' => $slug, 'post_type' => 'page', 'post_status' => array( 'draft', 'pending', 'private', 'trash' ), 'numberposts' => 1 ) );
		$page  = $found ? $found[0] : null;
	}
	if ( ! $page ) {
		$change( "create page {$slug}" );
		if ( $apply ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_author' => $author_id, 'comment_status' => 'closed', 'ping_status' => 'closed' ) );
			$backup['posts'][ $id ] = array( 'created' => true );
			if ( 'privacy-policy' === $slug ) {
				update_option( 'wp_page_for_privacy_policy', $id );
			}
		}
		continue;
	}
	if ( trim( $page->post_content ) !== $content || 'publish' !== $page->post_status || $page->post_title !== $title || $page->post_name !== $slug ) {
		$backup['posts'][ $page->ID ] = array( 'post_title' => $page->post_title, 'post_name' => $page->post_name, 'post_content' => $page->post_content, 'post_status' => $page->post_status );
		$change( "update page #{$page->ID} {$slug} (status {$page->post_status} -> publish)" );
		if ( $apply ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_status' => 'publish', 'comment_status' => 'closed', 'ping_status' => 'closed' ) );
		}
	}
	if ( 'privacy-policy' === $slug && (int) get_option( 'wp_page_for_privacy_policy' ) !== $page->ID ) {
		$change( 'set privacy policy page' );
		if ( $apply ) {
			update_option( 'wp_page_for_privacy_policy', $page->ID );
		}
	}
}

// Trash WordPress demo content (recoverable from Trash).
foreach ( array( array( 'sample-page', 'page' ), array( 'hello-world', 'post' ) ) as list( $slug, $type ) ) {
	$demo = get_page_by_path( $slug, OBJECT, $type );
	if ( $demo && 'trash' !== $demo->post_status ) {
		$backup['posts'][ $demo->ID ] = array( 'post_status' => $demo->post_status );
		$change( "move demo {$type} '{$slug}' to trash" );
		if ( $apply ) {
			wp_trash_post( $demo->ID );
		}
	}
}

/* ---------------------------------------------------------------- 7. Broken image path fix */
$say( "\n-- Media" );
global $wpdb;
$broken = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND (meta_value LIKE '%:/%' OR meta_value LIKE '/%')" );
foreach ( $broken as $row ) {
	$fixed = basename( str_replace( '\\', '/', $row->meta_value ) );
	if ( file_exists( wp_get_upload_dir()['basedir'] . '/' . $fixed ) ) {
		$change( "fix attachment #{$row->post_id} file path {$row->meta_value} -> {$fixed}" );
		if ( $apply ) {
			update_post_meta( $row->post_id, '_wp_attached_file', $fixed );
		}
	}
}

/* ---------------------------------------------------------------- 8. Housekeeping */
$say( "\n-- Housekeeping" );
$wpdb_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND comment_status = 'open'" );
if ( $wpdb_count ) {
	$change( "close comments on {$wpdb_count} posts/pages" );
	if ( $apply ) {
		$wpdb->query( "UPDATE {$wpdb->posts} SET comment_status = 'closed', ping_status = 'closed' WHERE post_type IN ('post','page')" );
	}
}
if ( $apply ) {
	// Remove relationships pointing at posts that no longer exist, then recount every category.
	$wpdb->query( "DELETE tr FROM {$wpdb->term_relationships} tr LEFT JOIN {$wpdb->posts} p ON p.ID = tr.object_id WHERE p.ID IS NULL" );
	$all = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'tt_ids' ) );
	wp_update_term_count_now( $all, 'category' );
	// Stored rewrite rules were stale (category archives returned 404): rebuild them.
	delete_option( 'rewrite_rules' );
	flush_rewrite_rules( false );
	wp_cache_flush();
	$say( '  rebuilt rewrite rules, recounted categories, flushed object cache' );

	$cache = WP_CONTENT_DIR . '/cache/speedycache';
	if ( is_dir( $cache ) ) {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cache, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		$n  = 0;
		foreach ( $it as $f ) {
			if ( $f->isFile() && 'index.html' !== $f->getFilename() ) {
				unlink( $f->getPathname() );
				$n++;
			} elseif ( $f->isDir() ) {
				@rmdir( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- non-empty dirs stay.
			}
		}
		$say( "  cleared {$n} SpeedyCache files" );
	}
} else {
	$say( '  (apply mode will also rebuild rewrite rules, recount categories and clear caches)' );
}

/* ---------------------------------------------------------------- Backup + summary */
if ( $apply && $changes ) {
	$dir = ( getenv( 'HOME' ) ? getenv( 'HOME' ) : sys_get_temp_dir() ) . '/dmb-content-backups';
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0700, true );
	}
	$path = $dir . '/dmb-content-' . gmdate( 'Ymd-His' ) . '.json';
	file_put_contents( $path, wp_json_encode( $backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	$say( "\nBackup of previous values: {$path}" );
}
$say( "\n{$changes} change(s) " . ( $apply ? 'applied.' : 'pending. Run again with --apply to write them.' ) );
