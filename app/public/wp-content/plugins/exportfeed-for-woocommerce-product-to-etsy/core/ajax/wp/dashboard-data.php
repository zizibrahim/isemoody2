<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
if ( ! is_admin() ) {
	wp_die( esc_html__( 'Permission Denied!' ) );
}
function etcpf_dashboard_widget_display() {
	// Check if the data retrieval functions are returning values.
	$failed_products = get_failed_product_count();
	$failed_orders   = get_failed_order_count();
	// Further content based on actual data.
	if ( $failed_products > 0 || $failed_orders > 0 ) {
		echo '<div>';
		echo '<strong>' . esc_html( $failed_products ) . ' product(s) has stopped syncing.</strong>';
		echo '<p>Few of your Etsy Listings has stopped syncing. Fix the issue to start Syncing.';
		echo ' <a href="' . esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=need_attention' ) ) . '">View now</a></p>';
		echo '</div>';
		echo '<div style="margin-top:24px;">';
		echo '<strong>' . esc_html( $failed_orders ) . ' order(s) failed to post on WooCommerce.</strong>';
		echo '<p>Your order has failed to post to WooCommerce. Please consider fixing the error.';
		echo ' <a href="' . esc_url( admin_url( 'admin.php?page=etsy-export-feed-order' ) ) . '">View Order</a></p>';
		echo '</div>';
		echo '<div class="notice notice-error is-dismissible">';
		if ( $failed_products > 0 ) {
			echo '<div style="padding: 16px 0px 8px 0px;"><strong> Etsy Sync: ' . esc_html( $failed_products ) . ' product(s) has stopped syncing.</strong>';
			echo ' <a href="' . esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=need_attention' ) ) . '">View now</a></p></div>';
		}
		if ( $failed_orders > 0 ) {
			echo '<strong> Etsy Sync: ' . esc_html( $failed_orders ) . ' order(s) failed to post on WooCommerce.</strong>';
			echo ' <a href="' . esc_url( admin_url( 'admin.php?page=etsy-export-feed-order' ) ) . '">View Order</a></p></div>';
		}
		echo '</div>';
	} else {
		echo '<p>' . esc_html__( 'All syncs are successful.', 'etsy-exportfeed-strings' ) . '</p>';
	}
}
function get_failed_product_count() {
	global $wpdb;
	$listings_table = $wpdb->prefix . 'etcpf_listings';
	// Safely prepare the SQL query.
	$failed_product_count = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = %d",
			3
		)
	);
	return absint( $failed_product_count );
}
function get_failed_order_count() {
	global $wpdb;
	$orders_table = $wpdb->prefix . 'etcpf_orders';
	$sync_messages = ['Order synced sucessfully', 'Order Synced successfully'];

	// Prepare the SQL query to exclude both message variations.
	$placeholders = implode(', ', array_fill(0, count($sync_messages), '%s'));

	$sql = $wpdb->prepare(
		"SELECT COUNT(*) FROM {$orders_table} WHERE woo_error_message NOT IN ($placeholders)",
		...$sync_messages
	);

	$unsynced_order_count = $wpdb->get_var( $sql );
	return absint( $unsynced_order_count );
}