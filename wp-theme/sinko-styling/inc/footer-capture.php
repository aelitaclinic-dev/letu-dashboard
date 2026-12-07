<?php
/**
 * Footer capture form handler and Bitrix24 sender.
 *
 * @package Sinko_Styling
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		register_post_type(
			'sinko_footer_lead',
			array(
				'labels'          => array(
					'name'          => __( 'Заявки подвала', 'sinko-styling' ),
					'singular_name' => __( 'Заявка подвала', 'sinko-styling' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-email-alt2',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}
);

add_action( 'admin_post_nopriv_sinko_footer_capture', 'sinko_handle_footer_capture' );
add_action( 'admin_post_sinko_footer_capture', 'sinko_handle_footer_capture' );

/**
 * @return string
 */
function sinko_get_bitrix_webhook_url() {
	$from_option = (string) get_option( 'sinko_bitrix_webhook_url', '' );
	if ( $from_option ) {
		return esc_url_raw( $from_option );
	}
	return defined( 'SINKO_BITRIX_WEBHOOK_URL' ) ? esc_url_raw( SINKO_BITRIX_WEBHOOK_URL ) : '';
}

/**
 * @param array<string,mixed> $fields
 * @return true|WP_Error
 */
function sinko_send_lead_to_bitrix( $fields ) {
	$webhook_url = sinko_get_bitrix_webhook_url();
	if ( '' === $webhook_url ) {
		return new WP_Error( 'missing_webhook', 'Bitrix webhook is not configured' );
	}

	$payload = array(
		'fields' => $fields,
	);

	$response = wp_remote_post(
		$webhook_url,
		array(
			'timeout' => 20,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 ) {
		return new WP_Error( 'bitrix_http_error', 'Bitrix webhook returned non-2xx response' );
	}

	return true;
}

/**
 * @param array<string,string> $lead
 * @return true|WP_Error
 */
function sinko_send_footer_lead_to_bitrix( $lead ) {
	return sinko_send_lead_to_bitrix(
		array(
			'TITLE'          => sprintf( 'Подписка с сайта SINKO STYLING: %s %s', $lead['last_name'], $lead['first_name'] ),
			'NAME'           => $lead['first_name'],
			'LAST_NAME'      => $lead['last_name'],
			'PHONE'          => array(
				array(
					'VALUE'      => $lead['phone'],
					'VALUE_TYPE' => 'WORK',
				),
			),
			'EMAIL'          => array(
				array(
					'VALUE'      => $lead['email'],
					'VALUE_TYPE' => 'WORK',
				),
			),
			'SOURCE_ID'      => 'WEB',
			'COMMENTS'       => 'Форма подписки в подвале сайта sinkostyling.ru',
			'OPENED'         => 'Y',
			'ASSIGNED_BY_ID' => 1,
		)
	);
}

/**
 * @return string
 */
function sinko_footer_capture_back_url() {
	$referer = wp_get_referer();
	return $referer ? $referer : home_url( '/' );
}

function sinko_handle_footer_capture() {
	if ( ! isset( $_POST['sinko_footer_capture_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_footer_capture_nonce'] ) ), 'sinko_footer_capture' ) ) {
		wp_safe_redirect( add_query_arg( 'footer_lead', 'error', sinko_footer_capture_back_url() ) . '#newsletter-capture' );
		exit;
	}

	$lead = array(
		'first_name' => sanitize_text_field( wp_unslash( $_POST['sinko_first_name'] ?? '' ) ),
		'last_name'  => sanitize_text_field( wp_unslash( $_POST['sinko_last_name'] ?? '' ) ),
		'phone'      => sanitize_text_field( wp_unslash( $_POST['sinko_phone'] ?? '' ) ),
		'email'      => sanitize_email( wp_unslash( $_POST['sinko_email'] ?? '' ) ),
	);

	if ( '' === $lead['first_name'] || '' === $lead['last_name'] || '' === $lead['phone'] || '' === $lead['email'] ) {
		wp_safe_redirect( add_query_arg( 'footer_lead', 'empty', sinko_footer_capture_back_url() ) . '#newsletter-capture' );
		exit;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'sinko_footer_lead',
			'post_status' => 'private',
			'post_title'  => $lead['last_name'] . ' ' . $lead['first_name'],
		),
		true
	);

	if ( ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, '_sinko_first_name', $lead['first_name'] );
		update_post_meta( $post_id, '_sinko_last_name', $lead['last_name'] );
		update_post_meta( $post_id, '_sinko_phone', $lead['phone'] );
		update_post_meta( $post_id, '_sinko_email', $lead['email'] );
	}

	$bitrix_result = sinko_send_footer_lead_to_bitrix( $lead );
	if ( is_wp_error( $bitrix_result ) ) {
		wp_safe_redirect( add_query_arg( 'footer_lead', 'saved', sinko_footer_capture_back_url() ) . '#newsletter-capture' );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'footer_lead', 'ok', sinko_footer_capture_back_url() ) . '#newsletter-capture' );
	exit;
}
