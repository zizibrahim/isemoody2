<?php

if ( ! function_exists( 'eona_core_add_gallery_post_format_meta_box' ) ) {
	/**
	 * Function that add options for post format
	 *
	 * @param $page mixed - general post format meta box section
	 */
	function eona_core_add_gallery_post_format_meta_box( $page ) {
		
		if ( $page ) {
			$post_format_section = $page->add_section_element(
				array(
					'name'  => 'qodef_post_format_gallery_section',
					'title' => esc_html__( 'Post Format Gallery', 'eona-core' )
				)
			);
			
			$post_format_section->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_post_format_gallery_images',
					'title'       => esc_html__( 'Gallery Images', 'eona-core' ),
					'description' => esc_html__( 'Choose your gallery images for your post', 'eona-core' ),
					'multiple'    => 'yes'
				)
			);
			
			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_gallery_post_format_meta_box', $page );
		}
	}
	
	add_action( 'eona_core_action_after_blog_single_meta_box_map', 'eona_core_add_gallery_post_format_meta_box', 1 );
}