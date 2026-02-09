<?php

if ( ! function_exists( 'eona_core_add_banner_variation_link_overlay' ) ) {
	function eona_core_add_banner_variation_link_overlay( $variations ) {
		
		$variations['link-overlay'] = esc_html__( 'Link Overlay', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_banner_layouts', 'eona_core_add_banner_variation_link_overlay' );
}
