<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_variation_custom' ) ) {
	function eona_core_add_portfolio_single_variation_custom( $variations ) {
		$variations['custom'] = esc_html__( 'Custom', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_options', 'eona_core_add_portfolio_single_variation_custom' );
}