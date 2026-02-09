<?php

if ( ! function_exists( 'eona_core_register_portfolio_for_meta_options' ) ) {
	function eona_core_register_portfolio_for_meta_options( $post_types ) {
		$post_types[] = 'portfolio-item';
		
		return $post_types;
	}
	
	add_filter( 'qode_framework_filter_meta_box_save', 'eona_core_register_portfolio_for_meta_options' );
	add_filter( 'qode_framework_filter_meta_box_remove', 'eona_core_register_portfolio_for_meta_options' );
}

if ( ! function_exists( 'eona_core_add_portfolio_custom_post_type' ) ) {
	/**
	 * Function that adds portfolio custom post type
	 *
	 * @param $cpts array
	 *
	 * @return array
	 */
	function eona_core_add_portfolio_custom_post_type( $cpts ) {
		$cpts[] = 'EonaCorePortfolioCPT';
		
		return $cpts;
	}
	
	add_filter( 'eona_core_filter_register_custom_post_types', 'eona_core_add_portfolio_custom_post_type' );
}

if ( class_exists( 'QodeFrameworkCustomPostType' ) ) {
	class EonaCorePortfolioCPT extends QodeFrameworkCustomPostType {
		
		public function map_post_type() {
			$name = esc_html__( 'Portfolio', 'eona-core' );
			$this->set_base( 'portfolio-item' );
			$this->set_menu_position( 10 );
			$this->set_menu_icon( 'dashicons-screenoptions' );
			$this->set_slug( 'portfolio-item' );
			$this->set_name( $name );
			$this->set_path( EONA_CORE_CPT_PATH . '/portfolio' );
			$this->set_labels( array(
				'name'          => esc_html__( 'Eona Portfolio', 'eona-core' ),
				'singular_name' => esc_html__( 'Portfolio Item', 'eona-core' ),
				'add_item'      => esc_html__( 'New Portfolio Item', 'eona-core' ),
				'add_new_item'  => esc_html__( 'Add New Portfolio Item', 'eona-core' ),
				'edit_item'     => esc_html__( 'Edit Portfolio Item', 'eona-core' )
			) );
			$this->add_post_taxonomy( array(
				'base'          => 'portfolio-category',
				'slug'          => 'portfolio-category',
				'singular_name' => esc_html__( 'Category', 'eona-core' ),
				'plural_name'   => esc_html__( 'Categories', 'eona-core' ),
			) );
			$this->add_post_taxonomy( array(
				'base'          => 'portfolio-tag',
				'slug'          => 'portfolio-tag',
				'singular_name' => esc_html__( 'Tag', 'eona-core' ),
				'plural_name'   => esc_html__( 'Tags', 'eona-core' ),
			) );
		}
	}
}