<?php

if ( ! function_exists( 'eona_core_add_social_share_variation_list' ) ) {
	function eona_core_add_social_share_variation_list( $variations ) {
		
		$variations['list'] = esc_html__( 'List', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_social_share_layouts', 'eona_core_add_social_share_variation_list' );
}
