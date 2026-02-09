<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
class ETCPF_TaxationData {


	function __construct( $parentfeed ) {
		global $etcore;
		$loadProc = 'loadTaxationData' . $etcore->callSuffix;
		return $this->$loadProc( $parentfeed );
	}

	function loadTaxationDataW( $parentfeed, $status = '', $class = '' ) {
		// This function needs to load the WordPress Taxation information and store it here
		// extract tax rate from wp_woocommerce_tax_rates
		// the rate is in percentage.
		global $wpdb;
		// "standard rates" is a blank in woocommerce_tax_rates table
		$sql = "SELECT tax_rate, tax_rate_priority FROM {$wpdb->prefix}woocommerce_tax_rates
			WHERE tax_rate_class = '" . $class . "' ORDER BY tax_rate_priority DESC";
		$tax_row = $wpdb->get_row( $sql );
		return $tax_row ? $tax_row->tax_rate : 0;
		// thus later:
		// a) we can apply overrides in some manner that makes sense
		// b) when the products are loading, they can refer to this object
		// example: $product->attributes['tax'] = $thisfeed->taxationdata->taxpercent;
	}

	function loadTaxationDataWe( $parentfeed ) {
		// WP E-Commerce Version
	}

}
