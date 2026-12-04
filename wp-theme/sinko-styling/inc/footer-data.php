<?php
/**
 * Footer content for L’Oréal-like site footer.
 * Override via filter `sinko_footer_data` or Theme Customizer later.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array<string, mixed>
 */
function sinko_get_footer_data() {
	$education = function_exists( 'sinko_get_education_url' ) ? sinko_get_education_url() : home_url( '/education/' );
	$shop      = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$home      = home_url( '/' );
	$partners  = is_front_page() ? '#partners' : home_url( '/#partners' );

	$data = array(
		'hotline_label' => 'Горячая линия',
		'hotline_hours' => 'с 9:00 до 21:00',
		'phone'         => '+7 (925) 492-01-63',
		'phone_href'    => 'tel:+79254920163',
		'email'         => 'prokerastase@yandex.ru',
		'email_href'    => 'mailto:prokerastase@yandex.ru',
		'clients'       => array(
			array( 'label' => 'Уход за волосами', 'url' => $home ),
			array( 'label' => 'Окрашивание', 'url' => $home ),
			array( 'label' => 'Реконструкция волос', 'url' => $home ),
			array( 'label' => 'Обучение', 'url' => $education ),
		),
		'brand'         => array(
			array( 'label' => 'О бренде', 'url' => '' ), // inactive until page exists
			array( 'label' => 'Блог', 'url' => '' ), // missing
		),
		'pro'           => array(
			array( 'label' => 'Академия SINKO STYLING', 'url' => $education ),
			array( 'label' => 'Программы тренингов', 'url' => $education . '#programs' ),
			array( 'label' => 'Сотрудничество', 'url' => $partners ),
		),
		'newsletter'    => array(
			'label' => 'Подписаться на рассылку',
			'url'   => '', // missing
		),
		'community'     => array(
			'label' => 'Сообщество бренда',
			'url'   => '', // missing
		),
		'partners'      => array(), // missing logos/links
		'legal_links'   => array(
			array( 'label' => 'Политика обработки персональных данных', 'url' => '' ),
			array( 'label' => 'Правила пользования сайтом', 'url' => '' ),
		),
		'legal_entity'  => 'ООО «КЛМ»',
		'legal_inn'     => '', // missing
		'legal_address' => '', // missing
		'disclaimer'    => '',
	);

	/**
	 * Filter footer dataset.
	 *
	 * @param array<string, mixed> $data Footer data.
	 */
	return apply_filters( 'sinko_footer_data', $data );
}
