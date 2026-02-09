<?php

if ( ! function_exists( 'eona_core_add_dropcaps_shortcode' ) ) {
	/**
	 * Function that add shortcode into shortcodes list for registration
	 *
	 * @param $shortcodes array
	 *
	 * @return array
	 */
	function eona_core_add_dropcaps_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreDropcapsShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_dropcaps_shortcode' );
}

if ( class_exists( 'EonaCoreShortcode' ) ) {
	class EonaCoreDropcapsShortcode extends EonaCoreShortcode {
		
		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_SHORTCODES_URL_PATH . '/dropcaps' );
			$this->set_base( 'eona_core_dropcaps' );
			$this->set_name( esc_html__( 'Dropcaps', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that displays dropcaps with provided parameters', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'custom_class',
				'title'      => esc_html__( 'Custom Class', 'eona-core' ),
			) );
			$this->set_option( array(
				'field_type'    => 'select',
				'name'          => 'type',
				'title'         => esc_html__( 'Type', 'eona-core' ),
				'options'       => array(
					'simple' => esc_html__( 'Simple', 'eona-core' ),
					'circle' => esc_html__( 'Circle', 'eona-core' ),
					'square' => esc_html__( 'Square', 'eona-core' )
				),
				'default_value' => 'simple'
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'letter',
				'title'      => esc_html__( 'Letter', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'color',
				'name'       => 'letter_color',
				'title'      => esc_html__( 'Letter Color', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'color',
				'name'       => 'letter_background_color',
				'title'      => esc_html__( 'Letter Background Color', 'eona-core' ),
				'dependency' => array(
					'hide' => array(
						'type' => array(
							'values'        => 'simple',
							'default_value' => 'simple'
						)
					)
				)
			) );
			$this->set_option( array(
				'field_type' => 'textarea',
				'name'       => 'text',
				'title'      => esc_html__( 'Text', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'color',
				'name'       => 'text_color',
				'title'      => esc_html__( 'Text Color', 'eona-core' )
			) );
            $this->set_option( array(
                'field_type' => 'select',
                'name'       => 'text_align',
                'title'      => esc_html__( 'Text Align', 'eona-core' ),
                'options'       => array(
                    ''        => esc_html__( 'Default', 'eona-core' ),
                    'left'    => esc_html__( 'Left', 'eona-core' ),
                    'center'  => esc_html__( 'Center', 'eona-core' ),
                    'right'   => esc_html__( 'Right', 'eona-core' ),
                    'justify' => esc_html__( 'Justify', 'eona-core' )
                ),
            ) );
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			$atts = $this->get_atts();
			
			$atts['holder_classes'] = $this->get_holder_classes( $atts );
			$atts['letter_styles']  = $this->get_letter_styles( $atts );
			$atts['text_styles']    = $this->get_text_styles( $atts );
			
			return eona_core_get_template_part( 'shortcodes/dropcaps', 'templates/dropcaps', '', $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-dropcaps';
			$holder_classes[] = ! empty( $atts['type'] ) ? 'qodef-type--' . $atts['type'] : '';
            $holder_classes[] = ! empty( $atts['text_align'] ) ?  'qodef-alignment--' . $atts['text_align'] : 'qodef-alignment--left';
			
			return implode( ' ', $holder_classes );
		}
		
		private function get_letter_styles( $atts ) {
			$styles = array();
			
			if ( ! empty( $atts['letter_color'] ) ) {
				$styles[] = 'color: ' . $atts['letter_color'];
			}
			
			if ( $atts['type'] !== 'simple' && ! empty( $atts['letter_background_color'] ) ) {
				$styles[] = 'background-color: ' . $atts['letter_background_color'];
			}
			
			return $styles;
		}
		
		private function get_text_styles( $atts ) {
			$styles = array();
			
			if ( ! empty( $atts['text_color'] ) ) {
				$styles[] = 'color: ' . $atts['text_color'];
			}
			
			return $styles;
		}
	}
}