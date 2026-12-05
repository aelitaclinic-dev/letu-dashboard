<?php
/**
 * Academy / Education page: seed, defaults, admin fields, lead form.
 *
 * Edit: Pages → Обучение (template «Академия SINKO STYLING»).
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme image helper.
 *
 * @param string $file Filename in assets/images.
 * @return string
 */
function sinko_academy_img( $file ) {
	return trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/' . ltrim( $file, '/' );
}

/**
 * Default academy content.
 *
 * @return array<string, mixed>
 */
function sinko_academy_defaults() {
	return array(
		'hero_eyebrow'  => 'SINKO STYLING ACADEMY',
		'hero_title'    => 'Развивайтесь вместе с SINKO STYLING Australia',
		'hero_subtitle' => 'Обучение для парикмахеров. Освойте новые салонные процедуры или разберите с преподавателем те, с которыми уже работаете.',
		'hero_image'    => sinko_academy_img( 'academy-hero-temp.jpg' ),
		'hero_image_mobile' => sinko_academy_img( 'academy-hero-mobile-temp.jpg' ),
		'hero_image_temp' => true,
		'hero_image_alt'=> 'Мастер работает с волосами модели в салоне',
		'intro_title'   => 'SINKO STYLING ACADEMY',
		'intro_text'    => 'Академия для парикмахеров и мастеров, которые работают с формой и состоянием волос. На занятиях разбираем, как оценить волосы перед процедурой, подобрать состав и объяснить клиенту, как ухаживать за волосами после салона.',
		'intro_image'   => sinko_academy_img( 'academy-intro-temp.jpg' ),
		'intro_image_temp' => true,
		'intro_image_alt' => 'Работа с волосами на занятии Академии SINKO STYLING',
		'video_cover'   => sinko_academy_img( 'academy-video-cover-temp.jpg' ),
		'video_cover_temp' => true,
		'video_cover_alt' => 'Демонстрация салонной процедуры на модели',
		'video_url'     => '',
		'video_title'   => 'Смотреть видео об Академии',
		'process_image' => sinko_academy_img( 'academy-process-temp.jpg' ),
		'process_image_temp' => true,
		'process_image_alt' => 'Преподаватель показывает технику работы на модели',
		'teasers'       => array(
			array(
				'id'    => 'levels',
				'title' => 'Для стилистов любого уровня',
				'href'  => '#fit',
				'image' => sinko_academy_img( 'teaser-levels-temp.jpg' ),
				'image_temp' => true,
				'alt'   => 'Мастер и преподаватель разбирают работу у кресла',
			),
			array(
				'id'    => 'technique',
				'title' => 'Разбор техники',
				'href'  => '#process',
				'image' => sinko_academy_img( 'teaser-video-temp.jpg' ),
				'image_temp' => true,
				'alt'   => 'Крупный план демонстрации техники на волосах',
			),
			array(
				'id'    => 'practice',
				'title' => 'Практика с экспертами',
				'href'  => '#process',
				'image' => sinko_academy_img( 'teaser-practice-temp.jpg' ),
				'image_temp' => true,
				'alt'   => 'Преподаватель показывает движение рук на модели',
			),
			array(
				'id'    => 'cities',
				'title' => 'Города и даты',
				'href'  => '#signup',
				'image' => sinko_academy_img( 'teaser-cities-temp.jpg' ),
				'image_temp' => true,
				'alt'   => 'Учебное пространство Академии, общий план',
			),
		),
		'teacher'       => array(
			'name'        => 'Валерий Романовский',
			'role'        => 'Преподаватель Академии SINKO STYLING',
			'bio'         => 'Практикующий мастер по восстановлению и изменению формы волос. Ведёт занятия Академии в формате, понятном мастеру в салоне: оценка волос, техника и разбор результата с клиентом.',
			'image'       => sinko_academy_img( 'teacher-process-temp.jpg' ),
			'image_temp'  => true,
			'image_alt'   => 'Рабочий процесс на занятии Академии — временное фото до портрета преподавателя',
		),
		'schedule_mode' => 'forming',
		'schedule_note' => 'Выберите программу и оставьте контакт. Мы сообщим ближайшую дату и расскажем об условиях участия.',
		'form_shortcode'=> '',
		'programs'      => array(
			array(
				'id'          => 'keratin',
				'title'       => 'Кератиновое выпрямление',
				'summary'     => 'Оценить состояние волос, выбрать состав и технику, объяснить клиенту домашний уход.',
				'audience'    => 'Мастерам, которые осваивают кератин или хотят увереннее работать с разными состояниями волос. Желателен базовый опыт парикмахера.',
				'learn'       => array(
					'Как читать историю волос и оценивать пригодность к процедуре',
					'Как выбрать состав и технику под конкретный запрос',
					'Какие ошибки меняют результат на кресле',
					'Что объяснить клиенту про домашний уход после услуги',
				),
				'format'      => 'Преподаватель показывает этапы на модели. Объём самостоятельной практики уточняется при записи на группу.',
				'image'       => sinko_academy_img( 'program-keratin-temp.jpg' ),
				'image_temp'  => true,
				'image_alt'   => 'Гладкие волосы после процедуры выпрямления',
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'botox',
				'title'       => 'Ботокс для волос',
				'summary'     => 'Понять, каким волосам подходит ботокс, и подобрать салонный уход под запрос клиента.',
				'audience'    => 'Мастерам ухода, которые хотят системно подбирать ботокс под тип и состояние волос.',
				'learn'       => array(
					'Когда ботокс уместен, а когда лучше другая процедура',
					'Как читать состояние волос до нанесения',
					'Как выстроить этапы салонного ухода',
					'Что рекомендовать клиенту домой',
				),
				'format'      => 'Преподаватель показывает этапы на модели. Объём самостоятельной практики уточняется при записи на группу.',
				'image'       => sinko_academy_img( 'program-botox-temp.jpg' ),
				'image_temp'  => true,
				'image_alt'   => 'Салонный уход: работа с длиной волос',
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'splex',
				'title'       => 'Реконструкция волос SPLEX',
				'summary'     => 'Разобрать составы SPLEX, этапы процедуры и выбор программы по состоянию волос.',
				'audience'    => 'Мастерам, которые работают с повреждёнными волосами и хотят понятный протокол реконструкции SPLEX.',
				'learn'       => array(
					'Назначение составов SPLEX в салонной схеме',
					'Как выбрать программу реконструкции по состоянию волос',
					'Этапы процедуры и контроль результата',
					'Как объяснить клиенту эффект и домашний уход',
				),
				'format'      => 'Преподаватель показывает этапы на модели. Объём самостоятельной практики уточняется при записи на группу.',
				'image'       => sinko_academy_img( 'program-splex-temp.jpg' ),
				'image_temp'  => true,
				'image_alt'   => 'Процесс реконструкции волос на модели',
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'curly',
				'title'       => 'Биозавивка',
				'summary'     => 'Оценить волосы перед завивкой, подобрать форму локона и объяснить уход за завитком.',
				'audience'    => 'Мастерам, которые осваивают биозавивку или хотят стабильнее получать форму локона.',
				'learn'       => array(
					'Оценка волос и противопоказания перед завивкой',
					'Подбор формы и размера локона под лицо и запрос',
					'Техника накрутки и контроль процесса',
					'Домашний уход, который сохраняет завиток',
				),
				'format'      => 'Преподаватель показывает этапы на модели. Объём самостоятельной практики уточняется при записи на группу.',
				'image'       => sinko_academy_img( 'program-curly-temp.jpg' ),
				'image_temp'  => true,
				'image_alt'   => 'Локоны после биозавивки, вид спереди',
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'chemical',
				'title'       => 'Химическое выпрямление волос',
				'summary'     => 'Учитывать историю окрашиваний, оценивать пригодность волос и выбирать протокол выпрямления.',
				'audience'    => 'Мастерам, которые работают с выпрямлением и хотят безопаснее учитывать историю волос.',
				'learn'       => array(
					'Как читать историю окрашиваний и прошлых процедур',
					'Когда волосы пригодны к химическому выпрямлению',
					'Как выбрать протокол под исходное состояние',
					'Что сказать клиенту о результате и уходе',
				),
				'format'      => 'Преподаватель показывает этапы на модели. Объём самостоятельной практики уточняется при записи на группу.',
				'image'       => sinko_academy_img( 'program-chemical-temp.jpg' ),
				'image_temp'  => true,
				'image_alt'   => 'Выпрямленные волосы в процессе салонной работы',
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
		),
	);
}

/**
 * Resolve attachment URL helper.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $size Size.
 * @return string
 */
function sinko_academy_attachment_url( $attachment_id, $size = 'full' ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $attachment_id, $size );
	return $url ? $url : '';
}

