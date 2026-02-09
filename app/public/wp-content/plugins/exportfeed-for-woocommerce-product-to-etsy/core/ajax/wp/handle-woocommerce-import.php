<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Exit if accessed directly.
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}

// Check user permissions.
if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}

require_once __DIR__ . '/../../classes/ETCPF_Import_to_WooCommerce.php';

global $wpdb;
$listing_ids = array();
$status = sanitize_text_field( wp_unslash( $_POST['status'] ) );
if ( isset( $_POST['status'] ) && sanitize_text_field( wp_unslash( $_POST['status'] ) ) == 'fetchAllListingIds' ) {
	if ( isset( $_POST['listing_ids'] ) ) {
		$raw_listing_ids = wp_unslash( $_POST['listing_ids'] );
		if ( is_array( $raw_listing_ids ) ) {
			foreach ( $raw_listing_ids as $raw_listing_id ) {
				$listing_ids[] = sanitize_text_field( $raw_listing_id );
			}
		} else {
			$listing_ids[] = sanitize_text_field( $raw_listing_ids );
		}
		$result  = array(
			'status' => true,
			'data'   => $listing_ids,
		);
	}
} elseif ( isset( $_POST['status'] ) && ( $status == 'CONTINUE' || $status == 'START' ) ) {
	$import_to_woocommerce = new ETCPF_Import_to_WooCommerce();
	$listing_id = isset( $_REQUEST['listing_id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['listing_id'] ) ) : '';
	$result = $import_to_woocommerce->importToWooCommerce( $listing_id );
}
echo json_encode( $result );
exit;
