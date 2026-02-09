<?php

if ( ! function_exists( 'eona_core_add_page_sidebar_meta_box' ) ) {
	/**
	 * Function that add general options for this module
	 */
	function eona_core_add_page_sidebar_meta_box( $page ) {
		
		if ( $page ) {
			
			$sidebar_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-sidebar',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'Sidebar Settings', 'eona-core' ),
					'description' => esc_html__( 'Sidebar layout settings', 'eona-core' )
				)
			);
			
			$sidebar_tab->add_field_element(
				array(
					'field_type'    => 'select',
					'name'          => 'qodef_page_sidebar_layout',
					'title'         => esc_html__( 'Sidebar Layout', 'eona-core' ),
					'description'   => esc_html__( 'Choose a sidebar layout', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'sidebar_layouts' )
				)
			);
			
			$custom_sidebars = eona_core_get_custom_sidebars();
			if ( ! empty( $custom_sidebars ) && count( $custom_sidebars ) > 1 ) {
				$sidebar_tab->add_field_element(
					array(
						'field_type'  => 'select',
						'name'        => 'qodef_page_custom_sidebar',
						'title'       => esc_html__( 'Custom Sidebar', 'eona-core' ),
						'description' => esc_html__( 'Choose a custom sidebar', 'eona-core' ),
						'options'     => $custom_sidebars
					)
				);
			}
			
			$sidebar_tab->add_field_element(
				array(
					'field_type'  => 'select',
					'name'        => 'qodef_page_sidebar_grid_gutter',
					'title'       => esc_html__( 'Set Grid Gutter', 'eona-core' ),
					'description' => esc_html__( 'Choose grid gutter size to set space between content and sidebar', 'eona-core' ),
					'options'     => eona_core_get_select_type_options_pool( 'items_space' )
				)
			);
			
			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_page_sidebar_meta_box_map', $sidebar_tab );
		}
	}
	
	add_action( 'eona_core_action_after_general_meta_box_map', 'eona_core_add_page_sidebar_meta_box' );

    if ( ! function_exists( 'eona_core_add_general_page_sidebar_meta_box_callback' ) ) {
        /**
         * Function that set current meta box callback as general callback functions
         *
         * @param array $callbacks
         *
         * @return array
         */
        function eona_core_add_general_page_sidebar_meta_box_callback($callbacks)
        {
            $callbacks['page-sidebar'] = 'eona_core_add_page_sidebar_meta_box';

            return $callbacks;
        }

        add_filter('eona_core_filter_general_meta_box_callbacks', 'eona_core_add_general_page_sidebar_meta_box_callback');
    }
}