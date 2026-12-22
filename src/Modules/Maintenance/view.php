<?php
/**
 * HexaAddOns - ready-made "coming soon" / maintenance page.
 *
 * @package HexaAddOns
 */

defined( 'ABSPATH' ) || exit;

$hexaaddons_o     = \HexaAddOns\Admin\Options::get( 'maintenance' );
$hexaaddons_until = \HexaAddOns\Modules\Maintenance\Gate::until();
$hexaaddons_logo  = (int) get_theme_mod( 'custom_logo' );
$hexaaddons_rgb   = array_map( 'hexdec', str_split( substr( (string) $hexaaddons_o['color'], 1 ), 2 ) );
$hexaaddons_dark  = count( $hexaaddons_rgb ) < 3 || ( 0.299 * $hexaaddons_rgb[0] + 0.587 * $hexaaddons_rgb[1] + 0.114 * $hexaaddons_rgb[2] ) < 150;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( $hexaaddons_o['title'] . ' - ' . get_bloginfo( 'name' ) ); ?></title>
<?php wp_site_icon(); ?>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:<?php echo esc_html( (string) $hexaaddons_o['color'] ); ?>;color:<?php echo $hexaaddons_dark ? '#fff' : '#111827'; ?>;font:18px/1.6 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{box-sizing:border-box;width:100%;max-width:640px;padding:32px 24px;text-align:center}
img{max-width:220px;height:auto;margin:0 0 24px}
h1{font-size:clamp(30px,6vw,48px);line-height:1.15;margin:0 0 16px}
p{margin:0 0 16px}
.site{opacity:.75;font-weight:600}
</style>
</head>
<body>
<main>
	<?php
	if ( $hexaaddons_logo ) {
		echo wp_get_attachment_image( $hexaaddons_logo, 'medium', false, array( 'alt' => get_bloginfo( 'name' ) ) );
	} else {
		echo '<p class="site">' . esc_html( get_bloginfo( 'name' ) ) . '</p>';
	}
	?>
	<h1><?php echo esc_html( (string) $hexaaddons_o['title'] ); ?></h1>
	<p><?php echo nl2br( esc_html( (string) $hexaaddons_o['text'] ) ); ?></p>
	<?php if ( $hexaaddons_until ) : ?>
		<p><strong><?php echo esc_html( wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $hexaaddons_until ) ); ?></strong></p>
	<?php endif; ?>
</main>
</body>
</html>
