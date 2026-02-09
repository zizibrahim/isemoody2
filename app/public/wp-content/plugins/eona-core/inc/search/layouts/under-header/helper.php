<?php
if ( ! function_exists( 'eona_core_register_under_header_search_layout' ) ) {
	function eona_core_register_under_header_search_layout( $search_layouts ) {
		$search_layout = array(
			'under-header' => 'UnderHeaderSearch'
		);

		$search_layouts = array_merge( $search_layouts, $search_layout );

		return $search_layouts;
	}

	add_filter( 'eona_core_filter_register_search_layouts', 'eona_core_register_under_header_search_layout');
}