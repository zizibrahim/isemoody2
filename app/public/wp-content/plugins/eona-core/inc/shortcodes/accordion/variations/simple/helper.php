<?php

if ( ! function_exists( 'eona_core_add_accordion_variation_simple' ) ) {
	function eona_core_add_accordion_variation_simple( $variations ) {
		
		$variations['simple'] = esc_html__( 'Simple', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_accordion_layouts', 'eona_core_add_accordion_variation_simple' );
}
