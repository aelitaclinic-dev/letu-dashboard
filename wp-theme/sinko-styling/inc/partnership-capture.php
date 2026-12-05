<?php
/**
 * Homepage partnership lead form handler.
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
			'sinko_partnership_lead',
			array(
				'labels'          => array(
					'name'          => __( 'Заявки сотрудничества', 'sinko-styling' ),
					'singular_name' => __( 'Заявка сотрудничества', 'sinko-styling' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-groups',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}
);

add_action( 'admin_post_nopriv_sinko_partnership_lead', 'sinko_handle_partnership_lead' );
add_action( 'admin_post_sinko_partnership_lead', 'sinko_handle_partnership_lead' );

/**
 * @return string
 */
function sinko_partnership_back_url() {
	$referer = wp_get_referer();
	return $referer ? $referer : home_url( '/#partners' );
}

function sinko_handle_partnership_lead() {
	if ( ! isset( $_POST['sinko_partnership_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sinko_partnership_nonce'] ) ), 'sinko_partnership_lead' ) ) {
		wp_safe_redirect( add_query_arg( 'partner_lead', 'error', sinko_partnership_back_url() ) . '#lead-form' );
		exit;
	}

	$lead = array(
		'first_name' => sanitize_text_field( wp_unslash( $_POST['sinko_first_name'] ?? '' ) ),
		'last_name'  => sanitize_text_field( wp_unslash( $_POST['sinko_last_name'] ?? '' ) ),
		'phone'      => sanitize_text_field( wp_unslash( $_POST['sinko_phone'] ?? '' ) ),
		'email'      => sanitize_email( wp_unslash( $_POST['sinko_email'] ?? '' ) ),
		'city'       => sanitize_text_field( wp_unslash( $_POST['sinko_city'] ?? '' ) ),
		'role'       => sanitize_text_field( wp_unslash( $_POST['sinko_role'] ?? '' ) ),
	);

	if ( '' === $lead['first_name'] || '' === $lead['last_name'] || '' === $lead['phone'] || '' === $lead['email'] ) {
		wp_safe_redirect( add_query_arg( 'partner_lead', 'empty', sinko_partnership_back_url() ) . '#lead-form' );
		exit;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'sinko_partnership_lead',
			'post_status' => 'private',
			'post_title'  => sprintf( '%s %s — %s', $lead['last_name'], $lead['first_name'], $lead['phone'] ),
		),
		true
	);

	if ( ! is_wp_error( $post_id ) ) {
		foreach ( $lead as $key => $value ) {
			update_post_meta( $post_id, '_sinko_' . $key, $value );
		}
	}

	$comments = "Заявка с блока «Сотрудничество» на главной странице sinkostyling.ru";
	if ( $lead['city'] ) {
		$comments .= "\nГород: " . $lead['city'];
	}
	if ( $lead['role'] ) {
		$comments .= "\nРоль: " . $lead['role'];
	}

	$result = function_exists( 'sinko_send_lead_to_bitrix' )
		? sinko_send_lead_to_bitrix(
			array(
				'TITLE'          => sprintf( 'Сотрудничество SINKO: %s %s', $lead['last_name'], $lead['first_name'] ),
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
				'COMMENTS'       => $comments,
				'OPENED'         => 'Y',
				'ASSIGNED_BY_ID' => 1,
			)
		)
		: new WP_Error( 'bitrix_missing', 'Bitrix sender is not loaded' );

	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( add_query_arg( 'partner_lead', 'saved', sinko_partnership_back_url() ) . '#lead-form' );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'partner_lead', 'ok', sinko_partnership_back_url() ) . '#lead-form' );
	exit;
}
