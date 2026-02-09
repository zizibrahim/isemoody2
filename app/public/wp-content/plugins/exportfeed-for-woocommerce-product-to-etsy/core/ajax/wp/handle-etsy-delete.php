<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Exit if accessed directly.
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}

require_once __DIR__ . '/../../classes/ETCPF_Import_to_WooCommerce.php';

global $wpdb;
$listing_ids = array();

if ( isset( $_POST['listing_ids'] ) ) {
	$raw_listing_ids = wp_unslash( $_POST['listing_ids'] );
	// Check if it's an array and process each element.
	if ( is_array( $raw_listing_ids ) ) {
		foreach ( $raw_listing_ids as $raw_listing_id ) {
			$listing_ids[] = sanitize_text_field( $raw_listing_id );
		}
	} else {
		// If it's a single value, just sanitize and add to the array.
		$listing_ids[] = sanitize_text_field( $raw_listing_ids );
	}
}

$response = array();

if ( ! empty( $listing_ids ) ) {
	$import_to_woocommerce = new ETCPF_Import_to_WooCommerce();
	foreach ( $listing_ids as $listing_id ) {
		$result = $import_to_woocommerce->deleteFromEtsy( $listing_id );
		if ( isset( $result['success'] ) && $result['success'] ) {
			$response = array(
				'success' => true,
				'message' => $result['message'],
			);
		} else {
			$response = array(
				'success' => false,
				'message' => $result['message'],
			);
		}
	}
} else {
	$response = array(
		'success' => false,
		'message' => 'No listing IDs provided.',
	);
}

echo wp_json_encode( $response );
exit;
