<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
define( 'XMLRPC_REQUEST', true );
if ( ! isset( $_POST['security'] )
     || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ),
		'exportfeed_etsy_cpf' )
) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}
global $wpdb;
$feed_table = $wpdb->prefix . 'etcpf_feeds';
$feed_id      = isset( $_REQUEST['feed_id'] ) ? intval( sanitize_text_field( wp_unslash( $_REQUEST['feed_id'] ) ) ) : '';
$shipping_template_id      = isset( $_REQUEST['selectedValue'] ) ? intval( sanitize_text_field( wp_unslash( $_REQUEST['selectedValue'] ) ) ) : '';
if(isset($feed_id) && !empty($feed_id)){
	$feed_exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $feed_table WHERE id = %d", $feed_id));
	if(isset($feed_exists) && !empty($feed_exists)){
		$wpdb->update( $feed_table, array( 'SHIPPING_TEMPLATE_ID' => $shipping_template_id ), array( 'id' => $feed_id ) );
		$result  = array(
			'status' => true,
		);
	} else {
		$result =  array(
			'status' => false,
		);
	}
} else {
	$result =  array(
		'status' => false,
	);
}
echo json_encode( $result );
exit;
