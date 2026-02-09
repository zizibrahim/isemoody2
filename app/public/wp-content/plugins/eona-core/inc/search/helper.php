<?php

if ( ! function_exists( 'eona_core_search_include_widgets' ) ) {
	/**
	 * Function that includes widgets
	 */
	function eona_core_search_include_widgets() {
		foreach ( glob( EONA_CORE_INC_PATH . '/search/widgets/*/include.php' ) as $widget ) {
			include_once $widget;
		}
	}
	
	add_action( 'qode_framework_action_before_widgets_register', 'eona_core_search_include_widgets' );
}

if ( ! function_exists( 'eona_core_search_include_layout' ) ) {
	function eona_core_search_include_layout() {
		$header_object = EonaCoreHeaders::get_instance()->get_header_object();
		
		if ( ! empty( $header_object ) ) {
            $search_layout = $header_object->get_search_layout();
			$layouts       = apply_filters( 'eona_core_filter_register_search_layouts', $header_layouts_option = array() );

			if ( ! empty( $layouts ) ) {
				foreach ( $layouts as $key => $value ) {
					if ( $search_layout === $key ) {
						$value::get_instance();
					}
				}
			}
		}
	}
	
	add_action( 'wp', 'eona_core_search_include_layout' );
}

if ( ! function_exists( 'eona_core_set_search_page_page_title' ) ) {
	/**
	 * Function that enable/disable page title area for blog single page
	 *
	 * @param $enable_page_title bool
	 *
	 * @return bool
	 */
	function eona_core_set_search_page_page_title( $enable_page_title ) {
		$option = eona_core_get_post_value_through_levels( 'qodef_search_page_enable_page_title' ) !== 'no';
		
		if ( is_search() && $option !== '' ) {
			$enable_page_title = $option;
		}
		
		return $enable_page_title;
	}
	
	add_filter( 'eona_filter_enable_page_title', 'eona_core_set_search_page_page_title' );
}

if ( ! function_exists( 'eona_core_set_search_page_sidebar_layout' ) ) {
	/**
	 * Function that return sidebar layout
	 *
	 * @param $layout string
	 *
	 * @return string
	 */
	function eona_core_set_search_page_sidebar_layout( $layout ) {
		
		if ( is_search() ) {
			$option = eona_core_get_post_value_through_levels( 'qodef_search_page_sidebar_layout' );
			
			if ( ! empty( $option ) ) {
				$layout = $option;
			}
		}
		
		return $layout;
	}
	
	add_filter( 'eona_filter_sidebar_layout', 'eona_core_set_search_page_sidebar_layout' );
}

if ( ! function_exists( 'eona_core_set_search_page_custom_sidebar_name' ) ) {
	/**
	 * Function that return sidebar name
	 *
	 * @param $sidebar_name string
	 *
	 * @return string
	 */
	function eona_core_set_search_page_custom_sidebar_name( $sidebar_name ) {
		
		if ( is_search() ) {
			$option = eona_core_get_post_value_through_levels( 'qodef_search_page_custom_sidebar' );
			
			if ( ! empty( $option ) ) {
				$sidebar_name = $option;
			}
		}
		
		return $sidebar_name;
	}
	
	add_filter( 'eona_filter_sidebar_name', 'eona_core_set_search_page_custom_sidebar_name' );
}

if ( ! function_exists( 'eona_core_set_search_page_sidebar_grid_gutter_classes' ) ) {
	/**
	 * Function that returns grid gutter classes
	 *
	 * @param $classes string
	 *
	 * @return string
	 */
	function eona_core_set_search_page_sidebar_grid_gutter_classes( $classes ) {
		
		if ( is_search() ) {
			$option = eona_core_get_post_value_through_levels( 'qodef_search_page_sidebar_grid_gutter' );
			
			if ( ! empty( $option ) ) {
				$classes = 'qodef-gutter--' . esc_attr( $option );
			}
		}
		
		return $classes;
	}
	
	add_filter( 'eona_filter_grid_gutter_classes', 'eona_core_set_search_page_sidebar_grid_gutter_classes' );
}

if ( ! function_exists( 'eona_core_set_search_page_post_excerpt_length' ) ) {
	/**
	 * Function that set number of characters for excerpt on blog list page
	 *
	 * @param $excerpt_length int
	 *
	 * @return int
	 */
	function eona_core_set_search_page_post_excerpt_length( $excerpt_length ) {
		$option = eona_core_get_post_value_through_levels( 'qodef_search_page_excerpt_number_of_characters' );
		
		if ( $option !== '' ) {
			$excerpt_length = $option;
		}
		
		return $excerpt_length;
	}
	
	add_filter( 'eona_filter_search_page_excerpt_length', 'eona_core_set_search_page_post_excerpt_length' );
}

if ( ! function_exists( 'eona_core_get_search_icon_html' ) ) {
	/**
	 * Returns html for icon sources
	 *
	 * @param bool $is_close_icon
	 * @return string/html
	 */
	function eona_core_get_search_icon_html($is_close_icon = false) {
		$html = '';

		$icon_source   		 = eona_core_get_option_value('admin', 'qodef_search_icon_source' );
		$icon_pack     		 = eona_core_get_option_value('admin', 'qodef_search_icon_pack' );
		$icon_svg_path 		 = eona_core_get_option_value('admin', 'qodef_search_icon_svg_path' );
		$close_icon_svg_path = eona_core_get_option_value('admin', 'qodef_search_close_icon_svg_path' );

		if ( $icon_source === 'icon_pack' && isset( $icon_pack ) ) {
			if ( $is_close_icon ) {
				$html .= qode_framework_icons()->get_specific_icon_from_pack('close', $icon_pack);
			} else {
				$html .= qode_framework_icons()->get_specific_icon_from_pack('search', $icon_pack);
			}
		} else if ( ( isset( $icon_svg_path ) && ! empty( $icon_svg_path ) ) || ( isset( $close_icon_svg_path ) && ! empty( $close_icon_svg_path ) ) ) {
			if ( $is_close_icon ) {
				$html .= $close_icon_svg_path;
			} else {
				$html .= $icon_svg_path;
			}
		} else if ( $icon_source === 'predefined' ) {

            if ( $is_close_icon ) {
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16.6 16.6">';
                $html .= '<line x1="0.8" y1="0.8" x2="15.8" y2="15.8"/>';
                $html .= '<line x1="0.8" y1="15.8" x2="15.8" y2="0.8"/></svg>';
            } else {
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24.3 24.4">';
                $html .= '<circle cx="9.8" cy="9.7" r="9"/>';
                $html .= '<path d="M23.3 23.3L23.3 23.3c-0.6 0.6-1.5 0.6-2.1 0l-3.5-3.5c-0.6-0.6-0.6-1.5 0-2.1l0 0c0.6-0.6 1.5-0.6 2.1 0l3.5 3.5C23.9 21.8 23.9 22.7 23.3 23.3z"/>';
                $html .= '<line x1="17.8" y1="17.7" x2="15.8" y2="15.7"/></svg>';
           }
        }

		return $html;
	}
}