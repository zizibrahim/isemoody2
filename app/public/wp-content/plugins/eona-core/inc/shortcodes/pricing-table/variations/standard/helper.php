<?php

if ( ! function_exists( 'eona_core_add_pricing_table_variation_standard' ) ) {
	function eona_core_add_pricing_table_variation_standard( $variations ) {
		
		$variations['standard'] = esc_html__( 'Standard', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_pricing_table_layouts', 'eona_core_add_pricing_table_variation_standard' );
}
