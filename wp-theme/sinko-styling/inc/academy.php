<?php
/**
 * Academy / Education page: seed, defaults, admin fields, lead form.
 *
 * Edit content: Pages → Обучение (template «Академия SINKO STYLING»)
 * or the meta boxes on that page.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default academy content (used until overridden in page meta / media library).
 *
 * @return array<string, mixed>
 */
function sinko_academy_defaults() {
	$img = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/';

	return array(
		'hero_title'    => 'Академия SINKO STYLING',
		'hero_kicker'   => 'Обучение для парикмахеров и мастеров по волосам',
		'hero_text'     => 'Кератиновое выпрямление, ботокс для волос, реконструкция SPLEX, биозавивка и химическое выпрямление. Выберите процедуру, которую хотите освоить или увереннее выполнять в салоне.',
		'hero_image'    => $img . 'hair-temporary.jpg',
		'hero_image_temp' => true,
		'process_image' => $img . 'hair-temporary.jpg',
		'process_image_temp' => true,
		'teacher'       => array(
			'name'        => 'Валерий Романовский',
			'role'        => 'Преподаватель Академии SINKO STYLING',
			'bio'         => 'Практикующий мастер по восстановлению и изменению формы волос. Ведёт программы Академии по кератиновому выпрямлению, ботоксу, реконструкции, биозавивке и химическому выпрямлению — в формате, понятном мастеру в салоне.',
			'image'       => $img . 'hair-temporary.jpg',
			'image_temp'  => true,
			'programs'    => array( 'keratin', 'botox', 'splex', 'curly', 'chemical' ),
		),
		'schedule_mode' => 'forming', // forming | confirmed
		'schedule_note' => 'Выберите программу и оставьте контакт. Мы сообщим ближайшую дату и расскажем об условиях участия.',
		'form_shortcode'=> '',
		'programs'      => array(
			array(
				'id'          => 'keratin',
				'title'       => 'Кератиновое выпрямление',
				'summary'     => 'Разберём, как оценить состояние волос, выбрать состав и технику работы, а затем объяснить клиенту, как ухаживать за волосами дома.',
				'audience'    => 'Мастерам, которые осваивают кератин или хотят увереннее работать с разными состояниями волос. Желателен базовый опыт парикмахера.',
				'learn'       => array(
					'Как читать историю волос и оценивать пригодность к процедуре',
					'Как выбрать состав и технику под конкретный запрос',
					'Какие ошибки меняют результат на кресле',
					'Что объяснить клиенту про домашний уход после услуги',
				),
				'format'      => 'Формат и объём практики уточняются при записи на ближайшую группу.',
				'image'       => $img . 'hair-temporary.jpg',
				'image_temp'  => true,
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'botox',
				'title'       => 'Ботокс для волос',
				'summary'     => 'Разберём, каким волосам подходит процедура и как подобрать салонный уход под состояние волос и запрос клиента.',
				'audience'    => 'Мастерам ухода, которые хотят системно подбирать ботокс под тип и состояние волос.',
				'learn'       => array(
					'Когда ботокс уместен, а когда лучше другая процедура',
					'Как читать состояние волос до нанесения',
					'Как выстроить этапы салонного ухода',
					'Что рекомендовать клиенту домой',
				),
				'format'      => 'Формат и объём практики уточняются при записи на ближайшую группу.',
				'image'       => $img . 'argan-500.jpg',
				'image_temp'  => true,
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'splex',
				'title'       => 'Реконструкция волос SPLEX',
				'summary'     => 'Разберём назначение составов SPLEX, этапы салонной процедуры и выбор программы реконструкции по состоянию волос.',
				'audience'    => 'Мастерам, которые работают с повреждёнными волосами и хотят понятный протокол реконструкции SPLEX.',
				'learn'       => array(
					'Назначение составов SPLEX в салонной схеме',
					'Как выбрать программу реконструкции по состоянию волос',
					'Этапы процедуры и контроль результата',
					'Как объяснить клиенту эффект и домашний уход',
				),
				'format'      => 'Формат и объём практики уточняются при записи на ближайшую группу.',
				'image'       => $img . 'fm-free-500.png',
				'image_temp'  => true,
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'curly',
				'title'       => 'Биозавивка',
				'summary'     => 'Разберём, как оценить волосы перед завивкой, подобрать форму и размер локона и объяснить клиенту, как ухаживать за завитком.',
				'audience'    => 'Мастерам, которые осваивают биозавивку или хотят стабильнее получать форму локона.',
				'learn'       => array(
					'Оценка волос и противопоказания перед завивкой',
					'Подбор формы и размера локона под лицо и запрос',
					'Техника накрутки и контроль процесса',
					'Домашний уход, который сохраняет завиток',
				),
				'format'      => 'Формат и объём практики уточняются при записи на ближайшую группу.',
				'image'       => $img . 'curly-front.jpg',
				'image_temp'  => true,
				'teacher'     => 'Валерий Романовский',
				'city'        => '',
				'date'        => '',
				'duration'    => '',
				'price'       => '',
			),
			array(
				'id'          => 'chemical',
				'title'       => 'Химическое выпрямление волос',
				'summary'     => 'Разберём, как учитывать историю окрашиваний и прошлых процедур, оценивать пригодность волос и выбирать протокол выпрямления.',
				'audience'    => 'Мастерам, которые работают с выпрямлением и хотят безопаснее учитывать историю волос.',
				'learn'       => array(
					'Как читать историю окрашиваний и прошлых процедур',
					'Когда волосы пригодны к химическому выпрямлению',
					'Как выбрать протокол под исходное состояние',
					'Что сказать клиенту о результате и уходе',
				),
				'format'      => 'Формат и объём практики уточняются при записи на ближайшую группу.',
				'image'       => $img . 'moringa-500.jpg',
				'image_temp'  => true,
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
	if ( ! is_array( $saved ) || empty( $saved ) ) {
		// Featured image overrides hero if set.
		if ( has_post_thumbnail( $post_id ) ) {
			$defaults['hero_image']     = get_the_post_thumbnail_url( $post_id, 'full' );
			$defaults['hero_image_temp'] = false;
		}
		return $defaults;
	}

	$content = array_replace_recursive( $defaults, $saved );

	if ( ! empty( $saved['hero_attachment_id'] ) ) {
		$url = wp_get_attachment_image_url( (int) $saved['hero_attachment_id'], 'full' );
		if ( $url ) {
			$content['hero_image']      = $url;
			$content['hero_image_temp'] = false;
		}
	} elseif ( has_post_thumbnail( $post_id ) ) {
		$content['hero_image']      = get_the_post_thumbnail_url( $post_id, 'full' );
		$content['hero_image_temp'] = false;
	}

	foreach ( array( 'process', 'teacher' ) as $key ) {
		$att_key = $key . '_attachment_id';
		if ( 'teacher' === $key && ! empty( $saved['teacher']['attachment_id'] ) ) {
			$url = wp_get_attachment_image_url( (int) $saved['teacher']['attachment_id'], 'full' );
			if ( $url ) {
				$content['teacher']['image']     = $url;
				$content['teacher']['image_temp'] = false;
			}
		} elseif ( ! empty( $saved[ $att_key ] ) ) {
			$url = wp_get_attachment_image_url( (int) $saved[ $att_key ], 'full' );
			if ( $url ) {
				$content[ $key . '_image' ]      = $url;
				$content[ $key . '_image_temp' ] = false;
			}
		}
	}

	if ( ! empty( $saved['programs'] ) && is_array( $saved['programs'] ) ) {
		foreach ( $saved['programs'] as $i => $program ) {
			if ( empty( $program['attachment_id'] ) ) {
				continue;
			}
			$url = wp_get_attachment_image_url( (int) $program['attachment_id'], 'large' );
			if ( $url && isset( $content['programs'][ $i ] ) ) {
				$content['programs'][ $i ]['image']      = $url;
				$content['programs'][ $i ]['image_temp'] = false;
			}
		}
	}

	return $content;
}

/**
 * Create /education/ page once and assign academy template.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'sinko_academy_page_seeded_v1' ) ) {
			return;
		}

		$existing = get_page_by_path( 'education' );
		if ( $existing ) {
			update_post_meta( $existing->ID, '_wp_page_template', 'page-templates/academy.php' );
			update_option( 'sinko_academy_page_id', (int) $existing->ID, false );
			update_option( 'sinko_academy_page_seeded_v1', 1, false );
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => 'Обучение',
				'post_name'    => 'education',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => "<!-- wp:paragraph -->\n<p>Страница Академии SINKO STYLING. Основные тексты, программы и фото редактируются в полях ниже на этой странице и в медиатеке.</p>\n<!-- /wp:paragraph -->",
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
 * Education page URL helper.
 */
function sinko_get_education_url() {
	$page_id = (int) get_option( 'sinko_academy_page_id' );
	if ( $page_id ) {
		return get_permalink( $page_id );
	}
	$page = get_page_by_path( 'education' );
	return $page ? get_permalink( $page ) : home_url( '/education/' );
}

/**
 * Admin meta box for academy fields.
 */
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
		echo '<p>' . esc_html__( 'Выберите шаблон страницы «Академия SINKO STYLING», чтобы редактировать эти поля.', 'sinko-styling' ) . '</p>';
		return;
	}

	wp_nonce_field( 'sinko_academy_save', 'sinko_academy_nonce' );
	$data = sinko_get_academy_content( $post->ID );
	$mode = $data['schedule_mode'];
	?>
	<p><strong><?php esc_html_e( 'Где править', 'sinko-styling' ); ?>:</strong> <?php esc_html_e( 'тексты героя и расписания — здесь; фото — через «Избранное изображение» (первый экран) и поля attachment ID / Медиатека; программы — JSON ниже или замена картинок по ID вложения.', 'sinko-styling' ); ?></p>
	<p>
		<label><?php esc_html_e( 'Заголовок первого экрана', 'sinko-styling' ); ?><br>
			<input type="text" class="widefat" name="sinko_academy[hero_title]" value="<?php echo esc_attr( $data['hero_title'] ); ?>">
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Подзаголовок', 'sinko-styling' ); ?><br>
			<input type="text" class="widefat" name="sinko_academy[hero_kicker]" value="<?php echo esc_attr( $data['hero_kicker'] ); ?>">
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Текст первого экрана', 'sinko-styling' ); ?><br>
			<textarea class="widefat" rows="4" name="sinko_academy[hero_text]"><?php echo esc_textarea( $data['hero_text'] ); ?></textarea>
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Режим блока записи', 'sinko-styling' ); ?><br>
			<select name="sinko_academy[schedule_mode]">
				<option value="forming" <?php selected( $mode, 'forming' ); ?>><?php esc_html_e( 'Расписание формируется', 'sinko-styling' ); ?></option>
				<option value="confirmed" <?php selected( $mode, 'confirmed' ); ?>><?php esc_html_e( 'Есть подтверждённые даты', 'sinko-styling' ); ?></option>
			</select>
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Текст блока записи', 'sinko-styling' ); ?><br>
			<textarea class="widefat" rows="3" name="sinko_academy[schedule_note]"><?php echo esc_textarea( $data['schedule_note'] ); ?></textarea>
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Шорткод формы (Fluent Forms / Elementor), если уже настроен', 'sinko-styling' ); ?><br>
			<input type="text" class="widefat" name="sinko_academy[form_shortcode]" value="<?php echo esc_attr( $data['form_shortcode'] ); ?>" placeholder='[fluentform id="1"]'>
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Преподаватель — имя', 'sinko-styling' ); ?><br>
			<input type="text" class="widefat" name="sinko_academy[teacher][name]" value="<?php echo esc_attr( $data['teacher']['name'] ); ?>">
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'Преподаватель — биография', 'sinko-styling' ); ?><br>
			<textarea class="widefat" rows="4" name="sinko_academy[teacher][bio]"><?php echo esc_textarea( $data['teacher']['bio'] ); ?></textarea>
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'ID вложения портрета преподавателя (Медиатека)', 'sinko-styling' ); ?><br>
			<input type="number" name="sinko_academy[teacher][attachment_id]" value="<?php echo esc_attr( $data['teacher']['attachment_id'] ?? '' ); ?>">
		</label>
	</p>
	<p>
		<label><?php esc_html_e( 'ID вложения фото «Как проходит обучение»', 'sinko-styling' ); ?><br>
			<input type="number" name="sinko_academy[process_attachment_id]" value="<?php echo esc_attr( $data['process_attachment_id'] ?? '' ); ?>">
		</label>
	</p>
	<p><label><?php esc_html_e( 'Программы (JSON). Меняйте title, summary, learn, format, date, price, attachment_id.', 'sinko-styling' ); ?></label></p>
	<textarea class="widefat code" rows="18" name="sinko_academy_programs_json"><?php echo esc_textarea( wp_json_encode( $data['programs'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) ); ?></textarea>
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
			'hero_title'    => sanitize_text_field( $raw['hero_title'] ?? '' ),
			'hero_kicker'   => sanitize_text_field( $raw['hero_kicker'] ?? '' ),
			'hero_text'     => sanitize_textarea_field( $raw['hero_text'] ?? '' ),
			'schedule_mode' => in_array( ( $raw['schedule_mode'] ?? '' ), array( 'forming', 'confirmed' ), true ) ? $raw['schedule_mode'] : 'forming',
			'schedule_note' => sanitize_textarea_field( $raw['schedule_note'] ?? '' ),
			'form_shortcode'=> sanitize_text_field( $raw['form_shortcode'] ?? '' ),
			'process_attachment_id' => absint( $raw['process_attachment_id'] ?? 0 ),
			'teacher'       => array(
				'name'          => sanitize_text_field( $raw['teacher']['name'] ?? '' ),
				'bio'           => sanitize_textarea_field( $raw['teacher']['bio'] ?? '' ),
				'attachment_id' => absint( $raw['teacher']['attachment_id'] ?? 0 ),
			),
		);

		if ( ! empty( $_POST['sinko_academy_programs_json'] ) ) {
			$decoded = json_decode( wp_unslash( $_POST['sinko_academy_programs_json'] ), true );
			if ( is_array( $decoded ) ) {
				$data['programs'] = $decoded;
			}
		}

		update_post_meta( $post_id, '_sinko_academy', $data );
	}
);

