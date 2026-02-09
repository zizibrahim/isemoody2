<?php

if ( ! function_exists( 'eona_core_add_wave_spinner_layout_option' ) ) {
	/**
	 * Function that set new value into page spinner layout options map
	 *
	 * @param $layouts array - module layouts
	 *
	 * @return array
	 */
	function eona_core_add_wave_spinner_layout_option( $layouts ) {
		$layouts['wave'] = esc_html__( 'Wave', 'eona-core' );
		
		return $layouts;
	}
	
	add_filter( 'eona_core_filter_page_spinner_layout_options', 'eona_core_add_wave_spinner_layout_option' );
}