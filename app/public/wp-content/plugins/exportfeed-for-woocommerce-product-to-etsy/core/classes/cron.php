<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
// Create a custom refresh_interval so that scheduled events will be able to display
class ETCPF_Cron {

	public function __construct() {
		 add_filter( 'cron_schedules', array( $this, 'etsy_cron_add_custom_schedules' ) );
	}

	public function etsy_cron_add_custom_schedules( $schedules ) {
		$schedules['every_minute'] = array(
			'interval' => 60,
			'display'  => __('Every Minute'),
		);
		$schedules['every_50_min'] = array(
			'interval' => 60 * 50,
			'display'  => __('Once every fifty minutes'),
		);
		$schedules['five_min']     = array(
			'interval' => 60 * 5,
			'display'  => __('Once every five minutes'),
		);
		$schedules['ten_min']      = array(
			'interval' => 60 * 10,
			'display'  => __('Once every ten minutes'),
		);
		$schedules['fifteen_min']  = array(
			'interval' => 60 * 15,
			'display'  => __('Once every fifteen minutes'),
		);
		$schedules['thirty_min']   = array(
			'interval' => 60 * 30,
			'display'  => __('Once every thirty minutes'),
		);
		$schedules['three_hours']  = array(
			'interval' => 60 * 60 * 3,
			'display'  => __('Once every three hours'),
		);
		$schedules['six_hours']    = array(
			'interval' => 60 * 60 * 6,
			'display'  => __('Once every six hours'),
		);
		$schedules['twelve_hours'] = array(
			'interval' => 60 * 60 * 12,
			'display'  => __('Once every twelve hours'),
		);
		$schedules['daily']        = array(
			'interval' => 60 * 60 * 24,
			'display'  => __('Once every twenty four hours'),
		);

		/*
		$schedules['weekly'] = array(
			'interval' => strtotime(604800 . ' seconds'), // 1 week in seconds
			'display' => __('Once Weekly'),
		);*/

		$schedules['monthly']   = array(
			'interval' => 2635200,
			'display'  => __( 'Monthly', 'Etsy' ),
		);
		$schedules['etsy_feed'] = array(
			'interval' => strtotime( get_option( 'et_cp_feed_delay' ) . ' seconds' ),
			'display'  => __( 'Custom', 'Etsy' ),
		);
		return $schedules;
	}
	public function scheduleOauthRefresh(){
		if ( ! wp_next_scheduled( 'run_refresh_token_cron' ) ) {
			$refresh_schedule = 'every_50_min';
			wp_schedule_event( time(), $refresh_schedule, 'run_refresh_token_cron' );
		}
	}
	public function etsyFeedUpdateCron() {
		/*
		$current_delay = get_option('et_cp_feed_delay');
		$next_refresh = wp_next_scheduled('update_etsyfeeds_hook');*/

		if ( etcpf_get_etsy_settings( 'feed_submission_update_interval' ) === 'yes' ) {
			$feed_update_interval = "daily";
			if ( ! wp_next_scheduled( 'update_etsyfeeds_hook' ) ) {
					wp_schedule_event( time(), $feed_update_interval, 'update_etsyfeeds_hook' );
			}
		}
	}

	public function scheduleetsyUpload() {
		if ( etcpf_get_etsy_settings( 'feed_submission_update_interval' ) === 'yes' ) {
			$feed_submission_interval = "daily";
			if ( ! wp_next_scheduled( 'etcpf_auto_feed_submission_hook' ) ) {
				wp_schedule_event( time(), $feed_submission_interval, 'etcpf_auto_feed_submission_hook' );
			}
		}
	}

	public function scheduleetsyOrder() {
		if ( ! wp_next_scheduled( 'auto_etsy_order_hook' ) ) {
			$test = etcpf_get_etsy_settings( 'order_fetch_interval' );
			wp_schedule_event( time(),$test, 'auto_etsy_order_hook' );
		}
	}
	public function scheduleFailedOrderEmail(){
		if ( ! wp_next_scheduled( 'etcpf_auto_email_failed_orders' ) ) {
			$time = 'six_hours';
			wp_schedule_event( time(),$time, 'etcpf_auto_email_failed_orders' );
		}
	}
}
