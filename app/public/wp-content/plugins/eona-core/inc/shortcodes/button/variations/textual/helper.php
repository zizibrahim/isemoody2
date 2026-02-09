<?php

if ( ! function_exists( 'eona_core_add_button_variation_textual' ) ) {
	function eona_core_add_button_variation_textual( $variations ) {
		
		$variations['textual'] = esc_html__( 'Textual', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_button_layouts', 'eona_core_add_button_variation_textual' );
}
