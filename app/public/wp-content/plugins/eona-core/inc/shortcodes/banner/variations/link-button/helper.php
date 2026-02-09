<?php

if ( ! function_exists( 'eona_core_add_banner_variation_link_button' ) ) {
	function eona_core_add_banner_variation_link_button( $variations ) {
		
		$variations['link-button'] = esc_html__( 'Link Button', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_banner_layouts', 'eona_core_add_banner_variation_link_button' );
}
