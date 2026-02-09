<?php

if ( ! function_exists( 'eona_core_add_social_share_shortcode' ) ) {
	/**
	 * Function that add shortcode into shortcodes list for registration
	 *
	 * @param $shortcodes array
	 *
	 * @return array
	 */
	function eona_core_add_social_share_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreSocialShareShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_social_share_shortcode' );
}

if ( class_exists( 'EonaCoreShortcode' ) ) {
	class EonaCoreSocialShareShortcode extends EonaCoreShortcode {
		
		public function __construct() {
			$this->set_layouts( apply_filters( 'eona_core_filter_social_share_layouts', array() ) );
			$this->set_extra_options( apply_filters( 'eona_core_filter_social_share_extra_options', array() ) );
			
			parent::__construct();
		}
		
		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_INC_URL_PATH . '/social-share/shortcodes/social-share' );
			$this->set_base( 'eona_core_social_share' );
			$this->set_name( esc_html__( 'Social Share', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that displays social share networks', 'eona-core' ) );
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
				'name'          => 'dropdown_behavior',
				'title'         => esc_html__( 'Dropdown Hover Behavior', 'eona-core' ),
				'options'       => array(
                    'top'    => esc_html__( 'Animate to Top', 'eona-core' ),
					'bottom' => esc_html__( 'Animate to Bottom', 'eona-core' ),
					'right'  => esc_html__( 'Animate on Right', 'eona-core' ),
					'left'   => esc_html__( 'Animate on Left', 'eona-core' )
				),
				'default_value' => 'bottom',
				'dependency'    => array(
					'show' => array(
						'layout' => array(
							'values'        => 'dropdown',
							'default_value' => 'list'
						)
					)
				)
			) );
			$this->set_option( array(
				'field_type'    => 'select',
				'name'          => 'icon_font',
				'title'         => esc_html__( 'Icons Font', 'eona-core' ),
				'options'       => array(
					'font-awesome'      => esc_html__( 'Font Awesome', 'eona-core' ),
					'elegant-icons'     => esc_html__( 'Elegant Icons', 'eona-core' ),
					'ionicons'          => esc_html__( 'Ionicons', 'eona-core' ),
					'simple-line-icons' => esc_html__( 'Simple Line Icons', 'eona-core' )
				),
				'default_value' => 'font-awesome',
				'dependency'    => array(
					'show' => array(
						'layout' => array(
							'values'        => array( 'list' ),
							'default_value' => 'list'
						)
					)
				)
			) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'title',
				'title'      => esc_html__( 'Social Share Title', 'eona-core' )
			) );
            $this->set_option( array(
                'field_type' => 'color',
                'name'       => 'color',
                'title'      => esc_html__( 'Social Share Color', 'eona-core' ),
                'dependency'    => array(
                    'show' => array(
                        'layout' => array(
                            'values'        => 'dropdown',
                            'default_value' => 'list'
                        )
                    )
                )
            ) );
			$this->map_extra_options();
		}
		
		public static function call_shortcode( $params ) {
			$html = qode_framework_call_shortcode( 'eona_core_social_share', $params );
			$html = str_replace( "\n", '', $html );
			
			return $html;
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			$atts = $this->get_atts();
			
			$atts['holder_classes']  = $this->get_holder_classes( $atts );
            $atts['styles']          = $this->get_styles( $atts );
			$atts['social_networks'] = $this->get_social_network_items( $atts );
			
			return eona_core_get_template_part( 'social-share/shortcodes/social-share', 'variations/' . $atts['layout'] . '/templates/' . $atts['layout'], '', $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-social-share';
			$holder_classes[] = 'clear';
			$holder_classes[] = ! empty( $atts['layout'] ) ? 'qodef-layout--' . $atts['layout'] : '';
			$holder_classes[] = ! empty( $atts['layout'] ) && $atts['layout'] == 'dropdown' && ! empty( $atts['dropdown_behavior'] ) ? 'qodef-dropdown--' . $atts['dropdown_behavior'] : '';
			
			return implode( ' ', $holder_classes );
		}

        private function get_styles( $atts ) {
            $styles = array();

            if ( ! empty( $atts['color'] ) ) {
                $styles[] = 'color: ' . $atts['color'];
            }

            return $styles;
        }
		
		/**
		 * Get Social Networks data to display
		 * @return array
		 */
		public function get_social_network_items( $atts ) {
			$networks             = array();
			$social_networks_list = eona_core_enabled_social_networks_list();
			
			if ( ! empty( $social_networks_list ) ) {
				$image = wp_get_attachment_image_src( get_post_thumbnail_id(), 'full' );
				
				foreach ( $social_networks_list as $network => $labels ) {
					$params['layout'] = $atts['layout'];
					$params['name']   = $network;
					$params['text']   = $labels['shorten'];
					$params['link']   = eona_core_get_social_network_share_link( $network, $image );
					
					$icon_params = array(
						'icon_attributes' => array(
							'class' => 'qodef-social-network-icon'
						)
					);
					
					// Override icon pack for VK social network because those packages doesn't have icon for it
					if ( $network === 'vk' && in_array( $atts['icon_font'], array( 'elegant-icons', 'simple-line-icons' ) ) ) {
						$atts['icon_font'] = 'font-awesome';
					}
					
					$params['icon'] = qode_framework_icons()->get_specific_icon_from_pack( $network, $atts['icon_font'], $icon_params );
					$net            = eona_core_get_template_part( 'social-share/shortcodes/social-share', 'templates/parts/network', '', $params );
					
					$networks[] = $net;
				}
			}
			
			return $networks;
		}
	}
}