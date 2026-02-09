<?php

if ( ! function_exists( 'eona_core_register_fullscreen_menu' ) ) {
    function eona_core_register_fullscreen_menu( $menus ) {
        $menus['fullscreen-menu-navigation'] = esc_html__( 'Fullscreen Navigation', 'eona-core' );
        return $menus;
    }
    add_filter( 'eona_filter_register_navigation_menus', 'eona_core_register_fullscreen_menu' );
}

if ( ! function_exists( 'eona_core_register_fullscreen_menu_widget_areas' ) ) {
    /**
     * Function that registers widget area for fullscreen menu
     */
    function eona_core_register_fullscreen_menu_widget_areas() {
        register_sidebar(
            array(
                'id'            => 'qodef-fullscreen-menu-widget-area',
                'name'          => esc_html__( 'Fullscreen Menu', 'eona-core' ),
                'description'   => esc_html__( 'Widgets added here will appear in fullscreen menu widget area', 'eona-core' ),
                'before_widget' => '<div id="%1$s" class="widget %2$s qodef-fullscreen-menu">',
                'after_widget'  => '</div>',
                'before_title'  => '<h4 class="qodef-widget-title">',
                'after_title'   => '</h4>'
            )
        );
    }

   add_action( 'eona_core_action_additional_header_widgets_area', 'eona_core_register_fullscreen_menu_widget_areas', 14);
}

if ( ! function_exists( 'eona_core_get_fullscreen_icon_html' ) ) {
	/**
	 * Returns html for icon sources
	 * @param bool $is_close_icon
	 *
	 * @return string/html
	 */
	function eona_core_get_fullscreen_icon_html($is_close_icon = false) {
		$html = '';

		$icon_source         = eona_core_get_option_value('admin', 'qodef_fullscreen_menu_icon_source' );
		$icon_pack           = eona_core_get_option_value('admin', 'qodef_fullscreen_menu_icon_pack' );
		$icon_svg_path       = eona_core_get_option_value('admin', 'qodef_fullscreen_menu_icon_svg_path' );
		$close_icon_svg_path = eona_core_get_option_value('admin', 'qodef_fullscreen_menu_close_icon_svg_path' );


		if ( $icon_source === 'icon_pack' && !empty( $icon_pack ) ) {
			if ( $is_close_icon ) {
				$html .= qode_framework_icons()->get_specific_icon_from_pack('close', $icon_pack);

			} else {
				$html .= qode_framework_icons()->get_specific_icon_from_pack('menu', $icon_pack);
			}

		} else if ( $icon_source === 'svg_path' && ((isset( $icon_svg_path ) && ! empty( $icon_svg_path ) ) || ( isset($close_icon_svg_path) && ! empty($close_icon_svg_path))) ) {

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
                $html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 31.08 21.98">';
                $html .= '<line x1="0.54" y1="0.56" x2="30.54" y2="0.56"/>';
                $html .= '<line x1="0.54" y1="21.43" x2="30.54" y2="21.43"/>';
                $html .= '<line x1="0.54" y1="11" x2="30.54" y2="11"/></svg>';
            }
		}
		return $html;
	}
}

if ( ! function_exists( 'eona_core_set_fullscreen_menu_logo_image' ) ) {
    /**
     * This function sets logo image for fullscreen menu area
     */
    function eona_core_set_fullscreen_menu_logo_image( $template, $parameters ) {
        $is_enabled = false;

        $logo_image_id = eona_core_get_post_value_through_levels( 'qodef_logo_fullscreen_menu' );

        if ( ! empty( $logo_image_id ) && isset( $parameters['fullscreen_menu_logo'] ) && ! empty( $parameters['fullscreen_menu_logo'] ) ) {
            $logo_image_attr = array(
                'class'    => 'qodef-header-logo-image qodef--fullscreen-menu',
                'itemprop' => 'image',
                'alt'      => esc_attr__( 'logo fullscreen menu', 'eona-core' )
            );

            $image      = wp_get_attachment_image( $logo_image_id, 'full', false, $logo_image_attr );
            $image_html = ! empty( $image ) ? $image : qode_framework_get_image_html_from_src( $logo_image_id, $logo_image_attr );

            $parameters['logo_fullscreen_menu_image'] = $image_html;

            $is_enabled = true;
        }

        if ( $is_enabled ) {
            return eona_core_get_template_part( 'fullscreen-menu/templates', 'logo-full-screen-menu', '', $parameters );
        } else {
            return $template;
        }
    }

    add_filter( 'eona_core_filter_get_header_logo_image', 'eona_core_set_fullscreen_menu_logo_image', 10, 2 );
}

if ( ! function_exists( 'eona_core_set_fullscreen_menu_typography_styles' ) ) {
    /**
     * Function that generates typography styles
     *
     * @param $style string
     *
     * @return string
     */
    function eona_core_set_fullscreen_menu_typography_styles( $style ) {
        $scope = EONA_CORE_OPTIONS_NAME;
        $first_lvl_styles        = eona_core_get_typography_styles( $scope, 'qodef_fullscreen_1st_lvl' );
        $first_lvl_hover_styles  = eona_core_get_typography_hover_styles( $scope, 'qodef_fullscreen_1st_lvl' );
        $second_lvl_styles       = eona_core_get_typography_styles( $scope, 'qodef_fullscreen_2nd_lvl' );
        $second_lvl_hover_styles = eona_core_get_typography_hover_styles( $scope, 'qodef_fullscreen_2nd_lvl' );
        if ( ! empty( $first_lvl_styles ) ) {
            $style .= qode_framework_dynamic_style( 'nav.qodef-fullscreen-menu > ul > li > a', $first_lvl_styles );
        }
        if ( ! empty( $first_lvl_hover_styles ) ) {
            $style .= qode_framework_dynamic_style( 'nav.qodef-fullscreen-menu > ul > li > a:hover', $first_lvl_hover_styles );
        }
        $first_lvl_active_color = eona_core_get_option_value( 'admin', 'qodef_fullscreen_1st_lvl_active_color' );
        if ( ! empty( $first_lvl_active_color ) ) {
            $first_lvl_active_styles = array(
                'color' => $first_lvl_active_color
            );
            $style .= qode_framework_dynamic_style( array(
                'nav.qodef-fullscreen-menu > ul >li.current-menu-ancestor > a',
                'nav.qodef-fullscreen-menu > ul >li.current-menu-item > a'
            ), $first_lvl_active_styles );
        }
        if ( ! empty( $second_lvl_styles ) ) {
            $style .= qode_framework_dynamic_style( 'nav.qodef-fullscreen-menu .qodef-drop-down-second-inner ul li > a', $second_lvl_styles );
        }
        if ( ! empty( $second_lvl_hover_styles ) ) {
            $style .= qode_framework_dynamic_style( 'nav.qodef-fullscreen-menu .qodef-drop-down-second-inner ul li:hover > a', $second_lvl_hover_styles );
        }
        $second_lvl_active_color = eona_core_get_option_value( 'admin', 'qodef_fullscreen_2nd_lvl_active_color' );
        if ( ! empty( $second_lvl_active_color ) ) {
            $second_lvl_active_styles = array(
                'color' => $second_lvl_active_color
            );
            $style .= qode_framework_dynamic_style( array(
                'nav.qodef-fullscreen-menu .qodef-drop-down-second ul li.current-menu-ancestor > a',
                'nav.qodef-fullscreen-menu .qodef-drop-down-second ul li.current-menu-item > a'
            ), $second_lvl_active_styles );
        }
        return $style;
    }
    add_filter( 'eona_filter_add_inline_style', 'eona_core_set_fullscreen_menu_typography_styles' );
}