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
$item_ids = array();

if ( isset( $_POST['item_ids'] ) ) {
	$raw_item_ids = wp_unslash( $_POST['item_ids'] );
	// Check if it's an array and process each element.
	if ( is_array( $raw_item_ids ) ) {
		foreach ( $raw_item_ids as $raw_item_id ) {
			$item_ids[] = sanitize_text_field( $raw_item_id );
		}
	} else {
		// If it's a single value, just sanitize and add to the array.
		$item_ids[] = sanitize_text_field( $raw_item_ids );
	}
}

$response = array();

if ( ! empty( $item_ids ) ) {
	$import_to_woocommerce = new ETCPF_Import_to_WooCommerce();
	$table = $wpdb->prefix . 'etcpf_listings';
	foreach ( $item_ids as $item_id ) {
		$listings_detail = $wpdb->get_results( "SELECT listing_id from $table where item_id = $item_id " );
		$listing_id      = $listings_detail[0];
		$listing_id      = $listing_id->listing_id;		
		$result = $import_to_woocommerce->deleteFromWooCommerce( $item_id, $listing_id );
		if ( isset( $result['message'] ) ) {
			$response = array(
				'success' => false,
				'message' => $result['message'],
			);
		} else {
			$response = array(
				'success' => true,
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
