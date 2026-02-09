<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once ABSPATH . 'wp-admin/includes/upgrade.php';

if ( ! function_exists( 'etcpf_db_upgrade_test_101' ) ) :
	function etcpf_db_upgrade_test_386() {
		return true;
	}
endif;