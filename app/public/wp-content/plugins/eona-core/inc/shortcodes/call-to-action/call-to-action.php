<?php

if ( ! function_exists( 'eona_core_add_call_to_action_shortcode' ) ) {
	/**
	 * Function that add shortcode into shortcodes list for registration
	 *
	 * @param $shortcodes array
	 *
	 * @return array
	 */
	function eona_core_add_call_to_action_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreCallToActionShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_call_to_action_shortcode' );
}

if ( class_exists( 'EonaCoreShortcode' ) ) {
	class EonaCoreCallToActionShortcode extends EonaCoreShortcode {
		
		public function __construct() {
			$this->set_layouts( apply_filters( 'eona_core_filter_call_to_action_layouts', array() ) );
			$this->set_extra_options( apply_filters( 'eona_core_filter_call_to_action_extra_options', array() ) );
			
			parent::__construct();
		}
		
		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_SHORTCODES_URL_PATH . '/call-to-action' );
			$this->set_base( 'eona_core_call_to_action' );
			$this->set_name( esc_html__( 'Call to Action', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that adds call to action element', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'custom_class',
				'title'      => esc_html__( 'Custom Class', 'eona-core' ),
			) );
			
			$options_map = eona_core_get_variations_options_map( $this->get_layouts() );
			
			$this->set_option( array(
				'field_type'    => 'select',
				'name'          => 'layout',
				'title'         => esc_html__( 'Layout', 'eona-core' ),
				'options'		=> $this->get_layouts(),
				'default_value' => $options_map['default_value'],
				'visibility'    => array(
					'map_for_page_builder' => $options_map['visibility'],
					'map_for_widget' => $options_map['visibility']
				)
			) );
			$this->set_option( array(
				'field_type'    => 'select',
				'name'          => 'style',
				'title'         => esc_html__( 'Style', 'eona-core' ),
				'options'       => array(
					'stretched' => esc_html__( 'Stretched', 'eona-core' ),
					'centered'  => esc_html__( 'Centered', 'eona-core' ),
                    'custom'    => esc_html__( 'Custom', 'eona-core' )
				),
				'default_value' => 'stretched'
			) );
            $this->set_option( array(
                'field_type'  => 'text',
                'name'        => 'content_padding',
                'title'       => esc_html__( 'Padding', 'eona-core' ),
                'description' => esc_html__( 'Enter padding in format: top right bottom left (e.g. 10px 5px 10px 5px)', 'eona-core' ),
                'dependency'  => array(
                    'show' => array(
                        'style' => array(
                            'values'        => 'custom',
                            'default_value' => 'stretched'
                        )
                    )
                )
            ) );
			$this->set_option( array(
				'field_type' => 'html',
				'name'       => 'content',
				'title'      => esc_html__( 'Content', 'eona-core' )
			) );
			$this->import_shortcode_options( array(
				'shortcode_base'    => 'eona_core_button',
				'exclude'           => array( 'custom_class' ),
				'additional_params' => array(
					'group' => esc_html__( 'Button', 'eona-core' ),
				)
			) );
			$this->map_extra_options();
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			$atts = $this->get_atts();
			
			$atts['holder_classes'] = $this->get_holder_classes( $atts );
			$atts['holder_styles']  = $this->get_holder_styles( $atts );
			$atts['button_params']  = $this->generate_button_params( $atts );
			$atts['content']        = $this->get_editor_content( $content, $options );
			
			return eona_core_get_template_part( 'shortcodes/call-to-action', 'variations/' . $atts['layout'] . '/templates/' . $atts['layout'], '', $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-call-to-action';
			$holder_classes[] = ! empty ( $atts['layout'] ) ? 'qodef-layout--' . $atts['layout'] : '';
			$holder_classes[] = ! empty ( $atts['style'] ) ? 'qodef-style--' . $atts['style'] : '';
			
			return implode( ' ', $holder_classes );
		}

		private function get_holder_styles( $atts ) {
		    $styles = array();

            if ( $atts['content_padding'] !== '' ) {
                $styles[] = 'padding: ' . $atts['content_padding'];
            }

            return $styles;
        }
		
		private function generate_button_params( $atts ) {
			$params = $this->populate_imported_shortcode_atts( array(
				'shortcode_base' => 'eona_core_button',
				'exclude'        => array( 'custom_class' ),
				'atts'           => $atts,
			) );
			
			return $params;
		}
	}
}