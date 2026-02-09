<?php

if ( ! function_exists( 'eona_core_add_testimonials_list_shortcode' ) ) {
	/**
	 * Function that is adding shortcode into shortcodes list for registration
	 *
	 * @param array $shortcodes - Array of registered shortcodes
	 *
	 * @return array
	 */
	function eona_core_add_testimonials_list_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreTestimonialsListShortcode';
		
		return $shortcodes;
	}
	
	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_testimonials_list_shortcode' );
}

if ( class_exists( 'EonaCoreListShortcode' ) ) {
	class EonaCoreTestimonialsListShortcode extends EonaCoreListShortcode {
		
		public function __construct() {
			$this->set_post_type( 'testimonials' );
			$this->set_post_type_additional_taxonomies( array( 'testimonials-category' ) );
			$this->set_layouts( apply_filters( 'eona_core_filter_testimonials_list_layouts', array() ) );
			$this->set_extra_options( apply_filters( 'eona_core_filter_testimonials_list_extra_options', array() ) );
			
			parent::__construct();
		}
		
		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_CPT_URL_PATH . '/testimonials/shortcodes/testimonials-list' );
			$this->set_base( 'eona_core_testimonials_list' );
			$this->set_name( esc_html__( 'Testimonials List', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that displays list of testimonials', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option( array(
				'field_type' => 'text',
				'name'       => 'custom_class',
				'title'      => esc_html__( 'Custom Class', 'eona-core' )
			) );
			$this->map_list_options( array(
				'exclude_behavior' => array( 'masonry', 'justified-gallery' ),
				'exclude_option'   => array( 'images_proportion' ),
			) );
			$this->set_option( array(
				'field_type' => 'select',
				'name'       => 'skin',
				'title'      => esc_html__( 'Skin', 'eona-core' ),
				'options'    => array(
					''      => esc_html__( 'Default', 'eona-core' ),
					'light' => esc_html__( 'Light', 'eona-core' )
				),
			) );
            $this->set_option( array(
                'field_type' => 'text',
                'name'       => 'tagline',
                'title'      => esc_html__( 'Tagline', 'eona-core' ),
                'group'      => esc_html__( 'Layout', 'eona-core' )
            ) );
            $this->set_option( array(
                'field_type'    => 'select',
                'name'          => 'indent_author',
                'title'         => esc_html__( 'Indent Author', 'eona-core' ),
                'options'       => eona_core_get_select_type_options_pool('no_yes'),
                'default_value' => 'no',
                'group'         => esc_html__( 'Layout', 'eona-core' )
            ) );
            $this->set_option( array(
               'field_type'  => 'text',
               'name'        => 'content_padding',
               'title'       => esc_html__( 'Content Padding ' ),
               'description' => esc_html__( 'Enter padding in format: top right bottom left (e.g. 10px 5px 10px 5px)', 'eona-core' ),
               'group'       => esc_html__( 'Layout', 'eona-core' )
            ));
			$this->map_query_options( array( 'post_type' => $this->get_post_type() ) );
			$this->map_layout_options( array(
			    'layouts' => $this->get_layouts(),
                'default_value_title_tag' => 'h1',
            ) );
			$this->map_extra_options();
		}
		
		public function render( $options, $content = null ) {
			parent::render( $options );
			
			$atts = $this->get_atts();
			
			$atts['post_type'] = $this->get_post_type();
			
			// Additional query args
			$atts['additional_query_args'] = $this->get_additional_query_args( $atts );

            $atts['unique'] = rand( 0, 1000 );
			
			$atts['holder_classes']    = $this->get_holder_classes( $atts );
			$atts['item_classes']      = $this->get_item_classes( $atts );
			$atts['slider_attr']       = $this->get_slider_data( $atts, array( 'unique' => $atts['unique'], 'outsideNavigation' => 'yes' ) );
			$atts['query_result']      = new \WP_Query( eona_core_get_query_params( $atts ) );
			$atts['slider_pagination'] = ! empty( $atts['slider_pagination'] ) ? $atts['slider_pagination'] : 'no';
			
			$atts['this_shortcode'] = $this;
			
			return eona_core_get_template_part( 'post-types/testimonials/shortcodes/testimonials-list', 'templates/content', $atts['behavior'], $atts );
		}
		
		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();
			
			$holder_classes[] = 'qodef-testimonials-list';
			$holder_classes[] = isset( $atts['skin'] ) && ! empty( $atts['skin'] ) ? 'qodef-skin--' . $atts['skin'] : '';
			$holder_classes[] = isset( $atts['indent_author'] ) && $atts['indent_author'] == 'yes' ? 'qodef-indent-author' : '';
			
			$list_classes   = $this->get_list_classes( $atts );
			$holder_classes = array_merge( $holder_classes, $list_classes );

            $holder_classes = array_diff( $holder_classes, array( 'qodef-swiper-container' ) );
			
			return implode( ' ', $holder_classes );
		}
		
		private function get_item_classes( $atts ) {
			$item_classes = $this->init_item_classes();
			
			$list_item_classes = $this->get_list_item_classes( $atts );
			
			$item_classes = array_merge( $item_classes, $list_item_classes );
			
			return implode( ' ', $item_classes );
		}
		
		public function get_title_styles( $atts ) {
			$styles = array();
			
			if ( ! empty( $atts['text_transform'] ) ) {
				$styles[] = 'text-transform: ' . $atts['text_transform'];
			}
			
			return $styles;
		}

		public function get_content_styles( $atts ) {
		    $styles = array();

		    if ( ! empty( $atts['content_padding'] ) ) {
		        $styles[] = 'padding: ' . $atts['content_padding'];
            }

		    return $styles;
        }
	}
}