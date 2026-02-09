<?php

if ( ! function_exists( 'eona_core_add_social_share_variation_text' ) ) {
	function eona_core_add_social_share_variation_text( $variations ) {
		
		$variations['text'] = esc_html__( 'Text', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_social_share_layouts', 'eona_core_add_social_share_variation_text' );
}
