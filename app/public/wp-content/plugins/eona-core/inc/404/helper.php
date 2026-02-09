<?php

if ( ! function_exists( 'eona_core_disable_page_title_for_404_page' ) ) {
	/**
	 * Function that disable page title area for 404 page
	 *
	 * @param $enable_page_title bool
	 *
	 * @return bool
	 */
	function eona_core_disable_page_title_for_404_page( $enable_page_title ) {
		$is_enabled = eona_core_get_post_value_through_levels( 'qodef_enable_404_page_title' ) !== 'no';
		
		if ( is_404() && ! $is_enabled ) {
			$enable_page_title = false;
		}
		
		return $enable_page_title;
	}
	
	add_filter( 'eona_filter_enable_page_title', 'eona_core_disable_page_title_for_404_page' );
}

if ( ! function_exists( 'eona_core_disable_page_footer_for_404_page' ) ) {
	/**
	 * Function that disable page footer area for 404 page
	 *
	 * @param $enable_page_footer bool
	 *
	 * @return bool
	 */
	function eona_core_disable_page_footer_for_404_page( $enable_page_footer ) {
		$is_enabled = eona_core_get_post_value_through_levels( 'qodef_enable_404_page_footer' ) !== 'no';
		
		if ( is_404() && ! $is_enabled ) {
			$enable_page_footer = false;
		}
		
		return $enable_page_footer;
	}
	
	add_filter( 'eona_filter_enable_page_footer', 'eona_core_disable_page_footer_for_404_page' );
}

if ( ! function_exists( 'eona_core_set_404_page_area_styles' ) ) {
	/**
	 * Function that generates 404 page area inline styles
	 *
	 * @param $style string
	 *
	 * @return string
	 */
	function eona_core_set_404_page_area_styles( $style ) {
		
		if ( is_404() ) {
			$styles = array();
			
			$background_color = eona_core_get_post_value_through_levels( 'qodef_404_page_background_color' );
			$background_image = eona_core_get_post_value_through_levels( 'qodef_404_page_background_image' );
			
			if ( ! empty( $background_color ) ) {
				$styles['background-color'] = $background_color;
			}
			
			if ( ! empty( $background_image ) ) {
				$styles['background-image'] = 'url(' . esc_url( wp_get_attachment_image_url( $background_image, 'full' ) ) . ')';
			}

			if ( ! empty( $styles ) ) {
				$style .= qode_framework_dynamic_style( '.error404 #qodef-page-outer', $styles );
			}
			
			$title_styles = array();
			
			$title_color = eona_core_get_post_value_through_levels( 'qodef_404_page_title_color' );
			
			if ( ! empty( $title_color ) ) {
				$title_styles['color'] = $title_color;
			}
			
			if ( ! empty( $title_styles ) ) {
				$style .= qode_framework_dynamic_style( '#qodef-404-page .qodef-404-title', $title_styles );
			}
			
			$text_styles = array();
			
			$text_color = eona_core_get_post_value_through_levels( 'qodef_404_page_text_color' );
			
			if ( ! empty( $text_color ) ) {
				$text_styles['color'] = $text_color;
			}
			
			if ( ! empty( $text_styles ) ) {
				$style .= qode_framework_dynamic_style( '#qodef-404-page .qodef-404-text', $text_styles );
			}
		}
		
		return $style;
	}
	
	add_filter( 'eona_filter_add_inline_style', 'eona_core_set_404_page_area_styles' );
}

if ( ! function_exists( 'eona_core_set_404_page_template_params' ) ) {
	/**
	 * Function that set 404 page area content parameters
	 *
	 * @param $params array
	 *
	 * @return array
	 */
	function eona_core_set_404_page_template_params( $params ) {
		$title         = eona_core_get_post_value_through_levels( 'qodef_404_page_title' );
		$input_text    = eona_core_get_post_value_through_levels( 'qodef_404_page_text' );
		$text          = ! empty( $input_text ) ? $input_text : esc_html__( 'The page you are looking for is not found.', 'eona-core' );
        $italic_text   = eona_core_get_post_value_through_levels( 'qodef_404_page_italic_text' );
        $modified_text = array (
            'text'        => $text,
            'italic_text' => $italic_text,
        );
		$button_text  = eona_core_get_post_value_through_levels( 'qodef_404_page_button_text' );
        $button_skin  = eona_core_get_post_value_through_levels( 'qodef_404_page_button_skin' );
		
		if ( ! empty( $title ) ) {
			$params['title'] = esc_attr( $title );
		}

		$params['text'] = eona_core_get_modified_404_text( $modified_text );

		if ( ! empty( $button_text ) ) {
			$params['button_text'] = esc_attr( $button_text );
		}

		if ( $button_skin == 'light') {
		    $params['button_color'] = '#fff';
            $params['button_hover_color'] = '#fff';
            $params['button_hover_background_color'] = '';
            $params['button_border_color'] = '#fff';
            $params['button_hover_border_color'] = '';
        } else {
            $params['button_color'] = '';
            $params['button_hover_color'] = '';
            $params['button_hover_background_color'] = '';
            $params['button_border_color'] = '';
            $params['button_hover_border_color'] = '';
        }
		
		return $params;
	}
	
	add_filter( 'eona_filter_404_page_template_params', 'eona_core_set_404_page_template_params' );
}

if ( ! function_exists( 'eona_core_get_modified_404_text' ) ) {
    /**
     * Function that returns text with italic words
     */
    function eona_core_get_modified_404_text($params) {
        $text_array = explode(' ', $params['text']);
        $words      = explode(',', $params['italic_text']);

        if (is_array($text_array) && count($text_array) && is_array($words) && count($words)) {
            foreach ($words as $number) {
                if (is_numeric($number) && $number > 0 && count($text_array) >= $number){
                    $text_array[$number - 1] = '<span class="qodef-404-ital">'.$text_array[$number - 1].'</span>';
                }
            }
        }

        return implode(' ', $text_array);
    }
}
