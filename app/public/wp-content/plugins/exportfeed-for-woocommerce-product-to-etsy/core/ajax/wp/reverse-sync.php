<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Exit if accessed directly.
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}

// if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
// return;
// }

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}

require_once __DIR__ . '/../../classes/ETCPF_Reverse_Sync.php';

global $wpdb;
if ( isset( $_GET['type'] ) ) {
	$reverse_sync_type = sanitize_text_field( wp_unslash( $_GET['type'] ) );
}
if ( 'manual' === $reverse_sync_type || 'automatic' === $reverse_sync_type ) {
	$reverse_sync_object = new ETCPF_Reverse_Sync();
	if ( 'automatic' === $reverse_sync_type ) {
		update_option( 'etcpf_stage', 6 );

	}
	$result = $reverse_sync_object->complete_overall_process( $reverse_sync_type );
}

echo wp_json_encode( $result['success'] );
exit;
