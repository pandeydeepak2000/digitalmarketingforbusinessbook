<?php
/**
 * Builds the warm-palette brand images from the original logo (wp-content/uploads/dmb-nav-logo.jpg):
 * navy/blue becomes wine-crimson and gold becomes orange. Writes:
 *   dmb-logo-warm.jpg (full logo), dmb-logo-mark.png (128px), dmb-site-icon-512.png,
 *   dmb-apple-touch-icon.png (180px), dmb-favicon-32.png
 *
 * Local development tool (needs GD). The generated images are committed to Git.
 * Usage: php tools/dmb-content/make-brand-assets.php
 */

if ( PHP_SAPI !== 'cli' ) {
	exit;
}

$up  = dirname( __DIR__, 2 ) . '/wp-content/uploads';
$src = imagecreatefromjpeg( $up . '/dmb-nav-logo.jpg' );
$w   = imagesx( $src );
$h   = imagesy( $src );

function dmb_rgb2hsv( $r, $g, $b ) {
	$r /= 255; $g /= 255; $b /= 255;
	$max = max( $r, $g, $b );
	$min = min( $r, $g, $b );
	$d   = $max - $min;
	$hh  = 0;
	if ( $d > 0 ) {
		if ( $max === $r ) {
			$hh = 60 * fmod( ( $g - $b ) / $d, 6 );
		} elseif ( $max === $g ) {
			$hh = 60 * ( ( $b - $r ) / $d + 2 );
		} else {
			$hh = 60 * ( ( $r - $g ) / $d + 4 );
		}
	}
	if ( $hh < 0 ) {
		$hh += 360;
	}
	return array( $hh, $max > 0 ? $d / $max : 0, $max );
}

function dmb_hsv2rgb( $hh, $s, $v ) {
	$c = $v * $s;
	$x = $c * ( 1 - abs( fmod( $hh / 60, 2 ) - 1 ) );
	$m = $v - $c;
	$seg = (int) floor( $hh / 60 ) % 6;
	$map = array( array( $c, $x, 0 ), array( $x, $c, 0 ), array( 0, $c, $x ), array( 0, $x, $c ), array( $x, 0, $c ), array( $c, 0, $x ) );
	list( $r, $g, $b ) = $map[ $seg ];
	return array( (int) round( ( $r + $m ) * 255 ), (int) round( ( $g + $m ) * 255 ), (int) round( ( $b + $m ) * 255 ) );
}

$out = imagecreatetruecolor( $w, $h );
for ( $y = 0; $y < $h; $y++ ) {
	for ( $x = 0; $x < $w; $x++ ) {
		$rgb = imagecolorat( $src, $x, $y );
		$r   = ( $rgb >> 16 ) & 255;
		$g   = ( $rgb >> 8 ) & 255;
		$b   = $rgb & 255;
		list( $hh, $s, $v ) = dmb_rgb2hsv( $r, $g, $b );
		if ( $s > 0.15 && $hh >= 180 && $hh <= 270 ) {
			// Blue/navy -> crimson/wine (keep shading; lift very dark navy a little).
			list( $r, $g, $b ) = dmb_hsv2rgb( 350, min( 1, $s * 1.05 ), min( 1, $v * 1.25 ) );
		} elseif ( $s > 0.15 && $hh >= 20 && $hh <= 65 ) {
			// Gold -> orange.
			list( $r, $g, $b ) = dmb_hsv2rgb( 22, min( 1, $s * 1.15 ), $v );
		}
		imagesetpixel( $out, $x, $y, ( $r << 16 ) | ( $g << 8 ) | $b );
	}
}
imagejpeg( $out, $up . '/dmb-logo-warm.jpg', 90 );

foreach ( array( array( 128, 'dmb-logo-mark.png' ), array( 512, 'dmb-site-icon-512.png' ), array( 180, 'dmb-apple-touch-icon.png' ), array( 32, 'dmb-favicon-32.png' ) ) as list( $size, $name ) ) {
	$d = imagecreatetruecolor( $size, $size );
	imagefill( $d, 0, 0, imagecolorallocate( $d, 255, 255, 255 ) );
	imagecopyresampled( $d, $out, 0, 0, 212, 118, $size, $size, 600, 600 );
	imagepng( $d, $up . '/' . $name, 9 );
}
echo "done\n";
