<?php

if ( ! function_exists( 'eona_core_register_standard_title_layout' ) ) {
	function eona_core_register_standard_title_layout( $layouts ) {
		$layouts['standard'] = 'EonaCoreStandardTitle';
		
		return $layouts;
	}
	
	add_filter( 'eona_core_filter_register_title_layouts', 'eona_core_register_standard_title_layout');
}

if ( ! function_exists( 'eona_core_add_standard_title_layout_option' ) ) {
	/**
	 * Function that set new value into title layout options map
	 *
	 * @param $layouts array - module layouts
	 *
	 * @return array
	 */
	function eona_core_add_standard_title_layout_option( $layouts ) {
		$layouts['standard'] = esc_html__( 'Standard', 'eona-core' );
		
		return $layouts;
	}
	
	add_filter( 'eona_core_filter_title_layout_options', 'eona_core_add_standard_title_layout_option' );
}

if ( ! function_exists( 'eona_core_get_standard_title_layout_caption_text' ) ) {
    /**
     * Function that render current page caption text
     */
    function eona_core_get_standard_title_layout_caption_text() {
        $caption_meta = eona_core_get_post_value_through_levels( 'qodef_page_title_caption' );
        $caption      = array( 'caption' => ! empty( $caption_meta ) ? $caption_meta : '' );

        return apply_filters( 'eona_core_filter_standard_title_layout_caption_text', $caption );
    }
}

if ( ! function_exists( 'eona_core_get_standard_title_layout_subtitle_text' ) ) {
	/**
	 * Function that render current page subtitle text
	 */
	function eona_core_get_standard_title_layout_subtitle_text() {
		$subtitle_meta = eona_core_get_post_value_through_levels( 'qodef_page_title_subtitle' );
		$subtitle      = array( 'subtitle' => ! empty( $subtitle_meta ) ? $subtitle_meta : '' );
		
		return apply_filters( 'eona_core_filter_standard_title_layout_subtitle_text', $subtitle );
	}
}
