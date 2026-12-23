<?php
/**
 * Site footer — L’Oréal Professionnel structure, SINKO STYLING content.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data = function_exists( 'sinko_get_footer_data' ) ? sinko_get_footer_data() : array();
$footer_lead_status = isset( $_GET['footer_lead'] ) ? sanitize_text_field( wp_unslash( $_GET['footer_lead'] ) ) : '';
$logo_png = get_stylesheet_directory() . '/assets/images/logo-sinko-styling.png';
$logo_url = file_exists( $logo_png )
	? get_stylesheet_directory_uri() . '/assets/images/logo-sinko-styling.png'
	: get_stylesheet_directory_uri() . '/assets/images/logo-sinko-styling.jpg';

$render_link = static function ( $item ) {
	$label = isset( $item['label'] ) ? (string) $item['label'] : '';
	$url   = isset( $item['url'] ) ? (string) $item['url'] : '';
	if ( '' === $label ) {
		return;
	}
	if ( $url ) {
		printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $label ) );
		return;
	}
	printf( '<span class="sinko-footer__inactive">%s</span>', esc_html( $label ) );
};
?>
<footer class="sinko-footer" id="contacts">
	<div class="sinko-footer__hotline">
		<div class="sinko-footer__hotline-inner">
			<span class="sinko-footer__hotline-text">
				<?php echo esc_html( $data['hotline_label'] ?? 'Горячая линия' ); ?>
				<?php if ( ! empty( $data['hotline_hours'] ) ) : ?>
					<?php echo esc_html( ' ' . $data['hotline_hours'] ); ?>
				<?php else : ?>
					<span class="sinko-footer__need"> · укажите часы работы</span>
				<?php endif; ?>
			</span>
			<a class="sinko-footer__phone" href="<?php echo esc_url( $data['phone_href'] ?? 'tel:+79254920163' ); ?>">
				<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path fill="currentColor" d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.2 1.2.4 2.5.6 3.8.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.6.6 3.8.1.4 0 .8-.3 1.1L6.6 10.8z"/>
				</svg>
				<?php echo esc_html( $data['phone'] ?? '+7 (925) 492-01-63' ); ?>
			</a>
		</div>
	</div>

	<div class="sinko-footer__main">
		<div class="sinko-footer__main-inner">
			<div class="sinko-footer__brand">
				<a class="sinko-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="SINKO STYLING">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="SINKO STYLING" width="96" height="110" decoding="async">
				</a>
			</div>

			<div class="sinko-footer__cols">
				<div class="sinko-footer__col">
					<p class="sinko-footer__heading"><?php esc_html_e( 'Клиентам', 'sinko-styling' ); ?></p>
					<?php foreach ( (array) ( $data['clients'] ?? array() ) as $item ) : ?>
						<?php $render_link( $item ); ?>
					<?php endforeach; ?>

					<p class="sinko-footer__heading sinko-footer__heading--spaced"><?php esc_html_e( 'Бренд', 'sinko-styling' ); ?></p>
					<?php foreach ( (array) ( $data['brand'] ?? array() ) as $item ) : ?>
						<?php $render_link( $item ); ?>
					<?php endforeach; ?>
				</div>

				<div class="sinko-footer__col">
					<p class="sinko-footer__heading"><?php esc_html_e( 'Профессионалам', 'sinko-styling' ); ?></p>
					<?php foreach ( (array) ( $data['pro'] ?? array() ) as $item ) : ?>
						<?php $render_link( $item ); ?>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="sinko-footer__aside">
				<?php
				$newsletter = $data['newsletter'] ?? array();
				$community  = $data['community'] ?? array();
				?>
				<button type="button" class="sinko-footer__cta sinko-footer__cta--button" data-capture-open="newsletter">
					<span class="sinko-footer__cta-icon" aria-hidden="true">✉</span>
					<span><?php echo esc_html( $newsletter['label'] ?? __( 'Подписаться на рассылку', 'sinko-styling' ) ); ?></span>
				</button>

				<?php if ( ! empty( $community['url'] ) ) : ?>
					<a class="sinko-footer__cta" href="<?php echo esc_url( $community['url'] ); ?>">
						<span class="sinko-footer__cta-icon" aria-hidden="true">♡</span>
						<span><?php echo esc_html( $community['label'] ); ?></span>
					</a>
				<?php else : ?>
					<span class="sinko-footer__cta sinko-footer__cta--disabled">
						<span class="sinko-footer__cta-icon" aria-hidden="true">♡</span>
						<span><?php echo esc_html( $community['label'] ?? __( 'Сообщество бренда', 'sinko-styling' ) ); ?></span>
					</span>
				<?php endif; ?>

				<p class="sinko-footer__heading sinko-footer__heading--spaced"><?php esc_html_e( 'Контакты', 'sinko-styling' ); ?></p>
				<a href="<?php echo esc_url( $data['email_href'] ?? 'mailto:prokerastase@yandex.ru' ); ?>"><?php echo esc_html( $data['email'] ?? 'prokerastase@yandex.ru' ); ?></a>

				<p class="sinko-footer__heading sinko-footer__heading--spaced"><?php esc_html_e( 'Наши официальные партнеры', 'sinko-styling' ); ?></p>
				<?php if ( ! empty( $data['partners'] ) ) : ?>
					<div class="sinko-footer__partners" role="list">
						<?php foreach ( (array) $data['partners'] as $partner ) : ?>
							<?php
							$label  = (string) ( $partner['label'] ?? '' );
							$url    = (string) ( $partner['url'] ?? '' );
							$image  = (string) ( $partner['image'] ?? '' );
							$active = ! empty( $partner['active'] ) && $url;
							$abbr   = ! empty( $partner['abbr'] )
								? (string) $partner['abbr']
								: mb_substr( $label !== '' ? $label : 'P', 0, 1 );
							$class  = 'sinko-footer__partner' . ( $active ? '' : ' sinko-footer__partner--inactive' );
							?>
							<?php if ( $active ) : ?>
								<a class="<?php echo esc_attr( $class ); ?>" role="listitem" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>">
									<?php if ( $image ) : ?>
										<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $label ); ?>" width="56" height="56" decoding="async">
									<?php else : ?>
										<span><?php echo esc_html( $abbr ); ?></span>
									<?php endif; ?>
								</a>
							<?php else : ?>
								<span class="<?php echo esc_attr( $class ); ?>" role="listitem" aria-label="<?php echo esc_attr( $label . ' — скоро' ); ?>" title="<?php echo esc_attr( $label . ' — скоро' ); ?>">
									<?php if ( $image ) : ?>
										<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $label ); ?>" width="56" height="56" decoding="async">
									<?php else : ?>
										<span><?php echo esc_html( $abbr ); ?></span>
									<?php endif; ?>
								</span>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="sinko-footer__need"><?php esc_html_e( 'Добавьте логотипы и ссылки партнёров', 'sinko-styling' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div id="newsletter-capture" class="sinko-capture" hidden>
		<div class="sinko-capture__backdrop" data-capture-close></div>
		<div class="sinko-capture__dialog" role="dialog" aria-modal="true" aria-labelledby="sinko-capture-title">
			<button type="button" class="sinko-capture__close" data-capture-close aria-label="<?php esc_attr_e( 'Закрыть', 'sinko-styling' ); ?>">×</button>
			<p class="sinko-capture__kicker"><?php esc_html_e( 'ПОДПИСКА НА РАССЫЛКУ', 'sinko-styling' ); ?></p>
			<h3 id="sinko-capture-title"><?php esc_html_e( 'Оставьте контакты', 'sinko-styling' ); ?></h3>
			<p class="sinko-capture__lead"><?php esc_html_e( 'Мы отправим вам новости и специальные предложения SINKO STYLING.', 'sinko-styling' ); ?></p>

			<?php if ( 'ok' === $footer_lead_status ) : ?>
				<p class="sinko-capture__notice sinko-capture__notice--ok"><?php esc_html_e( 'Спасибо! Заявка отправлена в Битрикс.', 'sinko-styling' ); ?></p>
			<?php elseif ( 'saved' === $footer_lead_status ) : ?>
				<p class="sinko-capture__notice sinko-capture__notice--warn"><?php esc_html_e( 'Заявка сохранена, но в Битрикс не отправлена: проверьте webhook.', 'sinko-styling' ); ?></p>
			<?php elseif ( in_array( $footer_lead_status, array( 'empty', 'error' ), true ) ) : ?>
				<p class="sinko-capture__notice sinko-capture__notice--warn"><?php esc_html_e( 'Проверьте заполнение формы и попробуйте снова.', 'sinko-styling' ); ?></p>
			<?php endif; ?>

			<form class="sinko-capture__form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
				<input type="hidden" name="action" value="sinko_footer_capture">
				<?php wp_nonce_field( 'sinko_footer_capture', 'sinko_footer_capture_nonce' ); ?>
				<label>
					<span><?php esc_html_e( 'Имя', 'sinko-styling' ); ?></span>
					<input type="text" name="sinko_first_name" autocomplete="given-name" required>
				</label>
				<label>
					<span><?php esc_html_e( 'Фамилия', 'sinko-styling' ); ?></span>
					<input type="text" name="sinko_last_name" autocomplete="family-name" required>
				</label>
				<label>
					<span><?php esc_html_e( 'Контактный телефон', 'sinko-styling' ); ?></span>
					<input type="tel" name="sinko_phone" autocomplete="tel" required>
				</label>
				<label>
					<span><?php esc_html_e( 'Электронный адрес', 'sinko-styling' ); ?></span>
					<input type="email" name="sinko_email" autocomplete="email" required>
				</label>
				<button type="submit" class="sinko-capture__submit"><?php esc_html_e( 'Подписаться', 'sinko-styling' ); ?></button>
			</form>
		</div>
	</div>

	<div class="sinko-footer__legal-row">
		<div class="sinko-footer__legal-row-inner">
			<?php foreach ( (array) ( $data['legal_links'] ?? array() ) as $item ) : ?>
				<?php $render_link( $item ); ?>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="sinko-footer__bottom">
		<div class="sinko-footer__bottom-inner">
			<p>
				<?php if ( ! empty( $data['legal_entity'] ) ) : ?>
					<?php echo esc_html( $data['legal_entity'] ); ?>
				<?php endif; ?>
				<?php if ( ! empty( $data['legal_inn'] ) ) : ?>
					<?php echo esc_html( ' · ИНН ' . $data['legal_inn'] ); ?>
				<?php endif; ?>
				<?php if ( ! empty( $data['legal_address'] ) ) : ?>
					<?php echo esc_html( ' · ' . $data['legal_address'] ); ?>
				<?php endif; ?>
			</p>
			<?php if ( ! empty( $data['disclaimer'] ) ) : ?>
				<p><?php echo esc_html( $data['disclaimer'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