/**
 * Register lead CPT for academy form submissions.
 */
add_action(
	'init',
	function () {
		register_post_type(
			'sinko_academy_lead',
			array(
				'labels'       => array(
					'name'          => __( 'Заявки Академии', 'sinko-styling' ),
					'singular_name' => __( 'Заявка Академии', 'sinko-styling' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'menu_icon'    => 'dashicons-welcome-learn-more',
				'supports'     => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}
);

/**
 * Handle academy lead form.
 */
add_action(
	'admin_post_nopriv_sinko_academy_lead',
	'sinko_handle_academy_lead'
);
add_action(
	'admin_post_sinko_academy_lead',
	'sinko_handle_academy_lead'
);

function sinko_handle_academy_lead() {
	if ( ! isset( $_POST['sinko_academy_lead_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_academy_lead_nonce'] ) ), 'sinko_academy_lead' ) ) {
		wp_safe_redirect( sinko_get_education_url() . '?lead=error#signup' );
		exit;
	}

	$name     = sanitize_text_field( wp_unslash( $_POST['sinko_name'] ?? '' ) );
	$program  = sanitize_text_field( wp_unslash( $_POST['sinko_program'] ?? '' ) );
	$contact  = sanitize_text_field( wp_unslash( $_POST['sinko_contact'] ?? '' ) );
	$city     = sanitize_text_field( wp_unslash( $_POST['sinko_city'] ?? '' ) );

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
