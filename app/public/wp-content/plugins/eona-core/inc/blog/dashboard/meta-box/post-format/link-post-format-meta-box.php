<?php

if ( ! function_exists( 'eona_core_add_link_post_format_meta_box' ) ) {
	/**
	 * Function that add options for post format
	 *
	 * @param $page mixed - general post format meta box section
	 */
	function eona_core_add_link_post_format_meta_box( $page ) {
		
		if ( $page ) {
			$post_format_section = $page->add_section_element(
				array(
					'name'  => 'qodef_post_format_link_section',
					'title' => esc_html__( 'Post Format Link', 'eona-core' )
				)
			);
			
			$post_format_section->add_field_element(
				array(
					'field_type'  => 'text',
					'name'        => 'qodef_post_format_link',
					'title'       => esc_html__( 'Link URL', 'eona-core' )
				)
			);
			
			$post_format_section->add_field_element(
				array(
					'field_type'  => 'text',
					'name'        => 'qodef_post_format_link_text',
					'title'       => esc_html__( 'Link Text', 'eona-core' )
				)
			);
			
			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_link_post_format_meta_box', $page );
		}
	}
	
	add_action( 'eona_core_action_after_blog_single_meta_box_map', 'eona_core_add_link_post_format_meta_box', 4 );
}