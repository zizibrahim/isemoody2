<?php

class EonaCoreStandardTitle extends EonaCoreTitle {
	private static $instance;

	public function __construct() {
		$this->slug       = 'standard';
		$this->parameters = $this->get_parameters();

		// Add title area inline styles
		add_filter( 'eona_filter_add_inline_style', array( $this, 'add_inline_styles' ) );
	}

	public static function get_instance() {
        if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	function add_inline_styles( $style ) {
		$styles = array();

		$color      = eona_core_get_post_value_through_levels( 'qodef_page_title_subtitle_color' );
		$top_margin = eona_core_get_post_value_through_levels( 'qodef_page_title_subtitle_top_margin' );

		if ( ! empty( $color ) ) {
			$styles['color'] = $color;
		}

		if ( $top_margin !== '' ) {
			$styles['margin-top'] = intval( $top_margin ) . 'px';
		}

		if ( ! empty( $styles ) ) {
			$style .= qode_framework_dynamic_style( '.qodef-page-title.qodef-title--standard .qodef-m-subtitle', $styles );
		}

		$caption_styles = array();

		$caption_color = eona_core_get_post_value_through_levels( 'qodef_page_title_caption_color' );

        if ( ! empty( $caption_color ) ) {
            $caption_styles['color'] = $caption_color;
        }

        if ( ! empty( $caption_styles ) ) {
            $style .= qode_framework_dynamic_style( '.qodef-page-title.qodef-title--standard .qodef-m-caption', $caption_styles );
        }


        return $style;
	}

	function get_parameters() {
		$parameters = array();

		$parameters = array_merge( $parameters, array( 'title_tag' => eona_core_get_post_value_through_levels( 'qodef_page_title_tag' ) ) );

		return $parameters;
	}
}