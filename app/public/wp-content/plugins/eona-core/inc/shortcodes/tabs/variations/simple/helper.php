<?php

if ( ! function_exists( 'eona_core_add_tabs_variation_simple' ) ) {
	function eona_core_add_tabs_variation_simple( $variations ) {
		
		$variations['simple'] = esc_html__( 'Simple', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_tabs_layouts', 'eona_core_add_tabs_variation_simple' );
}
