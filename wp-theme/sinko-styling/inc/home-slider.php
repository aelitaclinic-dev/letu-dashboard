<?php
/**
 * Homepage hero slider defaults + front-page meta box for editing slides.
 *
 * Edit: Страницы → главная (или страница, назначенная главной) → блок «Баннер-слайдер».
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default four temporary slides.
 *
 * @return array<int, array<string, mixed>>
 */
function sinko_home_slider_defaults() {
	$img = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';

	return array(
		array(
			'id'            => 'care',
			'kicker'        => 'SINKO STYLING',
			'title'         => 'ARGAN OIL DUO',
			'subtitle'      => 'Ваш цвет. В лучшем свете.',
			'description'   => 'Шампунь и кондиционер с аргановым маслом',
			'image'         => $img . 'hero-slide-argan-oil-duo.jpg',
			'image_mobile'  => $img . 'hero-slide-argan-oil-duo-mobile.jpg',
			'image_temp'    => false,
			'object_pos'    => 'center center',
			'thumb'         => $img . 'hero-thumb-argan-oil-duo.jpg',
			'thumb_fit'     => 'contain',
			'cta_label'     => 'Подробнее',
			'cta_url'       => 'https://sinkostyling.ru/product/podarochnyj-nabor-sinko-styling-argan-oil-duo/',
			'layout'        => 'argan',
		),
		array(
			'id'           => 'color',
			'title'        => 'Окрашивание',
			'image'        => $img . 'hero-slide-color.jpg',
			'image_temp'   => true,
			'object_pos'   => '40% center',
			'thumb'        => $img . 'hero-slide-color.jpg',
		),
		array(
			'id'           => 'reconstruction',
			'title'        => 'Реконструкция волос',
			'image'        => $img . 'hero-slide-reconstruction.jpg',
			'image_temp'   => true,
			'object_pos'   => '58% center',
			'thumb'        => $img . 'hero-slide-reconstruction.jpg',
		),
		array(
			'id'           => 'education',
			'title'        => 'Обучение',
			'image'        => $img . 'hero-slide-education.jpg',
			'image_temp'   => true,
			'object_pos'   => '70% center',
			'thumb'        => $img . 'hero-slide-education.jpg',
		),
	);
}

/**
 * Resolve slides for the current front page.
 *
 * @param int $post_id Optional page ID.
 * @return array<int, array<string, mixed>>
 */
function sinko_get_home_slides( $post_id = 0 ) {
	$defaults = sinko_home_slider_defaults();
	if ( ! $post_id ) {
		$post_id = (int) get_option( 'page_on_front' );
	}
	if ( ! $post_id ) {
		return $defaults;
	}

	$saved = get_post_meta( $post_id, '_sinko_home_slider', true );
	if ( ! is_array( $saved ) || empty( $saved ) ) {
		return $defaults;
	}

	$slides = $defaults;
	foreach ( $saved as $i => $row ) {
		if ( ! isset( $slides[ $i ] ) || ! is_array( $row ) ) {
			continue;
		}
		// First slide (Argan Oil Duo) is code-owned for desktop creative; skip CMS overrides.
		if ( 0 === (int) $i && ! empty( $slides[ $i ]['layout'] ) && 'argan' === $slides[ $i ]['layout'] ) {
			continue;
		}
		if ( ! empty( $row['title'] ) ) {
			$slides[ $i ]['title'] = sanitize_text_field( $row['title'] );
		}
		if ( ! empty( $row['object_pos'] ) ) {
			$slides[ $i ]['object_pos'] = sanitize_text_field( $row['object_pos'] );
		}
		if ( ! empty( $row['attachment_id'] ) ) {
			$url = wp_get_attachment_image_url( (int) $row['attachment_id'], 'full' );
			if ( $url ) {
				$slides[ $i ]['image']      = $url;
				$slides[ $i ]['thumb']      = wp_get_attachment_image_url( (int) $row['attachment_id'], 'thumbnail' ) ?: $url;
				$slides[ $i ]['image_temp'] = false;
			}
		}
	}

	return $slides;
}

add_action(
	'add_meta_boxes',
	function () {
		$front_id = (int) get_option( 'page_on_front' );
		add_meta_box(
			'sinko_home_slider',
			__( 'Баннер-слайдер главной', 'sinko-styling' ),
			'sinko_render_home_slider_metabox',
			'page',
			'normal',
			'high'
		);
		// Also show on any page using front-page template context via notice.
		unset( $front_id );
	}
);

/**
 * @param WP_Post $post Post.
 */
function sinko_render_home_slider_metabox( $post ) {
	$front_id = (int) get_option( 'page_on_front' );
	$is_front = ( $front_id && (int) $post->ID === $front_id ) || 'page' === get_option( 'show_on_front' ) && (int) $post->ID === $front_id;

	if ( ! $is_front && 'front-page.php' !== get_page_template_slug( $post->ID ) ) {
		echo '<p>' . esc_html__( 'Этот блок применяется к странице, назначенной главной (Настройки → Чтение), когда используется шаблон front-page.php темы SINKO.', 'sinko-styling' ) . '</p>';
	}

	wp_nonce_field( 'sinko_home_slider_save', 'sinko_home_slider_nonce' );
	$slides = sinko_get_home_slides( $post->ID );
	?>
	<p><?php esc_html_e( 'Замените фото через ID вложения из Медиатеки. Миниатюра кружка берётся из того же изображения. Подпись «Временное фото» скрывается после замены attachment ID.', 'sinko-styling' ); ?></p>
	<?php foreach ( $slides as $i => $slide ) : ?>
		<fieldset style="border:1px solid #ddd;padding:12px;margin:0 0 12px">
			<legend><strong><?php echo esc_html( sprintf( __( 'Слайд %d', 'sinko-styling' ), $i + 1 ) ); ?></strong></legend>
			<p>
				<label><?php esc_html_e( 'Заголовок', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( $slide['title'] ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'ID изображения (Медиатека)', 'sinko-styling' ); ?><br>
					<input type="number" name="sinko_home_slider[<?php echo (int) $i; ?>][attachment_id]" value="<?php echo esc_attr( $slide['attachment_id'] ?? '' ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Положение кадра (object-position), например 70% center', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][object_pos]" value="<?php echo esc_attr( $slide['object_pos'] ); ?>">
				</label>
			</p>
		</fieldset>
	<?php endforeach; ?>
	<?php
}

add_action(
	'save_post_page',
	function ( $post_id ) {
		if ( ! isset( $_POST['sinko_home_slider_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_home_slider_nonce'] ) ), 'sinko_home_slider_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['sinko_home_slider'] ) && is_array( $_POST['sinko_home_slider'] ) ? wp_unslash( $_POST['sinko_home_slider'] ) : array();
		$data = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$data[] = array(
				'title'         => sanitize_text_field( $row['title'] ?? '' ),
				'attachment_id' => absint( $row['attachment_id'] ?? 0 ),
				'object_pos'    => sanitize_text_field( $row['object_pos'] ?? '' ),
			);
		}
		update_post_meta( $post_id, '_sinko_home_slider', $data );
	}
);
