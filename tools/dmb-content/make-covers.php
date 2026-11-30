<?php
/**
 * Generates branded 1600x900 cover images for every article in tools/dmb-content/posts/*.json
 * into wp-content/uploads/dmb-covers/<slug>.jpg.
 *
 * Local development tool (needs GD with FreeType and Windows fonts). The generated JPGs are
 * committed to Git, so the server never runs this file.
 *
 * Usage: php tools/dmb-content/make-covers.php
 */

if ( PHP_SAPI !== 'cli' ) {
	exit;
}

$root    = dirname( __DIR__, 2 );
$out_dir = $root . '/wp-content/uploads/dmb-covers';
$serif   = 'C:/Windows/Fonts/georgiab.ttf';
$sans    = 'C:/Windows/Fonts/segoeuib.ttf';
$sans_r  = 'C:/Windows/Fonts/seguisb.ttf';
$mark    = imagecreatefrompng( $root . '/wp-content/uploads/dmb-site-icon-512.png' );
$labels  = array(
	'b2b-marketing'           => 'B2B MARKETING',
	'lead-generation'         => 'LEAD GENERATION',
	'sales-funnels'           => 'SALES FUNNELS',
	'conversion-optimization' => 'CONVERSION OPTIMIZATION',
	'growth-strategy'         => 'GROWTH STRATEGY',
);

if ( ! is_dir( $out_dir ) ) {
	mkdir( $out_dir, 0755, true );
}

function dmb_wrap( $text, $font, $size, $max_width ) {
	$lines = array();
	$line  = '';
	foreach ( preg_split( '/\s+/', $text ) as $word ) {
		$try = '' === $line ? $word : $line . ' ' . $word;
		$box = imagettfbbox( $size, 0, $font, $try );
		if ( ( $box[2] - $box[0] ) > $max_width && '' !== $line ) {
			$lines[] = $line;
			$line    = $word;
		} else {
			$line = $try;
		}
	}
	$lines[] = $line;
	return $lines;
}

foreach ( glob( __DIR__ . '/posts/*.json' ) as $file ) {
	$meta  = json_decode( file_get_contents( $file ), true );
	$slug  = $meta['slug'];
	$title = $meta['title'];
	$label = $labels[ $meta['categories'][0] ] ?? 'DIGITAL MARKETING';

	$w  = 1600;
	$h  = 900;
	$im = imagecreatetruecolor( $w, $h );
	imageantialias( $im, true );

	// Wine-to-crimson diagonal gradient.
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x += 4 ) {
			$t = ( $x / $w ) * 0.55 + ( $y / $h ) * 0.45;
			$r = (int) ( 46 + ( 196 - 46 ) * $t );
			$g = (int) ( 10 + ( 38 - 10 ) * $t );
			$b = (int) ( 22 + ( 58 - 22 ) * $t );
			imagefilledrectangle( $im, $x, $y, $x + 3, $y, imagecolorallocate( $im, $r, $g, $b ) );
		}
	}

	// Subtle rising bar chart motif on the right (echoes the logo).
	$bar = imagecolorallocatealpha( $im, 255, 140, 70, 100 );
	$bw  = 70;
	$gap = 26;
	$x0  = 1010;
	foreach ( array( 140, 230, 330, 450, 590 ) as $i => $bh ) {
		$bx = $x0 + $i * ( $bw + $gap );
		imagefilledrectangle( $im, $bx, 900 - 110 - $bh, $bx + $bw, 900 - 110, $bar );
	}
	$line = imagecolorallocatealpha( $im, 255, 170, 110, 50 );
	imagesetthickness( $im, 6 );
	imageline( $im, 990, 700, 1520, 230, $line );

	// Peach accent rule + category label.
	$gold  = imagecolorallocate( $im, 255, 179, 138 );
	$white = imagecolorallocate( $im, 255, 255, 255 );
	$muted = imagecolorallocate( $im, 255, 208, 216 );
	imagefilledrectangle( $im, 110, 150, 190, 156, $gold );
	imagettftext( $im, 26, 0, 110, 215, $gold, $sans, $label );

	// Title.
	$size  = 64;
	$lines = dmb_wrap( $title, $serif, $size, 1080 );
	while ( count( $lines ) > 4 && $size > 44 ) {
		$size -= 4;
		$lines = dmb_wrap( $title, $serif, $size, 1080 );
	}
	$lh = (int) round( $size * 1.32 );
	$y  = 300 + $size;
	foreach ( $lines as $l ) {
		imagettftext( $im, $size, 0, 110, $y, $white, $serif, $l );
		$y += $lh;
	}

	// Brand footer: logo mark on a white tile + site name.
	$tile = imagecreatetruecolor( 84, 84 );
	imagefill( $tile, 0, 0, $white );
	imagecopyresampled( $tile, $mark, 6, 6, 0, 0, 72, 72, 512, 512 );
	imagecopy( $im, $tile, 110, 740, 0, 0, 84, 84 );
	imagettftext( $im, 30, 0, 216, 778, $white, $serif, 'Digital Marketing' );
	imagettftext( $im, 18, 0, 218, 812, $muted, $sans_r, 'FOR BUSINESS' );

	imagejpeg( $im, $out_dir . '/' . $slug . '.jpg', 84 );
	echo $slug, '.jpg  ', round( filesize( $out_dir . '/' . $slug . '.jpg' ) / 1024 ), " KB\n";
}
