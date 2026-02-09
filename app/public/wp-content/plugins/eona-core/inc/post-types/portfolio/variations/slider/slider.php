<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_variation_slider' ) ) {
	function eona_core_add_portfolio_single_variation_slider( $variations ) {
		
		$variations['slider'] = esc_html__( 'Slider', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_single_layout_options', 'eona_core_add_portfolio_single_variation_slider' );
}