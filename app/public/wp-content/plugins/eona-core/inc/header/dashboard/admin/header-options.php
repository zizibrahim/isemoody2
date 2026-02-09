<?php

if ( ! function_exists( 'eona_core_add_header_options' ) ) {
	/**
	 * Function that add header options for this module
	 */
	function eona_core_add_header_options() {
		$qode_framework = qode_framework_get_framework_root();

		$page = $qode_framework->add_options_page(
			array(
				'scope'       => EONA_CORE_OPTIONS_NAME,
				'type'        => 'admin',
				'layout'      => 'tabbed',
				'slug'        => 'header',
				'icon'        => 'fa fa-cog',
				'title'       => esc_html__( 'Header', 'eona-core' ),
				'description' => esc_html__( 'Global Header Options', 'eona-core' )
			)
		);

		if ( $page ) {
			$general_tab = $page->add_tab_element(
				array(
					'name'  => 'tab-header-general',
					'icon'  => 'fa fa-cog',
					'title' => esc_html__( 'General Settings', 'eona-core' )
				)
			);
			
			$general_tab->add_field_element(
				array(
					'field_type'    => 'radio',
					'name'          => 'qodef_header_layout',
					'title'         => esc_html__( 'Header Layout', 'eona-core' ),
					'description'   => esc_html__( 'Choose a header layout to set for your website', 'eona-core' ),
					'args'          => array( 'images' => true ),
					'options'       => apply_filters( 'eona_core_filter_header_layout_option', $header_layout_options = array() ),
					'default_value' => apply_filters( 'eona_core_filter_header_layout_default_option_value', '' ),
				)
			);

			$general_tab->add_field_element(
				array(
					'field_type'  => 'select',
					'name'        => 'qodef_header_skin',
					'title'       => esc_html__( 'Header Skin', 'eona-core' ),
					'description' => esc_html__( 'Choose a predefined header style for header elements', 'eona-core' ),
					'options'     => array(
						'none'  => esc_html__( 'None', 'eona-core' ),
						'light' => esc_html__( 'Light', 'eona-core' ),
						'dark'  => esc_html__( 'Dark', 'eona-core' )
					),
                    'dependency' => array(
                        'hide' => array(
                            'qodef_header_layout' => array(
                                'values'        => 'vertical-sliding',
                                'default_value' => apply_filters( 'eona_core_filter_header_layout_default_option_value', '' )
                            )
                        )
                    )
				)
			);

			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_header_options_map', $page, $general_tab );
		}
	}

	add_action( 'eona_core_action_default_options_init', 'eona_core_add_header_options', eona_core_get_admin_options_map_position( 'header' ) );
}