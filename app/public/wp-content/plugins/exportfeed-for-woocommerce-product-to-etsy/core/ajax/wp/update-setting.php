<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return;
}
if ( ! isset( $_POST['setting'] ) || ! isset( $_POST['value'] ) ) {
	echo 'Error in setting';
	return;
}
require_once dirname( __FILE__ ) . '/../../classes/cron.php';
require_once dirname( __FILE__ ) . '/../../data/feedcore.php';
require_once plugin_dir_path( __FILE__ ) . '../../../etsy-export-feed-wpincludes.php';

$setting = sanitize_text_field( wp_unslash( $_POST['setting'] ) );
if ( isset( $_POST['feedid'] ) ) {
	$feedid = intval( $_POST['feedid'] );
} else {
	$feedid = '';
}
$value = sanitize_text_field( wp_unslash( $_POST['value'] ) );
if ( $setting == 'gts_licensekey' ) {
	update_option( $setting, $value );
}
if ( $setting == 'etcpf_licensekey' ) {
	$reg = new ETCPF_EtsyValidation();
	global $etcore;

	$is_license_present = $etcore->checkLicense( $value );

	if ( ! $is_license_present ) { // Run if license already not present in Db.
		$license_status = $reg->checkLicense( $value, '' );

		if ( $license_status['success'] ) {
			$success = true;
			$message = '';
			update_option( $setting, $value );

			if((get_option('etcpf_licensekey_expired')) == false){
				add_option('etcpf_licensekey_expired',0);
			}else{
				update_option('etcpf_licensekey_expired',0);
			}
			
		} else {
			$success = false;
			$message = $license_status['message'];
		}
	} else {
		if ( $reg->results['status'] == "Expired"){
			$success = false;
			$message = 'License key is expired';
		}else{
			$success = false;
			$message = 'License key already in use. Please enter a different license key.';
		}
		
	}

	echo json_encode(
		array(
			'success' => $success,
			'message' => $message,
		)
	);
	return;
}


// Don't update here - security issue would allow any option to be updated
// Only update within an if().
if ( $setting == 'et_cp_feed_delay' ) {

	update_option( $setting, $value );

	// Is this event scheduled?
	$next_refresh = wp_next_scheduled( 'update_etsyfeeds_hook' );
	if ( $next_refresh ) {
		wp_unschedule_event( $next_refresh, 'update_etsyfeeds_hook' );
	}
	wp_schedule_event( time(), 'etcpf_refresh_interval', 'update_etsyfeeds_hook' );
}

// Some PHPs don't return the post correctly when it's long data.
if ( strlen( $setting ) == 0 ) {
	$lines = explode( '&', file_get_contents( 'php://input' ) );
	foreach ( $lines as $line ) {
		if ( ( strpos( $line, 'feedid' ) == 0 ) && ( strlen( $feedid ) == 0 ) ) {
			$feedid = substr( $line, 7 );
		}
		if ( ( strpos( $line, 'setting' ) == 0 ) && ( strlen( $setting ) == 0 ) ) {
			$setting = substr( $line, 8 );
		}
	}
}

if ( strpos( $setting, 'cp_advancedFeedSetting' ) !== false ) {

	// $value may get truncated on an & because $_POST can't parse
	// so pull value manually.
	$postdata = file_get_contents( 'php://input' );
	$i        = strpos( $postdata, '&value=' );

	if ( false !== $i ) {
		$postdata = substr( $postdata, $i + 7 );
	}

	// Strip the provider name out of the setting.
	$target = substr( $setting, strpos( $setting, '-' ) + 1 );
	// Save new advanced setting.
	if ( strlen( $feedid ) == 0 ) {
		update_option( 'Etsy-etsy-merchant-settings', $postdata );
	} else {
		update_option( 'Etsy-etsy-merchant-settings', $postdata );
		global $wpdb;
		$feed_table = $wpdb->prefix . 'etcpf_feeds';
		$sql        = $wpdb->prepare(
			"
				UPDATE $feed_table 
				SET
					`own_overrides`=1,
					`feed_overrides`='%s'
				WHERE `id`=%s",
			array( $postdata, $feedid )
		);
		$wpdb->query( $sql );
	}
}
echo 'Updated.';
