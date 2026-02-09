<?php

if ( ! function_exists( 'eona_core_register_standard_with_breadcrumbs_title_layout' ) ) {
	function eona_core_register_standard_with_breadcrumbs_title_layout( $layouts ) {
		$layouts['standard-with-breadcrumbs'] = 'EonaCoreStandardWithBreadcrumbsTitle';
		
		return $layouts;
	}
	
	add_filter( 'eona_core_filter_register_title_layouts', 'eona_core_register_standard_with_breadcrumbs_title_layout');
}

if ( ! function_exists( 'eona_core_add_standard_with_breadcrumbs_title_layout_option' ) ) {
	/**
	 * Function that set new value into title layout options map
	 *
	 * @param $layouts array - module layouts
	 *
	 * @return array
	 */
	function eona_core_add_standard_with_breadcrumbs_title_layout_option( $layouts ) {
		$layouts['standard-with-breadcrumbs'] = esc_html__( 'Standard with breadcrumbs', 'eona-core' );
		
		return $layouts;
	}
	
	add_filter( 'eona_core_filter_title_layout_options', 'eona_core_add_standard_with_breadcrumbs_title_layout_option' );
}

