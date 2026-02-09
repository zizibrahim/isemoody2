<?php

if ( ! function_exists( 'eona_core_add_separator_shortcode' ) ) {
	/**
	 * Function that add shortcode into shortcodes list for registration
	 *
	 * @param $shortcodes array
	 *
	 * @return array
	 */
	function eona_core_add_separator_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreSeparatorShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_separator_shortcode', 9 );
}

if ( class_exists( 'EonaCoreShortcode' ) ) {
	class EonaCoreSeparatorShortcode extends EonaCoreShortcode {
		
		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_SHORTCODES_URL_PATH . '/separator' );
			$this->set_base( 'eona_core_separator' );
			$this->set_name( esc_html__( 'Separator', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that displays separator with provided parameters', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'custom_class',
				'title'      => esc_html__( 'Custom Class', 'eona-core' ),
			) );
			$this->set_option( array(
				'field_type' => 'select',
				'name'       => 'position',
				'title'      => esc_html__( 'Position', 'eona-core' ),
				'options'    => array(
					''       => esc_html__( 'Default', 'eona-core' ),
					'center' => esc_html__( 'Center', 'eona-core' ),
					'left'   => esc_html__( 'Left', 'eona-core' ),
					'right'  => esc_html__( 'Right', 'eona-core' ),
				)
			) );
			$this->set_option( array(
				'field_type' => 'color',
				'name'       => 'color',
				'title'      => esc_html__( 'Color', 'eona-core' ),
				'group'      => esc_html__( 'Style', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'select',
				'name'       => 'border_style',
				'title'      => esc_html__( 'Border Style', 'eona-core' ),
				'options'    => eona_core_get_select_type_options_pool( 'border_style' ),
				'group'      => esc_html__( 'Style', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'width',
				'title'      => esc_html__( 'Width (px or %)', 'eona-core' ),
				'group'      => esc_html__( 'Style', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'thickness',
				'title'      => esc_html__( 'Thickness (px)', 'eona-core' ),
				'group'      => esc_html__( 'Style', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'margin_top',
				'title'      => esc_html__( 'Margin Top (px or %)', 'eona-core' ),
				'group'      => esc_html__( 'Style', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'margin_bottom',
				'title'      => esc_html__( 'Margin Bottom (px or %)', 'eona-core' ),
				'group'      => esc_html__( 'Style', 'eona-core' )
			) );
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			$atts = $this->get_atts();
			
			$atts['holder_classes']   = $this->get_holder_classes( $atts );
			$atts['separator_styles'] = $this->get_separator_styles( $atts );
			
			return eona_core_get_template_part( 'shortcodes/separator', 'templates/separator', '', $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-separator';
			$holder_classes[] = 'clear';
			$holder_classes[] = ! empty( $atts['position'] ) ? 'qodef-position--' . $atts['position'] : '';
			
			return implode( ' ', $holder_classes );
		}
		
		private function get_separator_styles( $atts ) {
			$styles = array();
			
			if ( ! empty( $atts['color'] ) ) {
				$styles[] = 'border-color: ' . $atts['color'];
			}
			
			if ( ! empty( $atts['border_style'] ) ) {
				$styles[] = 'border-style: ' . $atts['border_style'];
			}
			
			$width = $atts['width'];
			if ( ! empty( $width ) ) {
				if ( qode_framework_string_ends_with_space_units( $width ) ) {
					$styles[] = 'width: ' . $width;
				} else {
					$styles[] = 'width: ' . intval( $width ) . 'px';
				}
			}
			
			$thickness = $atts['thickness'];
			if ( ! empty( $thickness ) ) {
				$styles[] = 'border-bottom-width: ' . intval( $thickness ) . 'px';
			}
			
			$margin_top = $atts['margin_top'];
			if ( ! empty( $margin_top ) ) {
				if ( qode_framework_string_ends_with_space_units( $margin_top ) ) {
					$styles[] = 'margin-top: ' . $margin_top;
				} else {
					$styles[] = 'margin-top: ' . intval( $margin_top ) . 'px';
				}
			}
			
			$margin_bottom = $atts['margin_bottom'];
			if ( ! empty( $margin_bottom ) ) {
				if ( qode_framework_string_ends_with_space_units( $margin_bottom ) ) {
					$styles[] = 'margin-bottom: ' . $margin_bottom;
				} else {
					$styles[] = 'margin-bottom: ' . intval( $margin_bottom ) . 'px';
				}
			}
			
			return implode( ';', $styles );
		}
	}
}