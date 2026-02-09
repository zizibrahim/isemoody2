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

require_once __DIR__ . '/../../classes/etsyclient.php';

global $wpdb;
if ( isset( $_POST['return_url'] ) ) {
	$return_url = sanitize_text_field( wp_unslash( $_POST['return_url'] ) );
}
$etsy = new ETCPF_Etsy();
$url = $etsy->fetchReconnectToken($return_url);
$output['url']     = $url;
if ( strlen( $url ) > 0 ) {
	$output['url']      = $url;
	$output['success']  = true;
}
echo json_encode( $output );
die;

