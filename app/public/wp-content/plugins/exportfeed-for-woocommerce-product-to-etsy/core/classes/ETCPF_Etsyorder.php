<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// Exit if accessed directly
require_once 'OAuth.php';
require_once 'etsy-upload.php';
require_once 'ETCPF_Woo_order.php';
class ETCPF_Etsyorder extends ETCPF_EtsyUpload {
    private $totalOrders = 0;

    private $table;

    private $db;

    private $dbaction = array();

    private $response_order_data = null;

    function __construct() {
        parent::__construct();
        global $wpdb;
        $this->db = $wpdb;
        $this->table = $this->db->prefix . 'etcpf_orders';
    }

    public function index() {
        $data = array();
        $this->view( 'etsy-orders', $data );
    }

    public function parse_receipt_data( $receipt_id ) {
        $receipt_info = wp_remote_retrieve_body( $this->getReceiptsData( $receipt_id ) );
        $response = json_decode( $receipt_info );
        return $response;
    }

    // public function parse_receipt_data() {
    // $receipt_info = wp_remote_retrieve_body( $this->getMockReceiptsData() );
    // $response = json_decode( $receipt_info );
    // return $response;
    // }
    public function getMockReceiptsData() {
        $url = 'http://demo8236302.mockable.io/receipt';
        $response = wp_remote_get( $url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
        ) );
        return $response;
    }

    public function mockOrderData( $data_required ) {
        $url = 'http://demo8236302.mockable.io/orders/' . $data_required;
        $response = wp_remote_get( $url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
        ) );
        if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
            return wp_remote_retrieve_body( $response );
        }
        return wp_remote_retrieve_body( $response );
    }

    public function fetch_etsy_orders( $days, $nextoffset ) {
        $recurring = false;
        $nextpage = 0;
        $ordersDetails = null;
        $failedInsertion = array();
        $dir = wp_upload_dir();
        $upload_die = $dir['basedir'];
        $myfile = fopen( $upload_die . '/order.log', 'w' );
        global $wpdb;
        $sql = "SELECT MAX(updated_timestamp) AS max_updated_timestamp FROM {$this->table}";
        $last_sync_date = $wpdb->get_results( $sql );
        $last_sync_date = json_decode( json_encode( $last_sync_date[0] ), true );
        if ( !empty( $days ) ) {
            $current_datetime = new DateTime();
            $newDate = $current_datetime->sub( new DateInterval("P{$days}D") );
            $days = $newDate->format( 'Y-m-d H:i:s' );
            $dt = new DateTime(gmdate( $days ));
            $unix_timestamp = $dt->getTimestamp();
        } elseif ( $last_sync_date['max_updated_timestamp'] !== null ) {
            $days = $last_sync_date['max_updated_timestamp'];
            $dt = new DateTime(gmdate( $days ));
            $unix_timestamp = $dt->getTimestamp();
            $unix_timestamp = $unix_timestamp + 1;
            update_option( 'etcpf_last_sync_date', $days );
        } else {
            $days = new DateTime(gmdate( 'Y-m-d h:i:s', strtotime( '10 minutes ago' ) ));
            $unix_timestamp = $days->getTimestamp();
            update_option( 'etcpf_last_sync_date', $days );
        }
        $next_loop = true;
        while ( $next_loop ) {
            $latestreceipents = $this->getLatestReceipents( $unix_timestamp, $nextoffset, 50 );
            $data = json_decode( $latestreceipents );
            $current_page_count = $nextoffset + 50;
            if ( isset( $data->count ) ) {
                if ( $current_page_count < $data->count ) {
                    $nextoffset += 50;
                    $next_loop = true;
                } else {
                    $next_loop = false;
                }
            } else {
                $next_loop = false;
            }
            if ( $data ) {
                if ( isset( $data->results ) ) {
                    foreach ( $data->results as $key => $datum ) {
                        $prepared_item_for_order_save = [];
                        $buyersInfo = array(
                            'name'                => $datum->name,
                            'first_line'          => $datum->first_line,
                            'second_line'         => $datum->second_line,
                            'city'                => $datum->city,
                            'state'               => $datum->state,
                            'zip'                 => $datum->zip,
                            'formatted_address'   => $datum->formatted_address,
                            'payment_method'      => $datum->payment_method,
                            'payment_email'       => $datum->payment_email,
                            'total_shipping_cost' => ( $datum->total_shipping_cost->divisor != 0 ? $datum->total_shipping_cost->amount / $datum->total_shipping_cost->divisor : 0 ),
                            'status'              => strtolower( $datum->status ),
                            'was_paid'            => $datum->is_paid,
                            'shipment_details'    => $datum->shipments,
                            'updated_timestamp'   => $datum->updated_timestamp,
                            'discount_details'    => $datum->discount_amt,
                            'vat_details'         => $datum->total_vat_cost,
                            'country_iso'         => $datum->country_iso,
                            'buyer_note'          => $datum->message_from_buyer,
                            'gift_message'        => $datum->gift_message,
                            'total_tax_cost'      => ( $datum->total_tax_cost->divisor != 0 ? $datum->total_tax_cost->amount / $datum->total_tax_cost->divisor : 0 ),
                        );
                        if ( $datum ) {
                            $transaction = true;
                            if ( $datum->receipt_id == "2915469010" ) {
                                $yoyo = 12;
                            }
                            if ( isset( $datum->transactions ) ) {
                                foreach ( $datum->transactions as $item ) {
                                    $save_to_order_db = $this->save( $item, $buyersInfo, $datum );
                                    if ( !$save_to_order_db ) {
                                        $transaction = false;
                                        $item = (array) $item;
                                        if ( is_array( $item ) ) {
                                            $failedInsertion[] = array(
                                                'title'          => $item['title'],
                                                'transaction_id' => $item['transaction_id'],
                                            );
                                        }
                                    }
                                    $this->totalOrders++;
                                    $this->response_order_data['count'] = $this->totalOrders;
                                    $this->response_order_data['results'][] = $item;
                                    $prepared_item_for_order_save[] = $item;
                                }
                                if ( $transaction === true ) {
                                    $setting_table = $this->db->prefix . 'etcpf_settings';
                                    $create_woo_order = $this->db->get_var( "SELECT _settings_mvalue FROM {$setting_table} WHERE _settings_mkey = 'woo_order_page_sync'" );
                                    $order_limit_val = get_option( 'etcpf_order_limit' );
                                    if ( $create_woo_order == 'yes' ) {
                                        $woo_order_page = new ETCPF_Woo_order();
                                        $order_sync_limit = 10;
                                        if ( $order_sync_limit == 'unlimited' || $order_sync_limit > $order_limit_val || efwpte_fs()->is_trial() && $order_limit_val <= 20 ) {
                                            $prepared_line_items = $woo_order_page->create_order_woo_order_page( $prepared_item_for_order_save, $datum );
                                            if ( $prepared_line_items['success'] == true ) {
                                                update_option( 'etcpf_order_limit', ++$order_limit_val );
                                            }
                                        }
                                    } else {
                                        $etcf_etsy_to_woo_order_sync_left = get_option( 'etcf_etsy_to_woo_order_sync_left' );
                                        $etcf_etsy_to_woo_order_sync_left = ( $etcf_etsy_to_woo_order_sync_left ? $etcf_etsy_to_woo_order_sync_left : 0 );
                                        update_option( 'etcf_etsy_to_woo_order_sync_left', ++$etcf_etsy_to_woo_order_sync_left );
                                        if ( !get_option( 'etcpf_order_limit_reached_mail_sent' ) ) {
                                            $this->send_order_limit_reached_email();
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                /* @TODO : Perform Handling */
                return $this->SendResponse( array(
                    'status'   => 'success',
                    'orders'   => false,
                    'receipts' => false,
                ) );
            }
        }
        /* @Info: Loop is competed and nothing went wrong fetching and inserting data, If not execution would not reach this level. */
        if ( isset( $data->count ) || isset( $data->results ) ) {
            $response = array(
                'status'             => 'success',
                'orders'             => true,
                'receipts'           => true,
                'order_data'         => $this->response_order_data,
                'receipts_data'      => array(
                    'count'   => $data->count,
                    'results' => $data->results,
                ),
                'failed_transaction' => false,
                'dbactions'          => $this->dbaction,
                'message'            => 'Everything went okay',
                'recurring'          => $recurring,
                'offset'             => $nextoffset,
                'next_page'          => $nextpage,
            );
            if ( isset( $data->pagination ) ) {
                $response['pagination_result'] = $data->pagination;
            }
            return $this->SendResponse( $response );
        }
    }

    public function countEtsyProduct() {
        global $wpdb;
        $countResult = parent::countEtsyProduct();
        $table_count = $wpdb->prefix . 'etcpf_etsy_product_count';
        if ( $countResult ) {
            $count_data = array(
                'active'   => $countResult['active'],
                'draft'    => $countResult['draft'],
                'inactive' => $countResult['inactive'],
            );
            $check = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_count} WHERE id=%d", 1 ) );
            if ( $check ) {
                $wpdb->update( $table_count, $count_data, array(
                    'id' => 1,
                ) );
            } else {
                $wpdb->insert( $table_count, $count_data );
            }
            wp_send_json_success( $count_data );
        }
    }

    public function fetchEtsyProducts(
        $active,
        $draft,
        $inactive,
        $start_value,
        $type
    ) {
        global $wpdb;
        $limit = 100;
        $table_etsy_sync = $wpdb->prefix . 'etcpf_etsy_sync';
        if ( $type == 'active' ) {
            if ( $active > 0 ) {
                $start_value = $wpdb->get_var( "SELECT COUNT(*) FROM {$table_etsy_sync} where state='active'" );
                parent::findAllShopListingsActive( $start_value, $this->shop_id, $limit );
                // $start_value+=$limit;
                $new_active = $active - 100;
                if ( $new_active > 0 ) {
                    $response = array(
                        'active'      => $new_active,
                        'draft'       => $draft,
                        'inactive'    => $inactive,
                        'type'        => 'active',
                        'status'      => false,
                        'message'     => 'Fetching remaining ' . $new_active . ' active products...',
                        'start_value' => $start_value,
                    );
                    wp_send_json_success( $response );
                } else {
                    $response = array(
                        'active'      => 0,
                        'draft'       => $draft,
                        'inactive'    => $inactive,
                        'type'        => 'draft',
                        'status'      => false,
                        'message'     => 'Active product fetched. Now fetching draft products...',
                        'start_value' => 0,
                    );
                    wp_send_json_success( $response );
                }
            } else {
                $response = array(
                    'active'      => 0,
                    'draft'       => $draft,
                    'inactive'    => $inactive,
                    'type'        => 'draft',
                    'status'      => false,
                    'message'     => 'Fetching draft products...',
                    'start_value' => 0,
                );
                wp_send_json_success( $response );
            }
        } elseif ( $type == 'draft' ) {
            if ( $draft > 0 ) {
                $start_value = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_etsy_sync} where state=%s", array('draft') ) );
                parent::findAllShopListingsDraft( $start_value, $this->shop_id, $limit );
                $new_draft = $draft - 100;
                if ( $new_draft > 0 ) {
                    $response = array(
                        'active'      => 0,
                        'draft'       => $new_draft,
                        'inactive'    => $inactive,
                        'type'        => 'draft',
                        'status'      => false,
                        'message'     => 'Fetching remaining ' . $new_draft . ' draft products...',
                        'start_value' => $start_value,
                    );
                    wp_send_json_success( $response );
                } else {
                    $response = array(
                        'active'      => 0,
                        'draft'       => 0,
                        'inactive'    => $inactive,
                        'type'        => 'inactive',
                        'status'      => false,
                        'message'     => 'Draft product fetched. Now fetching inactive products...',
                        'start_value' => 0,
                    );
                    wp_send_json_success( $response );
                }
            } else {
                $response = array(
                    'active'      => 0,
                    'draft'       => 0,
                    'inactive'    => $inactive,
                    'type'        => 'inactive',
                    'status'      => false,
                    'message'     => 'Fetching inactive products...',
                    'start_value' => 0,
                );
                wp_send_json_success( $response );
            }
        } elseif ( $type == 'inactive' ) {
            if ( $inactive > 0 ) {
                $start_value = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_etsy_sync} where state=%s", array('inactive') ) );
                parent::findAllShopListingsInactive( $start_value, $this->shop_id, $limit );
                $new_inactive = $inactive - 100;
                if ( $new_inactive > 0 ) {
                    $response = array(
                        'active'      => 0,
                        'draft'       => 0,
                        'inactive'    => $new_inactive,
                        'type'        => 'inactive',
                        'status'      => false,
                        'message'     => 'Fetching remaining' . $new_inactive . 'inactive products...',
                        'start_value' => $start_value,
                    );
                    wp_send_json_success( $response );
                } else {
                    $response = array(
                        'active'      => 0,
                        'draft'       => 0,
                        'inactive'    => 0,
                        'type'        => 0,
                        'status'      => true,
                        'message'     => 'Inactive product fetched.',
                        'start_value' => 0,
                    );
                    wp_send_json_success( $response );
                }
            } else {
                $response = array(
                    'active'      => 0,
                    'draft'       => 0,
                    'inactive'    => 0,
                    'type'        => 0,
                    'status'      => true,
                    'message'     => 'Completed successfully.',
                    'start_value' => 0,
                );
                wp_send_json_success( $response );
            }
        } else {
            $response = array(
                'active'      => 0,
                'draft'       => 0,
                'inactive'    => 0,
                'type'        => 0,
                'status'      => true,
                'message'     => 'Mapping your products. Please wait...',
                'start_value' => 0,
            );
            wp_send_json_success( $response );
        }
    }

    public function mapEtsyProducts() {
        $map = parent::mapEtsyProducts();
        return $map;
    }

    public function getLatestReceipents( $unix_timestamp, $offset, $limit ) {
        $shop_id = $this->shop_id;
        $url = 'https://openapi.etsy.com/v3/application/shops/' . $shop_id . '/receipts?';
        $params = array(
            'min_last_modified' => $unix_timestamp,
            'limit'             => $limit,
            'offset'            => ( isset( $offset ) ? $offset : 0 ),
            'was_canceled'      => false,
        );
        $query = http_build_query( $params );
        $url = $url . $query;
        $response = wp_remote_get( $url, array(
            'timeout'     => 120,
            'redirection' => 5,
            'blocking'    => true,
            'headers'     => array(
                'Content-Type'  => 'application/json',
                'Expect'        => '',
                'x-api-key'     => get_option( 'etcpf_api_key' ),
                'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
            ),
        ) );
        if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
            return wp_remote_retrieve_body( $response );
        }
        return wp_remote_retrieve_body( $response );
    }

    public function save( $item, $buyersInfo, $datum ) {
        $setting_table = $this->db->prefix . 'etcpf_settings';
        $create_woo_order = $this->db->get_var( "SELECT _settings_mvalue FROM {$setting_table} WHERE _settings_mkey = 'woo_order_page_sync'" );
        $data = array(
            'title'             => $item->title,
            'transaction_id'    => $item->transaction_id,
            'seller_user_id'    => $item->seller_user_id,
            'buyer_user_id'     => $item->buyer_user_id,
            'creation_tsz'      => date( 'y-m-d H:i:s', intval( $item->created_timestamp ) ),
            'paid_tsz'          => date( 'y-m-d H:i:s', intval( $item->paid_timestamp ) ),
            'updated_timestamp' => date( 'y-m-d H:i:s', intval( $buyersInfo['updated_timestamp'] ) ),
            'shipped_tsz'       => date( 'y-m-d H:i:s', intval( $item->shipped_timestamp ) ),
            'price'             => $item->price->amount / $item->price->divisor,
            'currency_code'     => $item->price->currency_code,
            'quantity'          => $item->quantity,
            'image_listing_id'  => $item->listing_image_id,
            'receipt_id'        => $item->receipt_id,
            'shipping_cost'     => $buyersInfo['total_shipping_cost'],
            'listing_id'        => $item->listing_id,
            'transaction_type'  => $item->transaction_type,
            'url'               => 'https://www.etsy.com/transaction/' . $item->transaction_id,
            'variations'        => json_encode( $item->variations ),
            'product_data'      => json_encode( $item->product_data ),
            'product_id'        => $item->product_id,
            'parent_sku'        => $item->sku,
            'offerings'         => '',
            'payment_method'    => $buyersInfo['payment_method'],
            'buyers_info'       => json_encode( $buyersInfo ),
            'was_paid'          => $buyersInfo['was_paid'],
            'is_shipped'        => ( $buyersInfo['status'] == 'completed' ? '1' : '0' ),
            'receipt_response'  => json_encode( $datum ),
            'woo_error_message' => 'Order synced sucessfully',
        );
        if ( isset( $buyersInfo['status'] ) && !empty( $buyersInfo['status'] ) ) {
            switch ( $buyersInfo['status'] ) {
                case 'paid':
                    $data['state'] = 'paid';
                    break;
                case 'completed':
                    $data['state'] = 'completed';
                    break;
                case 'open':
                    $data['state'] = 'open';
                    break;
                case 'canceled':
                    $data['state'] = 'cancelled';
                    break;
                case 'fully refunded':
                    $data['state'] = 'fully refunded';
                    break;
                case 'partially refunded':
                    $data['state'] = 'partially refunded';
                    break;
                default:
                    $data['state'] = 'paid';
                    break;
            }
        }
        if ( $item->transaction_id ) {
            $check = $this->checkOrdersExistence( $item->transaction_id );
            if ( empty( $check ) ) {
                $privateSku = ( strlen( $item->sku ) > 0 ? $item->sku : 'empty' );
                if ( $this->db->insert( $this->table, $data ) ) {
                    $status = $this->stockManagement( $privateSku, $item->quantity );
                    if ( is_array( $status ) ) {
                        $this->updateInventorySyncStatus( $status['status'], $status['message'], $item->transaction_id );
                    }
                    $this->dbaction[$item->transaction_id] = 'inserted';
                    return true;
                } else {
                    return false;
                }
            } else {
                try {
                    if ( $this->getDesiredVariables( 'state', $item->transaction_id ) == 'open' ) {
                        $this->db->update( $this->table, $data, array(
                            'transaction_id' => $item->transaction_id,
                        ) );
                        $this->dbaction[$item->transaction_id] = 'updated';
                        if ( $buyersInfo['is_dead'] ) {
                            if ( !$item->product_data->sku ) {
                                $this->dbaction[$item->transaction_id]['error'] = $item->product_data->sku . ' is not available in you woo product';
                                return false;
                            }
                            $inventory_sync_status = $this->getDesiredVariables( 'inventory_status', $item->transaction_id );
                            if ( 'deducted' === $inventory_sync_status ) {
                                $status = $this->stockManagement( $item->product_data->sku, -$item->quantity );
                            } else {
                                $status = array(
                                    'status'  => 'error',
                                    'message' => 'Cannot increase inventory which has not been deducted before.',
                                );
                            }
                            if ( is_array( $status ) ) {
                                $this->updateInventorySyncStatus( $status['status'], $status['message'], $item->transaction_id );
                            }
                        }
                        return true;
                    } else {
                        $this->db->update( $this->table, $data, array(
                            'transaction_id' => $item->transaction_id,
                        ) );
                        $this->dbaction[$item->transaction_id] = 'updated';
                        return true;
                    }
                } catch ( Exception $e ) {
                    echo '<pre>';
                    print_r( $e->getMessage() );
                    echo '</pre>';
                    exit;
                }
            }
        } else {
            $check_state_in_order_table = $this->getDesiredVariables( 'state', $item->transaction_id ) != 'completed';
            if ( $create_woo_order === 'yes' ) {
                if ( $check_state_in_order_table ) {
                    $this->db->update( $this->table, $data, array(
                        'transaction_id' => $item->transaction_id,
                    ) );
                    $this->dbaction[$item->transaction_id] = 'updated';
                    return true;
                } else {
                    return true;
                }
            } else {
                return false;
            }
        }
    }

    /**
     * @Param: transaction Id from etsy orders
     * @return: either id of given transaction or false
     */
    public function checkOrdersExistence( $trans_id ) {
        $qry = $this->db->get_var( $this->db->prepare( "SELECT id FROM {$this->table} WHERE transaction_id=%d", array($trans_id) ) );
        if ( $qry ) {
            return $qry;
            /* id of order with supplied transaction id*/
        }
        return false;
    }

    private function getReceiptsData( $receipt_id ) {
        $url = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/receipts/{$receipt_id}";
        $response = wp_remote_get( $url, array(
            'timeout'     => 120,
            'redirection' => 5,
            'blocking'    => true,
            'headers'     => array(
                'x-api-key'     => get_option( 'etcpf_api_key' ),
                'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                'Content-Type'  => 'application/json',
            ),
        ) );
        return $response;
    }

    private function sendResponse( array $data ) {
        return $data;
    }

    public function stockManagement( $sku, $quantity ) {
        if ( null == $sku || '' == $sku || !isset( $sku ) ) {
            return array(
                'status'  => 'error',
                'message' => 'Invalid or Empty SKU.',
            );
        }
        if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
            $product_id = wc_get_product_id_by_sku( $sku );
        } else {
            $product_id = $this->db->get_var( $this->db->prepare( "SELECT post_id FROM {$this->db}->prefix.'posts' WHERE meta_value = %s", array($sku) ) );
        }
        if ( 0 == $product_id || !isset( $product_id ) ) {
            // Product not found for the provided SKU.
            return array(
                'status'  => 'error',
                'message' => 'Product not found.',
            );
        }
        $product = wc_get_product( $product_id );
        $product_type = $product->get_type();
        $allow_backorder = $product->backorders_allowed();
        // if product is simple or parent of a variation we can proceed directly to decreaseWooInventory().
        if ( 'simple' === $product_type || 'variable' === $product_type ) {
            $status = $this->decreaseWooInventory( $product_id, $quantity, $allow_backorder );
        } elseif ( 'variation' === $product_type ) {
            // if the product is child of a variation product.
            $is_stock_managed = get_post_meta( $product_id, '_manage_stock' );
            if ( 'yes' === $is_stock_managed[0] ) {
                // decrease inventory if stock is managed.
                $status = $this->decreaseWooInventory( $product_id, $quantity, $allow_backorder );
            } else {
                // decrease inventory of parent if stock in not managed in child.
                if ( 'no' === etcpf_get_etsy_settings( 'woo_order_page_sync' ) && 'no' === etcpf_get_etsy_settings( 'reduce_parent_inventory' ) && 'yes' === etcpf_get_etsy_settings( 'sync_inventory' ) ) {
                    return array(
                        'status'  => 'not_deducted',
                        'message' => 'Variation stock not managed and "Reduce parent Inventory" is turned off in Order Management Settings.',
                    );
                }
                $product_id = $product->get_parent_id();
                $product = wc_get_product( $product_id );
                $allow_backorder = $product->backorders_allowed();
                $status = $this->decreaseWooInventory( $product_id, $quantity, $allow_backorder );
                if ( 'deducted' === $status['status'] || 'replenished_back' === $status['status'] ) {
                    $status['message'] = 'Stock managed in parent product.';
                }
            }
        } else {
            $status = array(
                'status'  => 'error',
                'message' => 'Unidentified product type.',
            );
        }
        return $status;
    }

    public function decreaseWooInventory( $product_id, $quantity, $allow_backorder ) {
        $is_stock_managed = get_post_meta( $product_id, '_manage_stock' );
        if ( 'yes' == $is_stock_managed[0] ) {
            $stock = get_post_meta( $product_id, '_stock' );
            $qty = $stock[0] - $quantity;
            // check if inventory sync is turned on.
            if ( $qty < $stock[0] && 'no' === etcpf_get_etsy_settings( 'sync_inventory' ) && 'no' === etcpf_get_etsy_settings( 'woo_order_page_sync' ) ) {
                return array(
                    'status'  => 'not_deducted',
                    'message' => 'Inventory sync turned off.',
                );
            }
            if ( $qty < 0 && !$allow_backorder ) {
                return array(
                    'status'  => 'not_deducted',
                    'message' => 'Backorder not allowed.',
                );
            }
            if ( $qty > $stock[0] ) {
                return array(
                    'status'  => 'replenished_back',
                    'message' => 'Inventory replenished successfully.',
                );
            }
            if ( 'yes' === etcpf_get_etsy_settings( 'sync_inventory' ) && 'no' === etcpf_get_etsy_settings( 'woo_order_page_sync' ) ) {
                $reduce_inventory = update_post_meta( $product_id, '_stock', $qty );
                if ( !$reduce_inventory ) {
                    return array(
                        'status'  => 'error',
                        'message' => 'Inventory update failed.',
                    );
                }
                return array(
                    'status'  => 'deducted',
                    'message' => 'Inventory synced successfully.',
                );
            }
            return array(
                'status'  => 'deducted',
                'message' => 'Order and Inventory synced successfully.',
            );
        }
        return array(
            'status'  => 'not_deducted',
            'message' => 'Stock not managed.',
        );
    }

    /**
     * Update inventory sync status.
     */
    public function updateInventorySyncStatus( $status, $message, $transaction_id ) {
        if ( 0 == $transaction_id || null == $transaction_id ) {
            return false;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'etcpf_orders';
        $row = $wpdb->get_var( $wpdb->prepare( "SELECT transaction_id FROM {$table} WHERE transaction_id=%d", array($transaction_id) ) );
        if ( $row ) {
            $data = array(
                'inventory_status'        => $status,
                'inventory_error_message' => $message,
            );
            $wpdb->update( $table, $data, array(
                'transaction_id' => $transaction_id,
            ) );
            if ( empty( $wpdb->last_error ) ) {
                return true;
            }
        }
        return false;
    }

    private function getDesiredVariables( $var, $transactionID ) {
        $qry = $this->db->get_var( $this->db->prepare( "SELECT {$var} FROM {$this->table} WHERE transaction_id=%d", array($transactionID) ) );
        if ( $qry ) {
            return $qry;
            /* $var of order with supplied transaction id*/
        }
        return false;
    }

    private function updateVariables( $transactionID, $data ) {
        $this->db->update( $this->table, $data, array(
            'transaction_id' => $transactionID,
        ) );
        if ( empty( $this->db->last_error ) ) {
            return true;
        }
        return $this->db->last_error;
    }

    public function view( $viewfile, $data ) {
        $dir = dirname( __FILE__ );
        $viewDir = $dir . '/../etsy-views/order-views/' . $viewfile . '.php';
        if ( file_exists( $viewDir ) ) {
            $realFile = realpath( $viewDir );
            include_once $realFile;
        } else {
            echo '<pre>';
            print_r( $viewfile . ' could not be found.' );
            echo '</pre>';
            exit;
        }
    }

    /**
     * Send order limit reached email
     *
     * @since 1.0.0
     */
    public function send_order_limit_reached_email() {
        $upgrade_url = efwpte_fs()->get_upgrade_url();
        $message = 'Dear Customer,<br><br>';
        $message .= 'You have reached 10 orders sync limit to your WooCommerce store from Etsy.  New orders from Etsy won’t be synced to your  store.';
        $message .= "<br><br> Click <a href={$upgrade_url}>here</a> to upgrade your plugin to resume syncing your Etsy orders.  <br><br>";
        $message .= 'Best Regards, <br>Exportfeed Team';
        $to = get_option( 'admin_email' );
        $subject = 'Etsy Order Sync Limit Reached';
        $headers = array('Content-Type: text/html; charset=UTF-8');
        if ( function_exists( 'wp_mail' ) ) {
            $send_email = wp_mail(
                $to,
                $subject,
                $message,
                $headers
            );
            if ( $send_email ) {
                update_option( 'etcpf_order_limit_reached_mail_sent', 1 );
            }
        }
    }

}
