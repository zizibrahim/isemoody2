<?php

if ( ! function_exists( 'eona_core_add_button_variation_filled' ) ) {
	function eona_core_add_button_variation_filled( $variations ) {
		
		$variations['filled'] = esc_html__( 'Filled', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_button_layouts', 'eona_core_add_button_variation_filled' );
}
