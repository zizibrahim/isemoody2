<?php

if ( ! function_exists( 'eona_core_add_icon_with_text_variation_before_title' ) ) {
	function eona_core_add_icon_with_text_variation_before_title( $variations ) {
		
		$variations['before-title'] = esc_html__( 'Before Title', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_icon_with_text_layouts', 'eona_core_add_icon_with_text_variation_before_title' );
}
