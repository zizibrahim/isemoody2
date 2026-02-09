<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Exit if accessed directly
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
if ( defined( 'ENV' ) && ENV == 'development' ) {
	ini_set( 'display_errors', 1 );
	ini_set( 'display_startup_errors', 1 );
	error_reporting( E_ALL );
}

define( 'XMLRPC_REQUEST', true );
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}

require_once dirname( __FILE__ ) . '/../../classes/etsyclient.php';
require_once dirname( __FILE__ ) . '/../../classes/etsy-upload.php';
global $wpdb;
$feed_table = $wpdb->prefix . 'etcpf_feeds';
$feed_id      = isset( $_REQUEST['feed_id'] ) ? intval( sanitize_text_field( wp_unslash( $_REQUEST['feed_id'] ) ) ) : '';
$query_for_variation_type = "SELECT variation_upload_profile,variation_upload_type FROM {$feed_table} WHERE id = $feed_id";
$resubmit     = isset( $_REQUEST['resubmit'] ) ? boolval( $_REQUEST['resubmit'] ) : false;
$etsyUploader = new ETCPF_EtsyUpload();
$result = $wpdb->get_results( $query_for_variation_type, 'ARRAY_A' );
$essentials   = array(
	'uploadType'        => $result[0]['variation_upload_type'],
	'variation_profile' => $result[0]['variation_upload_profile']
);
$currentcount = get_option( 'etsy_current_uploading_' . $feed_id );
update_option( 'etsy_current_uploading_' . $feed_id, ( intval( $currentcount ) - 1 ) );

if ( isset( $_REQUEST['uploadfailed'] ) && $_REQUEST['uploadfailed'] == true ) {
	$task = 3;
} elseif ( $resubmit == true ) {
	$task = 7;
} else {
	$task = 0;
}

$status = sanitize_text_field( wp_unslash( $_POST['status'] ) );

if ( isset( $_POST['status'] ) && ( $status == 'CONTINUE' || $status == 'START' ) ) {
	global $wpdb;
	$tbl = $wpdb->prefix . 'etcpf_feeds';
	$wpdb->update( $tbl, array( 'feed_title' => 'uploading' ), array( 'id' => $feed_id ) );
	$itemid = isset( $_REQUEST['item_id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['item_id'] ) ) : '';
	$result = $etsyUploader->submit_listing_to_etsy( $itemid, $task, $feed_id, $essentials );

} elseif ( isset( $_POST['status'] ) && $_POST['status'] == 'FINISHED' ) {
	$uploadfailedResult = $etsyUploader->checkFailedListing( $feed_id, 3 );
	$result             = $etsyUploader->submit_listing_to_etsy( $feed_id, 3, $feed_id, $essentials );
	if ( $result['status'] == 'FINISHED' ) {
        $result['status'] = 'CONFIRM_FINISHED';
	}
} elseif ( isset( $_POST['status'] ) && $_POST['status'] == 'CONFIRM_FINISHED' ) {
	$remaining = $etsyUploader->get_remaining_listting( $feed_id, 0 );
	if ( $remaining == false ) {
        $result = array( 'status' => 'FINISH_CONFIRMED' );
		update_option( 'currently_uploading_feed_id', 0 );
	} else {
		$result = array(
			'status' => 'CONTINUE',
			'type'   => 0,
		);
	}
} elseif ( isset( $_POST['status'] ) && sanitize_text_field( wp_unslash( $_POST['status'] ) ) == 'REUPLOAD' ) {
	$id_ = isset( $_POST['itemId'] ) ? sanitize_text_field( wp_unslash( $_POST['itemId'] ) ) : null;
	global $wpdb;

	$table_name = $wpdb->prefix . 'etcpf_listings';

	$query_for_feed_id = $wpdb->prepare(
		"SELECT feed_id
		FROM $table_name
		WHERE id = %d",
		$id_
	);
	$feed_id = $wpdb->get_var( $query_for_feed_id );

	$query_upload_result = $wpdb->prepare(
		"SELECT error_message
		FROM $table_name
		WHERE id = %d",
		$id_
	);
	$upload_result = $wpdb->get_var( $query_upload_result );
	if ( strpos( $upload_result, 'This product is not found in your Etsy shop.' ) !== false ) {
		$failed_flag = 1;
	} else {
		$failed_flag = 0;
	}

	if ( $id_ == null ) {
		echo json_encode(
			array(
				'status'  => 'failed',
				'message' => 'Item id must be defined',
			)
		);
		exit;
	}
	$result = $etsyUploader->UpoadListingByID( $id_, $task, $feed_id, $failed_flag );
} elseif ( isset( $_POST['status'] ) && sanitize_text_field( wp_unslash( $_POST['status'] ) ) == 'DELETE' ) {
	$listing_id = isset( $_POST['itemId'] ) ? sanitize_text_field( wp_unslash( $_POST['itemId'] ) ) : null;
	if ( $listing_id ) {
		$etsyClient = new ETCPF_Etsy();
		$result     = $etsyClient->deleteListing( $listing_id );
	} else {
		$result = array(
			'status'  => 'FAILED',
			'message' => 'Empty Listing Id',
		);
	}
} elseif ( isset( $_POST['status'] ) && sanitize_text_field( wp_unslash( $_POST['status'] ) ) == 'FetchAllItemIds' && $resubmit === true ) {
	global $wpdb;
	$tbl = $wpdb->prefix . 'etcpf_feeds';
	$wpdb->update( $tbl, array( 'feed_title' => 'uploading' ), array( 'id' => $feed_id ) );

	$table   = $wpdb->prefix . 'etcpf_listings';
	$feedIds = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$table} WHERE feed_id= %d ORDER BY %s DESC", array( $feed_id, 'id' ) ) );
	$result  = array(
		'status' => true,
		'data'   => $feedIds,
	);
} elseif ( isset( $_POST['status'] ) && sanitize_text_field( wp_unslash( $_POST['status'] ) ) == 'FetchAllItemIds' && $resubmit === false ) {
	$table   = $wpdb->prefix . 'etcpf_listings';
	$feedIds = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$table} WHERE feed_id= %d ORDER BY %s DESC", array( $feed_id, 'id' ) ) );
	$result  = array(
		'status' => true,
		'data'   => $feedIds,
	);
} else {
	if ( isset( $_POST['status'] ) ) {
		$result = array(
			'status' => 'FAILED',
			'Could not find the specified action ' . sanitize_text_field( wp_unslash( $_POST['status'] ) ),
		);
	} else {
		$result = array(
			'status' => 'FAILED',
			'Action Not specified',
		);
	}
}

echo json_encode( $result );
exit;
