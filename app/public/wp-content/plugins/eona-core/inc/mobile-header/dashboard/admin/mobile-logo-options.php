<?php

if ( ! function_exists( 'eona_core_add_mobile_logo_options' ) ) {
	/**
	 * Function that add mobile header options for this module
	 */
	function eona_core_add_mobile_logo_options( $page, $header_tab ) {

		if ( $page ) {
			
			$mobile_header_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-mobile-header',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'Mobile Header Logo Options', 'eona-core' ),
					'description' => esc_html__( 'Set options for mobile headers', 'eona-core' )
				)
			);
			
			$mobile_header_tab->add_field_element(
				array(
					'field_type'  => 'text',
					'name'        => 'qodef_mobile_logo_height',
					'title'       => esc_html__( 'Mobile Logo Height', 'eona-core' ),
					'description' => esc_html__( 'Enter mobile logo height', 'eona-core' ),
					'args'        => array(
						'suffix' => esc_html__( 'px', 'eona-core' )
					)
				)
			);
			
			$mobile_header_tab->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_mobile_logo_main',
					'title'       => esc_html__( 'Mobile Logo - Main', 'eona-core' ),
					'description' => esc_html__( 'Choose main mobile logo image', 'eona-core' ),
					'default_value' => defined( 'EONA_ASSETS_ROOT' ) ? EONA_ASSETS_ROOT . '/img/logo.png' : '',
					'multiple'    => 'no'
				)
			);
			
			do_action( 'eona_core_action_after_mobile_logo_options_map', $page );
		}
	}
	
	add_action( 'eona_core_action_after_header_logo_options_map', 'eona_core_add_mobile_logo_options', 10, 2 );
}