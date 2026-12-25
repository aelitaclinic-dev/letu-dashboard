<?php
/**
 * Footer content for L’Oréal-like site footer.
 * Social / legal source: maat-impera.ru (adapted for SINKO STYLING).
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
	$home      = home_url( '/' );
	$partners  = is_front_page() ? '#partners' : home_url( '/#partners' );
	$privacy   = function_exists( 'sinko_get_legal_url' ) ? sinko_get_legal_url( 'privacy' ) : home_url( '/privacy-policy/' );
	$terms     = function_exists( 'sinko_get_legal_url' ) ? sinko_get_legal_url( 'terms' ) : home_url( '/terms/' );

	$telegram = 'https://t.me/maat_distribution';
	$vk       = 'https://vk.ru/maat_distribution';
	$img_base = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/partners/';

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
			array( 'label' => 'О бренде', 'url' => '' ),
			array( 'label' => 'Блог', 'url' => '' ),
		),
		'pro'           => array(
			array( 'label' => 'Академия SINKO STYLING', 'url' => $education ),
			array( 'label' => 'Программы тренингов', 'url' => $education . '#programs' ),
			array( 'label' => 'Сотрудничество', 'url' => $partners ),
		),
		'newsletter'    => array(
			'label' => 'Подписаться на рассылку',
			'url'   => $telegram,
		),
		'community'     => array(
			'label' => 'Сообщество бренда',
			'url'   => $vk,
		),
		// Marketplace partners — inactive until store URLs are provided.
		'partners'      => array(
			array(
				'label'  => 'Wildberries',
				'url'    => '',
				'image'  => $img_base . 'wb.svg',
				'active' => false,
			),
			array(
				'label'  => 'Магазин ООО',
				'url'    => '',
				'image'  => $img_base . 'ooo.svg',
				'active' => false,
			),
			array(
				'label'  => 'Ozon',
				'url'    => '',
				'image'  => $img_base . 'ozon.svg',
				'active' => false,
			),
			array(
				'label'  => 'Магазин ООО',
				'url'    => '',
				'image'  => $img_base . 'ooo.svg',
				'active' => false,
			),
			array(
				'label'  => "L'Etoile",
				'url'    => '',
				'image'  => $img_base . 'letoile.svg',
				'active' => false,
			),
		),
		'legal_links'   => array(
			array( 'label' => 'Политика обработки персональных данных', 'url' => $privacy ),
			array( 'label' => 'Правила пользования сайтом', 'url' => $terms ),
		),
		'legal_entity'  => 'ООО «КЛМ»',
		'legal_inn'     => '5003170916',
		'legal_address' => '142717, Московская область, п. Развилка, Римский проезд, д. 13, кв./пом. 1113',
		'disclaimer'    => 'ОГРН 1255000081687 · КПП 500301001',
	);

	/**
	 * Filter footer dataset.
	 *
	 * @param array<string, mixed> $data Footer data.
	 */
	return apply_filters( 'sinko_footer_data', $data );
}
