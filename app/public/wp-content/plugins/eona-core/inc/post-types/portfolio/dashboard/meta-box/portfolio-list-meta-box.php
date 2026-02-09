<?php

if ( ! function_exists( 'eona_core_add_portfolio_item_list_meta_boxes' ) ) {
	/**
	 * Function that adds portfolio list settings for portfolio single module
	 */
	function eona_core_add_portfolio_item_list_meta_boxes( $page ) {

		if ( $page ) {

			$list_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-list',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'List Settings', 'eona-core' ),
					'description' => esc_html__( 'Portfolio list settings', 'eona-core' )
				)
			);

			$list_tab->add_field_element( array(
				'field_type'  => 'image',
				'name'        => 'qodef_portfolio_list_image',
				'title'       => esc_html__( 'Portfolio List Image', 'eona-core' ),
				'description' => esc_html__( 'Upload image to be displayed on portfolio list instead of featured image', 'eona-core' ),
			) );

			$list_tab->add_field_element( array(
				'field_type'  => 'select',
				'name'        => 'qodef_masonry_image_dimension_portfolio_item',
				'title'       => esc_html__( 'Image Dimension', 'eona-core' ),
				'description' => esc_html__( 'Choose an image layout for "masonry behavior" portfolio list. If you are using fixed image proportions on the list, choose an option other than default', 'eona-core' ),
				'options'     => eona_core_get_select_type_options_pool( 'masonry_image_dimension' )
			) );

			$list_tab->add_field_element( array(
				'field_type'  => 'text',
				'name'        => 'qodef_portfolio_item_padding',
				'title'       => esc_html__( 'Portfolio Item Custom Padding', 'eona-core' ),
				'description' => esc_html__( 'Choose item padding when it appears in portfolio list (ex. 5% 5% 5% 5%)', 'eona-core' )
			) );
			
			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_portfolio_list_meta_box_map', $list_tab );
		}
	}

	add_action( 'eona_core_action_after_portfolio_meta_box_map', 'eona_core_add_portfolio_item_list_meta_boxes' );
}