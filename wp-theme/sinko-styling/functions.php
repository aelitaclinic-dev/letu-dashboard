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

		$tabs['sinko_howto'] = array(
			'title'    => __( 'Инструкция', 'sinko-styling' ),
			'priority' => 20,
			'callback' => 'sinko_render_howto_tab',
		);

		$tabs['sinko_inci'] = array(
			'title'    => __( 'Состав', 'sinko-styling' ),
			'priority' => 30,
			'callback' => 'sinko_render_inci_tab',
		);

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
