<?php

if ( ! function_exists( 'eona_core_add_content_bottom_meta_box' ) ) {
	/**
	 * function that add general options for this module
	 */
	function eona_core_add_content_bottom_meta_box( $page ) {

		if ( $page ) {

			$content_bottom_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-content-bottom',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'Content Bottom Settings', 'eona-core' ),
					'description' => esc_html__( 'Content bottom layout settings', 'eona-core' )
				)
			);

            $content_bottom_tab->add_field_element(
                array(
                    'field_type'  => 'select',
                    'name'        => 'qodef_enable_content_bottom_area',
                    'title'       => esc_html__( 'Enable Content Bottom', 'eona-core' ),
                    'description' => esc_html__( 'Use this option to enable/disable content bottom', 'eona-core' ),
                    'options'     => eona_core_get_select_type_options_pool( 'yes_no' )
                )
            );

            $page_content_bottom_section = $content_bottom_tab->add_section_element(
                array(
                    'name'       => 'qodef_page_content_bottom_section',
                    'title'      => esc_html__( 'Content Bottom', 'eona-core' ),
                    'dependency' => array(
                        'hide' => array(
                            'qodef_enable_content_bottom_area' => array(
                                'values'        => 'no',
                                'default_value' => ''
                            )
                        )
                    )
                )
            );

            $custom_sidebars = eona_core_get_custom_sidebars();

            if ( ! empty( $custom_sidebars ) && count( $custom_sidebars ) > 1 ) {
                $page_content_bottom_section->add_field_element(
                    array(
                        'field_type'    => 'select',
                        'name'          => 'qodef_content_bottom_sidebar_custom_display',
                        'title'         => esc_html__( 'Custom Sidebar', 'eona-core' ),
                        'description'   => esc_html__( 'Choose a custom sidebar to display for content bottom', 'eona-core' ),
                        'options'       => $custom_sidebars
                    )
                );
            }

            $page_content_bottom_section->add_field_element(
                array(
                    'field_type'  => 'select',
                    'name'        => 'qodef_content_bottom_in_grid',
                    'title'       => esc_html__( 'Content Bottom In Grid', 'eona-core' ),
                    'description' => esc_html__( 'Enabling this option will set page content bottom area to be in grid', 'eona-core' ),
                    'options'     => eona_core_get_select_type_options_pool( 'no_yes' )
                )
            );

			// hook to include additional options after module options
			do_action( 'eona_core_action_after_page_content_bottom_meta_box_map', $content_bottom_tab );
		}
	}

	add_action( 'eona_core_action_after_general_meta_box_map', 'eona_core_add_content_bottom_meta_box', 20 );
    add_action( 'eona_core_action_after_portfolio_meta_box_map', 'eona_core_add_content_bottom_meta_box', 20 );
    add_action( 'eona_core_action_after_product_single_meta_box_map', 'eona_core_add_content_bottom_meta_box', 20 );
}