<?php
/**
 * SINKO STYLING — child theme helpers.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_enqueue_scripts',
	function () {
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
			wp_get_theme()->get( 'Version' )
		);

		wp_enqueue_style(
			'sinko-manrope',
			'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap',
			array(),
			null
		);

		if ( is_front_page() ) {
			wp_enqueue_style(
				'sinko-home',
				get_stylesheet_directory_uri() . '/assets/css/home.css',
				array( 'sinko-styling', 'sinko-manrope' ),
				wp_get_theme()->get( 'Version' )
			);
		}
	}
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
