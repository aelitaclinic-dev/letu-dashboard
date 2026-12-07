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
 * Default hero slides.
 *
 * @return array<int, array<string, mixed>>
 */
function sinko_home_slider_defaults() {
	$img = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';

	return array(
		array(
			'id'           => 'care',
			'kicker'       => 'SINKO STYLING',
			'title'        => 'ARGAN OIL DUO',
			'subtitle'     => 'Ваш цвет. В лучшем свете.',
			'description'  => 'Шампунь и кондиционер с аргановым маслом',
			'image'        => $img . 'hero-slide-argan-oil-duo.jpg',
			'image_mobile' => $img . 'hero-slide-argan-oil-duo-mobile.jpg',
			'image_temp'   => false,
			'object_pos'   => 'center center',
			'thumb'        => $img . 'hero-thumb-argan-oil-duo.jpg',
			'thumb_fit'    => 'contain',
			'thumb_label'  => 'ARGAN OIL DUO',
			'cta_label'    => 'Подробнее',
			'cta_url'      => 'https://sinkostyling.ru/product/podarochnyj-nabor-sinko-styling-argan-oil-duo/',
			'layout'       => 'argan',
		),
		array(
			'id'           => 'keratin',
			'kicker'       => 'SINKO STYLING',
			'title'        => 'Brazilian Keratin',
			'subtitle'     => 'Гладкость, которую видно. Блеск, который хочется показать.',
			'description'  => '',
			'image'        => $img . 'hero-slide-brazilian-keratin-rich.webp',
			'image_mobile' => $img . 'hero-slide-brazilian-keratin-rich-mobile.webp',
			'image_temp'   => false,
			'object_pos'   => 'right center',
			'thumb'        => $img . 'hero-thumb-brazilian-keratin.webp',
			'thumb_fit'    => 'cover',
			'thumb_label'  => 'Реконструкция',
			'cta_label'    => 'Смотреть линейку',
			'cta_url'      => 'https://sinkostyling.ru/product-category/keratin/',
			'layout'       => 'keratin',
		),
		array(
			'id'           => 'color',
			'kicker'       => 'SINKO STYLING',
			'title'        => 'Профессиональные красители',
			'subtitle'     => '9 Easy Color и Australian Essential Oil — стойкий цвет для салона.',
			'description'  => '',
			'image'        => $img . 'hero-slide-color-dyes.webp',
			'image_mobile' => $img . 'hero-slide-color-dyes-mobile.webp',
			'image_temp'   => false,
			'object_pos'   => 'right center',
			'thumb'        => $img . 'hero-thumb-color-dyes.webp',
			'thumb_fit'    => 'cover',
			'thumb_label'  => 'Окрашивание',
			'cta_label'    => 'Смотреть каталог',
			'cta_url'      => 'https://sinkostyling.ru/product-category/okrasivanie-volos/',
			'image_alt'    => 'Профессиональные красители для волос SINKO STYLING 9 Easy Color и Australian Essential Oil',
			'layout'       => 'color',
		),
		array(
			'id'         => 'reconstruction',
			'title'      => 'Реконструкция волос',
			'image'      => $img . 'hero-slide-reconstruction.jpg',
			'image_temp' => true,
			'object_pos' => '58% center',
			'thumb'      => $img . 'hero-slide-reconstruction.jpg',
		),
		array(
			'id'         => 'education',
			'title'      => 'Обучение',
			'image'      => $img . 'hero-slide-education.jpg',
			'image_temp' => true,
			'object_pos' => '70% center',
			'thumb'      => $img . 'hero-slide-education.jpg',
		),
	);
}

/**
 * Layouts whose creative (images) are owned by theme code.
 *
 * @param array<string, mixed> $slide Slide.
 * @return bool
 */
