<?php

if ( ! function_exists( 'eona_core_add_standard_header_options' ) ) {
	function eona_core_add_standard_header_options( $page, $general_header_tab ) {
		
		$section = $general_header_tab->add_section_element(
			array(
				'name'        => 'qodef_standard_header_section',
				'title'       => esc_html__( 'Standard Header', 'eona-core' ),
				'description' => esc_html__( 'Standard header settings', 'eona-core' ),
				'dependency'  => array(
					'show'    => array(
						'qodef_header_layout' => array(
							'values' => 'standard',
							'default_value' => ''
						)
					)
				)
			)
		);

		$section->add_field_element(
			array(
				'field_type'  => 'yesno',
				'name'        => 'qodef_standard_header_in_grid',
				'title'       => esc_html__( 'Content in Grid', 'eona-core' ),
				'description' => esc_html__( 'Set content to be in grid', 'eona-core' ),
				'default_value' => 'no'
			)
		);
		
		$section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_standard_header_height',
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
				'name'        => 'qodef_standard_header_side_padding',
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
				'name'        => 'qodef_standard_header_background_color',
				'title'       => esc_html__( 'Header Background Color', 'eona-core' ),
				'description' => esc_html__( 'Enter header background color', 'eona-core' )
			)
		);
		
		$section->add_field_element(
			array(
				'field_type'    => 'select',
				'name'          => 'qodef_standard_header_menu_position',
				'title'         => esc_html__( 'Menu position', 'eona-core' ),
				'default_value' => 'right',
				'options'       => array(
					'left'   => esc_html__( 'Left', 'eona-core' ),
					'center' => esc_html__( 'Center', 'eona-core' ),
					'right'  => esc_html__( 'Right', 'eona-core' ),
				)
			)
		);
	}
	
	add_action( 'eona_core_action_after_header_options_map', 'eona_core_add_standard_header_options', 10, 2 );
}