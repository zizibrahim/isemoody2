<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_variation_images_big' ) ) {
	function eona_core_add_portfolio_single_variation_images_big( $variations ) {
		$variations['images-big'] = esc_html__( 'Images - Big', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_options', 'eona_core_add_portfolio_single_variation_images_big' );
}

if ( ! function_exists( 'eona_core_set_default_portfolio_single_variation_compact' ) ) {
	function eona_core_set_default_portfolio_single_variation_compact() {
		return 'images-big';
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_default_value', 'eona_core_set_default_portfolio_single_variation_compact' );
}