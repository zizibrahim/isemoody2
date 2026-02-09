<?php

if ( ! function_exists( 'eona_core_add_button_variation_outlined' ) ) {
	function eona_core_add_button_variation_outlined( $variations ) {
		
		$variations['outlined'] = esc_html__( 'Outlined', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_button_layouts', 'eona_core_add_button_variation_outlined' );
}
