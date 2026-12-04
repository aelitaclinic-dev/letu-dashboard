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

$link_academy  = function_exists( 'sinko_get_education_url' ) ? sinko_get_education_url() : home_url( '/education/' );
$link_partners = is_front_page() ? '#partners' : home_url( '/#partners' );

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

$color_sections = array(
	array(
		'id'    => 'pro-products',
		'title' => 'Продукты для профессионалов',
		'arrow' => true,
		'items' => array(
			'Permanent Hair Color',
			'Semi-Permanent Hair Color',
			'Oxidant Developer',
			'Dust-Free Bleaching Powder',
			'Lightening Paste',
		),
	),
);

$reconstruction_items = array(
	'Горячая реконструкция и кератиновое выпрямление',
	'Холодная реконструкция волос',
	'Ботокс для волос',
	'Химическое выпрямление волос',
	'Биозавивка и перманентная завивка',
);

/**
 * Render one mega-menu block.
 *
 * @param string            $mega_id   Root element id.
 * @param string            $toggle_id Toggle button id.
 * @param string            $panel_id  Panel id.
 * @param string            $label     Top-nav label.
 * @param string            $heading   Panel heading.
 * @param string            $default   Default section id.
 * @param array<int, array> $sections  Sections for two-column layout.
 * @param string            $tablist   Aria label for left column.
 * @param string            $layout    `columns` or `list`.
 * @param array<int, string> $list_items Flat items for `list` layout.
 */
$sinko_render_mega = static function ( $mega_id, $toggle_id, $panel_id, $label, $heading, $default, $sections, $tablist, $layout = 'columns', $list_items = array() ) {
	?>
	<div class="sinko-mega" id="<?php echo esc_attr( $mega_id ); ?>" data-default-section="<?php echo esc_attr( $default ); ?>">
		<button
			class="sinko-header__link sinko-mega__toggle"
			id="<?php echo esc_attr( $toggle_id ); ?>"
			type="button"
			aria-expanded="false"
			aria-controls="<?php echo esc_attr( $panel_id ); ?>"
			aria-haspopup="true"
		>
			<span><?php echo esc_html( $label ); ?></span>
		</button>

		<div class="sinko-mega__panel" id="<?php echo esc_attr( $panel_id ); ?>" hidden>
			<div class="sinko-mega__inner<?php echo 'list' === $layout ? ' sinko-mega__inner--list' : ''; ?>">
				<p class="sinko-mega__heading"><?php echo esc_html( $heading ); ?></p>
				<?php if ( 'list' === $layout ) : ?>
					<ul class="sinko-mega__list sinko-mega__list--primary">
						<?php foreach ( $list_items as $item_label ) : ?>
							<li>
								<span class="sinko-mega__stub" tabindex="0"><?php echo esc_html( $item_label ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<div class="sinko-mega__columns">
						<div class="sinko-mega__sidebar" role="tablist" aria-label="<?php echo esc_attr( $tablist ); ?>">
							<?php foreach ( $sections as $index => $section ) : ?>
								<?php $is_default = 0 === $index; ?>
								<button
									class="sinko-mega__section<?php echo $is_default ? ' is-active' : ''; ?>"
									type="button"
									role="tab"
									id="<?php echo esc_attr( $mega_id ); ?>-tab-<?php echo esc_attr( $section['id'] ); ?>"
									aria-selected="<?php echo $is_default ? 'true' : 'false'; ?>"
									aria-controls="<?php echo esc_attr( $mega_id ); ?>-pane-<?php echo esc_attr( $section['id'] ); ?>"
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
							<?php foreach ( $sections as $index => $section ) : ?>
								<?php $is_default = 0 === $index; ?>
								<div
									class="sinko-mega__pane<?php echo $is_default ? ' is-active' : ''; ?>"
									id="<?php echo esc_attr( $mega_id ); ?>-pane-<?php echo esc_attr( $section['id'] ); ?>"
									role="tabpanel"
									aria-labelledby="<?php echo esc_attr( $mega_id ); ?>-tab-<?php echo esc_attr( $section['id'] ); ?>"
									data-section="<?php echo esc_attr( $section['id'] ); ?>"
									<?php echo $is_default ? '' : 'hidden'; ?>
								>
									<?php if ( ! empty( $section['items'] ) ) : ?>
										<ul class="sinko-mega__list">
											<?php foreach ( $section['items'] as $item_label ) : ?>
												<li>
													<span class="sinko-mega__stub" tabindex="0"><?php echo esc_html( $item_label ); ?></span>
												</li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
};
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
		<?php
		$sinko_render_mega(
			'sinko-mega-care',
			'sinko-care-toggle',
			'sinko-mega-care-panel',
			__( 'Уход за волосами', 'sinko-styling' ),
			__( 'Уход за волосами', 'sinko-styling' ),
			'type',
			$care_sections,
			__( 'Разделы ухода', 'sinko-styling' )
		);

		$sinko_render_mega(
			'sinko-mega-color',
			'sinko-color-toggle',
			'sinko-mega-color-panel',
			__( 'Окрашивание', 'sinko-styling' ),
			__( 'Окрашивание', 'sinko-styling' ),
			'pro-products',
			$color_sections,
			__( 'Разделы окрашивания', 'sinko-styling' )
		);

		$sinko_render_mega(
			'sinko-mega-reconstruction',
			'sinko-reconstruction-toggle',
			'sinko-mega-reconstruction-panel',
			__( 'Реконструкция волос', 'sinko-styling' ),
			__( 'Реконструкция волос', 'sinko-styling' ),
			'',
			array(),
			'',
			'list',
			$reconstruction_items
		);
		?>

		<a class="sinko-header__link<?php echo 'academy' === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $link_academy ); ?>"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></a>
		<a class="sinko-header__link" href="<?php echo esc_url( $link_partners ); ?>"><?php esc_html_e( 'Сотрудничество', 'sinko-styling' ); ?></a>
		<span class="sinko-header__link sinko-header__link--label" id="sinko-about-label" role="text">
			<span><?php esc_html_e( 'О бренде', 'sinko-styling' ); ?></span>
		</span>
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
