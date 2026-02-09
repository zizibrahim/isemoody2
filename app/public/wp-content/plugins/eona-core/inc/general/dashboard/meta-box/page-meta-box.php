<?php

if ( ! function_exists( 'eona_core_add_general_page_meta_box' ) ) {
	/**
	 * Function that add general options for this module
	 */
	function eona_core_add_general_page_meta_box( $page ) {
		
		$general_tab = $page->add_tab_element(
			array(
				'name'        => 'tab-page',
				'icon'        => 'fa fa-cog',
				'title'       => esc_html__( 'Page Settings', 'eona-core' ),
				'description' => esc_html__( 'General page layout settings', 'eona-core' )
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'color',
				'name'        => 'qodef_page_background_color',
				'title'       => esc_html__( 'Page Background Color', 'eona-core' ),
				'description' => esc_html__( 'Set background color', 'eona-core' )
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'image',
				'name'        => 'qodef_page_background_image',
				'title'       => esc_html__( 'Page Background Image', 'eona-core' ),
				'description' => esc_html__( 'Set background image', 'eona-core' )
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'select',
				'name'        => 'qodef_page_background_repeat',
				'title'       => esc_html__( 'Page Background Image Repeat', 'eona-core' ),
				'description' => esc_html__( 'Set background image repeat', 'eona-core' ),
				'options'     => array(
					''          => esc_html__( 'Default', 'eona-core' ),
					'no-repeat' => esc_html__( 'No Repeat', 'eona-core' ),
					'repeat'    => esc_html__( 'Repeat', 'eona-core' ),
					'repeat-x'  => esc_html__( 'Repeat-x', 'eona-core' ),
					'repeat-y'  => esc_html__( 'Repeat-y', 'eona-core' )
				)
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'select',
				'name'        => 'qodef_page_background_size',
				'title'       => esc_html__( 'Page Background Image Size', 'eona-core' ),
				'description' => esc_html__( 'Set background image size', 'eona-core' ),
				'options'     => array(
					''        => esc_html__( 'Default', 'eona-core' ),
					'contain' => esc_html__( 'Contain', 'eona-core' ),
					'cover'   => esc_html__( 'Cover', 'eona-core' )
				)
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'select',
				'name'        => 'qodef_page_background_attachment',
				'title'       => esc_html__( 'Page Background Image Attachment', 'eona-core' ),
				'description' => esc_html__( 'Set background image attachment', 'eona-core' ),
				'options'     => array(
					''       => esc_html__( 'Default', 'eona-core' ),
					'fixed'  => esc_html__( 'Fixed', 'eona-core' ),
					'scroll' => esc_html__( 'Scroll', 'eona-core' )
				)
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_page_content_padding',
				'title'       => esc_html__( 'Page Content Padding', 'eona-core' ),
				'description' => esc_html__( 'Set padding that will be applied for page content in format: top right bottom left (e.g. 10px 5px 10px 5px)', 'eona-core' )
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_page_content_padding_mobile',
				'title'       => esc_html__( 'Page Content Padding Mobile', 'eona-core' ),
				'description' => esc_html__( 'Set padding that will be applied for page content on mobile screens (1024px and below) in format: top right bottom left (e.g. 10px 5px 10px 5px)', 'eona-core' )
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'    => 'select',
				'name'          => 'qodef_boxed',
				'title'         => esc_html__( 'Boxed Layout', 'eona-core' ),
				'description'   => esc_html__( 'Set boxed layout', 'eona-core' ),
                'default_value' => '',
                'options'       => eona_core_get_select_type_options_pool( 'yes_no' )
			)
		);
		
		$boxed_section = $general_tab->add_section_element(
			array(
				'name'       => 'qodef_boxed_section',
				'title'      => esc_html__( 'Boxed Layout Section', 'eona-core' ),
				'dependency' => array(
					'hide' => array(
						'qodef_boxed' => array(
							'values'        => 'no',
							'default_value' => ''
						)
					)
				)
			)
		);
		
		$boxed_section->add_field_element(
			array(
				'field_type'  => 'color',
				'name'        => 'qodef_boxed_background_color',
				'title'       => esc_html__( 'Boxed Background Color', 'eona-core' ),
				'description' => esc_html__( 'Set boxed background color', 'eona-core' )
			)
		);

        $boxed_section->add_field_element(
            array(
                'field_type'  => 'image',
                'name'        => 'qodef_boxed_background_pattern',
                'title'       => esc_html__( 'Boxed Background Pattern', 'eona-core' ),
                'description' => esc_html__( 'Set boxed background pattern', 'eona-core' )
            )
        );

        $boxed_section->add_field_element(
            array(
                'field_type'  => 'select',
                'name'        => 'qodef_boxed_background_pattern_behavior',
                'title'       => esc_html__( 'Boxed Background Pattern Behavior', 'eona-core' ),
                'description' => esc_html__( 'Set boxed background pattern behavior', 'eona-core' ),
                'options'     => array(
                    ''       => esc_html__( 'Default', 'eona-core' ),
                    'fixed'  => esc_html__( 'Fixed', 'eona-core' ),
                    'scroll' => esc_html__( 'Scroll', 'eona-core' )
                ),
            )
        );

        $general_tab->add_field_element(
			array(
				'field_type'    => 'select',
				'name'          => 'qodef_passepartout',
				'title'         => esc_html__( 'Passepartout', 'eona-core' ),
				'description'   => esc_html__( 'Enabling this option will display a passepartout around website content', 'eona-core' ),
				'default_value' => '',
				'options'       => eona_core_get_select_type_options_pool( 'yes_no' )
			)
		);
		
		$passepartout_section = $general_tab->add_section_element(
			array(
				'name'       => 'qodef_passepartout_section',
				'dependency' => array(
					'hide' => array(
						'qodef_passepartout' => array(
							'values'        => 'no',
							'default_value' => ''
						)
					)
				)
			)
		);
		
		$passepartout_section->add_field_element(
			array(
				'field_type'  => 'color',
				'name'        => 'qodef_passepartout_color',
				'title'       => esc_html__( 'Passepartout Color', 'eona-core' ),
				'description' => esc_html__( 'Choose background color for passepartout', 'eona-core' )
			)
		);
		
		$passepartout_section->add_field_element(
			array(
				'field_type'  => 'image',
				'name'        => 'qodef_passepartout_image',
				'title'       => esc_html__( 'Passepartout Background Image', 'eona-core' ),
				'description' => esc_html__( 'Set background image for passepartout', 'eona-core' )
			)
		);
		
		$passepartout_section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_passepartout_size',
				'title'       => esc_html__( 'Passepartout Size', 'eona-core' ),
				'description' => esc_html__( 'Enter size amount for passepartout', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px or %', 'eona-core' )
				)
			)
		);
		
		$passepartout_section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_passepartout_size_responsive',
				'title'       => esc_html__( 'Passepartout Responsive Size', 'eona-core' ),
				'description' => esc_html__( 'Enter size amount for passepartout for smaller screens (1024px and below)', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px or %', 'eona-core' )
				)
			)
		);
		
		$general_tab->add_field_element(
			array(
				'field_type'  => 'select',
				'name'        => 'qodef_content_width',
				'title'       => esc_html__( 'Initial Width of Content', 'eona-core' ),
				'description' => esc_html__( 'Choose the initial width of content which is in grid (applies to pages set to "Default Template" and rows set to "In Grid")', 'eona-core' ),
				'options'     => eona_core_get_select_type_options_pool( 'content_width' )
			)
		);
		
		$general_tab->add_field_element( array(
			'field_type'    => 'yesno',
			'default_value' => 'no',
			'name'          => 'qodef_content_behind_header',
			'title'         => esc_html__( 'Always put content behind header', 'eona-core' ),
			'description'   => esc_html__( 'Enabling this option will put page content behind page header', 'eona-core' ),
		) );
		
		// Hook to include additional options after module options
		do_action( 'eona_core_action_after_general_page_meta_box_map', $general_tab );
	}
	
	add_action( 'eona_core_action_after_general_meta_box_map', 'eona_core_add_general_page_meta_box', 9 );
	add_action( 'eona_core_action_after_portfolio_meta_box_map', 'eona_core_add_general_page_meta_box' );
    add_action( 'eona_core_action_after_product_single_meta_box_map', 'eona_core_add_general_page_meta_box' );

    if ( ! function_exists( 'eona_core_add_general_page_meta_box_callback' ) ) {
        /**
         * Function that set current meta box callback as general callback functions
         *
         * @param array $callbacks
         *
         * @return array
         */
        function eona_core_add_general_page_meta_box_callback($callbacks)
        {
            $callbacks['page'] = 'eona_core_add_general_page_meta_box';

            return $callbacks;
        }

        add_filter('eona_core_filter_general_meta_box_callbacks', 'eona_core_add_general_page_meta_box_callback');
    }
}