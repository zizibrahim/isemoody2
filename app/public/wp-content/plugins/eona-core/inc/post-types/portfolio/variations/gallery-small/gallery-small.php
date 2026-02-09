<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_variation_gallery_small' ) ) {
	function eona_core_add_portfolio_single_variation_gallery_small( $variations ) {
		$variations['gallery-small'] = esc_html__( 'Gallery - Small', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_options', 'eona_core_add_portfolio_single_variation_gallery_small' );
}