function sinko_home_slide_is_code_owned( $slide ) {
	$layout = isset( $slide['layout'] ) ? (string) $slide['layout'] : '';
	return in_array( $layout, array( 'argan', 'keratin', 'color' ), true );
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

	$slides   = $defaults;
	$by_id    = array();
	foreach ( $slides as $idx => $slide ) {
		$by_id[ (string) $slide['id'] ] = $idx;
	}
	// Pre-keratin meta rows were care, color, reconstruction, education.
	$legacy_ids = array( 'care', 'color', 'reconstruction', 'education' );

	foreach ( $saved as $i => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$saved_id = isset( $row['slide_id'] ) ? sanitize_key( (string) $row['slide_id'] ) : '';
		if ( ! $saved_id && count( $saved ) <= 4 && isset( $legacy_ids[ $i ] ) ) {
			$saved_id = $legacy_ids[ $i ];
		}
		if ( ! $saved_id || ! isset( $by_id[ $saved_id ] ) ) {
			continue;
		}

		$idx        = $by_id[ $saved_id ];
		$code_owned = sinko_home_slide_is_code_owned( $slides[ $idx ] );

		// Argan creative stays theme-owned; keratin allows media-library image swap.
		if ( 'argan' === ( $slides[ $idx ]['layout'] ?? '' ) ) {
			continue;
		}

		if ( ! empty( $row['object_pos'] ) ) {
			$slides[ $idx ]['object_pos'] = sanitize_text_field( $row['object_pos'] );
		}
		if ( ! empty( $row['attachment_id'] ) ) {
			$url = wp_get_attachment_image_url( (int) $row['attachment_id'], 'full' );
			if ( $url ) {
				$slides[ $idx ]['attachment_id'] = (int) $row['attachment_id'];
				if ( ! $code_owned || 'keratin' === ( $slides[ $idx ]['layout'] ?? '' ) ) {
					$slides[ $idx ]['image']      = $url;
					$slides[ $idx ]['image_temp'] = false;
					$thumb = wp_get_attachment_image_url( (int) $row['attachment_id'], 'thumbnail' );
					if ( $thumb ) {
						$slides[ $idx ]['thumb'] = $thumb;
					}
				}
			}
		}

		if ( ! empty( $row['title'] ) ) {
			$slides[ $idx ]['title'] = sanitize_text_field( $row['title'] );
		}
		if ( array_key_exists( 'subtitle', $row ) ) {
			$slides[ $idx ]['subtitle'] = sanitize_text_field( $row['subtitle'] );
		}
		if ( array_key_exists( 'description', $row ) ) {
			$slides[ $idx ]['description'] = sanitize_text_field( $row['description'] );
		}
		if ( array_key_exists( 'cta_label', $row ) && '' !== trim( (string) $row['cta_label'] ) ) {
			$slides[ $idx ]['cta_label'] = sanitize_text_field( $row['cta_label'] );
		}
		if ( array_key_exists( 'cta_url', $row ) && '' !== trim( (string) $row['cta_url'] ) ) {
			$slides[ $idx ]['cta_url'] = esc_url_raw( $row['cta_url'] );
		}
		if ( array_key_exists( 'thumb_label', $row ) && '' !== trim( (string) $row['thumb_label'] ) ) {
			$slides[ $idx ]['thumb_label'] = sanitize_text_field( $row['thumb_label'] );
		}
	}

	return $slides;
}

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'sinko_home_slider',
			__( 'Баннер-слайдер главной', 'sinko-styling' ),
			'sinko_render_home_slider_metabox',
			'page',
			'normal',
			'high'
		);
	}
);

/**
 * @param WP_Post $post Post.
 */
