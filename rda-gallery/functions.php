<?php
/**
 * RDA Gallery theme functions.
 *
 * Projects are regular WordPress pages that live two levels below the
 * "Projects" page: /projects/year-2020/my-project/. Nothing needs to be
 * migrated; the theme discovers them from the page tree.
 *
 * @package RDA_Gallery
 */

defined( 'ABSPATH' ) || exit;

// Cache-bust assets whenever a file changes.
function rda_asset_version( $rel ) {
	$file = get_template_directory() . '/' . $rel;
	return file_exists( $file ) ? (string) filemtime( $file ) : '1.0.0';
}

require_once __DIR__ . '/inc/projects.php';
require_once __DIR__ . '/inc/project-layout.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'gallery', 'caption', 'style', 'script' ) );
	add_post_type_support( 'page', 'excerpt' );
} );

/**
 * "Project type" taxonomy: drives the ALL / GAMES / CHARACTER DESIGN tabs.
 */
add_action( 'init', function () {
	register_taxonomy(
		'project_type',
		'page',
		array(
			'labels'            => array(
				'name'          => __( 'Project types', 'rda-gallery' ),
				'singular_name' => __( 'Project type', 'rda-gallery' ),
				'add_new_item'  => __( 'Add project type', 'rda-gallery' ),
				'menu_name'     => __( 'Project types', 'rda-gallery' ),
			),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => false,
		)
	);
} );

/**
 * Seed the two types from the style frame the first time the theme is activated.
 */
add_action( 'after_switch_theme', function () {
	foreach ( array( 'Games', 'Character Design' ) as $name ) {
		if ( ! term_exists( $name, 'project_type' ) ) {
			wp_insert_term( $name, 'project_type' );
		}
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'rda-gallery', get_stylesheet_uri(), array(), rda_asset_version( 'style.css' ) );

	if ( is_front_page() ) {
		wp_enqueue_script( 'rda-sphere', $uri . '/assets/sphere.js', array(), rda_asset_version( 'assets/sphere.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_enqueue_script( 'rda-discover', $uri . '/assets/discover.js', array(), rda_asset_version( 'assets/discover.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	if ( is_page() && rda_is_project( get_queried_object() ) ) {
		wp_enqueue_script( 'rda-lightbox', $uri . '/assets/lightbox.js', array(), rda_asset_version( 'assets/lightbox.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
} );

/**
 * Preload the font so the headline does not jump.
 */
add_action( 'wp_head', function () {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_template_directory_uri() . '/assets/fonts/inter-latin-wght-normal.woff2' )
	);
}, 1 );

/**
 * Nav links: on the front page they scroll; elsewhere they jump back to the
 * front page section.
 */
function rda_section_url( $anchor = '' ) {
	$base = is_front_page() ? '' : home_url( '/' );
	return $anchor ? $base . '#' . $anchor : ( $base ? $base : '#top' );
}
