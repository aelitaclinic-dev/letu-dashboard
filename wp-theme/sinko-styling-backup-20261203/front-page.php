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

$img  = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';
$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/css/home.css?ver=' . wp_get_theme()->get( 'Version' ) ); ?>">
</head>
<body <?php body_class( 'sinko-home' ); ?>>
<header class="header">
	<div class="wrap header-inner">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="logo-mark" aria-hidden="true">S</span>
			<span class="logo-words"><span>Sinko</span><small>STYLING</small></span>
		</a>
		<nav class="nav" id="nav" aria-label="<?php esc_attr_e( 'Основное меню', 'sinko-styling' ); ?>">
			<div class="drop" id="products-drop">
				<button class="drop-btn" type="button" aria-expanded="false" aria-controls="products-menu"><?php esc_html_e( 'Продукты', 'sinko-styling' ); ?></button>
				<div class="drop-panel" id="products-menu">
					<a href="#home-care"><?php esc_html_e( 'Домашний уход', 'sinko-styling' ); ?></a>
					<a href="#masters"><?php esc_html_e( 'Для мастеров', 'sinko-styling' ); ?></a>
					<a href="#care"><?php esc_html_e( 'По потребности волос', 'sinko-styling' ); ?></a>
				</div>
			</div>
			<a href="#academy"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></a>
			<a href="#partners"><?php esc_html_e( 'Сотрудничество', 'sinko-styling' ); ?></a>
		</nav>
		<form class="search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
			<label class="visually-hidden" for="s" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)"><?php esc_html_e( 'Поиск', 'sinko-styling' ); ?></label>
			<input id="s" name="s" type="search" placeholder="<?php esc_attr_e( 'Поиск', 'sinko-styling' ); ?>" autocomplete="off">
		</form>
		<button class="burger" id="burger" type="button" aria-expanded="false" aria-controls="nav"><?php esc_html_e( 'Меню', 'sinko-styling' ); ?></button>
	</div>
</header>

<section class="hero" aria-label="<?php esc_attr_e( 'Первый экран', 'sinko-styling' ); ?>">
	<img class="hero-photo" src="<?php echo esc_url( $img . 'hair-temporary.jpg' ); ?>" alt="<?php esc_attr_e( 'Гладкие волосы — баннер SINKO STYLING', 'sinko-styling' ); ?>">
	<div class="hero-shade"></div>
	<div class="wrap hero-grid">
		<div>
			<p class="kicker">SINKO STYLING</p>
			<h1><?php esc_html_e( 'Профессиональная косметика для волос', 'sinko-styling' ); ?></h1>
			<p class="lead"><?php esc_html_e( 'Домашний уход и салонные составы для мастеров, салонов и тех, кто выбирает профессиональный результат.', 'sinko-styling' ); ?></p>
			<a class="btn light" href="#catalog"><?php esc_html_e( 'Смотреть продукцию', 'sinko-styling' ); ?></a>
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
				<p class="lead" style="margin-bottom:0"><?php esc_html_e( 'Подключите форму Elementor / Fluent Forms с полями имя, телефон, город и роль — вебхук Битрикс24.', 'sinko-styling' ); ?></p>
			</div>
		</div>
	</section>
</main>

<footer class="footer">
	<div class="wrap footer-grid">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="logo-mark" aria-hidden="true">S</span>
			<span class="logo-words"><span>Sinko</span><small>STYLING</small></span>
		</a>
		<nav aria-label="<?php esc_attr_e( 'Нижнее меню', 'sinko-styling' ); ?>">
			<a href="#catalog"><?php esc_html_e( 'Продукция', 'sinko-styling' ); ?></a>
			<a href="#academy"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></a>
			<a href="#partners"><?php esc_html_e( 'Сотрудничество', 'sinko-styling' ); ?></a>
			<a href="#contacts"><?php esc_html_e( 'Контакты', 'sinko-styling' ); ?></a>
		</nav>
		<div id="contacts">
			<a href="tel:+79254920163">+7 (925) 492-01-63</a>
			<a href="mailto:prokerastase@yandex.ru">prokerastase@yandex.ru</a>
			<p class="fine"><?php esc_html_e( 'Контакты правятся в админке WordPress.', 'sinko-styling' ); ?></p>
		</div>
	</div>
</footer>

<script>
(() => {
  const burger = document.getElementById('burger');
  const nav = document.getElementById('nav');
  const drop = document.getElementById('products-drop');
  burger?.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    burger.setAttribute('aria-expanded', String(open));
  });
  drop?.querySelector('.drop-btn')?.addEventListener('click', () => {
    drop.classList.toggle('open');
  });
  // Hide static fallback cards when WooCommerce shortcode rendered products.
  const wc = document.querySelector('#catalog .woocommerce');
  const fb = document.getElementById('home-care-fallback');
  if (wc && wc.querySelector('.product') && fb) fb.style.display = 'none';
})();
</script>
<?php wp_footer(); ?>
</body>
</html>
<?php
