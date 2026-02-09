<?php

if ( ! function_exists( 'eona_set_404_page_inner_classes' ) ) {
	/**
	 * Function that return classes for the page inner div from header.php
	 *
	 * @param $classes string
	 *
	 * @return string
	 */
	function eona_set_404_page_inner_classes( $classes ) {
		
		if ( is_404() ) {
			$classes = 'qodef-content-full-width';
		}
		
		return $classes;
	}
	
	add_filter( 'eona_filter_page_inner_classes', 'eona_set_404_page_inner_classes' );
}

if ( ! function_exists( 'eona_get_404_page_parameters' ) ) {
	/**
	 * Function that set 404 page area content parameters
	 */
	function eona_get_404_page_parameters() {
		
		$params = array(
			'title'       => esc_html__( '404', 'eona' ),
			'text'        => esc_html__( 'The page you are looking for is not found.', 'eona' ),
			'button_text' => esc_html__( 'back to home', 'eona' )
		);
		
		return apply_filters( 'eona_filter_404_page_template_params', $params );
	}
}
