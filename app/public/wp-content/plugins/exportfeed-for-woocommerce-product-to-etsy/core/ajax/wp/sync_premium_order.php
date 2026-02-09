<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
    // Exit if accessed directly
}
if ( !is_admin() ) {
    die( 'Permission Denied!' );
}
define( 'XMLRPC_REQUEST', true );
if ( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
    return;
}
if ( !current_user_can( 'administrator' ) && !current_user_can( 'author' ) ) {
    return false;
}
require_once __DIR__ . '/../../classes/ETCPF_Woo_order.php';
require_once __DIR__ . '/../../classes/ETCPF_Etsyorder.php';
if ( isset( $_POST['receipt_id'] ) ) {
    $receipt_id = $_POST['receipt_id'];
    global $wpdb;
    $order_table = $wpdb->prefix . 'etcpf_orders';
    $woo_order = new ETCPF_Woo_order();
    $etsy_order = new ETCPF_Etsyorder();
    if ( is_numeric( $receipt_id ) ) {
        $orders = $wpdb->get_var( $wpdb->prepare( "SELECT receipt_response FROM {$order_table} WHERE receipt_id = %d ORDER BY updated_timestamp DESC LIMIT 1", $receipt_id ) );
        $receipt_json = json_decode( $orders );
        if ( is_null( $orders ) ) {
            die( json_encode( array(
                'success'       => false,
                'error_message' => "Order with receipt id: {$receipt_id} does not exists",
            ) ) );
        }
        $setting_table = $wpdb->prefix . 'etcpf_settings';
        $create_woo_order = $wpdb->get_var( $wpdb->prepare( "SELECT _settings_mvalue FROM {$setting_table} WHERE _settings_mkey = 'woo_order_page_sync'" ) );
        $order_limit_val = get_option( 'etcpf_order_limit' );
        if ( $create_woo_order == 'yes' ) {
            $woo_order_page = new ETCPF_Woo_order();
            $order_sync_limit = 10;
            if ( $order_sync_limit == 'unlimited' || $order_sync_limit > $order_limit_val || efwpte_fs()->is_trial() && $order_limit_val <= 20 ) {
                $order_status = $woo_order->create_order_woo_order_page( $receipt_json->transactions, $receipt_json );
                if ( $order_status['success'] == false && $order_status['message'] == 'Product is out of stock.' ) {
                    $response = array(
                        'success' => false,
                        'message' => 'Product is out of stock.',
                    );
                    die( json_encode( $response ) );
                }
                if ( $order_status['success'] == false && $order_status['message'] == 'Product not found.' ) {
                    $response = array(
                        'success' => false,
                        'message' => 'Product not found.',
                    );
                    die( json_encode( $response ) );
                }
                foreach ( $receipt_json->transactions as $transaction_item ) {
                    $manual_sync_order_status = $etsy_order->stockManagement( $transaction_item->sku, $transaction_item->quantity );
                    if ( is_array( $manual_sync_order_status ) ) {
                        $etsy_order->updateInventorySyncStatus( $manual_sync_order_status['status'], $manual_sync_order_status['message'], $transaction_item->transaction_id );
                    }
                }
            }
        } else {
            die( json_encode( array(
                'success' => false,
            ) ) );
        }
        $order_limit_val = get_option( 'etcpf_order_limit' );
        update_option( 'etcpf_order_limit', ++$order_limit_val );
        $etcf_etsy_to_woo_order_sync_left = get_option( 'etcf_etsy_to_woo_order_sync_left' );
        $etcf_etsy_to_woo_order_sync_left = ( $etcf_etsy_to_woo_order_sync_left ? $etcf_etsy_to_woo_order_sync_left : 0 );
        update_option( 'etcf_etsy_to_woo_order_sync_left', --$etcf_etsy_to_woo_order_sync_left );
        die( json_encode( array(
            'success' => true,
        ) ) );
    } elseif ( $receipt_id == 'sync_all' ) {
        $receipt_ids = array();
        $orders = $wpdb->get_var( $wpdb->prepare( "SELECT receipt_response FROM {$order_table} WHERE receipt_id = %d ORDER BY updated_timestamp DESC LIMIT 1", $receipt_id ) );
        $receipt_json = json_decode( $orders );
        $order_limit_val = get_option( 'etcpf_order_limit' );
        $etcf_etsy_to_woo_order_sync_left = get_option( 'etcf_etsy_to_woo_order_sync_left' );
        $etcf_etsy_to_woo_order_sync_left = ( $etcf_etsy_to_woo_order_sync_left ? $etcf_etsy_to_woo_order_sync_left : 0 );
        if ( $create_woo_order == 'yes' ) {
            $woo_order_page = new ETCPF_Woo_order();
            $order_sync_limit = 10;
            if ( $order_sync_limit == 'unlimited' || $order_sync_limit > $order_limit_val || efwpte_fs()->is_trial() && $order_limit_val <= 20 ) {
                $woo_order->create_order_woo_order_page( $receipt_json->transactions, $receipt_json );
                foreach ( $receipt_json->transactions as $transaction_item ) {
                    $manual_sync_order_status = $etsy_order->stockManagement( $transaction_item->sku, $transaction_item->quantity );
                    if ( is_array( $manual_sync_order_status ) ) {
                        $etsy_order->updateInventorySyncStatus( $manual_sync_order_status['status'], $manual_sync_order_status['message'], $transaction_item->transaction_id );
                    }
                }
            }
        } else {
            die( json_encode( array(
                'success' => false,
            ) ) );
        }
        ++$order_limit_val;
        --$etcf_etsy_to_woo_order_sync_left;
        update_option( 'etcpf_order_limit', $order_limit_val );
        update_option( 'etcf_etsy_to_woo_order_sync_left', max( $etcf_etsy_to_woo_order_sync_left, 0 ) );
        die( json_encode( array(
            'success' => true,
        ) ) );
    }
}