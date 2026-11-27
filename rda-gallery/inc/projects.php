<?php
/**
 * Finding projects and their thumbnail / excerpt / year.
 *
 * @package RDA_Gallery
 */

defined( 'ABSPATH' ) || exit;

/**
 * ID of the top-level "Projects" page (slug can be changed with the filter).
 */
function rda_projects_root_id() {
	static $id = null;
	if ( null === $id ) {
		$slug = apply_filters( 'rda_projects_root_slug', 'projects' );
		$page = get_page_by_path( $slug );
		$id   = $page ? (int) $page->ID : 0;
	}
	return $id;
}

/**
 * IDs of the year pages (children of the Projects page).
 */
function rda_year_page_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$root = rda_projects_root_id();
		$ids  = $root ? get_posts(
			array(
				'post_type'      => 'page',
				'post_parent'    => $root,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'post_status'    => 'publish',
			)
		) : array();
	}
	return $ids;
}

/**
 * A project is a page whose parent is a year page.
 *
 * @param WP_Post|int|null $post Page.
 */
function rda_is_project( $post ) {
	$post = get_post( $post );
	return $post && 'page' === $post->post_type && in_array( (int) $post->post_parent, array_map( 'intval', rda_year_page_ids() ), true );
}

/**
 * All published projects, newest year first.
 *
 * @return WP_Post[]
 */
function rda_get_projects() {
	$years = rda_year_page_ids();
	if ( ! $years ) {
		return array();
	}
	$projects = get_posts(
		array(
			'post_type'       => 'page',
			'post_parent__in' => $years,
			'posts_per_page'  => -1,
			'post_status'     => 'publish',
			'orderby'         => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	usort(
		$projects,
		function ( $a, $b ) {
			return rda_project_year( $b ) <=> rda_project_year( $a );
		}
	);
	return $projects;
}

/**
 * Year as a number, taken from the parent page ("year-2020" or "2020").
 */
function rda_project_year( $post ) {
	$post   = get_post( $post );
	$parent = $post ? get_post( $post->post_parent ) : null;
	if ( $parent && preg_match( '/(\d{4})/', $parent->post_name . ' ' . $parent->post_title, $m ) ) {
		return (int) $m[1];
	}
	return 0;
}

/**
 * Attachment ID for the project's thumbnail.
 *
 * 1. The featured image, if one is set (this is how editors pick the best one).
 * 2. Otherwise the first image in the content.
 */
function rda_project_image_id( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$thumb = get_post_thumbnail_id( $post );
	if ( $thumb ) {
		return (int) $thumb;
	}
	if ( preg_match_all( '/wp-image-(\d+)/', $post->post_content, $m ) ) {
		foreach ( $m[1] as $id ) {
			if ( wp_attachment_is_image( (int) $id ) ) {
				return (int) $id;
			}
		}
	}
	return 0;
}

/**
 * Fallback: src of the first <img> in the content (images not in the media library).
 */
function rda_project_first_img_src( $post ) {
	$post = get_post( $post );
	if ( $post && preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Thumbnail URL at a given size.
 */
function rda_project_image_url( $post, $size = 'medium' ) {
	$id = rda_project_image_id( $post );
	if ( $id ) {
		$url = wp_get_attachment_image_url( $id, $size );
		if ( $url ) {
			return $url;
		}
	}
	return rda_project_first_img_src( $post );
}

/**
 * <img> tag for the discover grid.
 */
function rda_project_image_html( $post, $size = 'medium_large', $sizes = '' ) {
	$post  = get_post( $post );
	$id    = rda_project_image_id( $post );
	$alt   = get_the_title( $post );
	$attrs = array(
		'loading'  => 'lazy',
		'decoding' => 'async',
		'alt'      => $alt,
	);
	if ( $sizes ) {
		$attrs['sizes'] = $sizes;
	}
	if ( $id ) {
		return wp_get_attachment_image( $id, $size, false, $attrs );
	}
	$src = rda_project_first_img_src( $post );
	if ( $src ) {
		return sprintf( '<img src="%s" alt="%s" loading="lazy" decoding="async">', esc_url( $src ), esc_attr( $alt ) );
	}
	return '';
}

/**
 * Short description for cards: the manual excerpt, or the first real
 * paragraphs of the content (skipping the "Student / Year" line and bold
 * headings).
 */
function rda_project_excerpt( $post, $words = 26 ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( has_excerpt( $post ) ) {
		return wp_trim_words( $post->post_excerpt, $words );
	}
	$text = '';
	if ( preg_match_all( '#<p[^>]*>(.*?)</p>#is', $post->post_content, $m ) ) {
		foreach ( $m[1] as $p ) {
			$plain = trim( wp_strip_all_tags( $p ) );
			if ( '' === $plain ) {
				continue;
			}
			if ( preg_match( '/Student:|Year:/i', $plain ) ) {
				continue;
			}
			// Paragraph that is only a bold heading, e.g. <strong>Introduction</strong>.
			if ( preg_match( '#^\s*<(strong|b)>[^<]*</\1>\s*$#i', $p ) ) {
				continue;
			}
			$text .= ' ' . $plain;
			if ( str_word_count( $text ) > $words ) {
				break;
			}
		}
	}
	return wp_trim_words( html_entity_decode( $text, ENT_QUOTES ), $words );
}

/**
 * Students listed in the "Student: ..." line, if present.
 */
function rda_project_students( $post ) {
	$post = get_post( $post );
	if ( $post && preg_match( '#Students?:\s*</strong>\s*([^<]+)#i', $post->post_content, $m ) ) {
		return trim( html_entity_decode( $m[1], ENT_QUOTES ) );
	}
	return '';
}

/**
 * Project types for a project.
 *
 * @return WP_Term[]
 */
function rda_project_types( $post ) {
	$terms = get_the_terms( $post, 'project_type' );
	return is_array( $terms ) ? $terms : array();
}
