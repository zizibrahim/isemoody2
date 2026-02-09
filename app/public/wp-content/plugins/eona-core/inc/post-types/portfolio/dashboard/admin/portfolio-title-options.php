<?php

if ( ! function_exists( 'eona_core_add_portfolio_title_options' ) ) {
	/**
	 * Function that add title options for portfolio module
	 */
	function eona_core_add_portfolio_title_options( $tab ) {
		
		if ( $tab ) {
			$tab->add_field_element(
				array(
					'field_type'    => 'select',
					'name'          => 'qodef_enable_portfolio_title',
					'title'         => esc_html__( 'Enable Title on Portfolio Single', 'eona-core' ),
					'description'   => esc_html__( 'Use this option to enable/disable portfolio single title', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'yes_no' )
				)
			);
			
			$tab->add_field_element(
				array(
					'field_type'    => 'select',
					'name'          => 'qodef_set_portfolio_title_area_in_grid',
					'title'         => esc_html__( 'Portfolio Title in Grid', 'eona-core' ),
					'description'   => esc_html__( 'Enabling this option will set portfolio title area to be in grid', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'yes_no' )
				)
			);
		}
	}
	
	add_action( 'eona_core_action_after_portfolio_options_single', 'eona_core_add_portfolio_title_options' );
}