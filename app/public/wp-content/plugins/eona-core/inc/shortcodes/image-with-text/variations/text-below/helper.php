<?php

if ( ! function_exists( 'eona_core_add_image_with_text_variation_text_below' ) ) {
	function eona_core_add_image_with_text_variation_text_below( $variations ) {
		
		$variations['text-below'] = esc_html__( 'Text Below', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_image_with_text_layouts', 'eona_core_add_image_with_text_variation_text_below' );
}
