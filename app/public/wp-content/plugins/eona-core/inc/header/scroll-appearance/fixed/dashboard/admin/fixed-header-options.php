<?php

if ( ! function_exists( 'eona_core_add_fixed_header_options' ) ) {
	function eona_core_add_fixed_header_options( $page ) {
	
	}
	
	add_action( 'eona_core_action_after_header_options_map', 'eona_core_add_fixed_header_options' );
}