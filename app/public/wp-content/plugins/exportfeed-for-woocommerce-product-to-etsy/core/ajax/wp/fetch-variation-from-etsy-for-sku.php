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
$skus       = isset( $_POST['skus'] ) ? sanitize_text_field( wp_unslash( $_POST['skus'] ) ) : array();

if ( $listing_id == 0 ) {
	return array(
		'success' => false,
		'data'    => array(),
	);
}

function etcpf_peekListingVariations( $listing_id, $skus ) {
	global $wpdb;
	$table = $wpdb->prefix . 'etcpf_listings';
	$data  = $wpdb->get_results( $wpdb->prepare( "SELECT variation_upload_result FROM {$table} WHERE listing_id=%d", array( $listing_id ) ) );

	// Convert the comma-separated string of SKUs into an array.
	$sku_array = explode( ',', $skus );

	$return_data = array();

	if ( count( $data ) > 0 ) {
		foreach ( $data as $row ) {
			$prepared_data = json_decode( $row->variation_upload_result );
			$variations    = isset( $prepared_data->products ) ? $prepared_data->products : $prepared_data;

			foreach ( $variations as $variation_data ) {
				$get_sku = $variation_data->sku;

				// Check if the SKU is in the provided SKU array.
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
				$sku                  = (string) $get_sku;
				$query_result         = $wpdb->prepare(
					"SELECT * 
					FROM {$wpdb->prefix}etcpf_listings 
					WHERE (sku = %s OR JSON_VALID(sku) AND JSON_SEARCH(sku, 'one', %s) IS NOT NULL)
					AND item_id = %d",
					$sku,
					$sku,
					0
				);
				$data_r               = $wpdb->get_results( $query_result, ARRAY_A );

				foreach ( $data_r as $record ) {
					if ( ! isset( $sku_counts[ $sku ] ) ) {
						$sku_counts[ $sku ] = 0;
					}
					++$sku_counts[ $sku ];
				}
				if ( in_array( $get_sku, $sku_array ) ) {

					// Count the occurrences of the SKU in the listings table (WooCommerce count).
					$woo_skus          = $wpdb->get_col(
						"
						SELECT meta_value 
						FROM {$wpdb->postmeta} pm
						JOIN {$wpdb->posts} p ON pm.post_id = p.ID
						WHERE pm.meta_key = '_sku' 
						AND p.post_status = 'publish'
						AND pm.meta_value IS NOT NULL 
						AND pm.meta_value <> ''
						"
					);
					$woocommerce_count = isset( $woo_skus ) ? array_count_values( $woo_skus )[ $get_sku ] : 0;
					$product_id        = wc_get_product_id_by_sku( $get_sku );
					if ( $product_id ) {
						$product = wc_get_product( $product_id );
						if ( $product ) {
							if ( $product->is_in_stock() ) {
								if ( $product->managing_stock() ) {
									$stock_quantity = $product->get_stock_quantity();
								} else {
									$stock_quantity = '<span style="color:green;">In stock</span>';
								}
							} else {
								$stock_quantity = 0;
							}
						} else {
							$stock_quantity = 'Product not found';
						}
					} else {
						$stock_quantity = 'SKU not found';
					}

					$return_data[] = array(
						'sku'                  => $get_sku,
						'sku_count_etsy'       => $sku_counts ?? 0,
						'sku_count_woo'        => $woocommerce_count,
						'quantity'             => $get_quantity,
						'quantity_woo'         => $stock_quantity,
						'price'                => $get_price,
						'currency_code'        => $currency_code,
						'property_name_values' => json_encode( $property_name_values ),
					);
				} else {
					$return_data[] = array(
						'sku'                  => $get_sku,
						'sku_count_etsy'       => $sku_counts ?? 0,
						'quantity'             => $get_quantity,
						'price'                => $get_price,
						'currency_code'        => $currency_code,
						'property_name_values' => json_encode( $property_name_values ),
					);
				}
			}
		}
	}

	return array(
		'success' => true,
		'data'    => $return_data,
	);
}

echo json_encode( etcpf_peekListingVariations( (int) $listing_id, $skus ) );
