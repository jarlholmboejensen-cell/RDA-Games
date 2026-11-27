<?php
/**
 * Front page: sphere hero, "What is this page", Discover grid.
 *
 * @package RDA_Gallery
 */

get_header();

$projects = rda_get_projects();

// "What is this page" text comes from the About page, minus its cover banner.
$about_post = get_page_by_path( apply_filters( 'rda_about_slug', 'about' ) );
$about_html = '';
if ( $about_post ) {
	$about_raw = $about_post->post_content;
	if ( has_blocks( $about_raw ) ) {
		$about_raw = implode(
			'',
			array_map(
				'serialize_block',
				array_filter( parse_blocks( $about_raw ), fn( $b ) => ! in_array( $b['blockName'], array( 'core/cover', 'core/spacer' ), true ) )
			)
		);
	}
	$about_html = force_balance_tags( apply_filters( 'the_content', $about_raw ) );
}

// Filters.
$types = get_terms(
	array(
		'taxonomy'   => 'project_type',
		'hide_empty' => true,
	)
);
$types = is_wp_error( $types ) ? array() : $types;
$years = array_values( array_unique( array_filter( array_map( 'rda_project_year', $projects ) ) ) );
rsort( $years );
?>
<main id="main">

	<section class="hero" aria-label="<?php esc_attr_e( 'Projects sphere', 'rda-gallery' ); ?>">
		<div class="sphere" data-sphere>
			<div class="sphere__disc" aria-hidden="true"></div>
			<?php
			foreach ( $projects as $project ) :
				$src = rda_project_image_url( $project, 'medium' );
				if ( ! $src ) {
					continue;
				}
				?>
				<a class="sphere__item" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
					<img src="<?php echo esc_url( $src ); ?>" alt="" decoding="async" draggable="false">
					<span class="sphere__label"><?php echo esc_html( get_the_title( $project ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="about" id="about">
		<h2 class="about__title"><?php echo esc_html( apply_filters( 'rda_about_title', __( 'What is this page', 'rda-gallery' ) ) ); ?></h2>
		<div class="about__body">
			<?php echo $about_html; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered post content. ?>
		</div>
	</section>

	<section class="discover" id="discover">
		<h2 class="discover__title"><?php esc_html_e( 'Discover', 'rda-gallery' ); ?></h2>

		<div class="filterbar">
			<div class="filterbar__tabs" role="group" aria-label="<?php esc_attr_e( 'Project type', 'rda-gallery' ); ?>">
				<button type="button" class="filterbar__tab is-active" data-type="all" aria-pressed="true"><?php esc_html_e( 'All', 'rda-gallery' ); ?></button>
				<?php foreach ( $types as $type ) : ?>
					<button type="button" class="filterbar__tab" data-type="<?php echo esc_attr( $type->slug ); ?>" aria-pressed="false"><?php echo esc_html( $type->name ); ?></button>
				<?php endforeach; ?>
			</div>
			<div class="filterbar__more">
				<button type="button" class="filterbar__toggle" aria-expanded="false" aria-controls="rda-filter-panel"><?php esc_html_e( 'Filter', 'rda-gallery' ); ?><img class="filterbar__icon" src="<?php echo esc_url( get_template_directory_uri() . '/assets/icons/filter-alt.svg' ); ?>" width="24" height="24" alt=""></button>
				<div class="filterbar__panel" id="rda-filter-panel" hidden>
					<label class="filterbar__label" for="rda-year"><?php esc_html_e( 'Year', 'rda-gallery' ); ?></label>
					<select id="rda-year" class="filterbar__select">
						<option value="all"><?php esc_html_e( 'All years', 'rda-gallery' ); ?></option>
						<?php foreach ( $years as $year ) : ?>
							<option value="<?php echo esc_attr( $year ); ?>"><?php echo esc_html( $year ); ?></option>
						<?php endforeach; ?>
					</select>
					<label class="filterbar__label" for="rda-search"><?php esc_html_e( 'Search', 'rda-gallery' ); ?></label>
					<input id="rda-search" class="filterbar__search" type="search" placeholder="<?php esc_attr_e( 'Title or student', 'rda-gallery' ); ?>">
				</div>
			</div>
		</div>

		<ul class="grid" data-grid>
			<?php
			foreach ( $projects as $project ) :
				$ptypes   = rda_project_types( $project );
				$year     = rda_project_year( $project );
				$students = rda_project_students( $project );
				$label    = $ptypes ? implode( ', ', wp_list_pluck( $ptypes, 'name' ) ) : '';
				$search   = strtolower( get_the_title( $project ) . ' ' . $students );
				?>
				<li class="card"
					data-types="<?php echo esc_attr( implode( ' ', wp_list_pluck( $ptypes, 'slug' ) ) ); ?>"
					data-year="<?php echo esc_attr( $year ); ?>"
					data-search="<?php echo esc_attr( $search ); ?>">
					<a class="card__link" href="<?php echo esc_url( get_permalink( $project ) ); ?>">
						<div class="card__media">
							<?php echo rda_project_image_html( $project, 'medium_large', '(min-width: 1200px) 17vw, (min-width: 900px) 25vw, (min-width: 600px) 33vw, 50vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
						<p class="card__category"><?php echo esc_html( trim( $label . ( $label && $year ? ' · ' : '' ) . ( $year ? $year : '' ) ) ); ?></p>
						<h3 class="card__title"><?php echo esc_html( get_the_title( $project ) ); ?></h3>
						<p class="card__desc"><?php echo esc_html( rda_project_excerpt( $project ) ); ?></p>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="grid__empty" data-empty hidden><?php esc_html_e( 'No projects match this filter.', 'rda-gallery' ); ?></p>
	</section>

</main>
<?php
get_footer();
