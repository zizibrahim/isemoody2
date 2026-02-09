<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return false;
}
require_once dirname( __FILE__ ) . '/../../data/feedcore.php';

global $wpdb;
$provider_name = 'Etsy';

$mappings = $wpdb->get_results(
	$wpdb->prepare(
		"
			SELECT * FROM {$wpdb->options}
			WHERE {$wpdb->options}.option_name LIKE %s",
		$wpdb->esc_like( $provider_name ) . '_cpf_%'
	)
);
foreach ( $mappings as $this_option ) {
	delete_option( $this_option->option_name );
}

echo '1';
