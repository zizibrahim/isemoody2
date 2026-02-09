<?php

if ( ! function_exists( 'eona_core_add_standard_header_meta' ) ) {
	function eona_core_add_standard_header_meta( $page ) {
		$section = $page->add_section_element(
			array(
				'name'       => 'qodef_standard_header_section',
				'title'      => esc_html__( 'Standard Header', 'eona-core' ),
				'dependency' => array(
					'show' => array(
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
				'field_type'  => 'select',
				'name'        => 'qodef_standard_header_in_grid',
				'title'       => esc_html__( 'Content in Grid', 'eona-core' ),
				'description' => esc_html__( 'Set content to be in grid', 'eona-core' ),
				'default_value' => '',
				'options'       => eona_core_get_select_type_options_pool( 'no_yes' )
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
				'default_value' => '',
				'options'       => array(
					''       => esc_html__( 'Default', 'eona-core' ),
					'left'   => esc_html__( 'Left', 'eona-core' ),
					'center' => esc_html__( 'Center', 'eona-core' ),
					'right'  => esc_html__( 'Right', 'eona-core' ),
				)
			)
		);

	}
	
	add_action( 'eona_core_action_after_page_header_meta_map', 'eona_core_add_standard_header_meta' );
}