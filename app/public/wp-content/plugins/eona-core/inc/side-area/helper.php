<?php

if ( ! function_exists( 'eona_is_side_area_enabled' ) ) {
	/**
	 * Function that check is module enabled
	 */
	function eona_is_side_area_enabled() {
		$is_enabled = is_active_widget( false, false, 'eona_core_side_area_opener' );
		
		return apply_filters( 'eona_filter_enable_side_area', $is_enabled );
	}
}

if ( ! function_exists( 'eona_core_enqueue_side_area_assets' ) ) {
	/**
	 * Function that enqueue 3rd party plugins script
	 */
	function eona_core_enqueue_side_area_assets() {
		
		if ( eona_is_side_area_enabled() ) {
			wp_enqueue_style( 'perfect-scrollbar', EONA_CORE_URL_PATH . 'assets/plugins/perfect-scrollbar/perfect-scrollbar.css', array() );
			wp_enqueue_script( 'perfect-scrollbar', EONA_CORE_URL_PATH . 'assets/plugins/perfect-scrollbar/perfect-scrollbar.jquery.min.js', array( 'jquery' ), false, true );
		}
	}
	
	add_action( 'eona_core_action_before_main_css', 'eona_core_enqueue_side_area_assets' );
}

if ( ! function_exists( 'eona_core_load_side_area' ) ) {
	/**
	 * Loads side area HTML
	 */
	function eona_core_load_side_area() {

		if ( eona_is_side_area_enabled() ) {
			$parameters = array(
				'classes' => eona_core_side_area_classes()
			);

			eona_core_template_part( 'side-area', 'templates/side-area', '', $parameters );
		}
	}

	add_action( 'eona_action_before_wrapper_close_tag', 'eona_core_load_side_area', 10 );
}

if ( ! function_exists( 'eona_core_side_area_classes' ) ) {
	function eona_core_side_area_classes() {
		$classes = array();
		
		$alignment = eona_core_get_option_value( 'admin', 'qodef_side_area_alignment' );
		
		if ( ! empty( $alignment ) ) {
			$classes[] = 'qodef-content-alignment-' . $alignment;
		}
		
		return $classes;
	}
}

if ( ! function_exists( 'eona_core_get_side_area_config' ) ) {
	/**
	 * Function that return config variables for side area
	 *
	 * @return array
	 */
	function eona_core_get_side_area_config() {
		
		// Config variables
		$config = apply_filters( 'eona_core_filter_side_area_config', array(
			'title_tag'   => 'h4',
			'title_class' => 'qodef-widget-title'
		) );
		
		return $config;
	}
}

if ( ! function_exists( 'eona_core_register_side_area_sidebar' ) ) {
	/**
	 * Register side area sidebar
	 */
	function eona_core_register_side_area_sidebar() {
		
		// Sidebar config variables
		$config = eona_core_get_side_area_config();
		
		register_sidebar(
			array(
				'id'            => 'qodef-side-area',
				'name'          => esc_html__( 'Side Area', 'eona-core' ),
				'description'   => esc_html__( 'Widgets added here will appear in side area', 'eona-core' ),
				'before_widget' => '<div id="%1$s" class="widget %2$s" data-area="side-area">',
				'after_widget'  => '</div>',
				'before_title'  => '<'. esc_attr( $config['title_tag'] ) .' class="'. esc_attr( $config['title_class'] ) .'">',
				'after_title'   => '</'. esc_attr( $config['title_tag'] ) .'>'
			)
		);
	}

	add_action( 'widgets_init', 'eona_core_register_side_area_sidebar' );
}

if ( ! function_exists( 'eona_core_include_side_area_widget' ) ) {
	/**
	 * Function that includes widgets
	 */
	function eona_core_include_side_area_widget() {
		foreach ( glob( EONA_CORE_INC_PATH . '/side-area/widgets/*/include.php' ) as $widget ) {
			include_once $widget;
		}
	}

	add_action( 'qode_framework_action_before_widgets_register', 'eona_core_include_side_area_widget' );
}

if ( ! function_exists( 'eona_core_get_side_area_icon_html' ) ) {
	/**
	 * Returns html for icon sources
	 *
	 * @param bool $is_close_icon
	 *
	 * @return string/html
	 */
	function eona_core_get_side_area_icon_html( $is_close_icon = false ) {
		$html = '';
		
		$icon_source         = eona_core_get_option_value( 'admin', 'qodef_side_area_icon_source' );
		$icon_pack           = eona_core_get_option_value( 'admin', 'qodef_side_area_icon_pack' );
		$icon_svg_path       = eona_core_get_option_value( 'admin', 'qodef_side_area_icon_svg_path' );
		$close_icon_svg_path = eona_core_get_option_value( 'admin', 'qodef_side_area_close_icon_svg_path' );
		
		if ( $icon_source === 'icon_pack' && ! empty( $icon_pack ) ) {
			if ( $is_close_icon ) {
				$html .= qode_framework_icons()->get_specific_icon_from_pack( 'close', $icon_pack, array( 'icon_attributes' => array( 'class' => 'qodef-side-area-close-icon' ) ) );
			} else {
				$html .= qode_framework_icons()->get_specific_icon_from_pack( 'menu', $icon_pack, array( 'icon_attributes' => array( 'class' => 'qodef-side-area-opener-icon' ) ) );
			}
			
		} else if ( $icon_source === 'svg_path' && ( ( isset( $icon_svg_path ) && ! empty( $icon_svg_path ) ) || ( isset( $close_icon_svg_path ) && ! empty( $close_icon_svg_path ) ) ) ) {
			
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
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 19.2 17.2">';
                $html .= '<line x1="0.6" y1="0.6" x2="18.6" y2="0.6"/>';
                $html .= '<line x1="0.6" y1="16.6" x2="18.6" y2="16.6"/>';
                $html .= '<line x1="0.6" y1="8.6" x2="18.6" y2="8.6"/></svg>';
            }
		}
		
		return $html;
	}
}

