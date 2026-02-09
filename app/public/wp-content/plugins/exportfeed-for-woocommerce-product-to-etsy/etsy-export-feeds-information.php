<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// Checks cart-product-feed version
function etcpf_version() {
	// taken from /include/update.php line 270
	$plugin_info = get_site_transient( 'update_plugins' );

	// we want to always display 'up to date', therefore we don't need the below check
	if ( ! isset( $plugin_info->response[ ETCPF_PLUGIN_BASENAME ] ) ) {
		return ' &nbsp;|&nbsp; Up to date';
	}

	$CPF_WP_version
		= $plugin_info->response[ ETCPF_PLUGIN_BASENAME ]->new_version; // WordPress repository version
	// version_compare:
	// returns -1 if the first version is lower than the second,
	// 0 if they are equal,
	// 1 if the second is lower.
	$doUpdate = version_compare( $CPF_WP_version, ETCPF_PLUGIN_VERSION );
	// if current version is older than WordPress repo version
	if ( $doUpdate == 1 ) {
		return ' | <span class="etcpf_text_danger">Out of date -</span><a href=\'plugins.php\'> Please Update</a>';
	}

	// else, up to date
	return ' | Up to date';
}

function etcpf_info() {
	 $etsy = new ETCPF_Etsy();
	$etsy->view( 'show-setup-bar' );
}
