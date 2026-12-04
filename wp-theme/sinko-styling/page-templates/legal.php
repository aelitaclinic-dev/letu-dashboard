<?php
/**
 * Template Name: Legal document
 * Simple legal page with SINKO header/footer.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'sinko-legal-page' ); ?>>
<?php wp_body_open(); ?>
<?php get_template_part( 'template-parts/sinko', 'header' ); ?>

<main class="sinko-legal-main">
	<div class="sinko-legal-wrap">
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	</div>
</main>

<?php
get_footer();
