<?php

if ( ! function_exists( 'eona_core_add_fixed_header_option' ) ) {
	/**
	 * This function set header scrolling appearance value for global header option map
	 */
	function eona_core_add_fixed_header_option( $options ) {
		$options['fixed'] = esc_html__( 'Fixed', 'eona-core' );

		return $options;
	}

	add_filter( 'eona_core_filter_header_scroll_appearance_option', 'eona_core_add_fixed_header_option' );
}