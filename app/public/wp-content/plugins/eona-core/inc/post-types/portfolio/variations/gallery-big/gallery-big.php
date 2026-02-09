<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_variation_gallery_big' ) ) {
	function eona_core_add_portfolio_single_variation_gallery_big( $variations ) {
		$variations['gallery-big'] = esc_html__( 'Gallery - Big', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_options', 'eona_core_add_portfolio_single_variation_gallery_big' );
}