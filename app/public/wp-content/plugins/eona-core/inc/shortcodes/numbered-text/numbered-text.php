<?php

if ( ! function_exists( 'eona_core_add_numbered_text_shortcode' ) ) {
	/**
	 * Function that add shortcode into shortcodes list for registration
	 *
	 * @param $shortcodes array
	 *
	 * @return array
	 */
	function eona_core_add_numbered_text_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreNumberedTextShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_numbered_text_shortcode' );
}

if ( class_exists( 'EonaCoreShortcode' ) ) {
	class EonaCoreNumberedTextShortcode extends EonaCoreShortcode {
		
		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_SHORTCODES_URL_PATH . '/numbered-text' );
			$this->set_base( 'eona_core_numbered_text' );
			$this->set_name( esc_html__( 'Numbered Text', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that adds numbered text element', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'custom_class',
				'title'      => esc_html__( 'Custom Class', 'eona-core' ),
			) );
            $this->set_option( array(
                'field_type' => 'text',
                'name'       => 'number',
                'title'      => esc_html__( 'Number', 'eona-core' )
            ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'title',
				'title'      => esc_html__( 'Title', 'eona-core' ),
                'default_value' => '',
			) );
			$this->set_option( array(
				'field_type'    => 'select',
				'name'          => 'title_tag',
				'title'         => esc_html__( 'Title Tag', 'eona-core' ),
				'options'       => eona_core_get_select_type_options_pool( 'title_tag' ),
				'default_value' => 'h3',
                'dependency' => array(
                    'hide' => array(
                        'title' => array(
                            'values' => ''
                        )
                    )
                ),
			) );
			$this->set_option( array(
				'field_type' => 'color',
				'name'       => 'title_color',
				'title'      => esc_html__( 'Title Color', 'eona-core' ),
                'dependency' => array(
                    'hide' => array(
                        'title' => array(
                            'values' => ''
                        )
                    )
                ),
			) );
			$this->set_option( array(
				'field_type' => 'textarea',
				'name'       => 'text',
				'title'      => esc_html__( 'Text', 'eona-core' )
			) );
			$this->set_option( array(
				'field_type' => 'color',
				'name'       => 'text_color',
				'title'      => esc_html__( 'Text Color', 'eona-core' ),
                'dependency' => array(
                    'hide' => array(
                        'text' => array(
                            'values' => ''
                        )
                    )
                ),
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'text_margin_top',
				'title'      => esc_html__( 'Text Margin Top', 'eona-core' ),
                'dependency' => array(
                    'hide' => array(
                        'text' => array(
                            'values' => ''
                        )
                    )
                ),
			) );
            $this->set_option( array(
                'field_type' => 'text',
                'name'       => 'link_text',
                'title'      => esc_html__( 'Link Text', 'eona-core' ),
            ) );
            $this->set_option( array(
                'field_type' => 'text',
                'name'       => 'link',
                'title'      => esc_html__( 'Link Address', 'eona-core' ),
                'dependency' => array(
                    'hide' => array(
                        'link_text' => array(
                            'values' => ''
                        )
                    )
                ),
            ) );
            $this->set_option( array(
                'field_type'    => 'select',
                'name'          => 'target',
                'title'         => esc_html__( 'Link Target', 'eona-core' ),
                'options'       => eona_core_get_select_type_options_pool( 'link_target' ),
                'default_value' => '_self',
                'dependency' => array(
                    'hide' => array(
                        'link_text' => array(
                            'values' => ''
                        )
                    )
                ),
            ) );
			$this->set_option( array(
				'field_type' => 'select',
				'name'       => 'style',
				'title'      => esc_html__( 'Style', 'eona-core' ),
				'options'    => array(
					'center' => esc_html__( 'Centered', 'eona-core' ),
					'left'   => esc_html__( 'Aligned Left', 'eona-core' )
				),
			) );
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			$atts = $this->get_atts();
			
			$atts['holder_classes'] = $this->get_holder_classes( $atts );
			$atts['title_styles']   = $this->get_title_styles( $atts );
			$atts['text_styles']    = $this->get_text_styles( $atts );
            $atts['button_params']  = $this->get_button_params( $atts );
			
			return eona_core_get_template_part( 'shortcodes/numbered-text', 'templates/numbered-text', '', $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-numbered-text';
			$holder_classes[] = ! empty( $atts['style'] ) ?  'qodef-alignment--' . $atts['style'] : 'qodef-alignment--center';
			
			return implode( ' ', $holder_classes );
		}
		
		private function get_title_styles( $atts ) {
			$styles = array();
			
			if ( ! empty( $atts['title_color'] ) ) {
				$styles[] = 'color: ' . $atts['title_color'];
			}
			
			return $styles;
		}
		
		private function get_text_styles( $atts ) {
			$styles = array();
			
			if ( $atts['text_margin_top'] !== '' ) {
				if ( qode_framework_string_ends_with_space_units( $atts['text_margin_top'] ) ) {
					$styles[] = 'margin-top: ' . $atts['text_margin_top'];
				} else {
					$styles[] = 'margin-top: ' . intval( $atts['text_margin_top'] ) . 'px';
				}
			}
			
			if ( ! empty( $atts['text_color'] ) ) {
				$styles[] = 'color: ' . $atts['text_color'];
			}
			
			return $styles;
		}

        private function get_button_params( $atts ) {
            $params = array();

            if ( ! empty( $atts['link_text'] ) ) {
                $params['text']          = $atts['link_text'];
                $params['button_layout'] = 'textual';
                $params['size']          = 'large';

                if ( ! empty( $atts['link'] ) ) {
                    $params['link'] = $atts['link'];
                } else {
                    $params['link'] = '#';
                }

                if ( ! empty( $atts['target'] ) ) {
                    $params['target'] = $atts['target'];
                } else {
                    $params['target'] = '_self';
                }
            }

            return $params;
        }
	}
}