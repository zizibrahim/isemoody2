<?php

if ( ! function_exists( 'eona_core_add_blog_list_variation_standard' ) ) {
	function eona_core_add_blog_list_variation_standard( $variations ) {
		$variations['standard'] = esc_html__( 'Standard', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_blog_list_layouts', 'eona_core_add_blog_list_variation_standard' );
}

if ( ! function_exists( 'eona_core_load_blog_list_variation_standard_assets' ) ) {
	function eona_core_load_blog_list_variation_standard_assets( $is_enabled, $params ) {
		
		if ( $params['layout'] === 'standard' ) {
			$is_enabled = true;
		}
		
		return $is_enabled;
	}
	
	add_filter( 'eona_core_filter_load_blog_list_assets', 'eona_core_load_blog_list_variation_standard_assets', 10, 2 );
}