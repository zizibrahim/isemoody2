<?php

class EonaCoreElementorPortfolioCategoryList extends EonaCoreElementorWidgetBase {
	
	function __construct( array $data = [], $args = null ) {
		$this->set_shortcode_slug( 'eona_core_portfolio_category_list' );
		
		parent::__construct( $data, $args );
	}
}

eona_core_register_new_elementor_widget( new EonaCoreElementorPortfolioCategoryList() );