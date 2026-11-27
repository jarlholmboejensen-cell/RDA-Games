<?php
/**
 * Pages. Projects get the two-column project layout; any other page gets a
 * simple title + content layout.
 *
 * @package RDA_Gallery
 */

get_header();

while ( have_posts() ) :
	the_post();

	if ( rda_is_project( get_post() ) ) :
		$cols = rda_project_columns( get_post() );
		$hero = array_shift( $cols['media'] );
		$wide = array_filter( $cols['media'], fn( $m ) => $m['wide'] );
		$rest = array_filter( $cols['media'], fn( $m ) => ! $m['wide'] );
		?>
		<main id="main" class="project">
			<article class="project__text">
				<h1 class="project__title"><?php the_title(); ?></h1>
				<div class="project__body">
					<?php echo $cols['text']; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered block content. ?>
				</div>
			</article>

			<?php if ( $hero || $cols['media'] ) : ?>
				<div class="project__media" data-lightbox>
					<?php if ( $hero ) : ?>
						<div class="project__hero"><?php echo $hero['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php endif; ?>
					<?php foreach ( $wide as $item ) : ?>
						<div class="project__wide"><?php echo $item['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<?php endforeach; ?>
					<?php if ( $rest ) : ?>
						<div class="project__masonry">
							<?php foreach ( $rest as $item ) : ?>
								<div class="project__tile"><?php echo $item['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</main>
		<?php
	else :
		?>
		<main id="main" class="plain-page">
			<h1 class="plain-page__title"><?php the_title(); ?></h1>
			<div class="plain-page__body"><?php the_content(); ?></div>
		</main>
		<?php
	endif;
endwhile;

get_footer();
