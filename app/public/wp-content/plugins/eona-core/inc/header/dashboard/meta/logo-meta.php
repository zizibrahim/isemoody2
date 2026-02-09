<?php

if ( ! function_exists( 'eona_core_add_page_logo_meta_box' ) ) {
	/**
	 * Function that add general options for this module
	 */
	function eona_core_add_page_logo_meta_box( $page ) {

		if ( $page ) {

			$logo_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-logo',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'Logo Settings', 'eona-core' ),
					'description' => esc_html__( 'Logo settings', 'eona-core' )
				)
			);

			$header_logo_section = $logo_tab->add_section_element(
				array(
					'name'  => 'qodef_header_logo_section',
					'title' => esc_html__( 'Header Logo Options', 'eona-core' ),
				)
			);

			$header_logo_section->add_field_element(
				array(
					'field_type'  => 'text',
					'name'        => 'qodef_logo_height',
					'title'       => esc_html__( 'Logo Height', 'eona-core' ),
					'description' => esc_html__( 'Enter logo height', 'eona-core' ),
					'args'        => array(
						'suffix' => esc_html__( 'px', 'eona-core' )
					)
				)
			);

			$header_logo_section->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_logo_main',
					'title'       => esc_html__( 'Logo - Main', 'eona-core' ),
					'description' => esc_html__( 'Choose main logo image', 'eona-core' ),
					'multiple'    => 'no'
				)
			);

			$header_logo_section->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_logo_dark',
					'title'       => esc_html__( 'Logo - Dark', 'eona-core' ),
					'description' => esc_html__( 'Choose dark logo image', 'eona-core' ),
					'multiple'    => 'no'
				)
			);

			$header_logo_section->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_logo_light',
					'title'       => esc_html__( 'Logo - Light', 'eona-core' ),
					'description' => esc_html__( 'Choose light logo image', 'eona-core' ),
					'multiple'    => 'no'
				)
			);

			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_page_logo_meta_map', $logo_tab, $header_logo_section );
		}
	}

	add_action( 'eona_core_action_after_general_meta_box_map', 'eona_core_add_page_logo_meta_box' );
	add_action( 'eona_core_action_after_portfolio_meta_box_map', 'eona_core_add_page_logo_meta_box' );

    if ( ! function_exists( 'eona_core_add_general_logo_meta_box_callback' ) ) {
        /**
         * Function that set current meta box callback as general callback functions
         *
         * @param array $callbacks
         *
         * @return array
         */
        function eona_core_add_general_logo_meta_box_callback($callbacks)
        {
            $callbacks['logo'] = 'eona_core_add_page_logo_meta_box';

            return $callbacks;
        }

        add_filter('eona_core_filter_general_meta_box_callbacks', 'eona_core_add_general_logo_meta_box_callback');
    }
}