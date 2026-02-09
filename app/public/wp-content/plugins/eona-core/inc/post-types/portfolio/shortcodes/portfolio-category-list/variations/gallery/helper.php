<?php

if ( ! function_exists( 'eona_core_add_portfolio_category_list_variation_gallery' ) ) {
	/**
	 * Function that add variation layout for this module
	 *
	 * @param array $variations
	 *
	 * @return array
	 */
	function eona_core_add_portfolio_category_list_variation_gallery( $variations ) {
		$variations['gallery'] = esc_html__( 'Gallery', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_category_list_layouts', 'eona_core_add_portfolio_category_list_variation_gallery' );
}
