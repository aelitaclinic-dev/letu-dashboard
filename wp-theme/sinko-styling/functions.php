<?php
/**
 * SINKO STYLING — child theme helpers.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_stylesheet_directory() . '/inc/mega-menu.php';
require_once get_stylesheet_directory() . '/inc/academy.php';
require_once get_stylesheet_directory() . '/inc/home-slider.php';
require_once get_stylesheet_directory() . '/inc/footer-data.php';
require_once get_stylesheet_directory() . '/inc/legal-pages.php';
require_once get_stylesheet_directory() . '/inc/footer-capture.php';
require_once get_stylesheet_directory() . '/inc/partnership-capture.php';

/**
 * Google Search Console verification fallback when mu-plugins are not deployed.
 * Prefer wp-theme/mu-plugins/sinko-google-site-verification.php on the server.
 */
add_action(
	'wp_head',
	static function () {
		if ( function_exists( 'sinko_google_site_verification_meta' ) ) {
			return;
		}
		echo '<meta name="google-site-verification" content="gP5txqbUlBlGF9avpowVXIvTCmUdbFEA69rTrnyUCao" />' . "\n";
	},
	1
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$theme_version = wp_get_theme()->get( 'Version' );

		wp_enqueue_style(
			'hello-elementor-parent',
			get_template_directory_uri() . '/style.css',
			array(),
			wp_get_theme( 'hello-elementor' )->get( 'Version' )
		);

		wp_enqueue_style(
			'sinko-styling',
			get_stylesheet_uri(),
			array( 'hello-elementor-parent' ),
			$theme_version
		);

		// Body/UI font for the rest of the site.
		wp_enqueue_style(
			'sinko-manrope',
			'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap',
			array(),
			null
		);

		// Header navigation font (Montserrat). display=swap avoids blocking render.
		wp_enqueue_style(
			'sinko-montserrat',
			'https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700&display=swap',
			array(),
			null
		);

		wp_enqueue_script(
			'sinko-header',
			get_stylesheet_directory_uri() . '/assets/js/header.js',
			array(),
			$theme_version,
			true
		);

		wp_enqueue_script(
			'sinko-footer',
			get_stylesheet_directory_uri() . '/assets/js/footer.js',
			array(),
			$theme_version,
			true
		);

		wp_enqueue_style(
			'sinko-footer',
			get_stylesheet_directory_uri() . '/assets/css/footer.css',
			array( 'sinko-styling', 'sinko-manrope' ),
			$theme_version
		);

		$is_legal = is_page_template( 'page-templates/legal.php' )
			|| is_page( array( 'privacy-policy', 'terms' ) );
		if ( $is_legal ) {
			wp_enqueue_style(
				'sinko-legal',
				get_stylesheet_directory_uri() . '/assets/css/legal.css',
				array( 'sinko-styling', 'sinko-manrope', 'sinko-montserrat' ),
				$theme_version
			);
		}

		if ( is_front_page() ) {
			wp_enqueue_style(
				'sinko-home',
				get_stylesheet_directory_uri() . '/assets/css/home.css',
				array( 'sinko-styling', 'sinko-manrope' ),
				$theme_version
			);
			wp_enqueue_script(
				'sinko-home',
				get_stylesheet_directory_uri() . '/assets/js/home.js',
				array(),
				$theme_version,
				true
			);
		}

	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$theme_version = wp_get_theme()->get( 'Version' );
		$is_academy    = is_page_template( 'page-templates/academy.php' ) || is_page( 'education' );
		if ( ! $is_academy ) {
			return;
		}

		wp_enqueue_style(
			'sinko-academy',
			get_stylesheet_directory_uri() . '/assets/css/academy.css',
			array( 'sinko-styling', 'sinko-manrope', 'sinko-header' ),
			$theme_version
		);
		wp_enqueue_script(
			'sinko-academy',
			get_stylesheet_directory_uri() . '/assets/js/academy.js',
			array(),
			$theme_version,
			true
		);
	},
	45
);

