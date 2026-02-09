<?php

if ( ! function_exists( 'eona_core_add_page_header_meta_box' ) ) {
	/**
	 * Function that add general options for this module
	 */
	function eona_core_add_page_header_meta_box( $page ) {

		if ( $page ) {

			$header_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-header',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'Header Settings', 'eona-core' ),
					'description' => esc_html__( 'Header layout settings', 'eona-core' )
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'  => 'select',
					'name'        => 'qodef_header_layout',
					'title'       => esc_html__( 'Header Layout', 'eona-core' ),
					'description' => esc_html__( 'Choose a header layout to set for your website', 'eona-core' ),
					'args'        => array( 'images' => true ),
					'options'     => eona_core_header_radio_to_select_options( apply_filters( 'eona_core_filter_header_layout_option', $header_layout_options = array() ) )
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'  => 'select',
					'name'        => 'qodef_header_skin',
					'title'       => esc_html__( 'Header Skin', 'eona-core' ),
					'description' => esc_html__( 'Choose a predefined header style for header elements', 'eona-core' ),
					'options'     => array(
						''      => esc_html__( 'Default', 'eona-core' ),
						'none'  => esc_html__( 'None', 'eona-core' ),
						'light' => esc_html__( 'Light', 'eona-core' ),
						'dark'  => esc_html__( 'Dark', 'eona-core' )
					),
                    'dependency' => array(
                        'hide' => array(
                            'qodef_header_layout' => array(
                                'values'        => 'vertical-sliding',
                                'default_value' => 'default'
                            )
                        )
                    )
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'    => 'yesno',
					'name'          => 'qodef_show_header_widget_areas',
					'title'         => esc_html__( 'Show Header Widget Areas', 'eona-core' ),
					'description'   => esc_html__( 'Choose if you want to show or hide header widget areas', 'eona-core' ),
					'default_value' => 'yes'
				)
			);

			$custom_sidebars = eona_core_get_custom_sidebars();
			if ( ! empty( $custom_sidebars ) && count( $custom_sidebars ) > 1 ) {

				$section = $header_tab->add_section_element(
					array(
						'name'       => 'qodef_header_custom_widget_area_section',
						'dependency' => array(
							'show' => array(
								'qodef_show_header_widget_areas' => array(
									'values'        => 'yes',
									'default_value' => 'yes'
								)
							)
						)
					)
				);
				
				$section->add_field_element(
					array(
						'field_type'  => 'select',
						'name'        => 'qodef_header_custom_widget_area_one',
						'title'       => esc_html__( 'Choose Custom Header Widget Area One', 'eona-core' ),
						'description' => esc_html__( 'Choose custom widget area to display in header widget area one', 'eona-core' ),
						'options'     => $custom_sidebars
					)
				);
				
				$section->add_field_element(
					array(
						'field_type'  => 'select',
						'name'        => 'qodef_header_custom_widget_area_two',
						'title'       => esc_html__( 'Choose Custom Header Widget Area Two', 'eona-core' ),
						'description' => esc_html__( 'Choose custom widget area to display in header widget area two', 'eona-core' ),
						'options'     => $custom_sidebars
					)
				);
				
				// Hook to include additional options after module options
				do_action( 'eona_core_action_after_custom_widget_area_header_meta_map', $section, $custom_sidebars );
			}

			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_page_header_meta_map', $header_tab, $custom_sidebars );
		}
	}

	add_action( 'eona_core_action_after_general_meta_box_map', 'eona_core_add_page_header_meta_box' );
	add_action( 'eona_core_action_after_portfolio_meta_box_map', 'eona_core_add_page_header_meta_box' );

    if ( ! function_exists( 'eona_core_add_general_header_meta_box_callback' ) ) {
        /**
         * Function that set current meta box callback as general callback functions
         *
         * @param array $callbacks
         *
         * @return array
         */
        function eona_core_add_general_header_meta_box_callback($callbacks)
        {
            $callbacks['header'] = 'eona_core_add_page_header_meta_box';

            return $callbacks;
        }

        add_filter('eona_core_filter_general_meta_box_callbacks', 'eona_core_add_general_header_meta_box_callback');
    }
}