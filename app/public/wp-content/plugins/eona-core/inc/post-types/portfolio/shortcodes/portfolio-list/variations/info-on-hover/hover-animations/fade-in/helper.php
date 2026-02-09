<?php

if ( ! function_exists( 'eona_core_filter_portfolio_list_info_on_hover_fade_in' ) ) {
	function eona_core_filter_portfolio_list_info_on_hover_fade_in( $variations ) {
		$variations['fade-in'] = esc_html__( 'Fade In', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_list_info_on_hover_animation_options', 'eona_core_filter_portfolio_list_info_on_hover_fade_in' );
}