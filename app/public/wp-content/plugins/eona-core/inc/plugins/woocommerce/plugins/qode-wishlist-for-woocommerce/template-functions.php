<?php
if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

if ( ! function_exists( 'eona_core_woo_set_qode_wishlist_table_headings' ) ) {
	/**
	 * Function that modify wishlist table heading
	 *
	 * @param $params
	 *
	 * @return array
	 */
	function eona_core_woo_set_qode_wishlist_table_headings( $params ) {
		$params['price']['label'] = esc_html__( 'Unit Price', 'eona-core' );

		return $params;
	}

	add_filter( 'qode_wishlist_for_woocommerce_filter_wishlist_table_items_args', 'eona_core_woo_set_qode_wishlist_table_headings' );
}
