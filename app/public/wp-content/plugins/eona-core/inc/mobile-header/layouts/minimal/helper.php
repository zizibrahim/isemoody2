<?php

if ( ! function_exists( 'eona_core_add_minimal_mobile_header_global_option' ) ) {
	/**
	 * This function set header type value for global header option map
	 */
	function eona_core_add_minimal_mobile_header_global_option( $header_layout_options ) {
		$header_layout_options['minimal'] = array(
			'image' => EONA_CORE_MOBILE_HEADER_LAYOUTS_URL_PATH . '/minimal/assets/img/minimal-header.png',
			'label' => esc_html__( 'Minimal', 'eona-core' )
		);

		return $header_layout_options;
	}

	add_filter( 'eona_core_filter_mobile_header_layout_option', 'eona_core_add_minimal_mobile_header_global_option' );
}

if ( ! function_exists( 'eona_core_register_minimal_mobile_header_layout' ) ) {
	function eona_core_register_minimal_mobile_header_layout( $mobile_header_layouts ) {
        $mobile_header_layouts['minimal'] = 'MinimalMobileHeader';

		return $mobile_header_layouts;
	}

	add_filter( 'eona_core_filter_register_mobile_header_layouts', 'eona_core_register_minimal_mobile_header_layout');
}

if ( ! function_exists( 'eona_core_minimal_mobile_header_hide_menu_typography' ) ) {
	function eona_core_minimal_mobile_header_hide_menu_typography( $options ) {
		$options[] = 'minimal';
		
		return $options;
	}
	
	add_filter( 'eona_core_filter_mobile_menu_typography_hide_option', 'eona_core_minimal_mobile_header_hide_menu_typography' );
}