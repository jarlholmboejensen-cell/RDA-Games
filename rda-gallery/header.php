<?php
/**
 * Header with the fixed top bar.
 *
 * @package RDA_Gallery
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> id="top">
<?php wp_body_open(); ?>
<header class="topbar">
	<nav class="topbar__nav" aria-label="<?php esc_attr_e( 'Main', 'rda-gallery' ); ?>">
		<a class="topbar__link" href="<?php echo esc_url( rda_section_url() ); ?>">RDA Games</a>
		<a class="topbar__link" href="<?php echo esc_url( rda_section_url( 'discover' ) ); ?>">Discover</a>
		<a class="topbar__link" href="<?php echo esc_url( rda_section_url( 'about' ) ); ?>">About</a>
	</nav>
</header>
