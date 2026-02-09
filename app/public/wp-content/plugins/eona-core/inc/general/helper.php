<?php

if ( ! function_exists( 'eona_core_is_boxed_enabled' ) ) {
	function eona_core_is_boxed_enabled() {
		return eona_core_get_post_value_through_levels( 'qodef_boxed' ) === 'yes';
	}
}

if ( ! function_exists( 'eona_core_is_passepartout_enabled' ) ) {
	function eona_core_is_passepartout_enabled() {
		return eona_core_get_post_value_through_levels( 'qodef_passepartout' ) === 'yes';
	}
}

if ( ! function_exists( 'eona_core_add_general_options_body_classes' ) ) {
	function eona_core_add_general_options_body_classes( $classes ) {
		$content_width         = eona_core_get_post_value_through_levels( 'qodef_content_width' );
		$content_behind_header = eona_core_get_post_value_through_levels( 'qodef_content_behind_header' );
		
		$classes[] = eona_core_is_boxed_enabled() ? 'qodef--boxed' : '';
		$classes[] = 'qodef-content-grid-' . $content_width;
		$classes[] = $content_behind_header == 'yes' ? 'qodef-content-behind-header' : '';
		$classes[] = eona_core_is_passepartout_enabled() ? 'qodef--passepartout' : '';
		
		return $classes;
	}
	
	add_filter( 'body_class', 'eona_core_add_general_options_body_classes' );
}

if ( ! function_exists( 'eona_core_add_boxed_wrapper_classes' ) ) {
	function eona_core_add_boxed_wrapper_classes( $classes ) {
		
		if ( eona_core_is_boxed_enabled() ) {
			$classes .= ' qodef-content-grid';
		}
		
		return $classes;
	}
	
	add_filter( 'eona_filter_page_wrapper_classes', 'eona_core_add_boxed_wrapper_classes' );
}

