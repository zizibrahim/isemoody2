<?php

if ( ! function_exists( 'eona_core_add_icon_widget' ) ) {
	/**
	 * Function that add widget into widgets list for registration
	 *
	 * @param $widgets array
	 *
	 * @return array
	 */
	function eona_core_add_icon_widget( $widgets ) {
		$widgets[] = 'EonaCoreIconWidget';
		
		return $widgets;
	}
	
	add_filter( 'eona_core_filter_register_widgets', 'eona_core_add_icon_widget' );
}

if ( class_exists( 'QodeFrameworkWidget' ) ) {
	class EonaCoreIconWidget extends QodeFrameworkWidget {
		
		public function map_widget() {
			$widget_mapped = $this->import_shortcode_options( array(
				'shortcode_base' => 'eona_core_icon'
			) );
			if( $widget_mapped ) {
				$this->set_base( 'eona_core_icon' );
				$this->set_name( esc_html__( 'Eona Icon', 'eona-core' ) );
				$this->set_description( esc_html__( 'Add a icon element into widget areas', 'eona-core' ) );
			}
		}
		
		public function render( $atts ) {
			
			$params = $this->generate_string_params( $atts );
			
			echo do_shortcode( "[eona_core_icon $params]" ); // XSS OK
		}
	}
}
