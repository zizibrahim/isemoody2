<?php

require_once dirname(__DIR__) . '/notice/DatabaseUpdateNotice.php';

if ( ! function_exists( 'etcpf_db_upgrade' ) ) :
	function etcpf_db_upgrade() {
		global $etcpf_current_db_version, $etcpf_db_version;

		$etcpf_db_version = $GLOBALS['etcpf_db_version'];

		$etcpf_current_db_version = __get_option( 'etcpf_current_db_version' );

		if ( empty( $etcpf_current_db_version ) ) {
			update_option( 'etcpf_current_db_version', '2.0' );
			$etcpf_current_db_version = 2.0;
		}

		// if we are upto date then return
		if ( $etcpf_current_db_version == $etcpf_db_version ) {
			update_option('etcpf_db_upgrade_available', 'false');
			return;
		}
		update_option('etcpf_db_upgrade_available', 'true');
		add_action( 'admin_notices', 'display_etcpf_db_update_notice' );

	}
endif;

