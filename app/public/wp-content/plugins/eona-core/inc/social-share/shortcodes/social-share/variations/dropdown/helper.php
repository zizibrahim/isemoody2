<?php

if ( ! function_exists( 'eona_core_add_social_share_variation_dropdown' ) ) {
	function eona_core_add_social_share_variation_dropdown( $variations ) {
		
		$variations['dropdown'] = esc_html__( 'Dropdown', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_social_share_layouts', 'eona_core_add_social_share_variation_dropdown' );
}
