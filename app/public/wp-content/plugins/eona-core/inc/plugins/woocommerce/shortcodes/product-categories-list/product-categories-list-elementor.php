<?php

class EonaCoreElementorProductCategoriesList extends EonaCoreElementorWidgetBase {
	
	function __construct( array $data = [], $args = null ) {
		$this->set_shortcode_slug( 'eona_core_product_categories_list' );
		
		parent::__construct( $data, $args );
	}
}

if ( qode_framework_is_installed( 'woocommerce' ) ) {
	eona_core_register_new_elementor_widget( new EonaCoreElementorProductCategoriesList() );
}