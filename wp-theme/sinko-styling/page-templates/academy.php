<?php
/**
 * Template Name: Академия SINKO STYLING
 * Template Post Type: page
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$content = function_exists( 'sinko_get_academy_content' ) ? sinko_get_academy_content( get_the_ID() ) : array();
$lead    = isset( $_GET['lead'] ) ? sanitize_text_field( wp_unslash( $_GET['lead'] ) ) : '';
$preselect = isset( $_GET['program'] ) ? sanitize_text_field( wp_unslash( $_GET['program'] ) ) : '';
?>
<main class="sinko-academy" id="top">
	<section class="academy-hero" aria-label="<?php esc_attr_e( 'Первый экран Академии', 'sinko-styling' ); ?>">
		<img class="academy-hero__photo" src="<?php echo esc_url( $content['hero_image'] ); ?>" alt="<?php esc_attr_e( 'Преподаватель показывает технику на модели', 'sinko-styling' ); ?>" width="2400" height="1200" decoding="async">
		<div class="academy-hero__shade"></div>
		<?php if ( ! empty( $content['hero_image_temp'] ) ) : ?>
			<span class="academy-temp-badge"><?php esc_html_e( 'Временное фото', 'sinko-styling' ); ?></span>
		<?php endif; ?>
		<div class="wrap academy-hero__grid">
			<div class="academy-hero__copy">
				<p class="academy-kicker">SINKO STYLING</p>
				<h1><?php echo esc_html( $content['hero_title'] ); ?></h1>
				<p class="academy-hero__sub"><?php echo esc_html( $content['hero_kicker'] ); ?></p>
				<p class="academy-lead"><?php echo esc_html( $content['hero_text'] ); ?></p>
				<div class="academy-hero__actions">
					<a class="academy-btn" href="#programs"><?php esc_html_e( 'Выбрать программу', 'sinko-styling' ); ?></a>
					<a class="academy-btn academy-btn--ghost" href="#signup"><?php esc_html_e( 'Узнать ближайшую дату', 'sinko-styling' ); ?></a>
				</div>
			</div>
		</div>
	</section>

	<nav class="academy-page-nav" aria-label="<?php esc_attr_e( 'Разделы страницы', 'sinko-styling' ); ?>">
		<div class="wrap academy-page-nav__inner">
			<a href="#programs"><?php esc_html_e( 'Программы', 'sinko-styling' ); ?></a>
			<a href="#process"><?php esc_html_e( 'Как проходит обучение', 'sinko-styling' ); ?></a>
			<a href="#teacher"><?php esc_html_e( 'Преподаватель', 'sinko-styling' ); ?></a>
			<a href="#signup"><?php esc_html_e( 'Запись', 'sinko-styling' ); ?></a>
		</div>
	</nav>

	<section class="academy-section" id="programs">
		<div class="wrap">
			<p class="academy-kicker"><?php esc_html_e( 'Обучение', 'sinko-styling' ); ?></p>
			<h2><?php esc_html_e( 'Выберите программу', 'sinko-styling' ); ?></h2>
			<p class="academy-lead academy-lead--narrow"><?php esc_html_e( 'Пять действующих направлений Академии. Откройте программу, чтобы увидеть содержание и перейти к записи.', 'sinko-styling' ); ?></p>

			<div class="academy-program-grid">
				<?php foreach ( $content['programs'] as $program ) : ?>
					<article class="academy-card" id="program-<?php echo esc_attr( $program['id'] ); ?>">
						<div class="academy-card__media">
							<img src="<?php echo esc_url( $program['image'] ); ?>" alt="<?php echo esc_attr( $program['title'] ); ?>" width="1200" height="900" loading="lazy" decoding="async">
							<?php if ( ! empty( $program['image_temp'] ) ) : ?>
								<span class="academy-temp-badge"><?php esc_html_e( 'Временное фото', 'sinko-styling' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="academy-card__body">
							<h3><?php echo esc_html( $program['title'] ); ?></h3>
							<p><?php echo esc_html( $program['summary'] ); ?></p>
							<button class="academy-btn academy-btn--small academy-card__toggle" type="button" aria-expanded="false" aria-controls="details-<?php echo esc_attr( $program['id'] ); ?>" data-program="<?php echo esc_attr( $program['title'] ); ?>">
								<?php esc_html_e( 'Смотреть программу', 'sinko-styling' ); ?>
							</button>
						</div>
						<div class="academy-card__details" id="details-<?php echo esc_attr( $program['id'] ); ?>" hidden>
							<div class="academy-details-grid">
								<div>
									<h4><?php esc_html_e( 'Кому подходит', 'sinko-styling' ); ?></h4>
									<p><?php echo esc_html( $program['audience'] ); ?></p>
								</div>
								<div>
									<h4><?php esc_html_e( 'Что изучите', 'sinko-styling' ); ?></h4>
									<ul>
										<?php foreach ( $program['learn'] as $item ) : ?>
											<li><?php echo esc_html( $item ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
							</div>
							<p class="academy-meta"><strong><?php esc_html_e( 'Формат', 'sinko-styling' ); ?>:</strong> <?php echo esc_html( $program['format'] ); ?></p>
							<p class="academy-meta">
								<strong><?php esc_html_e( 'Преподаватель', 'sinko-styling' ); ?>:</strong> <?php echo esc_html( $program['teacher'] ); ?>
								<?php if ( ! empty( $program['city'] ) ) : ?> · <?php echo esc_html( $program['city'] ); ?><?php endif; ?>
								<?php if ( ! empty( $program['date'] ) ) : ?> · <?php echo esc_html( $program['date'] ); ?><?php endif; ?>
								<?php if ( ! empty( $program['duration'] ) ) : ?> · <?php echo esc_html( $program['duration'] ); ?><?php endif; ?>
								<?php if ( ! empty( $program['price'] ) ) : ?> · <?php echo esc_html( $program['price'] ); ?><?php endif; ?>
							</p>
							<a class="academy-btn academy-btn--small academy-signup-link" href="#signup" data-program="<?php echo esc_attr( $program['title'] ); ?>">
								<?php echo ( 'confirmed' === $content['schedule_mode'] && ! empty( $program['date'] ) ) ? esc_html__( 'Записаться', 'sinko-styling' ) : esc_html__( 'Узнать ближайшую дату', 'sinko-styling' ); ?>
							</a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="academy-section academy-section--band" id="process">
		<div class="wrap academy-split">
			<div class="academy-split__media">
				<img src="<?php echo esc_url( $content['process_image'] ); ?>" alt="<?php esc_attr_e( 'Преподаватель объясняет технику на модели', 'sinko-styling' ); ?>" width="1600" height="1000" loading="lazy" decoding="async">
				<?php if ( ! empty( $content['process_image_temp'] ) ) : ?>
					<span class="academy-temp-badge"><?php esc_html_e( 'Временное фото', 'sinko-styling' ); ?></span>
				<?php endif; ?>
			</div>
			<div>
				<p class="academy-kicker"><?php esc_html_e( 'Формат', 'sinko-styling' ); ?></p>
				<h2><?php esc_html_e( 'Как проходит обучение', 'sinko-styling' ); ?></h2>
				<div class="academy-steps">
					<article>
						<h3><?php esc_html_e( 'Разбираем волосы перед процедурой', 'sinko-styling' ); ?></h3>
						<p><?php esc_html_e( 'Учимся читать историю окрашиваний и прошлых услуг, оценивать состояние волос и понимать, когда процедуру лучше отложить или заменить.', 'sinko-styling' ); ?></p>
					</article>
					<article>
						<h3><?php esc_html_e( 'Изучаем технику работы', 'sinko-styling' ); ?></h3>
						<p><?php esc_html_e( 'Разбираем этапы на кресле: выбор состава, контроль процесса и ошибки, которые меняют результат. Преподаватель показывает технику; объём самостоятельной практики уточняется для каждой группы.', 'sinko-styling' ); ?></p>
					</article>
					<article>
						<h3><?php esc_html_e( 'Обсуждаем результат и домашний уход', 'sinko-styling' ); ?></h3>
						<p><?php esc_html_e( 'Фиксируем, что сказать клиенту после услуги и какой домашний уход поддерживает результат в салоне.', 'sinko-styling' ); ?></p>
					</article>
				</div>
			</div>
		</div>

		<div class="wrap academy-fit">
			<h3><?php esc_html_e( 'Кому подойдёт обучение', 'sinko-styling' ); ?></h3>
			<div class="academy-fit__grid">
				<div>
					<strong><?php esc_html_e( 'Осваиваете новую процедуру', 'sinko-styling' ); ?></strong>
					<p><?php esc_html_e( 'Выберите направление и уточните, какая подготовка нужна перед занятием.', 'sinko-styling' ); ?></p>
				</div>
				<div>
					<strong><?php esc_html_e( 'Уже работаете с этой техникой', 'sinko-styling' ); ?></strong>
					<p><?php esc_html_e( 'Посмотрите содержание курса и уточните, разбираются ли на нём случаи из вашей практики.', 'sinko-styling' ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<section class="academy-section" id="teacher">
		<div class="wrap academy-split academy-split--teacher">
			<div>
				<p class="academy-kicker"><?php esc_html_e( 'Команда', 'sinko-styling' ); ?></p>
				<h2><?php esc_html_e( 'Преподаватель Академии', 'sinko-styling' ); ?></h2>
				<h3 class="academy-teacher-name"><?php echo esc_html( $content['teacher']['name'] ); ?></h3>
				<p class="academy-lead"><?php echo esc_html( $content['teacher']['bio'] ); ?></p>
				<p class="academy-meta"><?php esc_html_e( 'Ведёт программы Академии по направлениям этой страницы. Точный список групп для ближайших дат подтверждается при записи.', 'sinko-styling' ); ?></p>
			</div>
			<div class="academy-split__media academy-split__media--portrait">
				<img src="<?php echo esc_url( $content['teacher']['image'] ); ?>" alt="<?php echo esc_attr( $content['teacher']['name'] ); ?>" width="1200" height="1500" loading="lazy" decoding="async">
				<?php if ( ! empty( $content['teacher']['image_temp'] ) ) : ?>
					<span class="academy-temp-badge"><?php esc_html_e( 'Временное фото', 'sinko-styling' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="academy-section academy-section--band" id="signup">
		<div class="wrap academy-signup">
			<div>
				<p class="academy-kicker"><?php esc_html_e( 'Запись', 'sinko-styling' ); ?></p>
				<h2><?php echo ( 'confirmed' === $content['schedule_mode'] ) ? esc_html__( 'Ближайшие группы', 'sinko-styling' ) : esc_html__( 'Узнать ближайшую дату', 'sinko-styling' ); ?></h2>
				<p class="academy-lead"><?php echo esc_html( $content['schedule_note'] ); ?></p>
				<?php if ( 'ok' === $lead ) : ?>
					<p class="academy-form-status academy-form-status--ok" role="status"><?php esc_html_e( 'Заявка отправлена. Мы свяжемся с вами и сообщим ближайшую дату по выбранной программе.', 'sinko-styling' ); ?></p>
				<?php elseif ( in_array( $lead, array( 'empty', 'error' ), true ) ) : ?>
					<p class="academy-form-status academy-form-status--err" role="status"><?php esc_html_e( 'Проверьте имя, контакт и программу — и отправьте форму ещё раз.', 'sinko-styling' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="academy-signup__form">
				<?php if ( ! empty( $content['form_shortcode'] ) ) : ?>
					<?php echo do_shortcode( $content['form_shortcode'] ); ?>
				<?php else : ?>
					<form class="academy-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="sinko_academy_lead">
						<?php wp_nonce_field( 'sinko_academy_lead', 'sinko_academy_lead_nonce' ); ?>
						<label>
							<span><?php esc_html_e( 'Имя', 'sinko-styling' ); ?></span>
							<input type="text" name="sinko_name" required autocomplete="name">
						</label>
						<label>
							<span><?php esc_html_e( 'Программа', 'sinko-styling' ); ?></span>
							<select name="sinko_program" id="sinko-program" required>
								<option value=""><?php esc_html_e( 'Выберите программу', 'sinko-styling' ); ?></option>
								<?php foreach ( $content['programs'] as $program ) : ?>
									<option value="<?php echo esc_attr( $program['title'] ); ?>" <?php selected( $preselect, $program['title'] ); ?>><?php echo esc_html( $program['title'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e( 'Телефон или мессенджер', 'sinko-styling' ); ?></span>
							<input type="text" name="sinko_contact" required autocomplete="tel" placeholder="+7… / Telegram / WhatsApp">
						</label>
						<label>
							<span><?php esc_html_e( 'Город (если нужен для подбора группы)', 'sinko-styling' ); ?></span>
							<input type="text" name="sinko_city" autocomplete="address-level2">
						</label>
						<button class="academy-btn" type="submit"><?php esc_html_e( 'Узнать ближайшую дату', 'sinko-styling' ); ?></button>
						<p class="academy-form-note"><?php esc_html_e( 'Отправляя заявку, вы соглашаетесь на связь по указанному контакту для записи на обучение.', 'sinko-styling' ); ?></p>
					</form>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="academy-section academy-cta-products">
		<div class="wrap academy-cta-products__inner">
			<div>
				<h2><?php esc_html_e( 'Продукты для салона и дома', 'sinko-styling' ); ?></h2>
				<p class="academy-lead"><?php esc_html_e( 'После обучения можно подобрать составы и уход в каталоге SINKO STYLING.', 'sinko-styling' ); ?></p>
			</div>
			<a class="academy-btn" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Перейти к продуктам', 'sinko-styling' ); ?></a>
		</div>
	</section>
</main>
<?php
get_footer();
