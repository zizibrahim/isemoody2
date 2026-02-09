<?php

if ( ! function_exists( 'eona_core_set_page_content_styles' ) ) {
	/**
	 * Function that generates page content area inline styles
	 *
	 * @param $style string
	 *
	 * @return string
	 */
	function eona_core_set_page_content_styles( $style ) {
		$styles = array();
		
		$content_margin = apply_filters( 'eona_core_filter_content_margin', 0 );
		
		if ( $content_margin !== 0 ) {
			$styles['margin-top'] = '-' . intval( $content_margin ) . 'px';
		}
		
		if ( ! empty( $styles ) ) {
			$style .= qode_framework_dynamic_style( '#qodef-page-outer', $styles );
		}


		$style_tablet = array();
		$content_margin_tablet = apply_filters( 'eona_core_filter_content_margin_tablet', 0 );

		if ( $content_margin_tablet !== 0 ) {
			$style_tablet['margin-top'] = '-' . intval( $content_margin_tablet ) . 'px';
		}

		if ( ! empty( $style_tablet ) ) {
			$style .= qode_framework_dynamic_style_responsive( '#qodef-page-outer', $style_tablet, '', '1024' );
		}

        $style_mobile = array();
        $content_margin_mobile = apply_filters( 'eona_core_filter_content_margin_mobile', 0 );

        if ( $content_margin_mobile !== 0 ) {
            $style_mobile['margin-top'] = '-' . intval( $content_margin_mobile ) . 'px';
        }

        if ( ! empty( $style_mobile ) ) {
            $style .= qode_framework_dynamic_style_responsive( '#qodef-page-outer', $style_mobile, '', '768' );
        }

		return $style;
	}
	
	add_filter( 'eona_filter_add_inline_style', 'eona_core_set_page_content_styles' );
}