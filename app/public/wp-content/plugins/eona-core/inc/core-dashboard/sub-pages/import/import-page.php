<?php

if ( ! function_exists( 'eona_core_add_import_sub_page_to_list' ) ) {
	/**
	 * Function that add additional sub page item into welcome page list
	 *
	 * @param array $sub_pages
	 *
	 * @return array
	 */
	function eona_core_add_import_sub_page_to_list( $sub_pages ) {
		$sub_pages[] = 'EonaCoreImportPage';
		
		return $sub_pages;
	}
	
	add_filter( 'eona_core_filter_add_welcome_sub_page', 'eona_core_add_import_sub_page_to_list', 11 );
}

if ( class_exists( 'EonaCoreSubPage' ) ) {
	class EonaCoreImportPage extends EonaCoreSubPage {
		
		public function __construct() {
			parent::__construct();
		}
		
		public function add_sub_page() {
			$this->set_base( 'import' );
			$this->set_title( esc_html__( 'Import', 'eona-core' ) );
			$this->set_atts( $this->set_atributtes() );
		}
		
		public function set_atributtes() {
			$params = array();
			
			$iparams = EonaCoreDashboard::get_instance()->get_import_params();
			if ( is_array( $iparams ) && isset( $iparams['submit'] ) ) {
				$params['submit'] = $iparams['submit'];
			}
			
			return $params;
		}
	}
}