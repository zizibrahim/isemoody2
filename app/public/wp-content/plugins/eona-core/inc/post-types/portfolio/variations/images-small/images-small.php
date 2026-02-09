<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_variation_images_small' ) ) {
	function eona_core_add_portfolio_single_variation_images_small( $variations ) {
		
		$variations['images-small'] = esc_html__( 'Images - Small', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_options', 'eona_core_add_portfolio_single_variation_images_small' );
}