<?php

if ( ! function_exists( 'eona_core_add_clients_list_variation_image_only' ) ) {
	/**
	 * Function that add variation layout for this module
	 *
	 * @param array $variations
	 *
	 * @return array
	 */
	function eona_core_add_clients_list_variation_image_only( $variations ) {
		$variations['image-only'] = esc_html__( 'Image Only', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_clients_list_layouts', 'eona_core_add_clients_list_variation_image_only' );
}