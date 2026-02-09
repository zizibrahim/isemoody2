<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
define( 'XMLRPC_REQUEST', true );

if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return;
}

$listing_id = isset( $_POST['listing_id'] ) ? sanitize_text_field( wp_unslash( $_POST['listing_id'] ) ) : 0;
if ( $listing_id == 0 ) {
	return array(
		'success' => false,
		'data'    => array(),
	);
}

function etcpf_peekListingVariations( $listing_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'etcpf_listings';
	$data  = $wpdb->get_results( $wpdb->prepare( "SELECT variation_upload_result FROM {$table} WHERE listing_id=%d", array( $listing_id ) ) );
	if ( count( $data ) > 0 ) {
		$prepared_data = array();
		foreach ( $data as $row ) {
			$prepared_data = json_decode( $row->variation_upload_result );
			$variations    = isset( $prepared_data->products ) ? $prepared_data->products : $prepared_data;
			foreach ( $variations as $variation_data ) {
				$get_sku           = $variation_data->sku;
				$get_quantity_data = $variation_data->offerings[0];
				$get_quantity      = $get_quantity_data->quantity;
				$get_price_data    = $get_quantity_data->price;
				$get_price         = $get_price_data->amount / $get_price_data->divisor;
				$currency_code     = $get_price_data->currency_code;

				$property_name_data   = $variation_data->property_values;
				$property_name_values = array_combine(
					array_map(
						function ( $item ) {
							return $item->property_name;
						},
						$property_name_data
					),
					array_map(
						function ( $item ) {
							return $item->values;
						},
						$property_name_data
					)
				);
				$return_data[]        = array(
					'sku'                  => $get_sku,
					'quantity'             => $get_quantity,
					'price'                => $get_price,
					'currency_code'        => $currency_code,
					'property_name_values' => json_encode( $property_name_values ),
				);
			}
		}
	} else {
		$prepared_data = array();
	}
	return array(
		'success' => true,
		'data'    => $return_data,
	);
}

echo json_encode( etcpf_peekListingVariations( (int) $listing_id ) );
