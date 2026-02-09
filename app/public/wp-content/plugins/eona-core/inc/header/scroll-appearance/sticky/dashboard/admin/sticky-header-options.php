<?php

if ( ! function_exists( 'eona_core_add_sticky_header_options' ) ) {
	/**
	 * Function that add additional header layout global options
	 *
	 * @param object $page
	 * @param object $section
	 */
	function eona_core_add_sticky_header_options( $page, $section ) {
		
		$sticky_section = $section->add_section_element(
			array(
				'name'       => 'qodef_sticky_header_section',
				'dependency' => array(
					'show' => array(
						'qodef_header_scroll_appearance' => array(
							'values'        => 'sticky',
							'default_value' => '',
						),
					),
				),
			)
		);
		
		$sticky_section->add_field_element(
			array(
				'field_type'    => 'select',
				'name'          => 'qodef_sticky_header_appearance',
				'title'         => esc_html__( 'Sticky Header Appearance', 'eona-core' ),
				'description'   => esc_html__( 'Select the appearance of sticky header when you scrolling the page', 'eona-core' ),
				'options'       => array(
					'down' => esc_html__( 'Show Sticky on Scroll Down/Up', 'eona-core' ),
					'up'   => esc_html__( 'Show Sticky on Scroll Up', 'eona-core' ),
				),
				'default_value' => 'down',
			)
		);
		
		$sticky_section->add_field_element(
			array(
				'field_type'  => 'select',
				'name'        => 'qodef_sticky_header_skin',
				'title'       => esc_html__( 'Sticky Header Skin', 'eona-core' ),
				'description' => esc_html__( 'Choose a predefined sticky header style for header elements', 'eona-core' ),
				'options'     => array(
					'none'  => esc_html__( 'None', 'eona-core' ),
					'light' => esc_html__( 'Light', 'eona-core' ),
					'dark'  => esc_html__( 'Dark', 'eona-core' ),
				),
			)
		);
		
		$sticky_section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_sticky_header_scroll_amount',
				'title'       => esc_html__( 'Sticky Scroll Amount', 'eona-core' ),
				'description' => esc_html__( 'Enter scroll amount for sticky header to appear', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px', 'eona-core' ),
				),
			)
		);
		
		$sticky_section->add_field_element(
			array(
				'field_type'  => 'text',
				'name'        => 'qodef_sticky_header_side_padding',
				'title'       => esc_html__( 'Sticky Header Side Padding', 'eona-core' ),
				'description' => esc_html__( 'Enter side padding for sticky header area', 'eona-core' ),
				'args'        => array(
					'suffix' => esc_html__( 'px or %', 'eona-core' ),
				),
			)
		);
		
		$sticky_section->add_field_element(
			array(
				'field_type'  => 'color',
				'name'        => 'qodef_sticky_header_background_color',
				'title'       => esc_html__( 'Sticky Header Background Color', 'eona-core' ),
				'description' => esc_html__( 'Enter sticky header background color', 'eona-core' ),
			)
		);
	}
	
	add_action( 'eona_core_action_after_header_scroll_appearance_options_map', 'eona_core_add_sticky_header_options', 10, 2 );
}

if ( ! function_exists( 'eona_core_add_sticky_header_logo_options' ) ) {
	/**
	 * Function that add additional header logo options
	 *
	 * @param object $page
	 * @param array $header_tab
	 */
	function eona_core_add_sticky_header_logo_options( $page, $header_tab ) {
		
		if ( $header_tab ) {
			$header_tab->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_logo_sticky',
					'title'       => esc_html__( 'Logo - Sticky', 'eona-core' ),
					'description' => esc_html__( 'Choose sticky logo image', 'eona-core' ),
					'multiple'    => 'no'
				)
			);
		}
	}
	
	add_action( 'eona_core_action_after_header_logo_options_map', 'eona_core_add_sticky_header_logo_options', 10, 2 );
}