/**
 * Merge saved page meta over defaults.
 *
 * @param int $post_id Page ID.
 * @return array<string, mixed>
 */
function sinko_get_academy_content( $post_id = 0 ) {
	$defaults = sinko_academy_defaults();
	if ( ! $post_id ) {
		return $defaults;
	}

	$saved = get_post_meta( $post_id, '_sinko_academy', true );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$content = array_replace_recursive( $defaults, $saved );

	// Hero from featured image or attachment id.
	if ( ! empty( $saved['hero_attachment_id'] ) ) {
		$url = sinko_academy_attachment_url( (int) $saved['hero_attachment_id'] );
		if ( $url ) {
			$content['hero_image']      = $url;
			$content['hero_image_temp'] = false;
		}
	} elseif ( has_post_thumbnail( $post_id ) ) {
		$content['hero_image']      = get_the_post_thumbnail_url( $post_id, 'full' );
		$content['hero_image_temp'] = false;
	}

	if ( ! empty( $saved['hero_mobile_attachment_id'] ) ) {
		$url = sinko_academy_attachment_url( (int) $saved['hero_mobile_attachment_id'] );
		if ( $url ) {
			$content['hero_image_mobile'] = $url;
		}
	}

	$map = array(
		'intro_attachment_id'  => array( 'intro_image', 'intro_image_temp' ),
		'video_cover_attachment_id' => array( 'video_cover', 'video_cover_temp' ),
		'process_attachment_id'=> array( 'process_image', 'process_image_temp' ),
	);
	foreach ( $map as $meta_key => $pair ) {
		if ( empty( $saved[ $meta_key ] ) ) {
			continue;
		}
		$url = sinko_academy_attachment_url( (int) $saved[ $meta_key ] );
		if ( $url ) {
			$content[ $pair[0] ] = $url;
			$content[ $pair[1] ] = false;
		}
	}

	if ( ! empty( $saved['teacher']['attachment_id'] ) ) {
		$url = sinko_academy_attachment_url( (int) $saved['teacher']['attachment_id'] );
		if ( $url ) {
			$content['teacher']['image']      = $url;
			$content['teacher']['image_temp'] = false;
			$content['teacher']['image_alt']  = $content['teacher']['name'];
		}
	}

	if ( ! empty( $saved['teasers'] ) && is_array( $saved['teasers'] ) ) {
		foreach ( $saved['teasers'] as $i => $teaser ) {
			if ( empty( $teaser['attachment_id'] ) || ! isset( $content['teasers'][ $i ] ) ) {
				continue;
			}
			$url = sinko_academy_attachment_url( (int) $teaser['attachment_id'], 'large' );
			if ( $url ) {
				$content['teasers'][ $i ]['image']      = $url;
				$content['teasers'][ $i ]['image_temp'] = false;
			}
		}
	}

	if ( ! empty( $saved['programs'] ) && is_array( $saved['programs'] ) ) {
		foreach ( $saved['programs'] as $i => $program ) {
			if ( empty( $program['attachment_id'] ) || ! isset( $content['programs'][ $i ] ) ) {
				continue;
			}
			$url = sinko_academy_attachment_url( (int) $program['attachment_id'], 'large' );
			if ( $url ) {
				$content['programs'][ $i ]['image']      = $url;
				$content['programs'][ $i ]['image_temp'] = false;
			}
		}
	}

	$content['video_url'] = esc_url_raw( $content['video_url'] ?? '' );

	return $content;
}