/**
 * Load header CSS after Hello Elementor theme styles so button resets win.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$theme_version = wp_get_theme()->get( 'Version' );
		$deps          = array( 'sinko-styling', 'sinko-montserrat' );
		foreach ( array( 'hello-elementor', 'hello-elementor-theme-style', 'hello-elementor-header-footer' ) as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) || wp_style_is( $handle, 'enqueued' ) ) {
				$deps[] = $handle;
			}
		}

		wp_enqueue_style(
			'sinko-header',
			get_stylesheet_directory_uri() . '/assets/css/header.css',
			$deps,
			$theme_version
		);
	},
	40
);

/**
 * Include products (and SKU when available) in site search results.
 */
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$types = array( 'post', 'page' );
		if ( post_type_exists( 'product' ) ) {
			$types[] = 'product';
		}
		$query->set( 'post_type', $types );
	}
);

/**
 * Soft SKU / article match for WooCommerce product search.
 */
add_filter(
	'posts_search',
	function ( $search, $query ) {
		global $wpdb;

		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return $search;
		}

		$term = $query->get( 's' );
		if ( ! is_string( $term ) || '' === trim( $term ) || ! post_type_exists( 'product' ) ) {
			return $search;
		}

		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$sku_sql = $wpdb->prepare(
			" OR ({$wpdb->posts}.post_type = 'product' AND EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm
				WHERE pm.post_id = {$wpdb->posts}.ID
				AND pm.meta_key = '_sku'
				AND pm.meta_value LIKE %s
			))",
			$like
		);

		if ( $search ) {
			$search = preg_replace( '/\)$/', $sku_sql . ')', $search, 1 );
		}

		return $search;
	},
	10,
	2
);

/**
 * Square product thumbnails for catalog cards.
 */
add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'woocommerce' );
		add_image_size( 'sinko-product', 800, 800, true );
	}
);

/**
 * Product tabs: Описание / Инструкция / Состав.
 */
add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		$tabs['description']['title'] = __( 'Описание', 'sinko-styling' );
		$tabs['description']['priority'] = 10;

		global $product;
		$howto = '';
		$inci  = '';
		if ( $product ) {
			$howto = get_post_meta( $product->get_id(), '_sinko_howto', true );
			if ( ! $howto ) {
				$howto = $product->get_attribute( 'instrukciya' );
			}
			$inci = get_post_meta( $product->get_id(), '_sinko_inci', true );
			if ( ! $inci ) {
				$inci = $product->get_attribute( 'sostav' );
			}
		}
		if ( $howto ) {
			$tabs['sinko_howto'] = array(
				'title'    => __( 'Инструкция', 'sinko-styling' ),
				'priority' => 20,
				'callback' => 'sinko_render_howto_tab',
			);
		}
		if ( $inci ) {
			$tabs['sinko_inci'] = array(
				'title'    => __( 'Состав', 'sinko-styling' ),
				'priority' => 30,
				'callback' => 'sinko_render_inci_tab',
			);
		}

		unset( $tabs['additional_information'] );
		return $tabs;
	}
);

/**
 * Instruction content from product meta `_sinko_howto` or attribute `pa_instrukciya`.
 */
function sinko_render_howto_tab() {
	global $product;
	if ( ! $product ) {
		return;
	}

	$content = get_post_meta( $product->get_id(), '_sinko_howto', true );
	if ( ! $content ) {
		$content = $product->get_attribute( 'instrukciya' );
	}

	echo '<h2>' . esc_html__( 'Инструкция', 'sinko-styling' ) . '</h2>';
	if ( $content ) {
		echo wp_kses_post( wpautop( $content ) );
	} else {
		echo '<p>' . esc_html__( 'Добавьте инструкцию в карточке товара: произвольное поле _sinko_howto.', 'sinko-styling' ) . '</p>';
	}
}

/**
 * INCI/composition from `_sinko_inci` or attribute.
 */
function sinko_render_inci_tab() {
	global $product;
	if ( ! $product ) {
		return;
	}

	$content = get_post_meta( $product->get_id(), '_sinko_inci', true );
	if ( ! $content ) {
		$content = $product->get_attribute( 'sostav' );
	}

	echo '<h2>' . esc_html__( 'Состав', 'sinko-styling' ) . '</h2>';
	if ( $content ) {
		echo wp_kses_post( wpautop( $content ) );
	} else {
		echo '<p>' . esc_html__( 'Добавьте состав в карточке товара: произвольное поле _sinko_inci.', 'sinko-styling' ) . '</p>';
	}
}

