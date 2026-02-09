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

$skus    = isset( $_POST['sku'] ) ? sanitize_text_field( wp_unslash( $_POST['sku'] ) ) : '';
$service = isset( $_POST['service'] ) ? sanitize_text_field( wp_unslash( $_POST['service'] ) ) : '';

function fetch_product_details( $skus, $service ) {
	global $wpdb;

	if ( empty( $skus ) ) {
		return array( 'error' => 'Invalid SKU' );
	}

	if ( $service == 'woo' ) {
		$product_id = wc_get_product_id_by_sku( $skus );
		if ( $product_id ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				$product_title = $product->get_title();
				if ( $product->is_in_stock() ) {
					if ( $product->managing_stock() ) {
						$stock_quantity = $product->get_stock_quantity();
					} else {
						$stock_quantity = '<span style="color:green;">In stock</span>';
					}
				} else {
					$stock_quantity = '<span style="color:red;">Out of stock</span>';
				}
			} else {
				$stock_quantity = 'Product not found';
			}
			$edit_post_link = get_permalink( $product_id );

			$response_data[] = array(
				'title'      => $product_title,
				'sku'        => $skus,
				'quantity'   => $stock_quantity,
				'product_id' => $product_id,
				'admin_url'  => $edit_post_link,
			);

			wp_send_json_success( $response_data );
		} else {
			wp_send_json_error( array( 'message' => 'WooCommerce: SKU not found' ) );
		}
	}

	$table = $wpdb->prefix . 'etcpf_listings';

	$query_result = $wpdb->prepare(
		"SELECT * 
		FROM {$wpdb->prefix}etcpf_listings 
		WHERE (sku = %s OR JSON_VALID(sku) AND JSON_SEARCH(sku, 'one', %s) IS NOT NULL)
		",
		$skus,
		$skus,
	);

	// Execute the query and get results.
	$data_r = $wpdb->get_results( $query_result, ARRAY_A );

	$response_data = array();

	if ( $data_r ) {
		foreach ( $data_r as $record ) {
			$record_skus    = json_decode( $record['sku'], true );
			$sku_to_be_sent = '';

			if ( is_array( $record_skus ) && in_array( $skus, $record_skus ) ) {
				$sku_to_be_sent = $skus;
			} elseif ( $record['sku'] == $skus ) {
				$sku_to_be_sent = $skus;
			}

			$prepared_data = json_decode( $record['variation_upload_result'] );
			$variations    = $prepared_data->products ? $prepared_data->products : $prepared_data;

			foreach ( $variations as $variation_data ) {
				$get_sku = $variation_data->sku;
				if ( $get_sku == $skus ) {
					$get_quantity_data = $variation_data->offerings[0];
					$get_quantity      = $get_quantity_data->quantity;
				}
			}

			$response_data[] = array(
				'title'      => $record['title'], // Assuming 'title' column exists in the table
				'sku'        => $sku_to_be_sent,
				'quantity'   => $get_quantity, // Assuming 'quantity' column exists in the table
				'listing_id' => $record['listing_id'],
				'shop_name'  => get_option( 'etcpf_etsy_shops' ),
			);
		}

		wp_send_json_success( $response_data );
	} else {
		wp_send_json_error( array( 'message' => 'Product not found' ) );
	}
}

// Call the function and encode the result as JSON
echo json_encode( fetch_product_details( $skus, $service ) );
