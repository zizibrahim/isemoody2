<?php

if ( ! function_exists( 'eona_core_add_centered_header_meta' ) ) {
	function eona_core_add_centered_header_meta( $page ) {
		
		$section = $page->add_section_element(
			array(
				'name'       => 'qodef_centered_header_section',
				'title'      => esc_html__( 'Centered Header', 'eona-core' ),
				'dependency' => array(
					'show' => array(
						'qodef_header_layout' => array(
							'values' => 'centered',
							'default_value' => ''
						)
					)
				)
			)
		);

        $section->add_field_element(
            array(
                'field_type'  => 'select',
                'name'        => 'qodef_centered_header_in_grid',
                'title'       => esc_html__( 'Content in Grid', 'eona-core' ),
                'description' => esc_html__( 'Set content to be in grid', 'eona-core' ),
                'default_value' => '',
                'options'       => eona_core_get_select_type_options_pool( 'no_yes' )
            )
        );
		
		$section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_centered_header_height',
				'title'       => esc_html__( 'Header Height', 'eona-core' ),
				'description' => esc_html__( 'Enter header height', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px', 'eona-core' )
				)
			)
		);

        $section->add_field_element(
            array(
                'field_type'  => 'text',
                'name'        => 'qodef_centered_header_side_padding',
                'title'       => esc_html__( 'Header Side Padding', 'eona-core' ),
                'description' => esc_html__( 'Enter side padding for header area', 'eona-core' ),
                'args'        => array(
                    'suffix' => esc_html__( 'px or %', 'eona-core' )
                )
            )
        );
		
		$section->add_field_element(
			array(
				'field_type'  => 'color',
				'name'        => 'qodef_centered_header_background_color',
				'title'       => esc_html__( 'Header Background Color', 'eona-core' ),
				'description' => esc_html__( 'Enter header background color', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px', 'eona-core' )
				)
			)
		);

        $section->add_field_element(
            array(
                'field_type'    => 'select',
                'name'          => 'qodef_centered_header_disable_top_border',
                'title'         => esc_html__( 'Disable Top Border', 'eona-core' ),
                'options'       => eona_core_get_select_type_options_pool( 'yes_no' ),
                'default_value' => 'no'
            )
        );
	}
	
	add_action( 'eona_core_action_after_page_header_meta_map', 'eona_core_add_centered_header_meta' );
}