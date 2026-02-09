<?php

if ( ! function_exists( 'eona_core_filter_portfolio_list_info_on_hover_roll_on' ) ) {
	function eona_core_filter_portfolio_list_info_on_hover_roll_on( $variations ) {
		$variations['roll-on'] = esc_html__( 'Roll On', 'eona-core' );
		
		return $variations;
	}
	
	add_filter( 'eona_core_filter_portfolio_list_info_on_hover_animation_options', 'eona_core_filter_portfolio_list_info_on_hover_roll_on' );
}