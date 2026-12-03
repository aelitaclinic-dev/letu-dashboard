<?php
/**
 * Site footer for templates that call get_footer().
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$education = function_exists( 'sinko_get_education_url' ) ? sinko_get_education_url() : home_url( '/education/' );
?>
<footer class="sinko-site-footer">
	<div class="sinko-site-footer__inner">
		<div>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">SINKO STYLING</a>
		</div>
		<nav aria-label="<?php esc_attr_e( 'Ссылки подвала', 'sinko-styling' ); ?>">
			<a href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Продукты', 'sinko-styling' ); ?></a>
			·
			<a href="<?php echo esc_url( $education ); ?>"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></a>
		</nav>
		<p><?php esc_html_e( 'Контакты и юридические тексты правятся в админке WordPress.', 'sinko-styling' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
