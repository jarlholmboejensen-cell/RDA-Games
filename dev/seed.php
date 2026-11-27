<?php
/**
 * Local preview only: imports dev/seed-pages.json into a WordPress Playground site.
 */
require_once '/wordpress/wp-load.php';

$pages = json_decode( file_get_contents( '/dev-seed/seed-pages.json' ), true );
kses_remove_filters();
foreach ( $pages as $p ) {
	$id = wp_insert_post(
		array(
			'import_id'    => $p['id'],
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['title'],
			'post_name'    => $p['slug'],
			'post_parent'  => $p['parent'],
			'post_content' => wp_slash( $p['content'] ),
			'menu_order'   => $p['menu_order'],
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		echo 'Failed ' . $p['slug'] . ': ' . $id->get_error_message() . "\n";
		continue;
	}
	if ( $p['types'] ) {
		wp_set_object_terms( $id, $p['types'], 'project_type' );
	}
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', 537 );
update_option( 'blogname', 'Royal Danish Academy Games' );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
echo count( $pages ) . " pages imported\n";
