<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ETCPF_Disable_during_db_upgrade {

	public function etcpf_disable_existing_events() {
		$etsyfeeds_update_next_refresh = wp_next_scheduled( 'update_etsyfeeds_hook' );
		if ( $etsyfeeds_update_next_refresh ) {
			wp_unschedule_event( $etsyfeeds_update_next_refresh, 'update_etsyfeeds_hook' );
		}
		$autofeed_submission_next_refresh = wp_next_scheduled( 'auto_feed_submission_hook' );
		if ( $autofeed_submission_next_refresh ) {
			wp_unschedule_event( $autofeed_submission_next_refresh, 'auto_feed_submission_hook' );
		}
		$auto_etsyorder_next_refresh = wp_next_scheduled( 'auto_etsy_order_hook' );
		if ( $auto_etsyorder_next_refresh ) {
			wp_unschedule_event( $auto_etsyorder_next_refresh, 'auto_etsy_order_hook' );
		}
	}


}
