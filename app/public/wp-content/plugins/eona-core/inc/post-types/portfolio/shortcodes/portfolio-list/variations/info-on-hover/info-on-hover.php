<?php

if ( ! function_exists( 'eona_core_add_portfolio_list_variation_info_on_hover' ) ) {
	function eona_core_add_portfolio_list_variation_info_on_hover( $variations ) {
		
		$variations['info-on-hover'] = esc_html__( 'Info On Hover', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_list_layouts', 'eona_core_add_portfolio_list_variation_info_on_hover' );
}