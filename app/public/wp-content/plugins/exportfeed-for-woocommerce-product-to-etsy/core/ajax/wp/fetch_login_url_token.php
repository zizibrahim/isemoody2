<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
require_once ETCPF_PATH . '/core/classes/etsyclient.php';

$etsy = new ETCPF_Etsy();
// $etsy->checkInformation(); // will added later
$url    = $etsy->fetchLoginToken();
$output = array();

$output['success'] = false;
$output['url']     = $url;
$out['stage']      = 1;
if ( strlen( $url ) > 0 ) {
	$output['url']      = $url;
	$output['success']  = true;
	update_option( 'etcpf_login_url', $url );
}
echo json_encode( $output );
die;
