<?php

if ( ! function_exists( 'eona_core_add_icon_with_text_variation_before_content' ) ) {
	function eona_core_add_icon_with_text_variation_before_content( $variations ) {
		
		$variations['before-content'] = esc_html__( 'Before Content', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_icon_with_text_layouts', 'eona_core_add_icon_with_text_variation_before_content' );
}
