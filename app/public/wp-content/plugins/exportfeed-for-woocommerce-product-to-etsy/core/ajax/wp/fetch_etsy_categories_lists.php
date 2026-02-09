<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
	return;
}
if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}

require_once dirname( __FILE__ ) . '/../../classes/ETCPF_EtsyCategoryController.php';
$search = $_POST['search'] ?? '';


$etsy = new EtsyCategoryController();

$result = $etsy->getCategory($search);

echo json_encode( $result );
