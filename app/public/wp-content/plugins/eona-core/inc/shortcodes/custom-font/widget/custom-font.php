<?php

if ( ! function_exists( 'eona_core_add_custom_font_widget' ) ) {
	/**
	 * Function that add widget into widgets list for registration
	 *
	 * @param $widgets array
	 *
	 * @return array
	 */
	function eona_core_add_custom_font_widget( $widgets ) {
		$widgets[] = 'EonaCoreCustomFontWidget';
		
		return $widgets;
	}
	
	add_filter( 'eona_core_filter_register_widgets', 'eona_core_add_custom_font_widget' );
}

if ( class_exists( 'QodeFrameworkWidget' ) ) {
	class EonaCoreCustomFontWidget extends QodeFrameworkWidget {
		
		public function map_widget() {
			$widget_mapped = $this->import_shortcode_options( array(
				'shortcode_base' => 'eona_core_custom_font'
			) );
			if( $widget_mapped ) {
				$this->set_base( 'eona_core_custom_font' );
				$this->set_name( esc_html__( 'Eona Custom Font', 'eona-core' ) );
				$this->set_description( esc_html__( 'Add a custom font element into widget areas', 'eona-core' ) );
			}
		}
		
		public function render( $atts ) {
			$params = $this->generate_string_params( $atts );
			
			echo do_shortcode( "[eona_core_custom_font $params]" ); // XSS OK
		}
	}
}