/**
 * Volume / purpose / SKU strip under title.
 */
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product ) {
			return;
		}

		$volume  = $product->get_attribute( 'obem' );
		$purpose = $product->get_attribute( 'naznachenie' );
		$sku     = $product->get_sku();

		if ( ! $volume && ! $purpose && ! $sku ) {
			return;
		}

		echo '<div class="sinko-product-meta">';
		if ( $volume ) {
			echo '<div class="item"><span class="label">' . esc_html__( 'Объём', 'sinko-styling' ) . '</span><strong>' . esc_html( $volume ) . '</strong></div>';
		}
		if ( $purpose ) {
			echo '<div class="item"><span class="label">' . esc_html__( 'Назначение', 'sinko-styling' ) . '</span><strong>' . esc_html( $purpose ) . '</strong></div>';
		}
		if ( $sku ) {
			echo '<div class="item"><span class="label">' . esc_html__( 'Артикул', 'sinko-styling' ) . '</span><strong>' . esc_html( $sku ) . '</strong></div>';
		}
		echo '</div>';
	},
	6
);

/**
 * Custom fields visible in admin product data.
 */
add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_sinko_howto',
				'label'       => __( 'Инструкция (SINKO)', 'sinko-styling' ),
				'desc_tip'    => true,
				'description' => __( 'Текст вкладки «Инструкция» на карточке товара.', 'sinko-styling' ),
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_sinko_inci',
				'label'       => __( 'Состав / INCI (SINKO)', 'sinko-styling' ),
				'desc_tip'    => true,
				'description' => __( 'Текст вкладки «Состав» на карточке товара.', 'sinko-styling' ),
			)
		);
	}
);

add_action(
	'woocommerce_process_product_meta',
	function ( $post_id ) {
		if ( isset( $_POST['_sinko_howto'] ) ) {
			update_post_meta( $post_id, '_sinko_howto', wp_kses_post( wp_unslash( $_POST['_sinko_howto'] ) ) );
		}
		if ( isset( $_POST['_sinko_inci'] ) ) {
			update_post_meta( $post_id, '_sinko_inci', wp_kses_post( wp_unslash( $_POST['_sinko_inci'] ) ) );
		}
	}
);