function sinko_render_home_slider_metabox( $post ) {
	$front_id = (int) get_option( 'page_on_front' );
	$is_front = ( $front_id && (int) $post->ID === $front_id ) || ( 'page' === get_option( 'show_on_front' ) && (int) $post->ID === $front_id );

	if ( ! $is_front && 'front-page.php' !== get_page_template_slug( $post->ID ) ) {
		echo '<p>' . esc_html__( 'Этот блок применяется к странице, назначенной главной (Настройки → Чтение), когда используется шаблон front-page.php темы SINKO.', 'sinko-styling' ) . '</p>';
	}

	wp_nonce_field( 'sinko_home_slider_save', 'sinko_home_slider_nonce' );
	$slides = sinko_get_home_slides( $post->ID );
	?>
	<p><?php esc_html_e( 'Тексты и ссылки кнопок можно править здесь. Для слайдов Argan / Brazilian Keratin фон задан в теме; ID вложения для Brazilian Keratin подменяет фон из Медиатеки, если указан.', 'sinko-styling' ); ?></p>
	<?php foreach ( $slides as $i => $slide ) : ?>
		<fieldset style="border:1px solid #ddd;padding:12px;margin:0 0 12px">
			<legend><strong><?php echo esc_html( sprintf( __( 'Слайд %d', 'sinko-styling' ), $i + 1 ) ); ?></strong>
				<?php if ( ! empty( $slide['layout'] ) ) : ?>
					<code><?php echo esc_html( (string) $slide['layout'] ); ?></code>
				<?php endif; ?>
			</legend>
			<input type="hidden" name="sinko_home_slider[<?php echo (int) $i; ?>][slide_id]" value="<?php echo esc_attr( $slide['id'] ); ?>">
			<p>
				<label><?php esc_html_e( 'Заголовок', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( $slide['title'] ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Подзаголовок', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][subtitle]" value="<?php echo esc_attr( $slide['subtitle'] ?? '' ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Описание', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][description]" value="<?php echo esc_attr( $slide['description'] ?? '' ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Текст кнопки', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][cta_label]" value="<?php echo esc_attr( $slide['cta_label'] ?? '' ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Ссылка кнопки', 'sinko-styling' ); ?><br>
					<input class="widefat" type="url" name="sinko_home_slider[<?php echo (int) $i; ?>][cta_url]" value="<?php echo esc_attr( $slide['cta_url'] ?? '' ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Подпись круглого переключателя', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][thumb_label]" value="<?php echo esc_attr( $slide['thumb_label'] ?? ( $slide['title'] ?? '' ) ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'ID изображения (Медиатека)', 'sinko-styling' ); ?><br>
					<input type="number" name="sinko_home_slider[<?php echo (int) $i; ?>][attachment_id]" value="<?php echo esc_attr( $slide['attachment_id'] ?? '' ); ?>">
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Положение кадра (object-position), например 70% center', 'sinko-styling' ); ?><br>
					<input class="widefat" type="text" name="sinko_home_slider[<?php echo (int) $i; ?>][object_pos]" value="<?php echo esc_attr( $slide['object_pos'] ?? '' ); ?>">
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

		$raw  = isset( $_POST['sinko_home_slider'] ) && is_array( $_POST['sinko_home_slider'] ) ? wp_unslash( $_POST['sinko_home_slider'] ) : array();
		$data = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$data[] = array(
				'slide_id'      => sanitize_key( $row['slide_id'] ?? '' ),
				'title'         => sanitize_text_field( $row['title'] ?? '' ),
				'subtitle'      => sanitize_text_field( $row['subtitle'] ?? '' ),
				'description'   => sanitize_text_field( $row['description'] ?? '' ),
				'cta_label'     => sanitize_text_field( $row['cta_label'] ?? '' ),
				'cta_url'       => esc_url_raw( $row['cta_url'] ?? '' ),
				'thumb_label'   => sanitize_text_field( $row['thumb_label'] ?? '' ),
				'attachment_id' => absint( $row['attachment_id'] ?? 0 ),
				'object_pos'    => sanitize_text_field( $row['object_pos'] ?? '' ),
			);
		}
		update_post_meta( $post_id, '_sinko_home_slider', $data );
	}
);
