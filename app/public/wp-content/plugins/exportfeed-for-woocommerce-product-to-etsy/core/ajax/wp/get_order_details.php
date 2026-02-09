<?php
if ( ! is_admin() ) {
	die( 'Unauthorized Access' );
}

function etcpf_getOrderDetails() {
	if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
		return;
	}
	
	if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
		return;
	}
	global $wpdb;
	$table = $wpdb->prefix . 'etcpf_orders';
	$order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;

	$data = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, title, price, shipping_cost, quantity, inventory_status, inventory_error_message, parent_sku FROM {$table} WHERE receipt_id=%d",
			$order_id
		)
	);
	return array(
		'success' => true,
		'data'    => $data,
	);
}

echo json_encode( etcpf_getOrderDetails() );
