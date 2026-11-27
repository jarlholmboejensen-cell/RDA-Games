<?php
/**
 * Splits a project's content into a text column and a media column, so the
 * editor can keep writing in one normal page while the front end shows text
 * on the left and images/video on the right.
 *
 * @package RDA_Gallery
 */

defined( 'ABSPATH' ) || exit;

const RDA_MEDIA_BLOCKS = array( 'core/image', 'core/video', 'core/embed', 'core/cover', 'core/audio' );

/**
 * Does this block contain only media (recursively)?
 */
function rda_block_is_media( $block ) {
	$name = $block['blockName'] ?? null;
	if ( in_array( $name, RDA_MEDIA_BLOCKS, true ) || 'core/gallery' === $name ) {
		return true;
	}
	// Custom HTML block that is just an embed (iframe / video).
	if ( 'core/html' === $name ) {
		$html = $block['innerHTML'] ?? '';
		return (bool) preg_match( '#<(iframe|video)#i', $html ) && '' === trim( wp_strip_all_tags( $html ) );
	}
	if ( ! empty( $block['innerBlocks'] ) && in_array( $name, array( 'core/group', 'core/columns', 'core/column' ), true ) ) {
		foreach ( $block['innerBlocks'] as $inner ) {
			if ( ! rda_block_is_media( $inner ) && trim( wp_strip_all_tags( render_block( $inner ) ) ) !== '' ) {
				return false;
			}
		}
		return true;
	}
	return false;
}

/**
 * Flatten media blocks to single items (a gallery becomes its images).
 *
 * @return array<int, array{html:string, wide:bool}>
 */
function rda_collect_media( $block ) {
	$name  = $block['blockName'] ?? null;
	$items = array();
	if ( in_array( $name, array( 'core/gallery', 'core/group', 'core/columns', 'core/column' ), true ) && ! empty( $block['innerBlocks'] ) ) {
		foreach ( $block['innerBlocks'] as $inner ) {
			$items = array_merge( $items, rda_collect_media( $inner ) );
		}
		return $items;
	}
	if ( 'core/gallery' === $name ) {
		// Old-style gallery without inner blocks: pull out the figures.
		$html = render_block( $block );
		if ( preg_match_all( '#<figure[^>]*class="[^"]*blocks-gallery-item[^"]*"[^>]*>.*?</figure>#is', $html, $m ) ) {
			foreach ( $m[0] as $fig ) {
				$items[] = array( 'html' => $fig, 'wide' => false );
			}
			return $items;
		}
		return array( array( 'html' => $html, 'wide' => true ) );
	}
	$html = trim( render_block( $block ) );
	// Embed blocks store a bare URL; turn it into the player like the_content would.
	if ( 'core/embed' === $name && isset( $GLOBALS['wp_embed'] ) ) {
		$html = $GLOBALS['wp_embed']->autoembed( $html );
		// Provider refused (private video, embedding disabled): show a link instead of a bare URL.
		if ( ! preg_match( '#<(iframe|video|blockquote|object)#i', $html ) && ! empty( $block['attrs']['url'] ) ) {
			$url  = $block['attrs']['url'];
			$host = preg_replace( '#^www\.#', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
			$html = sprintf(
				'<a class="project__extlink" href="%s" target="_blank" rel="noopener">%s <span aria-hidden="true">&#8599;</span></a>',
				esc_url( $url ),
				/* translators: %s: site name, e.g. youtube.com */
				esc_html( sprintf( __( 'Watch video on %s', 'rda-gallery' ), $host ) )
			);
		}
	}
	if ( '' !== $html ) {
		$items[] = array(
			'html' => $html,
			'wide' => in_array( $name, array( 'core/video', 'core/embed', 'core/cover', 'core/audio', 'core/html' ), true ),
		);
	}
	return $items;
}

/**
 * Pull <img>/<iframe>/<video> out of classic (non-block) HTML.
 *
 * @return array{0:string,1:array}
 */
function rda_split_classic_html( $html ) {
	$media = array();
	$html  = preg_replace_callback(
		'#<figure[^>]*>.*?</figure>|<p>\s*(?:<a[^>]*>\s*)?<img[^>]*>(?:\s*</a>)?\s*</p>|<img[^>]*>|<iframe.*?</iframe>|<video.*?</video>#is',
		function ( $m ) use ( &$media ) {
			if ( preg_match( '#<(img|iframe|video)#i', $m[0], $t ) ) {
				$media[] = array(
					'html' => $m[0],
					'wide' => 'img' !== strtolower( $t[1] ),
				);
				return '';
			}
			return $m[0];
		},
		$html
	);
	return array( $html, $media );
}

/**
 * Build the two columns for a project page.
 *
 * @return array{text:string, media:array}
 */
function rda_project_columns( $post ) {
	$post    = get_post( $post );
	$content = $post->post_content;
	$text    = '';
	$media   = array();

	if ( has_blocks( $content ) ) {
		foreach ( parse_blocks( $content ) as $block ) {
			if ( null === $block['blockName'] ) {
				list( $html, $found ) = rda_split_classic_html( $block['innerHTML'] );
				$text                .= $html;
				$media                = array_merge( $media, $found );
				continue;
			}
			// Spacers only made sense in the old one-column layout.
			if ( 'core/spacer' === $block['blockName'] ) {
				continue;
			}
			// A paragraph that is only a video URL: embed it, unless that video is already embedded.
			if ( 'core/paragraph' === $block['blockName'] ) {
				$video = rda_video_from_url_paragraph( $block['innerHTML'], $content );
				if ( false !== $video ) {
					if ( $video ) {
						$media[] = array( 'html' => $video, 'wide' => true );
					}
					continue;
				}
			}
			if ( rda_block_is_media( $block ) ) {
				$media = array_merge( $media, rda_collect_media( $block ) );
			} else {
				$text .= render_block( $block );
			}
		}
		$text = do_shortcode( $text );
	} else {
		list( $text, $media ) = rda_split_classic_html( $content );
		$text                 = wpautop( do_shortcode( $text ) );
	}

	// Featured image goes first if it is not already in the content.
	$thumb = get_post_thumbnail_id( $post );
	if ( $thumb && false === strpos( $content, 'wp-image-' . $thumb ) ) {
		array_unshift(
			$media,
			array(
				'html' => '<figure class="wp-block-image"><a href="' . esc_url( wp_get_attachment_url( $thumb ) ) . '">' . wp_get_attachment_image( $thumb, 'large' ) . '</a></figure>',
				'wide' => false,
			)
		);
	}

	return array(
		'text'  => $text,
		'media' => $media,
	);
}

/**
 * If a paragraph only contains a YouTube/Vimeo URL, return the embed HTML,
 * '' if that video is already embedded elsewhere in the content, or false if
 * the paragraph is not a bare video URL.
 *
 * @return string|false
 */
function rda_video_from_url_paragraph( $html, $content ) {
	$text = trim( html_entity_decode( wp_strip_all_tags( $html ) ) );
	if ( ! preg_match( '#^https?://(?:www\.|m\.)?(youtube\.com/watch\?v=|youtu\.be/|vimeo\.com/)([\w-]+)\S*$#i', $text, $m ) ) {
		return false;
	}
	$id = $m[2];
	// Already embedded (iframe src or embed block URL elsewhere)?
	if ( preg_match_all( '#' . preg_quote( $id, '#' ) . '#', $content ) > 1 ) {
		return '';
	}
	$embed = wp_oembed_get( $text );
	return $embed ? '<figure class="wp-block-embed">' . $embed . '</figure>' : false;
}