/**
 * Ensure /education/ page exists with academy template.
 */
add_action(
	'init',
	function () {
		$existing = get_page_by_path( 'education' );
		if ( $existing ) {
			update_post_meta( $existing->ID, '_wp_page_template', 'page-templates/academy.php' );
			update_option( 'sinko_academy_page_id', (int) $existing->ID, false );
			update_option( 'sinko_academy_page_seeded_v1', 1, false );
			return;
		}

		if ( get_option( 'sinko_academy_page_seeded_v1' ) ) {
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => 'Обучение',
				'post_name'    => 'education',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => "<!-- wp:paragraph -->\n<p>Страница Академии SINKO STYLING. Тексты и фото редактируются в метабоксе ниже и в медиатеке.</p>\n<!-- /wp:paragraph -->",
			),
			true
		);

		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return;
		}

		update_post_meta( $page_id, '_wp_page_template', 'page-templates/academy.php' );
		update_option( 'sinko_academy_page_id', (int) $page_id, false );
		update_option( 'sinko_academy_page_seeded_v1', 1, false );
	},
	40
);

/**
 * Education page URL.
 */
function sinko_get_education_url() {
	$page_id = (int) get_option( 'sinko_academy_page_id' );
	if ( $page_id ) {
		return get_permalink( $page_id );
	}
	$page = get_page_by_path( 'education' );
	return $page ? get_permalink( $page ) : home_url( '/education/' );
}

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box(
			'sinko_academy_fields',
			__( 'Академия SINKO — содержание страницы', 'sinko-styling' ),
			'sinko_render_academy_metabox',
			'page',
			'normal',
			'high'
		);
	}
);

