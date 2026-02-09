<?php

if ( ! function_exists( 'eona_core_add_text_marquee_variation_default' ) ) {
	function eona_core_add_text_marquee_variation_default( $variations ) {
		
		$variations['default'] = esc_html__( 'Default', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_text_marquee_layouts', 'eona_core_add_text_marquee_variation_default' );
}