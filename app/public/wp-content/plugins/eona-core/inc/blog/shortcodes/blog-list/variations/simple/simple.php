<?php

if ( ! function_exists( 'eona_core_add_blog_list_variation_simple' ) ) {
	function eona_core_add_blog_list_variation_simple( $variations ) {
		$variations['simple'] = esc_html__( 'Simple', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_blog_list_layouts', 'eona_core_add_blog_list_variation_simple' );
}