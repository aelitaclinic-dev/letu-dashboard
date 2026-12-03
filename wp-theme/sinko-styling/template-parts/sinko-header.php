<?php
/**
 * Two-level site header (L’Oréal Professionnel architecture, SINKO STYLING brand).
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$home         = home_url( '/' );
$logo_png  = get_stylesheet_directory() . '/assets/images/logo-sinko-styling.png';
$logo_jpg  = get_stylesheet_directory() . '/assets/images/logo-sinko-styling.jpg';
$has_logo  = file_exists( $logo_png ) || file_exists( $logo_jpg );
$logo_url  = file_exists( $logo_png )
	? get_stylesheet_directory_uri() . '/assets/images/logo-sinko-styling.png'
	: get_stylesheet_directory_uri() . '/assets/images/logo-sinko-styling.jpg';

// Existing homepage sections until dedicated pages are published.
$link_products  = $shop_url;
$link_academy   = is_front_page() ? '#academy' : home_url( '/#academy' );
$link_partners  = is_front_page() ? '#partners' : home_url( '/#partners' );
// Dedicated /diagnostika/ page does not exist yet — reserved anchor, reported in stage notes.
$link_diagnostics = is_front_page() ? '#diagnostics' : home_url( '/#diagnostics' );

$current = '';
if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product() ) ) {
	$current = 'products';
}
?>
<header class="sinko-header" id="sinko-header" data-sticky>
	<div class="sinko-header__logo-row">
		<button
			class="sinko-header__icon-btn sinko-header__burger"
			id="sinko-burger"
			type="button"
			aria-expanded="false"
			aria-controls="sinko-nav"
			aria-label="<?php esc_attr_e( 'Открыть меню', 'sinko-styling' ); ?>"
		>
			<span class="sinko-header__burger-lines" aria-hidden="true"></span>
		</button>

		<div class="logo-slot">
			<a class="logo-slot__link" href="<?php echo esc_url( $home ); ?>" aria-label="SINKO STYLING">
				<?php if ( $has_logo ) : ?>
					<img
						class="logo-slot__img"
						src="<?php echo esc_url( $logo_url ); ?>"
						alt="SINKO STYLING"
						width="112"
						height="128"
						decoding="async"
					>
				<?php else : ?>
					<span class="logo-slot__fallback">
						<span class="logo-slot__fallback-mark">S</span>
						<span class="logo-slot__fallback-text">
							<strong>Sinko</strong>
							<small>STYLING</small>
						</span>
					</span>
				<?php endif; ?>
			</a>
		</div>

		<button
			class="sinko-header__icon-btn sinko-header__search-toggle"
			id="sinko-search-toggle-mobile"
			type="button"
			aria-expanded="false"
			aria-controls="sinko-search-panel"
			aria-label="<?php esc_attr_e( 'Открыть поиск', 'sinko-styling' ); ?>"
		>
			<svg class="sinko-header__search-icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"></circle>
				<path d="M16.5 16.5L21 21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
			</svg>
		</button>
	</div>

	<nav class="sinko-header__nav" id="sinko-nav" aria-label="<?php esc_attr_e( 'Основное меню', 'sinko-styling' ); ?>">
		<a class="sinko-header__link<?php echo 'products' === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $link_products ); ?>"><?php esc_html_e( 'Продукты', 'sinko-styling' ); ?></a>
		<a class="sinko-header__link" href="<?php echo esc_url( $link_academy ); ?>"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></a>
		<a class="sinko-header__link" href="<?php echo esc_url( $link_partners ); ?>"><?php esc_html_e( 'Сотрудничество', 'sinko-styling' ); ?></a>
		<a class="sinko-header__link" href="<?php echo esc_url( $link_diagnostics ); ?>"><?php esc_html_e( 'Диагностика', 'sinko-styling' ); ?></a>
		<button
			class="sinko-header__link sinko-header__search-link"
			id="sinko-search-toggle"
			type="button"
			aria-expanded="false"
			aria-controls="sinko-search-panel"
		>
			<svg class="sinko-header__search-icon" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
				<circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"></circle>
				<path d="M16.5 16.5L21 21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
			</svg>
			<span><?php esc_html_e( 'Поиск', 'sinko-styling' ); ?></span>
		</button>
	</nav>

	<div class="sinko-header__search-panel" id="sinko-search-panel" hidden>
		<form class="sinko-header__search-form" role="search" action="<?php echo esc_url( $home ); ?>" method="get">
			<label class="screen-reader-text" for="sinko-s"><?php esc_html_e( 'Поиск по сайту и товарам', 'sinko-styling' ); ?></label>
			<input
				id="sinko-s"
				class="sinko-header__search-input"
				name="s"
				type="search"
				placeholder="<?php esc_attr_e( 'Название, артикул или SKU…', 'sinko-styling' ); ?>"
				autocomplete="off"
				enterkeyhint="search"
			>
			<button class="sinko-header__search-submit" type="submit"><?php esc_html_e( 'Найти', 'sinko-styling' ); ?></button>
			<button class="sinko-header__search-close" id="sinko-search-close" type="button" aria-label="<?php esc_attr_e( 'Закрыть поиск', 'sinko-styling' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>
		</form>
	</div>
</header>
<div class="sinko-header-offset" aria-hidden="true"></div>
