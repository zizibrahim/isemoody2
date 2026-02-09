<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
require_once ETCPF_PATH . '/core/classes/etsyclient.php';
$etsy              = new ETCPF_Etsy();
$res               = $etsy->do_authorizing_thingy_v3();
$output            = array();
$output['success'] = false;

if ( $res ) {
    $etsy->set_oauth_token( $res->access_token );
    $shop = $etsy->get_user_shop();

    if ( $shop ) {
        update_option( 'etcpf_oauth_token', $res->access_token );
        update_option( 'etcpf_oauth_refresh_token', $res->refresh_token );
        update_option( 'etcpf_stage', 4 );
        update_option( 'etcpf_connected_to_shop', 1 );
        update_option('etcpf_shop_id', $shop->shop_id);
        etcpf_update_etsy_settings('shop_language', $shop->languages[0]);

        $shopSectionDetails = $etsy->get_shop_section_v3( $shop->shop_id );
        if ( $shopSectionDetails ) {
            if ( isset( $shopSectionDetails->count ) ) {
                if ( empty( get_option( 'etcpf_shop_sections_' . $shop->shop_id ) )
                    || get_option( 'etcpf_shop_sections_count_' . $shop->shop_id ) < $shopSectionDetails->count ) {
                    update_option( 'etcpf_shop_sections_' . $shop->shop_id, $shopSectionDetails );
                    update_option( 'etcpf_shop_sections_count_' . $shop->shop_id, $shopSectionDetails->count );
                }
            }
        }

        $output['response'] = $res;
        $output['success'] = true;
    }

}
echo json_encode( $output );
