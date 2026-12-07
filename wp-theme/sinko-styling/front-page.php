<?php
/**
 * Homepage composition for SINKO STYLING (L'Oréal-like structure).
 * Editable later in Elementor; this template ships the approved first viewport.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$img    = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';
$shop   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$slides = function_exists( 'sinko_get_home_slides' ) ? sinko_get_home_slides() : array();
$partner_lead_status = isset( $_GET['partner_lead'] ) ? sanitize_text_field( wp_unslash( $_GET['partner_lead'] ) ) : '';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/css/home.css?ver=' . wp_get_theme()->get( 'Version' ) ); ?>">
</head>
<body <?php body_class( 'sinko-home sinko-has-custom-header' ); ?>>
<?php get_template_part( 'template-parts/sinko', 'header' ); ?>

<section class="hero hero-slider" id="sinko-hero-slider" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Баннер SINKO STYLING', 'sinko-styling' ); ?>">
	<div class="hero-slider__viewport">
		<?php foreach ( $slides as $index => $slide ) : ?>
			<?php
			$slide_layout    = isset( $slide['layout'] ) ? (string) $slide['layout'] : '';
			$slide_kicker    = isset( $slide['kicker'] ) ? (string) $slide['kicker'] : 'SINKO STYLING';
			$slide_subtitle  = isset( $slide['subtitle'] ) ? (string) $slide['subtitle'] : '';
			$slide_desc      = isset( $slide['description'] ) ? (string) $slide['description'] : '';
			$slide_mobile    = ! empty( $slide['image_mobile'] ) ? (string) $slide['image_mobile'] : (string) $slide['image'];
			$slide_cta_url   = ! empty( $slide['cta_url'] ) ? (string) $slide['cta_url'] : '';
			$slide_cta_label = ! empty( $slide['cta_label'] ) ? (string) $slide['cta_label'] : __( 'Подробнее', 'sinko-styling' );
			$is_argan        = ( 'argan' === $slide_layout );
			$is_keratin      = ( 'keratin' === $slide_layout );
			$is_color        = ( 'color' === $slide_layout );
			$is_rich         = ( $is_argan || $is_keratin || $is_color );
			$slide_mod       = $is_argan ? 'argan' : ( $is_keratin ? 'keratin' : ( $is_color ? 'color' : '' ) );
			$cta_dark        = ( $is_keratin || $is_color );
			$slide_image_alt = ! empty( $slide['image_alt'] ) ? (string) $slide['image_alt'] : (string) $slide['title'];
			?>
			<article
				class="hero-slide<?php echo 0 === $index ? ' is-active' : ''; ?><?php echo $slide_mod ? ' hero-slide--' . esc_attr( $slide_mod ) : ''; ?>"
				id="hero-slide-<?php echo esc_attr( $slide['id'] ); ?>"
				data-slide-index="<?php echo (int) $index; ?>"
				aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>"
				<?php echo 0 === $index ? '' : 'hidden'; ?>
			>
				<?php if ( $is_rich ) : ?>
					<picture class="hero-photo-picture">
						<source
							media="(min-width: 768px)"
							srcset="<?php echo esc_url( $slide['image'] ); ?>"
							width="<?php echo ( $is_keratin || $is_color ) ? '1905' : '1920'; ?>"
							height="<?php echo ( $is_keratin || $is_color ) ? '826' : '833'; ?>"
						>
						<img
							class="hero-photo"
							src="<?php echo esc_url( $slide_mobile ); ?>"
							alt="<?php echo esc_attr( $slide_image_alt ); ?>"
							style="object-position: <?php echo esc_attr( $slide['object_pos'] ); ?>"
							width="1019"
							height="1543"
							<?php echo 0 === $index ? '' : 'loading="lazy"'; ?>
							decoding="async"
						>
					</picture>
				<?php else : ?>
					<img
						class="hero-photo"
						src="<?php echo esc_url( $slide['image'] ); ?>"
						alt="<?php echo esc_attr( $slide_image_alt ); ?>"
						style="object-position: <?php echo esc_attr( $slide['object_pos'] ); ?>"
						width="2400"
						height="1030"
						<?php echo 0 === $index ? '' : 'loading="lazy"'; ?>
						decoding="async"
					>
				<?php endif; ?>
				<div class="hero-shade<?php echo $slide_mod ? ' hero-shade--' . esc_attr( $slide_mod ) : ''; ?>"></div>
				<div class="wrap hero-grid<?php echo $slide_mod ? ' hero-grid--' . esc_attr( $slide_mod ) : ''; ?>">
					<div class="hero-copy<?php echo $slide_mod ? ' hero-copy--' . esc_attr( $slide_mod ) : ''; ?>">
						<p class="kicker"><?php echo esc_html( $slide_kicker ); ?></p>
						<?php if ( $is_rich ) : ?>
							<?php if ( 0 === $index ) : ?>
								<h1 class="hero-title hero-title--desktop"><?php echo esc_html( $slide['title'] ); ?></h1>
								<p class="hero-title hero-title--mobile"><?php echo esc_html( $slide['title'] ); ?></p>
							<?php else : ?>
								<p class="hero-title hero-title--desktop"><?php echo esc_html( $slide['title'] ); ?></p>
								<p class="hero-title hero-title--mobile"><?php echo esc_html( $slide['title'] ); ?></p>
							<?php endif; ?>
							<?php if ( $slide_subtitle ) : ?>
								<p class="hero-subtitle"><?php echo esc_html( $slide_subtitle ); ?></p>
							<?php endif; ?>
							<?php if ( $slide_desc ) : ?>
								<p class="hero-description"><?php echo esc_html( $slide_desc ); ?></p>
							<?php endif; ?>
							<?php if ( $slide_cta_url ) : ?>
								<a
									class="hero-cta<?php echo $cta_dark ? ' hero-cta--dark' : ''; ?>"
									href="<?php echo esc_url( $slide_cta_url ); ?>"
								>
									<span><?php echo esc_html( $slide_cta_label ); ?></span>
									<svg class="hero-cta__arrow" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
										<path d="M5 12h12M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
									</svg>
								</a>
							<?php endif; ?>
						<?php elseif ( 0 === $index ) : ?>
							<h1 class="hero-title"><?php echo esc_html( $slide['title'] ); ?></h1>
						<?php else : ?>
							<p class="hero-title"><?php echo esc_html( $slide['title'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $slide['image_temp'] ) ) : ?>
							<p class="hero-temp-label"><?php esc_html_e( 'Временное фото', 'sinko-styling' ); ?></p>
						<?php endif; ?>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<div class="hero-thumbs" role="tablist" aria-label="<?php esc_attr_e( 'Слайды баннера', 'sinko-styling' ); ?>">
		<?php foreach ( $slides as $index => $slide ) : ?>
			<?php
			$thumb_fit   = ! empty( $slide['thumb_fit'] ) ? (string) $slide['thumb_fit'] : 'cover';
			$thumb_title = ! empty( $slide['thumb_label'] ) ? (string) $slide['thumb_label'] : (string) $slide['title'];
			?>
			<button
				class="hero-thumb<?php echo 0 === $index ? ' is-active' : ''; ?><?php echo ( 'contain' === $thumb_fit ) ? ' hero-thumb--contain' : ''; ?>"
				type="button"
				role="tab"
				aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
				aria-controls="hero-slide-<?php echo esc_attr( $slide['id'] ); ?>"
				data-slide-index="<?php echo (int) $index; ?>"
				data-label="<?php echo esc_attr( $thumb_title ); ?>"
				title="<?php echo esc_attr( $thumb_title ); ?>"
				aria-label="<?php echo esc_attr( $thumb_title ); ?>"
			>
				<span class="hero-thumb__image<?php echo ( 'contain' === $thumb_fit ) ? ' hero-thumb__image--contain' : ''; ?>">
					<img src="<?php echo esc_url( $slide['thumb'] ); ?>" alt="" width="80" height="80" decoding="async">
				</span>
				<span class="hero-thumb__dot" aria-hidden="true"></span>
				<span class="hero-thumb__label" aria-hidden="true"><?php echo esc_html( $thumb_title ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>
</section>

<section class="color-teaser" aria-label="<?php esc_attr_e( 'Продукты окрашивания', 'sinko-styling' ); ?>">
	<div class="wrap color-teaser__grid">
		<div class="color-teaser__left">
			<h2><?php esc_html_e( 'Профессиональные красители для волос', 'sinko-styling' ); ?></h2>
			<p><?php esc_html_e( 'Палитра профессиональных красителей SINKO STYLING для салонов', 'sinko-styling' ); ?></p>
			<a class="color-teaser__btn" href="<?php echo esc_url( home_url( '/product-category/okrasivanie-volos/' ) ); ?>"><?php esc_html_e( 'В каталог', 'sinko-styling' ); ?></a>
		</div>
		<div class="color-teaser__right" id="color-mini-slider">
			<?php
			$temp_products = array(
				array(
					'id'      => 'aurore',
					'image'   => $img . 'slide-sinko-9-easy-color-690x1056.jpg',
					'name'    => '[Aurore Blond]',
					'desc'    => 'Перманентный краситель · Натуральный блонд',
					'alt'     => 'Перманентный краситель для волос SINKO STYLING 9 Easy Color, тюбик 100 мл',
					'arrow'   => true,
					'url'     => home_url( '/product/kraska-dlya-volos-sinko-styling-9-easy-color/' ),
					'cta'     => 'Все продукты',
					'cta_url' => home_url( '/product-category/okrasivanie-volos/' ),
				),
				array(
					'id'    => 'portrait-platinum',
					'image' => $img . 'sinko-platinum-portrait-690x1608.jpg',
					'alt'   => 'Результат профессионального окрашивания волос SINKO STYLING — платиновое каре',
				),
				array(
					'id'      => 'aeo',
					'image'   => $img . 'slide-aeo-690x1056.jpg',
					'name'    => '[Australian Essential Oil]',
					'desc'    => 'Перманентный краситель с натуральными маслами макадамии, сладкого миндаля и оливы.',
					'alt'     => 'Перманентный краситель для волос SINKO STYLING Australian Essential Oil, тюбик 100 мл',
					'arrow'   => true,
					'url'     => home_url( '/product/kraska-dlya-volos-sinko-styling-australian-essential-oil/' ),
					'cta'     => 'Все продукты',
					'cta_url' => home_url( '/product-category/okrasivanie-volos/' ),
				),
				array(
					'id'    => 'portrait-brunette',
					'image' => $img . 'sinko-portrait-690x1608.webp',
					'alt'   => 'Результат профессионального окрашивания волос SINKO STYLING',
				),
				array(
					'id'      => 'ultra-vibrant',
					'image'   => $img . 'slide-sinko-ultra-vibrant-v2-690x1056.jpg',
					'name'    => '[Ultra Vibrant]',
					'desc'    => 'Яркая палитра для творчества и окрашивания',
					'alt'     => 'Крем-краска для волос SINKO STYLING Ultra Vibrant — semi permanent color',
					'arrow'   => true,
					'cta'     => 'Все продукты',
					'cta_url' => home_url( '/product-category/okrasivanie-volos/' ),
				),
				array(
					'id'    => 'portrait-vivid',
					'image' => $img . 'sinko-vivid-hair-portrait-690x1608.webp',
					'alt'   => 'Яркое профессиональное окрашивание волос SINKO STYLING',
				),
			);
			?>
			<div class="color-teaser__viewport">
				<div class="color-teaser__track">
					<?php foreach ( $temp_products as $temp_product ) : ?>
						<?php
						$card_id     = $temp_product['id'] ?? '';
						$is_aeo      = ( 'aeo' === $card_id );
						$is_aurore   = ( 'aurore' === $card_id );
						$is_uv       = ( 'ultra-vibrant' === $card_id );
						$is_portrait = ( 0 === strpos( $card_id, 'portrait' ) );
						$is_tube     = ( $is_aeo || $is_aurore || $is_uv );
						$show_arrow  = ! empty( $temp_product['arrow'] ) || $is_aeo;
						$card_class  = 'color-teaser__card';
						if ( $is_aeo ) {
							$card_class .= ' color-teaser__card--aeo';
						}
						if ( $is_aurore ) {
							$card_class .= ' color-teaser__card--aurore';
						}
						if ( $is_uv ) {
							$card_class .= ' color-teaser__card--uv';
						}
						if ( $is_portrait ) {
							$card_class .= ' color-teaser__card--portrait';
						}
						$img_alt = $temp_product['alt'] ?? ( $is_aeo ? 'SINKO STYLING Australian Essential Oil 9/11 — временное фото' : __( 'Временное фото', 'sinko-styling' ) );
						$title_url = $temp_product['url'] ?? '';
						?>
						<article class="<?php echo esc_attr( $card_class ); ?>">
							<div class="color-teaser__media">
								<img
									src="<?php echo esc_url( $temp_product['image'] ); ?>"
									alt="<?php echo esc_attr( $img_alt ); ?>"
									<?php if ( $is_portrait ) : ?>
										width="690"
										height="1608"
									<?php elseif ( $is_tube ) : ?>
										width="690"
										height="1056"
									<?php endif; ?>
									loading="lazy"
									decoding="async"
								>
							</div>
							<?php if ( ! $is_portrait ) : ?>
							<div class="color-teaser__caption">
								<p class="color-teaser__name">
									<?php if ( $show_arrow ) : ?>
										<span class="color-teaser__arrow" aria-hidden="true">→</span>
									<?php endif; ?>
									<?php if ( ! empty( $title_url ) ) : ?>
										<a class="color-teaser__title" href="<?php echo esc_url( $title_url ); ?>"><?php echo esc_html( $temp_product['name'] ); ?></a>
									<?php else : ?>
										<span class="color-teaser__title"><?php echo esc_html( $temp_product['name'] ); ?></span>
									<?php endif; ?>
								</p>
								<p class="color-teaser__desc"><?php echo esc_html( $temp_product['desc'] ); ?></p>
								<div class="color-teaser__cta-slot">
									<?php if ( ! empty( $temp_product['cta'] ) ) : ?>
										<?php if ( ! empty( $temp_product['cta_url'] ) ) : ?>
											<a class="color-teaser__shades" href="<?php echo esc_url( $temp_product['cta_url'] ); ?>"><?php echo esc_html( $temp_product['cta'] ); ?></a>
										<?php else : ?>
											<button type="button" class="color-teaser__shades" aria-disabled="true"><?php echo esc_html( $temp_product['cta'] ); ?></button>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</div>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="color-teaser__controls">
				<button type="button" class="color-teaser__nav" data-color-prev aria-label="<?php esc_attr_e( 'Предыдущие карточки', 'sinko-styling' ); ?>">←</button>
				<button type="button" class="color-teaser__nav" data-color-next aria-label="<?php esc_attr_e( 'Следующие карточки', 'sinko-styling' ); ?>">→</button>
				<span class="color-teaser__line" aria-hidden="true"></span>
				<div
					class="color-teaser__dots"
					data-color-dots
					role="tablist"
					aria-label="<?php esc_attr_e( 'Слайды продуктов окрашивания', 'sinko-styling' ); ?>"
					hidden
				></div>
			</div>
		</div>
	</div>
</section>

<main>
	<section class="section band" id="care">
		<div class="wrap">
			<p class="kicker"><?php esc_html_e( 'Подбор ухода', 'sinko-styling' ); ?></p>
			<h2><?php esc_html_e( 'Профессиональные решения для ваших волос', 'sinko-styling' ); ?></h2>
			<p class="lead"><?php esc_html_e( 'Выберите задачу — откроется подборка из каталога WooCommerce.', 'sinko-styling' ); ?></p>
			<div class="care-grid">
				<a class="care-card" href="<?php echo esc_url( $shop ); ?>"><strong><?php esc_html_e( 'Сухость', 'sinko-styling' ); ?></strong><span><?php esc_html_e( 'Питание и восстановление', 'sinko-styling' ); ?></span></a>
				<a class="care-card" href="<?php echo esc_url( $shop ); ?>"><strong><?php esc_html_e( 'Пушистость', 'sinko-styling' ); ?></strong><span><?php esc_html_e( 'Гладкость и контроль', 'sinko-styling' ); ?></span></a>
				<a class="care-card" href="<?php echo esc_url( $shop ); ?>"><strong><?php esc_html_e( 'Уход за блондом', 'sinko-styling' ); ?></strong><span><?php esc_html_e( 'Блеск и защита', 'sinko-styling' ); ?></span></a>
			</div>
		</div>
	</section>

	<section class="section" id="catalog">
		<div class="wrap">
			<div class="section-head">
				<div>
					<p class="kicker"><?php esc_html_e( 'Продукция', 'sinko-styling' ); ?></p>
					<h2><?php esc_html_e( 'С чего начать', 'sinko-styling' ); ?></h2>
				</div>
				<div class="jumps">
					<a href="#home-care"><?php esc_html_e( 'Уход', 'sinko-styling' ); ?></a>
					<a href="#masters"><?php esc_html_e( 'Для мастеров', 'sinko-styling' ); ?></a>
					<a href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Весь каталог', 'sinko-styling' ); ?></a>
				</div>
			</div>

			<?php if ( function_exists( 'woocommerce_content' ) ) : ?>
				<div class="group" id="home-care">
					<h3><?php esc_html_e( 'Домашний уход', 'sinko-styling' ); ?></h3>
					<?php echo do_shortcode( '[products limit="4" columns="4" category="domashnij-uhod,home-care" orderby="menu_order"]' ); ?>
				</div>
				<div class="group" id="masters" style="margin-top:48px">
					<h3><?php esc_html_e( 'Для мастеров', 'sinko-styling' ); ?></h3>
					<?php echo do_shortcode( '[products limit="4" columns="4" category="dlya-masterov,masters" orderby="menu_order"]' ); ?>
				</div>
			<?php endif; ?>

			<?php
			$fallback = array(
				array(
					'title' => 'Шампунь Moringa',
					'meta'  => '500 мл · глубокое очищение',
					'price' => '1 540 ₽',
					'img'   => 'moringa-500.jpg',
					'href'  => $shop,
				),
				array(
					'title' => 'Шампунь Argan',
					'meta'  => '500 мл · питание',
					'price' => '1 540 ₽',
					'img'   => 'argan-500.jpg',
					'href'  => $shop,
				),
				array(
					'title' => 'Спрей Tea Tree',
					'meta'  => '100 мл · несмываемый уход',
					'price' => '760 ₽',
					'img'   => 'tea-tree-100.jpg',
					'href'  => $shop,
				),
				array(
					'title' => 'FM FREE — кератин',
					'meta'  => '500 мл · Brazilian Keratin',
					'price' => '6 830 ₽',
					'img'   => 'fm-free-500.png',
					'href'  => $shop,
				),
			);
			?>
			<noscript></noscript>
			<div class="group sinko-fallback-grid" id="home-care-fallback" style="margin-top:28px">
				<div class="grid">
					<?php foreach ( $fallback as $item ) : ?>
						<article class="card">
							<a class="card-media" href="<?php echo esc_url( $item['href'] ); ?>">
								<img src="<?php echo esc_url( $img . $item['img'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>">
							</a>
							<h3><?php echo esc_html( $item['title'] ); ?></h3>
							<p class="vol"><?php echo esc_html( $item['meta'] ); ?></p>
							<p class="price"><?php echo esc_html( $item['price'] ); ?></p>
							<div class="card-actions"><a href="<?php echo esc_url( $item['href'] ); ?>"><?php esc_html_e( 'Подробнее', 'sinko-styling' ); ?></a></div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>

	<section class="section band" id="academy">
		<div class="wrap split">
			<div>
				<p class="kicker"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></p>
				<h2><?php esc_html_e( 'Академия SINKO STYLING', 'sinko-styling' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Практические курсы для мастеров по кератиновому выпрямлению, ботоксу, нанопластике и биозавивке.', 'sinko-styling' ); ?></p>
				<a class="btn" href="https://proestel.ru/courses/"><?php esc_html_e( 'Смотреть программы', 'sinko-styling' ); ?></a>
			</div>
			<div class="panel">
				<p class="kicker"><?php esc_html_e( 'Ведущий', 'sinko-styling' ); ?></p>
				<h3><?php esc_html_e( 'Валерий Романовский', 'sinko-styling' ); ?></h3>
				<ul class="courses">
					<li><?php esc_html_e( 'Кератиновое выпрямление', 'sinko-styling' ); ?></li>
					<li><?php esc_html_e( 'Ботокс', 'sinko-styling' ); ?></li>
					<li><?php esc_html_e( 'Нанопластика', 'sinko-styling' ); ?></li>
					<li><?php esc_html_e( 'Биозавивка', 'sinko-styling' ); ?></li>
				</ul>
			</div>
		</div>
	</section>

	<section class="section" id="partners">
		<div class="wrap split">
			<div>
				<p class="kicker"><?php esc_html_e( 'Сотрудничество', 'sinko-styling' ); ?></p>
				<h2><?php esc_html_e( 'Сотрудничество с SINKO STYLING', 'sinko-styling' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Оптовые условия для мастеров, салонов и магазинов. Заявка уходит в Битрикс24.', 'sinko-styling' ); ?></p>
				<a class="btn" href="#lead-form"><?php esc_html_e( 'Узнать оптовые условия', 'sinko-styling' ); ?></a>
			</div>
			<div class="panel" id="lead-form">
				<h3><?php esc_html_e( 'Форма заявки', 'sinko-styling' ); ?></h3>
				<p class="lead partner-lead__hint"><?php esc_html_e( 'Заполните форму, и мы отправим заявку в Битрикс24.', 'sinko-styling' ); ?></p>
				<?php if ( 'ok' === $partner_lead_status ) : ?>
					<p class="partner-lead__notice partner-lead__notice--ok"><?php esc_html_e( 'Спасибо! Заявка отправлена в Битрикс24.', 'sinko-styling' ); ?></p>
				<?php elseif ( 'saved' === $partner_lead_status ) : ?>
					<p class="partner-lead__notice partner-lead__notice--warn"><?php esc_html_e( 'Заявка сохранена, но не отправлена в Битрикс: проверьте webhook.', 'sinko-styling' ); ?></p>
				<?php elseif ( in_array( $partner_lead_status, array( 'empty', 'error' ), true ) ) : ?>
					<p class="partner-lead__notice partner-lead__notice--warn"><?php esc_html_e( 'Проверьте заполнение обязательных полей.', 'sinko-styling' ); ?></p>
				<?php endif; ?>
				<form class="partner-lead" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<input type="hidden" name="action" value="sinko_partnership_lead">
					<?php wp_nonce_field( 'sinko_partnership_lead', 'sinko_partnership_nonce' ); ?>
					<label>
						<span><?php esc_html_e( 'Имя*', 'sinko-styling' ); ?></span>
						<input type="text" name="sinko_first_name" required autocomplete="given-name">
					</label>
					<label>
						<span><?php esc_html_e( 'Фамилия*', 'sinko-styling' ); ?></span>
						<input type="text" name="sinko_last_name" required autocomplete="family-name">
					</label>
					<label>
						<span><?php esc_html_e( 'Контактный телефон*', 'sinko-styling' ); ?></span>
						<input type="tel" name="sinko_phone" required autocomplete="tel">
					</label>
					<label>
						<span><?php esc_html_e( 'Электронный адрес*', 'sinko-styling' ); ?></span>
						<input type="email" name="sinko_email" required autocomplete="email">
					</label>
					<label>
						<span><?php esc_html_e( 'Город', 'sinko-styling' ); ?></span>
						<input type="text" name="sinko_city" autocomplete="address-level2">
					</label>
					<label>
						<span><?php esc_html_e( 'Роль (мастер / салон / магазин)', 'sinko-styling' ); ?></span>
						<input type="text" name="sinko_role" autocomplete="organization-title">
					</label>
					<button type="submit" class="btn partner-lead__submit"><?php esc_html_e( 'Отправить заявку', 'sinko-styling' ); ?></button>
				</form>
			</div>
		</div>
	</section>
</main>

<script>
(() => {
  // Hide static fallback cards when WooCommerce shortcode rendered products.
  const wc = document.querySelector('#catalog .woocommerce');
  const fb = document.getElementById('home-care-fallback');
  if (wc && wc.querySelector('.product') && fb) fb.style.display = 'none';
})();
</script>
<?php
get_footer();
