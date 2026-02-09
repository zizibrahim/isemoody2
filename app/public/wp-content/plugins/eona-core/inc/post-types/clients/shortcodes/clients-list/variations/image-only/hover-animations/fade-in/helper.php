<?php

if ( ! function_exists( 'eona_core_filter_clients_list_image_only_fade_in' ) ) {
	/**
	 * Function that add variation layout for this module
	 *
	 * @param array $variations
	 *
	 * @return array
	 */
	function eona_core_filter_clients_list_image_only_fade_in( $variations ) {
		$variations['fade-in'] = esc_html__( 'Fade In', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_clients_list_image_only_animation_options', 'eona_core_filter_clients_list_image_only_fade_in' );
}