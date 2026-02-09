<?php

if ( ! function_exists( 'eona_core_nav_menu_meta_options' ) ) {
	function eona_core_nav_menu_meta_options( $page ) {
		
		if ( $page ) {
			
			$section = $page->add_section_element(
				array(
					'name'  => 'qodef_nav_menu_section',
					'title' => esc_html__( 'Main Menu', 'eona-core' )
				)
			);
			
			$section->add_field_element(
				array(
					'field_type'  => 'text',
					'name'        => 'qodef_dropdown_top_position',
					'title'       => esc_html__( 'Dropdown Position', 'eona-core' ),
					'description' => esc_html__( 'Enter value in percentage of entire header height', 'eona-core' ),
				)
			);
		}
	}
	
	add_action( 'eona_core_action_after_page_header_meta_map', 'eona_core_nav_menu_meta_options' );
}