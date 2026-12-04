<?php
/**
 * Two-level site header (L’Oréal Professionnel architecture, SINKO STYLING brand).
 *
 * Global template part: get_template_part( 'template-parts/sinko', 'header' )
 * from header.php / front-page.php — applies site-wide.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$home     = home_url( '/' );
$logo_png = get_stylesheet_directory() . '/assets/images/logo-sinko-styling.png';
$logo_jpg = get_stylesheet_directory() . '/assets/images/logo-sinko-styling.jpg';
$has_logo = file_exists( $logo_png ) || file_exists( $logo_jpg );
$logo_url = file_exists( $logo_png )
	? get_stylesheet_directory_uri() . '/assets/images/logo-sinko-styling.png'
	: get_stylesheet_directory_uri() . '/assets/images/logo-sinko-styling.jpg';

$link_academy     = function_exists( 'sinko_get_education_url' ) ? sinko_get_education_url() : home_url( '/education/' );
$link_partners    = is_front_page() ? '#partners' : home_url( '/#partners' );
$link_diagnostics = is_front_page() ? '#diagnostics' : home_url( '/#diagnostics' );

$current = '';
if ( is_page_template( 'page-templates/academy.php' ) || is_page( 'education' ) ) {
	$current = 'academy';
}

$care_sections = array(
	array(
		'id'     => 'type',
		'title'  => 'Тип продукта',
		'arrow'  => true,
		'items'  => array(
			'Шампунь',
			'Кондиционер',
			'Маска',
			'Сыворотка',
			'Спрей',
			'Масло',
			'Крем',
			'Термозащита',
			'Несмываемый уход',
			'Пре-шампунь',
			'Крем-уход',
			'Рефилы',
		),
	),
	array(
		'id'    => 'gamma',
		'title' => 'Гамма',
		'arrow' => true,
		'items' => array(
			'Scalp Care',
			'Tea Tree',
			'Mint',
			'Ginger',
			'Moringa',
			'Argan Oil',
			'Macadamia',
			'Silver',
			'Bond Repair Complex and Collagen',
			'Natural Energy Boost Cream',
			'Glycoprotein',
			'18 Amino Acid Treatment',
			'Brazilian Keratin',
		),
	),
	array(
		'id'    => 'innovations',
		'title' => 'Последние инновации',
		'arrow' => true,
		'items' => array(),
	),
	array(
		'id'    => 'salon-services',
		'title' => 'Услуги в салонах',
		'arrow' => false,
		'items' => array(),
	),
	array(
		'id'    => 'find-salon',
		'title' => 'Найти салон',
		'arrow' => false,
		'items' => array(),
	),
);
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
		<div class="sinko-mega" id="sinko-mega" data-default-section="type">
			<button
				class="sinko-header__link sinko-mega__toggle"
				id="sinko-care-toggle"
				type="button"
				aria-expanded="false"
				aria-controls="sinko-mega-panel"
				aria-haspopup="true"
			>
				<span><?php esc_html_e( 'Уход за волосами', 'sinko-styling' ); ?></span>
			</button>

			<div class="sinko-mega__panel" id="sinko-mega-panel" hidden>
				<div class="sinko-mega__inner">
					<p class="sinko-mega__heading"><?php esc_html_e( 'Уход за волосами', 'sinko-styling' ); ?></p>
					<div class="sinko-mega__columns">
						<div class="sinko-mega__sidebar" role="tablist" aria-label="<?php esc_attr_e( 'Разделы ухода', 'sinko-styling' ); ?>">
							<?php foreach ( $care_sections as $index => $section ) : ?>
								<?php $is_default = 0 === $index; ?>
								<button
									class="sinko-mega__section<?php echo $is_default ? ' is-active' : ''; ?>"
									type="button"
									role="tab"
									id="sinko-mega-tab-<?php echo esc_attr( $section['id'] ); ?>"
									aria-selected="<?php echo $is_default ? 'true' : 'false'; ?>"
									aria-controls="sinko-mega-panel-<?php echo esc_attr( $section['id'] ); ?>"
									data-section="<?php echo esc_attr( $section['id'] ); ?>"
								>
									<span><?php echo esc_html( $section['title'] ); ?></span>
									<?php if ( ! empty( $section['arrow'] ) ) : ?>
										<span class="sinko-mega__chevron" aria-hidden="true"></span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>

						<div class="sinko-mega__content">
							<?php foreach ( $care_sections as $index => $section ) : ?>
								<?php $is_default = 0 === $index; ?>
								<div
									class="sinko-mega__pane<?php echo $is_default ? ' is-active' : ''; ?>"
									id="sinko-mega-panel-<?php echo esc_attr( $section['id'] ); ?>"
									role="tabpanel"
									aria-labelledby="sinko-mega-tab-<?php echo esc_attr( $section['id'] ); ?>"
									data-section="<?php echo esc_attr( $section['id'] ); ?>"
									<?php echo $is_default ? '' : 'hidden'; ?>
								>
									<?php if ( ! empty( $section['items'] ) ) : ?>
										<ul class="sinko-mega__list">
											<?php foreach ( $section['items'] as $label ) : ?>
												<li>
													<span class="sinko-mega__stub" tabindex="0"><?php echo esc_html( $label ); ?></span>
												</li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>
		</div>

		<a class="sinko-header__link<?php echo 'academy' === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $link_academy ); ?>"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></a>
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
