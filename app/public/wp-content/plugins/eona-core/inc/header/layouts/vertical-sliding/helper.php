<?php

if ( ! function_exists( 'eona_core_add_vertical_sliding_header_global_option' ) ) {
	/**
	 * This function set header type value for global header option map
	 */
	function eona_core_add_vertical_sliding_header_global_option( $header_layout_options ) {
		$header_layout_options['vertical-sliding'] = array(
			'image' => EONA_CORE_HEADER_LAYOUTS_URL_PATH . '/vertical-sliding/assets/img/vertical-sliding-header.png',
			'label' => esc_html__( 'Vertical Sliding', 'eona-core' )
		);

		return $header_layout_options;
	}

	add_filter( 'eona_core_filter_header_layout_option', 'eona_core_add_vertical_sliding_header_global_option' );
}

if ( ! function_exists( 'eona_core_register_vertical_sliding_header_layout' ) ) {
	function eona_core_register_vertical_sliding_header_layout( $header_layouts ) {
		$header_layout = array(
			'vertical-sliding' => 'VerticalSlidingHeader'
		);

		$header_layouts = array_merge( $header_layouts, $header_layout );

		return $header_layouts;
	}

	add_filter( 'eona_core_filter_register_header_layouts', 'eona_core_register_vertical_sliding_header_layout' );
}

if ( ! function_exists( 'eona_core_vertical_sliding_header_nav_menu_grid' ) ) {
	function eona_core_vertical_sliding_header_nav_menu_grid( $grid_class ) {
		$header = eona_core_get_post_value_through_levels( 'qodef_header_layout' );

		if ( $header == 'vertical-sliding' ) {
			return false;
		}

		return $grid_class;
	}

	add_filter( 'eona_core_filter_drop_down_grid', 'eona_core_vertical_sliding_header_nav_menu_grid' );
}

// same as in vertical menu
if ( ! function_exists( 'eona_core_register_vertical_menu' ) ) {
	function eona_core_register_vertical_menu( $menus ) {

		$menus['vertical-menu-navigation'] = esc_html__( 'Vertical Navigation', 'eona-core' );

		return $menus;
	}

	add_filter( 'eona_filter_register_navigation_menus', 'eona_core_register_vertical_menu' );
}

if ( ! function_exists( 'eona_core_vertical_sliding_header_hide_top_area' ) ) {
	function eona_core_vertical_sliding_header_hide_top_area( $options ) {
		$options[] = 'vertical-sliding';

		return $options;
	}

	add_filter( 'eona_core_filter_top_area_hide_option', 'eona_core_vertical_sliding_header_hide_top_area' );
}

if ( ! function_exists( 'eona_core_vertical_sliding_header_hide_scroll_appearance' ) ) {
	function eona_core_vertical_sliding_header_hide_scroll_appearance( $options ) {
		$options[] = 'vertical-sliding';

		return $options;
	}

	add_filter( 'eona_core_filter_header_scroll_appearance_hide_option', 'eona_core_vertical_sliding_header_hide_scroll_appearance' );
}

if ( ! function_exists( 'eona_core_get_vertical_sliding_icon_html' ) ) {
	/**
	 * Returns html for icon sources
	 *
	 * @param bool $is_close_icon
	 *
	 * @return string/html
	 */
	function eona_core_get_vertical_sliding_icon_html( $is_close_icon = false ) {
		$html = '';

		$icon_source         = eona_core_get_option_value( 'admin', 'qodef_vertical_sliding_menu_icon_source' );
		$icon_pack           = eona_core_get_option_value( 'admin', 'qodef_vertical_sliding_menu_icon_pack' );
		$icon_svg_path       = eona_core_get_option_value( 'admin', 'qodef_vertical_sliding_menu_icon_svg_path' );
		$close_icon_svg_path = eona_core_get_option_value( 'admin', 'qodef_vertical_sliding_menu_close_icon_svg_path' );

		if ( $icon_source === 'icon_pack' && ! empty( $icon_pack ) ) {
			if ( $is_close_icon ) {
				$html .= qode_framework_icons()->get_specific_icon_from_pack( 'close', $icon_pack );

			} else {
				$html .= qode_framework_icons()->get_specific_icon_from_pack( 'menu', $icon_pack );
			}

		} else if ( $icon_source === 'svg_path' && ( ( isset( $icon_svg_path ) && ! empty( $icon_svg_path ) ) || ( isset( $close_icon_svg_path ) && ! empty( $close_icon_svg_path ) ) ) ) {
			if ( $is_close_icon ) {
				$html .= $close_icon_svg_path;
			} else {
				$html .= $icon_svg_path;
			}

		} else if ( $icon_source === 'predefined' ) {
            $html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32.3 23.1">';
            $html .= '<line x1="1.1" y1="1.1" x2="31.1" y2="1.1"/>';
            $html .= '<line x1="1.1" y1="22" x2="31.1" y2="22"/>';
            $html .= '<line x1="1.1" y1="11.6" x2="31.1" y2="11.6"/></svg>';
		}

		return $html;
	}
}

if ( ! function_exists( 'eona_core_set_vertical_sliding_header_logo_image' ) ) {
	/**
	 * This function set header logo image for vertical sliding header
	 */
	function eona_core_set_vertical_sliding_header_logo_image( $template, $parameters ) {
		$is_enabled = false;

		$logo_image_id = eona_core_get_post_value_through_levels( 'qodef_logo_vertical_sliding' );

		if ( ! empty( $logo_image_id ) && isset( $parameters['vertical_sliding_logo'] ) && ! empty( $parameters['vertical_sliding_logo'] ) ) {
			$logo_image_attr = array(
				'class'    => 'qodef-header-logo-image qodef--vertical-sliding',
				'itemprop' => 'image',
				'alt'      => esc_attr__( 'logo vertical sliding', 'eona-core' )
			);

			$image      = wp_get_attachment_image( $logo_image_id, 'full', false, $logo_image_attr );
			$image_html = ! empty( $image ) ? $image : qode_framework_get_image_html_from_src( $logo_image_id, $logo_image_attr );

			$parameters['logo_vertical_sliding_image'] = $image_html;

			$is_enabled = true;
		}

		if ( $is_enabled ) {
			return eona_core_get_template_part( 'header/layouts/vertical-sliding/templates', 'logo-vertical-sliding', '', $parameters );
		} else {
			return $template;
		}
	}

	add_filter( 'eona_core_filter_get_header_logo_image', 'eona_core_set_vertical_sliding_header_logo_image', 10, 2 );
}