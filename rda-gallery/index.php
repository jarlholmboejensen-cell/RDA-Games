<?php
/**
 * Fallback template (blog posts, archives, search, 404).
 *
 * @package RDA_Gallery
 */

get_header();
?>
<main id="main" class="plain-page">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class(); ?>>
				<h1 class="plain-page__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
				<div class="plain-page__body"><?php is_singular() ? the_content() : the_excerpt(); ?></div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<h1 class="plain-page__title"><?php esc_html_e( 'Not found', 'rda-gallery' ); ?></h1>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the front page', 'rda-gallery' ); ?></a></p>
	<?php endif; ?>
</main>
<?php
get_footer();