/**
 * Shop catalog: category filter, stock line, and the buy button.
 * Checkout stays honest until shipping and payment are connected.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$css = '
@media (max-width: 900px) {
  .sinko-header.is-nav-open .sinko-header__search-link { display: inline-flex !important; }
}
.sinko-shop-cats{display:flex;flex-wrap:wrap;gap:8px 16px;margin:0 0 18px}
.sinko-shop-cats__link{color:#111;text-decoration:none;font-size:14px;font-weight:600;line-height:1.3}
.sinko-shop-cats__link.is-current{border-bottom:2px solid #111}
.sinko-stock{margin:4px 0 0;font-size:13px;line-height:1.3;color:#3d3d3d}
.sinko-stock--out{color:#8a3b2b}
';
		wp_add_inline_style( 'sinko-styling', $css );
	},
	30
);

add_action( 'woocommerce_before_shop_loop', 'sinko_shop_category_nav', 12 );

function sinko_shop_category_nav() {
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_category() ) ) {
		return;
	}

	$exclude = get_term_by( 'slug', 'misc', 'product_cat' );
	$terms   = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => $exclude ? array( (int) $exclude->term_id ) : array(),
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}

	$children = array();
	foreach ( $terms as $term ) {
		$children[ (int) $term->parent ][] = $term;
	}

	$current = is_product_category() ? (int) get_queried_object_id() : 0;
	$shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

	echo '<nav class="sinko-shop-cats" aria-label="' . esc_attr__( 'Категории магазина', 'sinko-styling' ) . '">';
	echo '<a class="sinko-shop-cats__link' . ( is_shop() ? ' is-current' : '' ) . '" href="' . esc_url( $shop ) . '">' . esc_html__( 'Все товары', 'sinko-styling' ) . '</a>';

	$walk = function ( $parent ) use ( &$walk, $children, $current ) {
		foreach ( $children[ $parent ] ?? array() as $term ) {
			$class = 'sinko-shop-cats__link' . ( (int) $term->term_id === $current ? ' is-current' : '' );
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
			if ( ! empty( $children[ (int) $term->term_id ] ) ) {
				$walk( (int) $term->term_id );
			}
		}
	};
	$walk( 0 );
	echo '</nav>';
}

add_action( 'woocommerce_after_shop_loop_item', 'sinko_shop_loop_stock', 9 );

function sinko_shop_loop_stock() {
	global $product;
	if ( ! $product ) {
		return;
	}
	if ( ! $product->is_in_stock() ) {
		echo '<p class="sinko-stock sinko-stock--out">' . esc_html__( 'Нет в наличии', 'sinko-styling' ) . '</p>';
		return;
	}
	$qty = $product->managing_stock() ? $product->get_stock_quantity() : null;
	if ( null !== $qty ) {
		echo '<p class="sinko-stock">' . esc_html( sprintf( __( 'В наличии: %d шт.', 'sinko-styling' ), (int) $qty ) ) . '</p>';
		return;
	}
	echo '<p class="sinko-stock">' . esc_html__( 'В наличии', 'sinko-styling' ) . '</p>';
}

add_filter(
	'woocommerce_product_add_to_cart_text',
	function ( $text, $product ) {
		if ( $product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			return __( 'Купить', 'sinko-styling' );
		}
		return $text;
	},
	10,
	2
);

add_filter(
	'woocommerce_product_single_add_to_cart_text',
	function ( $text, $product ) {
		if ( $product && $product->is_purchasable() && $product->is_in_stock() ) {
			return __( 'Купить', 'sinko-styling' );
		}
		return $text;
	},
	10,
	2
);

function sinko_shop_order_note() {
	static $shown = false;
	if ( $shown ) {
		return;
	}
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return;
	}
	if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->is_empty() && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		return;
	}
	$shown = true;
	echo '<div class="woocommerce-info sinko-shop-note">' . wp_kses(
		sprintf(
			'Оплата и доставка на сайте пока не подключены, поэтому заказ здесь нельзя завершить. Корзина сохраняет выбранные товары. Чтобы купить, оставьте заявку через <a href="%s">форму на главной странице</a>.',
			esc_url( home_url( '/#partners' ) )
		),
		array( 'a' => array( 'href' => array() ) )
	) . '</div>';
}

add_action( 'woocommerce_before_cart', 'sinko_shop_order_note', 5 );
add_action( 'woocommerce_before_checkout_form', 'sinko_shop_order_note', 5 );

add_filter(
	'render_block',
	function ( $content, $block ) {
		if ( empty( $block['blockName'] ) || ! in_array( $block['blockName'], array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
			return $content;
		}
		if ( 'woocommerce/cart' === $block['blockName'] && function_exists( 'WC' ) && WC()->cart && WC()->cart->is_empty() ) {
			return $content;
		}
		ob_start();
		sinko_shop_order_note();
		return ob_get_clean() . $content;
	},
	10,
	2
);

/**
 * Product / term SEO helpers.
 * Site uses custom `_sinko_seo_*` meta (no Yoast/Rank Math installed).
 * Visible H1 stays the full product or category name.
 */
function sinko_product_seo_value( $key ) {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return '';
	}
	$value = get_post_meta( get_queried_object_id(), $key, true );
	return is_string( $value ) ? trim( $value ) : '';
}

function sinko_term_seo_value( $key ) {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return '';
	}
	$term = get_queried_object();
	if ( ! $term || empty( $term->term_id ) ) {
		return '';
	}
	$value = get_term_meta( (int) $term->term_id, $key, true );
	return is_string( $value ) ? trim( $value ) : '';
}

add_filter(
	'document_title_parts',
	function ( $parts ) {
		$title = sinko_product_seo_value( '_sinko_seo_title' );
		if ( ! $title ) {
			$title = sinko_term_seo_value( '_sinko_seo_title' );
		}
		if ( $title ) {
			$parts['title'] = $title;
		}
		return $parts;
	},
	20
);

