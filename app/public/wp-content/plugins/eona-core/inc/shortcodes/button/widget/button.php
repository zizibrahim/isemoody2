<?php

if ( ! function_exists( 'eona_core_add_button_widget' ) ) {
	/**
	 * Function that add widget into widgets list for registration
	 *
	 * @param array $widgets
	 *
	 * @return array
	 */
	function eona_core_add_button_widget( $widgets ) {
		$widgets[] = 'EonaCoreButtonWidget';
		
		return $widgets;
	}
	
	add_filter( 'eona_core_filter_register_widgets', 'eona_core_add_button_widget' );
}

if ( class_exists( 'QodeFrameworkWidget' ) ) {
	class EonaCoreButtonWidget extends QodeFrameworkWidget {
		
		public function map_widget() {
			$widget_mapped = $this->import_shortcode_options( array(
				'shortcode_base' => 'eona_core_button'
			) );
			if( $widget_mapped ) {
				$this->set_base( 'eona_core_button' );
				$this->set_name( esc_html__( 'Eona Button', 'eona-core' ) );
				$this->set_description( esc_html__( 'Add a button element into widget areas', 'eona-core' ) );
			}
		}
		
		public function render( $atts ) {
			$params = $this->generate_string_params( $atts );
			
			echo do_shortcode( "[eona_core_button $params]" ); // XSS OK
		}
	}
}