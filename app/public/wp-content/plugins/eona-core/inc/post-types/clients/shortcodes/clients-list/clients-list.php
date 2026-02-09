<?php

if ( ! function_exists( 'eona_core_add_clients_list_shortcode' ) ) {
	/**
	 * Function that is adding shortcode into shortcodes list for registration
	 *
	 * @param array $shortcodes - Array of registered shortcodes
	 *
	 * @return array
	 */
	function eona_core_add_clients_list_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreClientsListShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_clients_list_shortcode' );
}

if ( class_exists( 'EonaCoreListShortcode' ) ) {
	class EonaCoreClientsListShortcode extends EonaCoreListShortcode {
		
		public function __construct() {
			$this->set_post_type( 'clients' );
			$this->set_post_type_additional_taxonomies( array( 'clients-category' ) );
			$this->set_layouts( apply_filters( 'eona_core_filter_clients_list_layouts', array() ) );
			$this->set_extra_options( apply_filters( 'eona_core_filter_clients_list_extra_options', array() ) );
			$this->set_hover_animation_options( apply_filters( 'eona_core_filter_clients_list_hover_animation_options', array() ) );

			parent::__construct();
		}

		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_CPT_URL_PATH . '/clients/shortcodes/clients-list' );
			$this->set_base( 'eona_core_clients_list' );
			$this->set_name( esc_html__( 'Clients List', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that displays list of clients', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'custom_class',
				'title'      => esc_html__( 'Custom Class', 'eona-core' )
			) );
            $this->set_option( array(
                'field_type'    => 'select',
                'name'          => 'disable_hover',
                'title'         => esc_html__( 'Disable Hover Animations', 'eona-core' ),
                'options'       => eona_core_get_select_type_options_pool( 'yes_no' ),
                'default_value' => 'no',
                'group'         => esc_html__( 'Layout', 'eona-core' )
            ) );
			$this->map_list_options( array(
				'exclude_behavior' => array( 'masonry', 'justified-gallery' ),
				'exclude_option'   => array( 'images_proportion' )
			) );
			$this->map_query_options( array( 'post_type' => $this->get_post_type() ) );
			$this->map_layout_options( array(
					'layouts'          => $this->get_layouts(),
					'hover_animations' => $this->get_hover_animation_options(),
					'exclude_option'   => array( 'title_tag', 'text_transform', 'content_alignment' )
				) );
			$this->map_extra_options();
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			
			$atts = $this->get_atts();
			
			$atts['post_type'] = $this->get_post_type();
			
			// Additional query args
			$atts['additional_query_args'] = $this->get_additional_query_args( $atts );
			
			$atts['holder_classes'] = $this->get_holder_classes( $atts );
			$atts['item_classes']   = $this->get_item_classes( $atts );
			$atts['slider_attr']    = $this->get_slider_data( $atts );
			$atts['query_result']   = new \WP_Query( eona_core_get_query_params( $atts ) );
			
			return eona_core_get_template_part( 'post-types/clients/shortcodes/clients-list', 'templates/content', $atts['behavior'], $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-clients-list';

			$holder_classes[] = $atts['disable_hover'] == 'yes' ? 'qodef-hover-animations--disabled': '';
			
			$list_classes            = $this->get_list_classes( $atts );
			$hover_animation_classes = $this->get_hover_animation_classes( $atts );
			$holder_classes          = array_merge( $holder_classes, $list_classes, $hover_animation_classes );
			
			return implode( ' ', $holder_classes );
		}
		
		private function get_item_classes( $atts ) {
			$item_classes = $this->init_item_classes();
			
			$list_item_classes = $this->get_list_item_classes( $atts );
			
			$item_classes = array_merge( $item_classes, $list_item_classes );
			
			return implode( ' ', $item_classes );
		}
	}
}