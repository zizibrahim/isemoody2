<?php

if ( ! function_exists( 'eona_load_page_mobile_header' ) ) {
	/**
	 * Function which loads page template module
	 */
	function eona_load_page_mobile_header() {
		// Include mobile header template
		echo apply_filters( 'eona_filter_mobile_header_template', eona_get_template_part( 'mobile-header', 'templates/mobile-header' ) );
	}
	
	add_action( 'eona_action_page_header_template', 'eona_load_page_mobile_header' );
}

if ( ! function_exists( 'eona_register_mobile_navigation_menus' ) ) {
	/**
	 * Function which registers navigation menus
	 */
	function eona_register_mobile_navigation_menus() {
		$navigation_menus = apply_filters( 'eona_filter_register_mobile_navigation_menus', array( 'mobile-navigation' => esc_html__( 'Mobile Navigation', 'eona' ) ) );
		
		if ( ! empty( $navigation_menus ) ) {
			register_nav_menus( $navigation_menus );
		}
	}
	
	add_action( 'eona_action_after_include_modules', 'eona_register_mobile_navigation_menus' );
}