/**
 * @param WP_Post $post Post.
 */
function sinko_render_academy_metabox( $post ) {
	$template = get_page_template_slug( $post->ID );
	if ( 'page-templates/academy.php' !== $template && 'education' !== $post->post_name ) {
		echo '<p>' . esc_html__( 'Выберите шаблон «Академия SINKO STYLING».', 'sinko-styling' ) . '</p>';
		return;
	}

	wp_nonce_field( 'sinko_academy_save', 'sinko_academy_nonce' );
	$data = sinko_get_academy_content( $post->ID );
	?>
	<p><strong><?php esc_html_e( 'Где менять фото', 'sinko-styling' ); ?>:</strong>
		<?php esc_html_e( 'Избранное изображение страницы = баннер desktop; ID вложений ниже = мобильный баннер, 4 превью, обложка видео, блок Академии, процесс, портрет, программы. Загрузка — через Медиатеку.', 'sinko-styling' ); ?>
	</p>
	<p><label><?php esc_html_e( 'Надзаголовок баннера', 'sinko-styling' ); ?><br>
		<input class="widefat" type="text" name="sinko_academy[hero_eyebrow]" value="<?php echo esc_attr( $data['hero_eyebrow'] ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Заголовок баннера', 'sinko-styling' ); ?><br>
		<input class="widefat" type="text" name="sinko_academy[hero_title]" value="<?php echo esc_attr( $data['hero_title'] ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Подзаголовок баннера', 'sinko-styling' ); ?><br>
		<textarea class="widefat" rows="3" name="sinko_academy[hero_subtitle]"><?php echo esc_textarea( $data['hero_subtitle'] ); ?></textarea>
	</label></p>
	<p><label><?php esc_html_e( 'ID мобильного баннера', 'sinko-styling' ); ?><br>
		<input type="number" name="sinko_academy[hero_mobile_attachment_id]" value="<?php echo esc_attr( $data['hero_mobile_attachment_id'] ?? '' ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'URL видео об Академии (YouTube / Vimeo / mp4). Пусто = только обложка без Play', 'sinko-styling' ); ?><br>
		<input class="widefat" type="url" name="sinko_academy[video_url]" value="<?php echo esc_attr( $data['video_url'] ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'ID обложки видео', 'sinko-styling' ); ?><br>
		<input type="number" name="sinko_academy[video_cover_attachment_id]" value="<?php echo esc_attr( $data['video_cover_attachment_id'] ?? '' ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Заголовок блока Академии', 'sinko-styling' ); ?><br>
		<input class="widefat" type="text" name="sinko_academy[intro_title]" value="<?php echo esc_attr( $data['intro_title'] ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Текст блока Академии', 'sinko-styling' ); ?><br>
		<textarea class="widefat" rows="4" name="sinko_academy[intro_text]"><?php echo esc_textarea( $data['intro_text'] ); ?></textarea>
	</label></p>
	<p><label><?php esc_html_e( 'ID фото блока Академии', 'sinko-styling' ); ?><br>
		<input type="number" name="sinko_academy[intro_attachment_id]" value="<?php echo esc_attr( $data['intro_attachment_id'] ?? '' ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'ID фото «Как проходит обучение»', 'sinko-styling' ); ?><br>
		<input type="number" name="sinko_academy[process_attachment_id]" value="<?php echo esc_attr( $data['process_attachment_id'] ?? '' ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Режим записи', 'sinko-styling' ); ?><br>
		<select name="sinko_academy[schedule_mode]">
			<option value="forming" <?php selected( $data['schedule_mode'], 'forming' ); ?>><?php esc_html_e( 'Расписание формируется', 'sinko-styling' ); ?></option>
			<option value="confirmed" <?php selected( $data['schedule_mode'], 'confirmed' ); ?>><?php esc_html_e( 'Есть подтверждённые даты', 'sinko-styling' ); ?></option>
		</select>
	</label></p>
	<p><label><?php esc_html_e( 'Текст блока записи', 'sinko-styling' ); ?><br>
		<textarea class="widefat" rows="3" name="sinko_academy[schedule_note]"><?php echo esc_textarea( $data['schedule_note'] ); ?></textarea>
	</label></p>
	<p><label><?php esc_html_e( 'Шорткод формы (опционально)', 'sinko-styling' ); ?><br>
		<input class="widefat" type="text" name="sinko_academy[form_shortcode]" value="<?php echo esc_attr( $data['form_shortcode'] ); ?>" placeholder='[fluentform id="1"]'>
	</label></p>
	<p><label><?php esc_html_e( 'Преподаватель — имя', 'sinko-styling' ); ?><br>
		<input class="widefat" type="text" name="sinko_academy[teacher][name]" value="<?php echo esc_attr( $data['teacher']['name'] ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Преподаватель — биография', 'sinko-styling' ); ?><br>
		<textarea class="widefat" rows="4" name="sinko_academy[teacher][bio]"><?php echo esc_textarea( $data['teacher']['bio'] ); ?></textarea>
	</label></p>
	<p><label><?php esc_html_e( 'ID портрета преподавателя', 'sinko-styling' ); ?><br>
		<input type="number" name="sinko_academy[teacher][attachment_id]" value="<?php echo esc_attr( $data['teacher']['attachment_id'] ?? '' ); ?>">
	</label></p>
	<p><label><?php esc_html_e( 'Четыре превью (JSON: title, href, attachment_id)', 'sinko-styling' ); ?></label></p>
	<textarea class="widefat code" rows="10" name="sinko_academy_teasers_json"><?php echo esc_textarea( wp_json_encode( $data['teasers'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ); ?></textarea>
	<p><label><?php esc_html_e( 'Программы (JSON)', 'sinko-styling' ); ?></label></p>
	<textarea class="widefat code" rows="16" name="sinko_academy_programs_json"><?php echo esc_textarea( wp_json_encode( $data['programs'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ); ?></textarea>
	<?php
}

add_action(
	'save_post_page',
	function ( $post_id ) {
		if ( ! isset( $_POST['sinko_academy_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_academy_nonce'] ) ), 'sinko_academy_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['sinko_academy'] ) && is_array( $_POST['sinko_academy'] ) ? wp_unslash( $_POST['sinko_academy'] ) : array();
		$data = array(
			'hero_eyebrow'  => sanitize_text_field( $raw['hero_eyebrow'] ?? '' ),
			'hero_title'    => sanitize_text_field( $raw['hero_title'] ?? '' ),
			'hero_subtitle' => sanitize_textarea_field( $raw['hero_subtitle'] ?? '' ),
			'hero_mobile_attachment_id' => absint( $raw['hero_mobile_attachment_id'] ?? 0 ),
			'video_url'     => esc_url_raw( $raw['video_url'] ?? '' ),
			'video_cover_attachment_id' => absint( $raw['video_cover_attachment_id'] ?? 0 ),
			'intro_title'   => sanitize_text_field( $raw['intro_title'] ?? '' ),
			'intro_text'    => sanitize_textarea_field( $raw['intro_text'] ?? '' ),
			'intro_attachment_id' => absint( $raw['intro_attachment_id'] ?? 0 ),
			'process_attachment_id' => absint( $raw['process_attachment_id'] ?? 0 ),
			'schedule_mode' => in_array( ( $raw['schedule_mode'] ?? '' ), array( 'forming', 'confirmed' ), true ) ? $raw['schedule_mode'] : 'forming',
			'schedule_note' => sanitize_textarea_field( $raw['schedule_note'] ?? '' ),
			'form_shortcode'=> sanitize_text_field( $raw['form_shortcode'] ?? '' ),
			'teacher'       => array(
				'name'          => sanitize_text_field( $raw['teacher']['name'] ?? '' ),
				'bio'           => sanitize_textarea_field( $raw['teacher']['bio'] ?? '' ),
				'attachment_id' => absint( $raw['teacher']['attachment_id'] ?? 0 ),
			),
		);

		if ( ! empty( $_POST['sinko_academy_teasers_json'] ) ) {
			$decoded = json_decode( wp_unslash( $_POST['sinko_academy_teasers_json'] ), true );
			if ( is_array( $decoded ) ) {
				$data['teasers'] = $decoded;
			}
		}
		if ( ! empty( $_POST['sinko_academy_programs_json'] ) ) {
			$decoded = json_decode( wp_unslash( $_POST['sinko_academy_programs_json'] ), true );
			if ( is_array( $decoded ) ) {
				$data['programs'] = $decoded;
			}
		}

		update_post_meta( $post_id, '_sinko_academy', $data );
	}
);

add_action(
	'init',
	function () {
		register_post_type(
			'sinko_academy_lead',
			array(
				'labels'          => array(
					'name'          => __( 'Заявки Академии', 'sinko-styling' ),
					'singular_name' => __( 'Заявка Академии', 'sinko-styling' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-welcome-learn-more',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}
);

add_action( 'admin_post_nopriv_sinko_academy_lead', 'sinko_handle_academy_lead' );
add_action( 'admin_post_sinko_academy_lead', 'sinko_handle_academy_lead' );

function sinko_handle_academy_lead() {
	if ( ! isset( $_POST['sinko_academy_lead_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_academy_lead_nonce'] ) ), 'sinko_academy_lead' ) ) {
		wp_safe_redirect( sinko_get_education_url() . '?lead=error#signup' );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['sinko_name'] ?? '' ) );
	$program = sanitize_text_field( wp_unslash( $_POST['sinko_program'] ?? '' ) );
	$contact = sanitize_text_field( wp_unslash( $_POST['sinko_contact'] ?? '' ) );
	$city    = sanitize_text_field( wp_unslash( $_POST['sinko_city'] ?? '' ) );

	if ( '' === $name || '' === $contact || '' === $program ) {
		wp_safe_redirect( sinko_get_education_url() . '?lead=empty#signup' );
		exit;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'sinko_academy_lead',
			'post_status' => 'private',
			'post_title'  => $name . ' — ' . $program,
		),
		true
	);

	if ( ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_sinko_name', $name );
		update_post_meta( $post_id, '_sinko_program', $program );
		update_post_meta( $post_id, '_sinko_contact', $contact );
		update_post_meta( $post_id, '_sinko_city', $city );
	}

	$admin_email = get_option( 'admin_email' );
	if ( $admin_email ) {
		wp_mail(
			$admin_email,
			'[SINKO Академия] Заявка: ' . $program,
			"Имя: {$name}\nПрограмма: {$program}\nКонтакт: {$contact}\nГород: {$city}\n"
		);
	}

	wp_safe_redirect( sinko_get_education_url() . '?lead=ok#signup' );
	exit;
}
