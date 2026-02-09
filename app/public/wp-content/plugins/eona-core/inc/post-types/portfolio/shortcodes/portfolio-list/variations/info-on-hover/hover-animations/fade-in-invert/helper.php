<?php

if ( ! function_exists( 'eona_core_filter_portfolio_list_info_on_hover_fade_in_invert' ) ) {
	function eona_core_filter_portfolio_list_info_on_hover_fade_in_invert( $variations ) {
		$variations['fade-in-invert'] = esc_html__( 'Fade In Invert', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_list_info_on_hover_animation_options', 'eona_core_filter_portfolio_list_info_on_hover_fade_in_invert' );
}