add_filter(
	'hello_elementor_description_meta_tag',
	function ( $enabled ) {
		if ( sinko_product_seo_value( '_sinko_seo_description' ) || sinko_term_seo_value( '_sinko_seo_description' ) ) {
			return false;
		}
		return $enabled;
	}
);

add_action(
	'wp_head',
	function () {
		// Ensure product category archives expose a self-canonical when WC/theme omit it.
		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$term = get_queried_object();
			if ( $term && ! empty( $term->term_id ) ) {
				$canonical = get_term_link( $term );
				if ( ! is_wp_error( $canonical ) ) {
					echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
				}
			}
		}

		$description = sinko_product_seo_value( '_sinko_seo_description' );
		$title       = sinko_product_seo_value( '_sinko_seo_title' );
		$og_type     = 'product';
		$url         = '';
		$image       = '';
		$price       = '';

		if ( $description || $title ) {
			if ( ! $title ) {
				$title = get_the_title();
			}
			$url     = get_permalink();
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
			if ( $product ) {
				$image_id = $product->get_image_id();
				$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
				$price    = $product->get_price();
			}
		} else {
			$description = sinko_term_seo_value( '_sinko_seo_description' );
			$title       = sinko_term_seo_value( '_sinko_seo_title' );
			if ( ! $description && ! $title ) {
				return;
			}
			$og_type = 'website';
			$term    = get_queried_object();
			if ( $term && ! empty( $term->term_id ) ) {
				$url   = get_term_link( $term );
				$title = $title ? $title : $term->name;
				$thumb = get_term_meta( (int) $term->term_id, 'thumbnail_id', true );
				$image = $thumb ? wp_get_attachment_image_url( (int) $thumb, 'full' ) : '';
			}
		}

		if ( ! $description ) {
			return;
		}
		if ( is_wp_error( $url ) ) {
			$url = home_url( '/' );
		}

		echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		echo '<meta property="og:locale" content="ru_RU">' . "\n";
		echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title . ' — SINKO STYLING' ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		echo '<meta property="og:site_name" content="SINKO STYLING">' . "\n";
		if ( $image ) {
			echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		}
		if ( '' !== $price && null !== $price ) {
			echo '<meta property="product:price:amount" content="' . esc_attr( $price ) . '">' . "\n";
			echo '<meta property="product:price:currency" content="RUB">' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title . ' — SINKO STYLING' ) . '">' . "\n";
		echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
	},
	1
);

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'sinko_product_seo',
			__( 'SINKO SEO', 'sinko-styling' ),
			function ( $post ) {
				wp_nonce_field( 'sinko_product_seo_save', 'sinko_product_seo_nonce' );
				$title = get_post_meta( $post->ID, '_sinko_seo_title', true );
				$desc  = get_post_meta( $post->ID, '_sinko_seo_description', true );
				echo '<p><label>SEO Title<br><input class="widefat" type="text" name="sinko_seo_title" value="' . esc_attr( (string) $title ) . '"></label></p>';
				echo '<p><label>Meta Description<br><textarea class="widefat" rows="4" name="sinko_seo_description">' . esc_textarea( (string) $desc ) . '</textarea></label></p>';
			},
			'product',
			'normal',
			'high'
		);
	}
);

add_action(
	'save_post_product',
	function ( $post_id ) {
		if ( ! isset( $_POST['sinko_product_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_product_seo_nonce'] ) ), 'sinko_product_seo_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_sinko_seo_title', sanitize_text_field( wp_unslash( $_POST['sinko_seo_title'] ?? '' ) ) );
		update_post_meta( $post_id, '_sinko_seo_description', sanitize_textarea_field( wp_unslash( $_POST['sinko_seo_description'] ?? '' ) ) );
	}
);

add_filter(
	'woocommerce_structured_data_product',
	function ( $markup, $product ) {
		$markup['brand'] = array(
			'@type' => 'Brand',
			'name'  => 'SINKO STYLING',
		);
		$description = get_post_meta( $product->get_id(), '_sinko_seo_description', true );
		if ( is_string( $description ) && '' !== trim( $description ) ) {
			$markup['description'] = trim( $description );
		}
		return $markup;
	},
	10,
	2
);
