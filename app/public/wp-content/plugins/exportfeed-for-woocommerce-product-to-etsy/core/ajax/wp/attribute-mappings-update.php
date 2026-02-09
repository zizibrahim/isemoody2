<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
	return;
}
if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}

$attr         = isset( $_POST['attribute'] ) ? sanitize_text_field( wp_unslash( $_POST['attribute'] ) ) : '';
$map_         = isset( $_POST['mapto'] ) ? sanitize_text_field( wp_unslash( $_POST['mapto'] ) ) : '';
$service_type = isset( $_POST['service_name'] ) ? sanitize_text_field( wp_unslash( $_POST['service_name'] ) ) : 'Etsy';
update_option( 'ETCPF_' . $service_type . '_cp_' . $attr, $map_ );