if ( ! function_exists( 'eona_core_side_area_set_icon_styles' ) ) {
	/**
	 * Function that generates p typography styles
	 *
	 * @param $style string
	 *
	 * @return string
	 */
	function eona_core_side_area_set_icon_styles( $style ) {
		$icon_style             = array();
		$icon_hover_style       = array();
		$close_icon_style       = array();
		$close_icon_hover_style = array();
		
		$icon_color       = eona_core_get_option_value( 'admin', 'qodef_side_area_icon_color' );
		$icon_hover_color = eona_core_get_option_value( 'admin', 'qodef_side_area_icon_hover_color' );
		
		$close_icon_color       = eona_core_get_option_value( 'admin', 'qodef_side_area_close_icon_color' );
		$close_icon_hover_color = eona_core_get_option_value( 'admin', 'qodef_side_area_close_icon_hover_color' );
		
		if ( ! empty( $icon_color ) ) {
			$icon_style['color'] = $icon_color;
		}
		
		if ( ! empty( $icon_hover_style ) ) {
			$icon_hover_color['color'] = $icon_hover_style;
		}
		
		if ( ! empty( $icon_style ) ) {
			$style .= qode_framework_dynamic_style( '.qodef-side-area-opener', $icon_style );
		}
		
		if ( ! empty( $icon_hover_style ) ) {
			$style .= qode_framework_dynamic_style( '.qodef-side-area-opener:hover', $icon_hover_style );
		}
		
		if ( ! empty( $close_icon_color ) ) {
			$close_icon_style['color'] = $close_icon_color;
		}
		
		if ( ! empty( $close_icon_hover_color ) ) {
			$close_icon_hover_style['color'] = $close_icon_hover_color;
		}
		
		if ( ! empty( $close_icon_style ) ) {
			$style .= qode_framework_dynamic_style( '#qodef-side-area-close', $close_icon_style );
		}
		
		if ( ! empty( $close_icon_hover_style ) ) {
			$style .= qode_framework_dynamic_style( '#qodef-side-area-close:hover', $close_icon_hover_style );
		}
		
		return $style;
	}
	
	add_filter( 'eona_filter_add_inline_style', 'eona_core_side_area_set_icon_styles' );
}

if ( ! function_exists( 'eona_core_set_side_area_styles' ) ) {
	/**
	 * Function that generates page side area inline styles
	 *
	 * @param $style string
	 *
	 * @return string
	 */
	function eona_core_set_side_area_styles( $style ) {
		$side_area_styles       = array();
		$side_area_cover_styles = array();

		$side_area_background_color = eona_core_get_post_value_through_levels( 'qodef_side_area_background_color' );
		$side_area_width            = eona_core_get_post_value_through_levels( 'qodef_side_area_width' );

		$side_area_cover_background_color = eona_core_get_post_value_through_levels( 'qodef_side_area_content_overlay_color' );

		if ( ! empty( $side_area_background_color ) ) {
			$side_area_styles['background-color'] = $side_area_background_color;
		}

		if ( ! empty( $side_area_width ) ) {
			if ( qode_framework_string_ends_with_space_units( $side_area_width ) ) {
				$side_area_styles['width'] = $side_area_width;
				$side_area_styles['right'] = '-' . $side_area_width;
			} else {
				$side_area_styles['width'] = intval( $side_area_width ) . 'px';
				$side_area_styles['right'] = '-' . intval( $side_area_width ) . 'px';
			}
		}

		if ( ! empty( $side_area_cover_background_color ) ) {
			$side_area_cover_styles['background-color'] = $side_area_cover_background_color;
		}

		if ( ! empty( $side_area_styles ) ) {
			$style .= qode_framework_dynamic_style( '#qodef-side-area', $side_area_styles );
		}

		if ( ! empty( $side_area_cover_styles ) ) {
			$style .= qode_framework_dynamic_style( '.qodef-side-area--opened .qodef-side-area-cover', $side_area_cover_styles );
		}

		return $style;
	}

	add_filter( 'eona_filter_add_inline_style', 'eona_core_set_side_area_styles' );
}