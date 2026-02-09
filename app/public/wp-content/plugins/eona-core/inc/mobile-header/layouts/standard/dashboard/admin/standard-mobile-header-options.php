<?php

if ( ! function_exists( 'eona_core_add_standard_mobile_header_options' ) ) {
	function eona_core_add_standard_mobile_header_options( $page ) {
		
		$section = $page->add_section_element(
			array(
				'name'       => 'qodef_standard_mobile_header_section',
				'title'      => esc_html__( 'Standard Mobile Header', 'eona-core' ),
				'dependency' => array(
					'show' => array(
						'qodef_mobile_header_layout' => array(
							'values' => 'standard',
							'default_value' => ''
						)
					)
				)
			)
		);
		
		$section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_standard_mobile_header_height',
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
                'name'        => 'qodef_standard_mobile_header_side_padding',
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
				'name'        => 'qodef_standard_mobile_header_background_color',
				'title'       => esc_html__( 'Header Background Color', 'eona-core' ),
				'description' => esc_html__( 'Enter header background color', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px', 'eona-core' )
				)
			)
		);
	}
	
	add_action( 'eona_core_action_after_mobile_header_options_map', 'eona_core_add_standard_mobile_header_options' );
}