if ( ! function_exists( 'eona_core_set_general_styles' ) ) {
	/**
	 * Function that generates general inline styles
	 *
	 * @param $style string
	 *
	 * @return string
	 */
	function eona_core_set_general_styles( $style ) {
		$styles = array();

        $id = apply_filters( 'eona_core_filter_page_id', qode_framework_get_page_id() );
		
		$background_color      = eona_core_get_post_value_through_levels( 'qodef_page_background_color', $id );
		$background_image      = eona_core_get_post_value_through_levels( 'qodef_page_background_image', $id );
		$background_repeat     = eona_core_get_post_value_through_levels( 'qodef_page_background_repeat', $id );
		$background_size       = eona_core_get_post_value_through_levels( 'qodef_page_background_size', $id );
		$background_attachment = eona_core_get_post_value_through_levels( 'qodef_page_background_attachment', $id );
		
		if ( ! empty( $background_color ) ) {
			$styles['background-color'] = $background_color;
		}
		
		if ( ! empty( $background_image ) ) {
			$styles['background-image'] = 'url(' . esc_url( wp_get_attachment_image_url( $background_image, 'full' ) ) . ')';
		}
		
		if ( ! empty( $background_repeat ) ) {
			$styles['background-repeat'] = $background_repeat;
		}
		
		if ( ! empty( $background_size ) ) {
			$styles['background-size'] = $background_size;
		}
		
		if ( ! empty( $background_attachment ) ) {
			$styles['background-attachment'] = $background_attachment;
		}
		
		if ( ! empty( $styles ) ) {

			if ( eona_core_is_boxed_enabled() ) {
                $selector = '.qodef--boxed #qodef-page-wrapper';
            } else if ( eona_core_is_passepartout_enabled() ) {
                $selector = '.qodef--passepartout #qodef-page-wrapper';
            } else {
                $selector = 'body';
            }

			$style    .= qode_framework_dynamic_style( $selector, $styles );
		}
		
		if ( eona_core_is_boxed_enabled() ) {
			$boxed_styles = array();
			
			$boxed_background_color    = eona_core_get_post_value_through_levels( 'qodef_boxed_background_color', $id );
            $boxed_background_pattern  = eona_core_get_post_value_through_levels( 'qodef_boxed_background_pattern', $id );
            $boxed_background_behavior = eona_core_get_post_value_through_levels( 'qodef_boxed_background_pattern_behavior', $id );
			
			if ( ! empty( $boxed_background_color ) ) {
				$boxed_styles['background-color'] = $boxed_background_color;
			}

            if ( ! empty( $boxed_background_pattern ) ) {
                $boxed_styles['background-image'] = 'url(' . esc_url( wp_get_attachment_image_url( $boxed_background_pattern, 'full' ) ) . ')';
                $boxed_styles['background-position'] = '0 0';
                $boxed_styles['background-repeat'] = 'repeat';
            }

            if ( $boxed_background_behavior == 'fixed' ) {
                $boxed_styles['background-attachment'] = 'fixed';
            }
			
			if ( ! empty( $boxed_styles ) ) {
				$style .= qode_framework_dynamic_style( '.qodef--boxed', $boxed_styles );
			}
		}
		
		if ( eona_core_is_passepartout_enabled() ) {
			$passepartout_styles = array();
			$passepartout_color  = eona_core_get_post_value_through_levels( 'qodef_passepartout_color', $id );
			$passepartout_image  = eona_core_get_post_value_through_levels( 'qodef_passepartout_image', $id );
			$passepartout_size   = eona_core_get_post_value_through_levels( 'qodef_passepartout_size', $id );
			
			if ( ! empty( $passepartout_color ) ) {
				$passepartout_styles['background-color'] = $passepartout_color;
			}
			
			if ( ! empty( $passepartout_image ) ) {
				$passepartout_styles['background-image'] = 'url(' . esc_url( wp_get_attachment_image_url( $passepartout_image, 'full' ) ) . ')';
			}
			
			if ( ! empty( $passepartout_size ) ) {
				
				if ( qode_framework_string_ends_with_space_units( $passepartout_size ) ) {
					$passepartout_styles['padding'] = $passepartout_size;
				} else {
					$passepartout_styles['padding'] = intval( $passepartout_size ) . 'px';
				}
			}
			
			if ( ! empty( $passepartout_styles ) ) {
				$style .= qode_framework_dynamic_style( '.qodef--passepartout', $passepartout_styles );
			}
			
			$passepartout_responsive_styles = array();
			$passepartout_size_responsive   = eona_core_get_post_value_through_levels( 'qodef_passepartout_size_responsive' );
			
			if ( ! empty( $passepartout_size_responsive ) ) {
				if ( qode_framework_string_ends_with_space_units( $passepartout_size_responsive ) ) {
					$passepartout_responsive_styles['padding'] = $passepartout_size_responsive;
				} else {
					$passepartout_responsive_styles['padding'] = intval( $passepartout_size_responsive ) . 'px';
				}
			}
			
			if ( ! empty( $passepartout_responsive_styles ) ) {
				$style .= qode_framework_dynamic_style_responsive( '.qodef--passepartout', $passepartout_responsive_styles, '', '1024' );
			}
		}
		
		$page_content_style = array();
		
		$page_content_padding = eona_core_get_post_value_through_levels( 'qodef_page_content_padding', $id );
		if ( ! empty ( $page_content_padding ) ) {
			$page_content_style['padding'] = $page_content_padding;
		}
		
		if ( ! empty( $page_content_style ) ) {
			$style .= qode_framework_dynamic_style( '#qodef-page-inner', $page_content_style );
		}
		
		$page_content_style_mobile = array();
		
		$page_content_padding_mobile = eona_core_get_post_value_through_levels( 'qodef_page_content_padding_mobile', $id );
		if ( ! empty ( $page_content_padding_mobile ) ) {
			$page_content_style_mobile['padding'] = $page_content_padding_mobile;
		}
		
		if ( ! empty( $page_content_style_mobile ) ) {
			$style .= qode_framework_dynamic_style_responsive( '#qodef-page-inner', $page_content_style_mobile, '', '1024' );
		}
		
		return $style;
	}
	
	add_filter( 'eona_filter_add_inline_style', 'eona_core_set_general_styles' );
}

if ( ! function_exists( 'eona_core_print_custom_js' ) ) {
    /**
     * Prints out custom js from theme options
     */
    function eona_core_print_custom_js() {
        $custom_js = eona_core_get_post_value_through_levels( 'qodef_custom_js' );
        if ( ! empty( $custom_js ) ) {
            wp_add_inline_script( 'eona-main-js', $custom_js );
        }
    }
    add_action( 'wp_enqueue_scripts', 'eona_core_print_custom_js', 15 ); // Permission 15 is set in order to call a function after the main theme script initialization
}