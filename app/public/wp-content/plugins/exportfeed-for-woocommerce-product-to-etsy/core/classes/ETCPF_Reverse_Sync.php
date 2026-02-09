<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( 'ETCPF_Reverse_Sync' ) ) {
    class ETCPF_Reverse_Sync {
        protected $shop_id;

        protected $api_key;

        protected $secret_key;

        protected $oauth_token;

        public $provider;

        protected $success_product_count = array();

        protected $failed_product_count = array();

        public function __construct() {
            $this->shop_id = get_option( 'etcpf_shop_id' );
            $this->api_key = get_option( 'etcpf_api_key' );
            $this->secret_key = get_option( 'etcpf_secret_key' );
            $this->oauth_token = get_option( 'etcpf_oauth_token' );
            $this->success_product_count = array();
            $this->failed_product_count = array();
        }

        public function complete_overall_process( $reverse_sync_type ) {
            $etsy_product_counts = $this->get_etsy_product_counts();
            if ( true === $etsy_product_counts['success'] ) {
                $insert_in_backup_table = $this->db_operation_for_backup_table();
                if ( true === $insert_in_backup_table['success'] ) {
                    @ini_set( 'output_buffering', 'off' );
                    @ini_set( 'zlib.output_compression', false );
                    @ini_set( 'implicit_flush', true );
                    while ( ob_get_level() > 0 ) {
                        ob_end_flush();
                    }
                    // Send headers for SSE
                    header( 'Content-Type: text/event-stream' );
                    header( 'Cache-Control: no-cache' );
                    header( 'Connection: keep-alive' );
                    header( 'X-Accel-Buffering: no' );
                    // For Nginx.
                    if ( isset( $etsy_product_counts['count_by_state'] ) ) {
                        foreach ( $etsy_product_counts['count_by_state'] as $state => $count ) {
                            $etsy_product_status = $this->fetch_etsy_product(
                                $state,
                                $count,
                                1,
                                50,
                                $etsy_product_counts
                            );
                            if ( isset( $etsy_product_status['code'] ) && $etsy_product_status['code'] == 429 ) {
                                echo wp_json_encode( array(
                                    'success' => false,
                                    'message' => 'Etsy API Daily rate limit reached',
                                ) ) . "\n";
                                // Ensure each JSON object ends with two newlines for SSE
                                exit;
                            }
                            echo wp_json_encode( array(
                                'state'          => $state,
                                'count_by_state' => $etsy_product_counts['count_by_state'][$state],
                                'success_count'  => $this->success_product_count[$state],
                                'failed_count'   => $this->failed_product_count[$state],
                                'total_count'    => $etsy_product_counts['total_count'],
                            ) ) . "\n";
                            // Ensure each JSON object ends with two newlines for SSE
                            if ( ob_get_length() ) {
                                ob_flush();
                            }
                            flush();
                        }
                    }
                    if ( true === $etsy_product_status['success'] || 'No products found' == $etsy_product_counts['message'] ) {
                        global $wpdb;
                        $backup_table = $wpdb->prefix . 'etcpf_backup_listings';
                        $wpdb->query( "TRUNCATE TABLE {$backup_table}" );
                    }
                    exit;
                } else {
                    echo wp_json_encode( array(
                        'success' => false,
                        'message' => 'Error in database operation',
                    ) );
                    exit;
                }
            } else {
                if ( isset( $etsy_product_counts['code'] ) && $etsy_product_counts['code'] == 429 ) {
                    echo wp_json_encode( array(
                        'success' => false,
                        'message' => 'Etsy API Daily rate limit reached',
                    ) ) . "\n";
                    // Ensure each JSON object ends with two newlines for SSE
                    exit;
                }
            }
            echo wp_json_encode( array(
                'success' => false,
            ) );
            exit;
        }

        protected function db_operation_for_backup_table() {
            global $wpdb;
            $backup_table = $wpdb->prefix . 'etcpf_backup_listings';
            $etsy_product_table = $wpdb->prefix . 'etcpf_listings';
            $data_from_listings_table = $wpdb->get_results( "SELECT * FROM {$etsy_product_table}", ARRAY_A );
            $success = true;
            foreach ( $data_from_listings_table as $data ) {
                $data = array(
                    'item_id'                 => $data['item_id'] ?? '',
                    'title'                   => $data['title'] ?? '',
                    'has_variation'           => $data['has_variation'] ?? '',
                    'feed_id'                 => $data['feed_id'] ?? '',
                    'uploaded'                => $data['uploaded'] ?? '',
                    'uploaded_at'             => $data['uploaded_at'] ?? '',
                    'last_updated'            => $data['last_updated'] ?? '',
                    'upload_result'           => $data['upload_result'] ?? '',
                    'variation_upload_result' => $data['variation_upload_result'] ?? '',
                    'data'                    => $data['data'] ?? '',
                    'listing_id'              => $data['listing_id'] ?? '',
                    'listing_image_id'        => $data['listing_image_id'] ?? '',
                    'additional_image_id'     => $data['additional_image_id'],
                    'item_group_id'           => $data['item_group_id'] ?? '',
                    'etsy_status'             => $data['etsy_status'] ?? '',
                    'prepared_data'           => $data['prepared_data'] ?? '',
                    'needs_to_reupload'       => $data['needs_to_reupload'] ?? '',
                    'error'                   => $data['error'] ?? '',
                    'etsy_state'              => $data['etsy_state'] ?? '',
                    'sku'                     => $data['sku'] ?? '',
                    'is_reverse_synced'       => $data['is_reverse_synced'] ?? 0,
                    'is_imported'             => $data['is_imported'] ?? 0,
                    'synced_from_etsy'        => $data['synced_from_etsy'] ?? 0,
                    'uploaded_from_woo'       => $data['uploaded_from_woo'] ?? 0,
                    'is_linked'               => $data['is_linked'] ?? 0,
                    'is_sku_linked'           => $data['is_sku_linked'] ?? 0,
                    'is_deleted'              => $data['is_deleted'] ?? 0,
                    'error_message'           => $data['error_message'] ?? '',
                );
                $insert_result = $wpdb->insert( $backup_table, $data );
                if ( false === $insert_result ) {
                    error_log( 'Check Insertion.' );
                    $success = false;
                    // If the database insertion is failed, remove all the data from the current backup table.
                    $wpdb->query( "TRUNCATE TABLE {$backup_table}" );
                    return array(
                        'success' => false,
                    );
                }
            }
            // Also check for the variation case.
            // Delete the listings table if the overall above operation is successful.
            if ( true === $success ) {
                error_log( 'Check Insertion1' );
                $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}etcpf_listings" );
                return array(
                    'success' => true,
                    'message' => 'truncated',
                );
            }
            return array(
                'success' => false,
            );
        }

        protected function get_etsy_product_counts() {
            $etsy_states = array(
                'active',
                'inactive',
                'sold_out',
                'draft'
            );
            $total_count = 0;
            $count_by_state = array();
            foreach ( $etsy_states as $state ) {
                $products_response = $this->get_listings_by_shop( array(
                    'state' => $state,
                ) );
                $response_status_code = wp_remote_retrieve_response_code( $products_response );
                $products_response_body = json_decode( wp_remote_retrieve_body( $products_response ) );
                if ( 200 === $response_status_code ) {
                    if ( $products_response_body->count > 0 ) {
                        $count_by_state[$state] = $products_response_body->count;
                        $total_count = $total_count + $products_response_body->count;
                    }
                } else {
                    if ( 429 === $response_status_code ) {
                        return array(
                            'code'    => 429,
                            'message' => 'Etsy API Daily rate limit reached',
                            'success' => false,
                        );
                    }
                }
            }
            if ( $total_count > 0 ) {
                return array(
                    'count_by_state' => $count_by_state,
                    'total_count'    => $total_count,
                    'message'        => 'products fetched successfully',
                    'success'        => true,
                );
            }
            return array(
                'message' => 'No products found',
                'success' => true,
            );
        }

        protected function fetch_etsy_product(
            $state,
            $count,
            $page,
            $limit,
            $etsy_product_counts
        ) {
            $offset = ($page - 1) * $limit;
            $listings = $this->get_listings_by_shop( array(
                'limit'      => $limit,
                'offset'     => $offset,
                'sort_order' => 'down',
                'sort_on'    => 'created',
                'state'      => $state,
                'includes'   => 'images',
            ) );
            $response_status_code = wp_remote_retrieve_response_code( $listings );
            $products_response_body = json_decode( wp_remote_retrieve_body( $listings ) );
            // Initialize counts for success and failed products for the current state if not already set.
            if ( !isset( $this->success_product_count[$state] ) ) {
                $this->success_product_count[$state] = 0;
            }
            if ( !isset( $this->failed_product_count[$state] ) ) {
                $this->failed_product_count[$state] = 0;
            }
            if ( 200 === $response_status_code ) {
                foreach ( $products_response_body->results as $key => $listing ) {
                    $get_listings = $listing;
                    $inventory = $this->get_listing_inventory( $listing->listing_id );
                    $listing->inventory = json_decode( wp_remote_retrieve_body( $inventory ) );
                    try {
                        $handle_etsy_product_sync = $this->handle_etsy_product_sync( $listing, $get_listings );
                        if ( $handle_etsy_product_sync['success'] === true ) {
                            ++$this->success_product_count[$state];
                        } else {
                            ++$this->failed_product_count[$state];
                        }
                        // Output the response for each listing.
                        echo wp_json_encode( array(
                            'state'          => $state,
                            'count_by_state' => $etsy_product_counts['count_by_state'][$state],
                            'success_count'  => $this->success_product_count[$state],
                            'failed_count'   => $this->failed_product_count[$state],
                            'total_count'    => $etsy_product_counts['total_count'],
                        ) ) . "\n";
                        // Ensure each JSON object ends with two newlines for SSE.
                        if ( ob_get_length() ) {
                            ob_flush();
                        }
                        flush();
                        // Continue processing.
                        $item_id_array = ( isset( $handle_etsy_product_sync['item_id'] ) ? $handle_etsy_product_sync['item_id'] : null );
                        $uploaded_from_woo = ( isset( $handle_etsy_product_sync['uploaded_from_woo'] ) ? $handle_etsy_product_sync['uploaded_from_woo'] : 0 );
                        if ( $item_id_array && !empty( $item_id_array ) && $uploaded_from_woo != 1 ) {
                            $item_id = ( isset( $item_id_array['item_id'] ) ? $item_id_array['item_id'] : null );
                            if ( $item_id && !empty( $item_id ) ) {
                                $product_uploadhook_path = __DIR__ . '/product_uploadhook.php';
                                if ( file_exists( $product_uploadhook_path ) ) {
                                    require_once $product_uploadhook_path;
                                    global $wpdb;
                                    $invoker = new ETCPF_Product_uploadhoook($item_id);
                                    $etsy_product_table = $wpdb->prefix . 'etcpf_listings';
                                    $get_product_details = wc_get_product( $item_id );
                                    $get_the_listing_data = $invoker->get_listing_data_for_linked_product( $listing->listing_id );
                                    $price_to_upload = $invoker->getProductPrice( $get_product_details->get_regular_price(), $get_product_details->get_sale_price() );
                                    $prepared_data['price'] = ( $price_to_upload ? $price_to_upload : $get_product_details->get_price() );
                                    $get_row_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$etsy_product_table} WHERE listing_id = %d", $listing->listing_id ) );
                                    $product_data_with_listing = new stdClass();
                                    $product_data_with_listing = $listing;
                                    $product_data_with_listing->inventory = json_decode( wp_remote_retrieve_body( $inventory ) );
                                    // $invoker->update_single_product_inventory( $item_id, $listing->listing_id, $prepared_data, $get_the_listing_data );
                                    $invoker->check_product_type_and_update_inventory(
                                        $item_id,
                                        $listing->listing_id,
                                        $prepared_data,
                                        $product_data_with_listing,
                                        $get_row_id
                                    );
                                } else {
                                    error_log( 'Required file not found: ' . $product_uploadhook_path );
                                    throw new Exception('Required file not found: ' . $product_uploadhook_path);
                                }
                            }
                        }
                    } catch ( Exception $e ) {
                        error_log( 'Error: Message error: ' . print_r( $e, true ) );
                        continue;
                        // Skip to the next iteration.
                    }
                }
                $current_total_products = $page * $limit;
                if ( $count > $current_total_products ) {
                    $this->fetch_etsy_product(
                        $state,
                        $count,
                        $page + 1,
                        $limit,
                        $etsy_product_counts
                    );
                }
                return array(
                    'success' => true,
                );
            } else {
                if ( 429 === $response_status_code ) {
                    return array(
                        'code'    => 429,
                        'success' => false,
                        'message' => 'Etsy API Daily rate limit reached',
                    );
                } else {
                    return array(
                        'success' => false,
                        'message' => $products_response_body,
                    );
                }
            }
        }

        public function handle_etsy_product_sync( $product, $get_draft_listings ) {
            if ( $product ) {
                // Check if the product is already present and prepare data accordingly.
                global $wpdb;
                $backup_table = $wpdb->prefix . 'etcpf_backup_listings';
                $is_present_in_listings = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}etcpf_backup_listings WHERE listing_id = %d", $product->listing_id ) );
                if ( !$is_present_in_listings ) {
                    $product->new_sku = null;
                    $product->title = htmlspecialchars_decode( ( isset( $product->title ) ? (string) $product->title : '' ), ENT_QUOTES );
                    if ( $product->has_variations ) {
                        if ( isset( $product->skus ) && count( $product->skus ) > 0 ) {
                            $product->new_sku = $this->formatSku( $product->skus );
                        }
                    } elseif ( isset( $product->skus ) && count( $product->skus ) > 0 ) {
                        $product->new_sku = $this->formatSku( $product->skus[0] );
                    }
                    // Look for in backup table.
                    $check_in_backup = $wpdb->get_row( "SELECT * FROM {$backup_table} WHERE listing_id = {$product->listing_id}" );
                    if ( $check_in_backup ) {
                        $product->item_id = $check_in_backup->item_id;
                        $product->feed_id = $check_in_backup->feed_id;
                    }
                    if ( isset( $product->has_variations ) ) {
                        if ( !$product->has_variations ) {
                            $response = $this->handle_single_product_sync( $product, $get_draft_listings );
                        } else {
                            $response = $this->handle_variation_product_sync( $product, $get_draft_listings );
                        }
                        return $response;
                    }
                } else {
                    // Add the same data to the listings table.
                    global $wpdb;
                    $listings_table = $wpdb->prefix . 'etcpf_listings';
                    $backup_table = $wpdb->prefix . 'etcpf_backup_listings';
                    if ( isset( $product->skus ) && is_array( $product->skus ) && !empty( $product->skus ) ) {
                        $sku_present = $this->formatSku( $product->skus[0] );
                    } else {
                        $sku_present = null;
                    }
                    $skus = $this->formatSku( $sku_present );
                    $data_to_insert_in_listings_table = array(
                        'item_id'                 => $is_present_in_listings->item_id,
                        'title'                   => $product->title,
                        'has_variation'           => ( $product->has_variations ? 1 : 0 ),
                        'feed_id'                 => $is_present_in_listings->feed_id,
                        'uploaded'                => $is_present_in_listings->uploaded,
                        'uploaded_at'             => $is_present_in_listings->uploaded_at,
                        'last_updated'            => $is_present_in_listings->last_updated,
                        'upload_result'           => $is_present_in_listings->upload_result,
                        'variation_upload_result' => wp_json_encode( $product->inventory ),
                        'data'                    => maybe_serialize( $product ),
                        'listing_id'              => $product->listing_id,
                        'listing_image_id'        => $product->images,
                        'item_group_id'           => $is_present_in_listings->item_group_id,
                        'etsy_status'             => $is_present_in_listings->etsy_status,
                        'prepared_data'           => $is_present_in_listings->prepared_data,
                        'needs_to_reupload'       => $is_present_in_listings->needs_to_reupload,
                        'synced_from_etsy'        => $is_present_in_listings->synced_from_etsy,
                        'is_linked'               => $is_present_in_listings->is_linked,
                        'error'                   => $is_present_in_listings->error,
                        'etsy_state'              => $product->state,
                        'sku'                     => (( is_array( $skus ) ? wp_json_encode( $skus ) : $skus )) ?? '',
                        'uploaded_from_woo'       => ( $is_present_in_listings->item_id != 0 ? 1 : 0 ),
                        'is_reverse_synced'       => 1,
                        'is_deleted'              => $is_present_in_listings->is_deleted,
                        'is_imported'             => $is_present_in_listings->is_imported,
                        'error_message'           => $is_present_in_listings->error_message,
                    );
                    if ( $data_to_insert_in_listings_table['item_id'] == 0 ) {
                        $product->new_sku = null;
                        $product->title = htmlspecialchars_decode( ( isset( $product->title ) ? (string) $product->title : '' ), ENT_QUOTES );
                        if ( $product->has_variations ) {
                            if ( isset( $product->skus ) && count( $product->skus ) > 0 ) {
                                $product->new_sku = $this->formatSku( $product->skus );
                            }
                        } elseif ( isset( $product->skus ) && count( $product->skus ) > 0 ) {
                            $product->new_sku = $this->formatSku( $product->skus[0] );
                        }
                        if ( isset( $product->has_variations ) ) {
                            if ( !$product->has_variations ) {
                                $response = $this->handle_single_product_sync( $product, $get_draft_listings );
                            } else {
                                $response = $this->handle_variation_product_sync( $product, $get_draft_listings );
                            }
                            return $response;
                        }
                    } else {
                        // Check if the item is deleted in WooCommerce, if deleted then donot insert in the listings table again.
                        $product_id = $data_to_insert_in_listings_table['item_id'];
                        $product_details = wc_get_product( $product_id );
                        if ( $product_details ) {
                            $is_deleted = $product_details->get_status();
                        } else {
                            $is_deleted = 'trash';
                        }
                        if ( 'trash' === $is_deleted ) {
                            $data_to_insert_in_listings_table['item_id'] = 0;
                        }
                        $write_back_to_listings_table = self::create( $data_to_insert_in_listings_table, $listings_table );
                        if ( !$write_back_to_listings_table['success'] ) {
                            return array(
                                'success' => false,
                                'message' => 'Data Insertion failed',
                            );
                        }
                        return array(
                            'success'           => true,
                            'uploaded_from_woo' => $data_to_insert_in_listings_table['uploaded_from_woo'],
                            'item_id'           => array(
                                'item_id' => $data_to_insert_in_listings_table['item_id'],
                            ),
                            'message'           => 'Data Insertion success',
                        );
                    }
                }
                return array(
                    'success' => false,
                );
            }
        }

        protected function handle_single_product_sync( $product, $get_draft_listings ) {
            $item_details = array();
            if ( isset( $product->item_id ) ) {
                $item_details['item_id'] = $product->item_id;
                $item_details['feed_id'] = $product->feed_id;
            } elseif ( 'sold_out' === $product->state ) {
                $item_details['item_id'] = 0;
            } else {
                $product_params = array(
                    'title' => $product->title,
                    'sku'   => $product->new_sku,
                );
                // Check for links in WooCommerce Products.
                $etsy_sync_product = $this->get_etsy_sync_product_details( $product_params, $product->listing_id, 'single' );
                if ( true === $etsy_sync_product['success'] ) {
                    $item_details = $etsy_sync_product;
                } else {
                    $item_details['item_id'] = 0;
                }
            }
            $handle_listings = $this->handle_listings( $product, $item_details, $get_draft_listings );
            return array(
                'success'         => true,
                'handle_listings' => $handle_listings,
                'item_id'         => $item_details,
            );
        }

        protected function handle_variation_product_sync( $product, $upload_result ) {
            $variation_data = $product->inventory;
            if ( !$this->check_if_the_product_is_variation( $variation_data ) ) {
                $product->has_variation = false;
                $this->handle_single_product_sync( $product, $upload_result );
            } elseif ( isset( $product->item_id ) ) {
                $item_details['item_id'] = $product->item_id;
                $item_details['feed_id'] = $product->feed_id;
            } elseif ( 'sold_out' === $product->state ) {
                $item_details['item_id'] = 0;
            } else {
                $product_params = array(
                    'title' => $product->title,
                    'sku'   => $product->new_sku,
                );
                $item_details = array();
                $etsy_sync_product = $this->get_etsy_sync_product_details( $product_params, $product->listing_id, 'variation' );
                if ( true === $etsy_sync_product['success'] ) {
                    $item_details = $etsy_sync_product;
                } else {
                    $item_details['item_id'] = 0;
                }
                if ( $item_details['item_id'] > 0 ) {
                    $is_matched = $this->check_variant_match_case( $product, $variation_data, $item_details['item_id'] );
                    if ( !$is_matched['success'] ) {
                        $item_details['item_id'] = 0;
                    }
                }
            }
            $this->handle_listings( $product, $item_details, $upload_result );
            return array(
                'success' => true,
                'data'    => $product->listing_id,
                'item_id' => $item_details,
            );
        }

        protected function check_variant_match_case( $etsy_product, $etsy_variation, $woocommerce_id ) {
            try {
                $woocommerce_product = self::query_listing_in_listings( $woocommerce_id );
                if ( !$woocommerce_product ) {
                    $woocommerce_product = wc_get_product( $woocommerce_id );
                    $match_case = $this->get_match_case_for_etsy_product(
                        $woocommerce_product,
                        $etsy_product,
                        $etsy_variation,
                        true
                    );
                    if ( 'FULL_MATCH' === $match_case['case'] ) {
                        return array(
                            'success' => true,
                        );
                    }
                }
                return array(
                    'success' => false,
                );
            } catch ( Exception $e ) {
                error_log( 'Error: ' . print_r( $e->getMessage(), true ) );
                return array(
                    'success' => false,
                );
            }
        }

        private function check_if_the_product_is_variation( $variation_data ) {
            if ( isset( $variation_data->products ) && is_array( $variation_data->products ) && count( $variation_data->products ) == 1 ) {
                $products = $variation_data->products[0];
                $property_name = ( isset( $products->property_values[0] ) ? (string) $products->property_values[0]->property_name : '' );
                $property_value = ( isset( $products->property_values[0] ) ? (string) $products->property_values[0]->values[0] : '' );
                if ( 'title' === strtolower( $property_name ) && 'default title' === strtolower( $property_value ) ) {
                    return array(
                        'success' => false,
                    );
                }
            }
            return true;
        }

        private function get_match_case_for_etsy_product(
            $woocommerce_product,
            $etsy_listing,
            $etsy_variations,
            $check_variation_attributes = false
        ) {
            if ( $woocommerce_product->is_type( 'variable' ) ) {
                $get_available_variation_ids = $woocommerce_product->get_children();
                $etsysync_variations_count = count( $get_available_variation_ids );
                $etsy_product_type = $etsy_listing;
                if ( $etsysync_variations_count && (isset( $etsy_product_type->has_variations ) && true === $etsy_product_type->has_variations) ) {
                    $etsy_variation = $etsy_variations;
                    if ( isset( $etsy_variation->products ) ) {
                        if ( !(intval( count( $etsy_variation->products ) ) === $etsysync_variations_count) ) {
                            return array(
                                'case' => 'VARIATION_COUNT_MATCH_FAILED',
                            );
                        }
                    }
                    if ( $check_variation_attributes ) {
                        if ( isset( $etsy_variation->products ) ) {
                            $etsy_variant_data = $etsy_variation->products[0];
                            $etsy_variant_attributes = array_column( $etsy_variant_data->property_values, 'property_name' );
                            $etsy_variant_attributes = array_map( function ( $value ) {
                                return strtolower( $value );
                            }, $etsy_variant_attributes );
                            foreach ( $etsy_variant_attributes as $key => $etsy_variant_attribute ) {
                                $e_variation_code = self::checkPropertyOfEtsy( $etsy_variant_attribute, false );
                                if ( $e_variation_code != 513 ) {
                                    $etsy_variant_attributes[$key] = $e_variation_code;
                                }
                            }
                            // Get the attribute count of the woocommerce products.
                            $woocommerce_attributes = array_map( function ( $variation ) {
                                $variation_ids = wc_get_product( $variation );
                                $variation_attributes = $variation_ids->get_attributes();
                                return $variation_attributes;
                            }, $get_available_variation_ids );
                            $woo_variant_attributes = array_map( function ( $variation ) {
                                return array_keys( $variation );
                            }, $woocommerce_attributes );
                            $woo_variant_attributes = array_map( function ( $value ) {
                                $attribute = preg_replace( '/^pa(_attribute)?_/', '', $value );
                                return $attribute;
                            }, $woo_variant_attributes );
                            foreach ( $woo_variant_attributes as $key => $woocommerce_variant_attributes ) {
                                foreach ( $woocommerce_variant_attributes as $nested_array ) {
                                    $flattened_attributes[] = $nested_array;
                                }
                            }
                            $woo_variant_attributes = array_unique( $flattened_attributes );
                            foreach ( $woo_variant_attributes as $key => $woocommerce_variant_attribute ) {
                                // Assuming that $key starts with 'pa_' or 'pa_attribute'.
                                $s_variation_code = self::checkPropertyOfEtsy( $woocommerce_variant_attribute, false );
                                if ( $s_variation_code !== 513 ) {
                                    $woo_variant_attributes[$key] = $s_variation_code;
                                }
                            }
                            if ( count( $etsy_variant_attributes ) !== count( $woo_variant_attributes ) || array_diff( $etsy_variant_attributes, $woo_variant_attributes ) ) {
                                return array(
                                    'case'    => 'VARIATION_ATTRIBUTES_MATCH_FAILED',
                                    'message' => 'You are choosing two different products with mismatch variation attributes.',
                                );
                            }
                        }
                    }
                    return array(
                        'case'    => 'FULL_MATCH',
                        'message' => 'Product matches 100%',
                    );
                }
                return array(
                    'case' => 'NOT_MATCH',
                );
            }
            return array(
                'case' => 'NOT_MATCH',
            );
        }

        private function checkPropertyOfEtsy( $attribute_name, $custom_attribute_is_used, $used_property_ids = array() ) : int {
            if ( (preg_match( '/color/', strtolower( $attribute_name ) ) || preg_match( '/metal color/', strtolower( $attribute_name ) ) || preg_match( '/farbe/', strtolower( $attribute_name ) ) || preg_match( '/colour/', strtolower( $attribute_name ) ) || preg_match( '/fárbe/', strtolower( $attribute_name ) ) || preg_match( '/couleur/', strtolower( $attribute_name ) )) && !in_array( 200, $used_property_ids ) ) {
                return 200;
            }
            if ( $custom_attribute_is_used ) {
                return 514;
            }
            return 513;
        }

        protected function handle_listings( $data, $item_details, $get_draft_listings ) {
            try {
                return $this->handle_create( $data, $item_details, $get_draft_listings );
            } catch ( Exception $e ) {
                error_log( 'Error while handling the listings. ' . print_r( $e->getMessage(), true ) );
                return array(
                    'error'   => true,
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        /**
         * Handles the overall data preparation.
         *
         * @param object $data The listings object.
         * @param object $item_details The item details of the linked product.
         * @return array
         */
        public function handle_create( $data, $item_details, $get_draft_listings ) {
            global $wpdb;
            $feed_id = 0;
            if ( isset( $item_details['feed_id'] ) && $item_details['feed_id'] > 0 ) {
                if ( isset( $item_details['feed_id'] ) ) {
                    $feed_id = $item_details['feed_id'];
                    $mapped_details = array(
                        'mapped_status' => 1,
                        'message'       => 'Mapped Successfully.',
                    );
                }
            }
            if ( !isset( $mapped_details ) ) {
                $mapped_details = self::get_mapped_status( $data, $item_details['item_id'] );
            }
            $variation_data = null;
            if ( isset( $data ) && isset( $data->inventory ) && is_object( $data->inventory ) ) {
                $inventory_details = clone $data->inventory;
                $variation_data = wp_json_encode( $inventory_details->products );
            }
            if ( function_exists( 'efwpte_fs' ) ) {
                $fs = efwpte_fs();
            } else {
                global $efwpte_fs;
                $fs = $efwpte_fs;
            }
            $product_import_count = get_option( 'etsy_linked_product_import_count' );
            if ( !$product_import_count ) {
                add_option( 'etsy_linked_product_import_count', 0 );
                $product_import_count = 0;
            }
            $product_import_limit = get_option( 'etsy_free_plan_product_import_limit' );
            $product_import_limit = ( $product_import_limit ? $product_import_limit : 20 );
            try {
                $product_array = array(
                    'item_id'                 => ( isset( $mapped_details['item_id'] ) ? $mapped_details['item_id'] : $item_details['item_id'] ?? null ),
                    'title'                   => $data->title,
                    'has_variation'           => ( $data->has_variations ? 1 : 0 ),
                    'feed_id'                 => $feed_id ?? 0,
                    'uploaded'                => ( isset( $mapped_details['item_id'] ) || $item_details['item_id'] ? '2' : '4' ),
                    'uploaded_at'             => date( 'Y-m-d h:i:sa' ),
                    'etsy_state'              => $data->state,
                    'last_updated'            => date( 'Y-m-d h:i:sa' ),
                    'upload_result'           => $this->prepare_upload_result( $get_draft_listings ),
                    'variation_upload_result' => $variation_data,
                    'data'                    => maybe_serialize( $data ),
                    'listing_id'              => $data->listing_id,
                    'sku'                     => (( is_array( $data->new_sku ) ? wp_json_encode( $data->new_sku ) : $data->new_sku )) ?? '',
                    'etsy_status'             => 'existing',
                    'synced_from_etsy'        => ( 0 === $feed_id ? 1 : 0 ),
                    'is_reverse_synced'       => 1,
                    'uploaded_from_woo'       => 0,
                    'is_deleted'              => 0,
                    'is_imported'             => 0,
                    'error_message'           => null,
                );
                if ( 'unlimited' !== $product_import_limit && $product_import_count >= 20 && !$fs->is_paying__premium_only() && !$fs->is_trial() || $product_import_count >= 50 && !$fs->is_paying__premium_only() && $fs->is_trial() ) {
                    $product_array['item_id'] = 0;
                }
                // Check if the product is already linked before.
                $check_item_in_backup = false;
                if ( $product_array['item_id'] != 0 ) {
                    $check_item_in_backup = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}etcpf_backup_listings WHERE item_id = %d", $product_array['item_id'] ) );
                }
                if ( !$check_item_in_backup && $product_array['item_id'] != 0 ) {
                    update_option( 'etsy_linked_product_import_count', intval( $product_import_count ) + 1 );
                }
                if ( $product_array['item_id'] != 0 ) {
                    $product_array['is_linked'] = 1;
                }
                $product_variations = $data->inventory;
                // unset( $data->images );
                // Setting shipping_profile_id to shipping_template_id.
                $data->shipping_template_id = $data->shipping_profile_id;
                $product_array['upload_result'] = $this->remove_emoji( json_encode( $data, JSON_UNESCAPED_UNICODE ) );
                unset($data->inventory);
                unset($data->images);
                global $wpdb;
                $listings_table = $wpdb->prefix . 'etcpf_listings';
                $etsy_product = self::create( $product_array, $listings_table );
                if ( !$etsy_product['success'] ) {
                    return array(
                        'success' => false,
                        'message' => 'Data Insertion failed',
                    );
                }
                $table_variations = $wpdb->prefix . 'etcpf_listing_variations';
                // Assuming 'listing_id' is a key in the $variation_array.
                $listing_id = $data->listing_id;
                // Check if the listing_id already exists in the table.
                $existing_listing_id = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM {$table_variations} WHERE listing_id = %s", $listing_id ) );
                if ( $existing_listing_id === null ) {
                    if ( isset( $data->has_variations ) && isset( $item_details['item_id'] ) && 0 !== $item_details['item_id'] && true === $data->has_variations ) {
                        $this->insert_variations(
                            $data,
                            $product_variations,
                            $data->listing_id,
                            $item_details['item_id']
                        );
                    }
                }
            } catch ( Exception $e ) {
                error_log( 'Error on insertion: ' . print_r( $e->getMessage(), true ) );
            }
            return array(
                'success' => true,
                'message' => 'Data Insertion success',
            );
        }

        /**
         * Prepare upload result data with proper character encoding
         * 
         * @param object $data The data to encode
         * @return string JSON encoded data with preserved special characters
         */
        private function prepare_upload_result( $data ) {
            $data_to_encode = clone $data;
            if ( isset( $data_to_encode->description ) ) {
                $description = html_entity_decode( $data_to_encode->description, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                if ( !mb_check_encoding( $description, 'UTF-8' ) ) {
                    $description = mb_convert_encoding( $description, 'UTF-8', mb_detect_encoding( $description ) );
                }
                $description = wp_kses( $description, array(), array() );
                $data_to_encode->description = $description;
            }
            $data_to_encode->shipping_template_id = $data_to_encode->shipping_profile_id;
            $json = json_encode( $data_to_encode, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_INVALID_UTF8_IGNORE );
            if ( json_last_error() !== JSON_ERROR_NONE ) {
                error_log( 'JSON encoding error: ' . json_last_error_msg() );
                $json = wp_json_encode( $data_to_encode, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            }
            return $this->remove_emoji( $json );
        }

        /**
         * Remove emoji characters while preserving other special characters
         * 
         * @param string $string_given The string to process
         * @return string Processed string
         */
        private function remove_emoji( $string_given ) {
            if ( empty( $string_given ) ) {
                return '';
            }
            // Pattern to match emoji and other unwanted characters while preserving French accents
            $regex = '/[\\x{1F600}-\\x{1F64F}|\\x{1F300}-\\x{1F5FF}|\\x{1F680}-\\x{1F6FF}|\\x{2600}-\\x{26FF}|\\x{2700}-\\x{27BF}]/u';
            $clean_string = preg_replace( $regex, '', $string_given );
            return ( $clean_string !== null ? $clean_string : $string_given );
        }

        public function insert_variations(
            $data,
            $etsy_variations,
            $listing_id,
            $item_id
        ) {
            if ( isset( $etsy_variations->products ) && count( $etsy_variations->products ) ) {
                $variation_array = array();
                foreach ( $etsy_variations->products as $variation ) {
                    $get_the_item_id = $this->get_item_id( $item_id, $variation );
                    $variation_array = array(
                        'item_id'    => $get_the_item_id,
                        'parent_id'  => $item_id,
                        'data'       => wp_json_encode( $data ),
                        'upload'     => 0,
                        'product_id' => $variation->product_id,
                        'listing_id' => wp_json_encode( $listing_id ),
                        'submitted'  => date( 'Y-m-d h:i:sa' ),
                        'updated'    => date( 'Y-m-d h:i:sa' ),
                    );
                    self::insert_variations_in_table( $variation_array );
                }
            }
        }

        protected function get_item_id( $item_id, $variation ) {
            $woocommerce_product = wc_get_product( $item_id );
            if ( $woocommerce_product->is_type( 'variable' ) ) {
                $get_available_variation_ids = $woocommerce_product->get_children();
                $woocommerce_attributes = array_map( function ( $variation ) {
                    $variation_product = wc_get_product( $variation );
                    $variation_attributes = $variation_product->get_attributes();
                    $cleaned_attributes = array();
                    foreach ( $variation_attributes as $key => $value ) {
                        $clean_key = preg_replace( '/^pa(_attribute)?_/', '', $key );
                        $clean_key = self::checkPropertyOfEtsy( $clean_key, false );
                        $cleaned_attributes[$clean_key] = $value;
                    }
                    return $cleaned_attributes;
                }, $get_available_variation_ids );
                $etsy_variant_attributes = array_reduce( $variation->property_values, function ( $result, $item ) {
                    $property_name = strtolower( $item->property_name );
                    $property_name = self::checkPropertyOfEtsy( $item->property_name, false );
                    $property_value = ( is_array( $item->values ) ? implode( ', ', $item->values ) : (string) $item->values );
                    // Ensure the value is a string
                    $result[$property_name] = $property_value;
                    return $result;
                }, array() );
                // Loop through each attribute in $woocommerce_attributes.
                foreach ( $woocommerce_attributes as $key => $attributes ) {
                    // If the attributes match $etsy_variant_attributes.
                    if ( $attributes === $etsy_variant_attributes ) {
                        // Store the key of the matched attribute.
                        $matched_attribute_key = $key;
                        $item_id = $get_available_variation_ids[$matched_attribute_key];
                        return $item_id;
                    }
                }
                return 0;
            }
        }

        protected function insert_variations_in_table( $variation_array ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listing_variations';
            $inserted_result = $this->check_if_inserted( $variation_array['listing_id'], $table );
            if ( $inserted_result ) {
                if ( $wpdb->update( $table, $variation_array, array(
                    'listing_id' => $variation_array['listing_id'],
                ) ) ) {
                    return array(
                        'success' => true,
                        'message' => 'Updated Successfully',
                    );
                }
                return array(
                    'success' => false,
                );
            } elseif ( $wpdb->insert( $table, $variation_array ) ) {
                return array(
                    'success' => true,
                    'message' => 'Inserted Successfully',
                );
            }
            return array(
                'success' => false,
                'message' => 'Neither insert nor update',
            );
        }

        protected function create( $product_array, $listings_table ) {
            global $wpdb;
            // Check if the listings is present and perform insert and update operation.
            $existing_listing = $this->check_if_inserted( $product_array['listing_id'], $listings_table );
            if ( $existing_listing && !empty( $existing_listing ) ) {
                if ( $wpdb->update( $listings_table, $product_array, array(
                    'listing_id' => $product_array['listing_id'],
                ) ) ) {
                    return array(
                        'success' => true,
                        'message' => 'Updated Successfully',
                    );
                }
                return array(
                    'success' => false,
                );
            } else {
                $data = array(
                    'item_id'                 => $product_array['item_id'] ?? '',
                    'title'                   => $product_array['title'] ?? '',
                    'has_variation'           => $product_array['has_variation'] ?? '',
                    'feed_id'                 => $product_array['feed_id'] ?? '',
                    'uploaded'                => $product_array['uploaded'] ?? '',
                    'uploaded_at'             => $product_array['uploaded_at'] ?? '',
                    'last_updated'            => $product_array['last_updated'] ?? '',
                    'upload_result'           => $product_array['upload_result'] ?? '',
                    'variation_upload_result' => $product_array['variation_upload_result'] ?? '',
                    'data'                    => $product_array['data'] ?? '',
                    'listing_id'              => $product_array['listing_id'] ?? '',
                    'listing_image_id'        => $product_array['listing_image_id'] ?? '',
                    'item_group_id'           => $product_array['item_group_id'] ?? '',
                    'etsy_status'             => $product_array['etsy_status'] ?? '',
                    'prepared_data'           => $product_array['prepared_data'] ?? '',
                    'needs_to_reupload'       => $product_array['needs_to_reupload'] ?? '',
                    'synced_from_etsy'        => $product_array['synced_from_etsy'] ?? '',
                    'is_linked'               => $product_array['is_linked'] ?? 0,
                    'error'                   => $product_array['error'] ?? '',
                    'etsy_state'              => $product_array['etsy_state'] ?? '',
                    'sku'                     => $product_array['sku'] ?? '',
                    'uploaded_from_woo'       => $product_array['uploaded_from_woo'] ?? 0,
                    'is_reverse_synced'       => $product_array['is_reverse_synced'] ?? 0,
                    'is_deleted'              => $product_array['is_deleted'] ?? 0,
                    'is_imported'             => $product_array['is_imported'] ?? 0,
                    'error_message'           => $product_array['error_message'] ?? 0,
                );
                if ( $wpdb->insert( $listings_table, $data ) ) {
                    return array(
                        'success' => true,
                        'message' => 'Inserted Successfully',
                    );
                }
                return array(
                    'success' => false,
                    'message' => 'Neither insert nor update',
                );
            }
        }

        public function check_if_inserted( $id, $listing_table ) {
            global $wpdb;
            $sql = $wpdb->prepare( 'SELECT * FROM ' . $listing_table . ' WHERE listing_id=%d', array($id) );
            $result = $wpdb->get_row( $sql );
            return $result;
        }

        /**
         * Returns the mapped status.
         *
         * @param object $data The listings object.
         * @param object $item_id The item id of the linked product.
         * @return array
         */
        protected function get_mapped_status( $data, $item_id ) {
            if ( empty( $item_id ) ) {
                return array(
                    'mapped_status' => 3,
                    'message'       => 'Please locate product on WooCommerce and update SKU on Exportfeed',
                );
            }
            if ( $item_id > 0 ) {
                return array(
                    'mapped_status' => 1,
                    'message'       => 'Mapped successfully',
                );
            }
            if ( is_null( $data->new_sku ) ) {
                return array(
                    'mapped_status' => 2,
                    'message'       => 'Assign an SKU',
                );
            }
            return array(
                'mapped_status' => 3,
                'message'       => 'Please locate product on WooCommerce and update SKU on Exportfeed',
            );
        }

        protected function get_etsy_sync_product_details( $fields, $listing_id, $product_type ) {
            global $wpdb;
            $conditions = array();
            $conditions['sku'] = $fields['sku'];
            $conditions['title'] = trim( $fields['title'] );
            $woocommerce_product = self::query_by_title_and_sku( $conditions );
            if ( count( $woocommerce_product ) === 0 ) {
                unset($conditions['title']);
                if ( $product_type === 'single' ) {
                    $woocommerce_product = self::query_by_sku( $conditions );
                } else {
                    $woocommerce_product = self::query_variations_by_skus( $conditions );
                }
            }
            if ( count( $woocommerce_product ) === 0 ) {
                unset($conditions['sku']);
                $conditions['title'] = trim( $fields['title'] );
                $woocommerce_product = self::query_by_title( $conditions );
            }
            if ( count( $woocommerce_product ) === 0 ) {
                return array(
                    'success' => false,
                );
            }
            $product_data = $woocommerce_product[0] ?? $woocommerce_product;
            $return_data = array(
                'success' => false,
            );
            if ( 'single' === $product_type ) {
                $get_single_product_details = wc_get_product( $product_data['ID'] );
                $single_product_data = $get_single_product_details->is_type( 'variable' );
                if ( !$single_product_data ) {
                    // Check criteria for single product.
                    $already_mapped = self::query_listing_in_backup( $product_data['ID'] );
                    if ( !$already_mapped ) {
                        $already_mapped = self::query_listing_in_listings( $product_data['ID'] );
                    }
                    if ( !$already_mapped ) {
                        $return_data = array(
                            'success' => true,
                            'item_id' => $product_data['ID'],
                        );
                    }
                }
            } elseif ( isset( $product_data['ID'] ) ) {
                $already_mapped = self::query_listing_in_backup( $product_data['ID'] );
                if ( !$already_mapped ) {
                    $already_mapped = self::query_listing_in_listings( $product_data['ID'] );
                }
                if ( !$already_mapped ) {
                    $return_data = array(
                        'success' => true,
                        'item_id' => $product_data['ID'],
                    );
                }
            }
            return $return_data;
        }

        private function query_listing_in_backup( $product_data ) {
            global $wpdb;
            $query = $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}etcpf_backup_listings WHERE item_id = %s", $product_data );
            $check_in_backup = $wpdb->get_row( $query );
            return $check_in_backup;
        }

        private function query_listing_in_listings( $product_data ) {
            global $wpdb;
            $query = $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}etcpf_listings WHERE item_id = %s", $product_data );
            $check_in_backup = $wpdb->get_row( $query );
            return $check_in_backup;
        }

        private function query_by_title_and_sku( $data ) {
            global $wpdb;
            $title = ( isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '' );
            // Check if $data['sku'] is an array or a single string.
            if ( is_array( $data['sku'] ) ) {
                // Sanitize each SKU in the array.
                $skus = array_map( 'sanitize_text_field', $data['sku'] );
                // Prepare the placeholders for the IN clause.
                $placeholders = implode( ',', array_fill( 0, count( $skus ), '%s' ) );
                $woocommerce_product_query = $wpdb->prepare( "\n\t\t\t\t\tSELECT p.ID, p.post_title, p.post_type, m.meta_key, m.meta_value\n\t\t\t\t\tFROM {$wpdb->posts} AS p\n\t\t\t\t\tJOIN {$wpdb->postmeta} AS m ON p.ID = m.post_id\n\t\t\t\t\tWHERE p.post_type = 'product'\n\t\t\t\t\tAND p.post_title = %s\n\t\t\t\t\tAND m.meta_key = '_sku'\n\t\t\t\t\tAND m.meta_value IN ({$placeholders})\n\t\t\t\t\tAND p.post_status = 'publish'\n\t\t\t\t\t", array_merge( array($title), $skus ) );
            } else {
                // Sanitize the SKU string.
                $sku = sanitize_text_field( $data['sku'] );
                $woocommerce_product_query = $wpdb->prepare( "\n\t\t\t\t\tSELECT p.ID, p.post_title, p.post_type, m.meta_key, m.meta_value\n\t\t\t\t\tFROM {$wpdb->posts} AS p\n\t\t\t\t\tJOIN {$wpdb->postmeta} AS m ON p.ID = m.post_id\n\t\t\t\t\tWHERE p.post_type = 'product'\n\t\t\t\t\tAND p.post_title = %s\n\t\t\t\t\tAND m.meta_key = '_sku'\n\t\t\t\t\tAND m.meta_value = %s\n\t\t\t\t\tAND p.post_status = 'publish'\n\t\t\t\t\t", $title, $sku );
            }
            $products = $wpdb->get_results( $woocommerce_product_query, ARRAY_A );
            return $products;
        }

        private function query_by_sku( $data ) {
            global $wpdb;
            $woocommerce_product_query = $wpdb->prepare( "\n\t\t\t\tSELECT p.ID, p.post_title, p.post_type, m.meta_key, m.meta_value\n\t\t\t\tFROM {$wpdb->prefix}posts AS p\n\t\t\t\tJOIN {$wpdb->prefix}postmeta AS m ON p.ID = m.post_id\n\t\t\t\tWHERE p.post_type = 'product'\n\t\t\t\tAND m.meta_key = '_sku'\n\t\t\t\tAND m.meta_value = %s\n\t\t\t\tAND p.post_status = 'publish'\n\t\t\t\t", $data['sku'] );
            $products = $wpdb->get_results( $woocommerce_product_query, ARRAY_A );
            return $products;
        }

        private function query_variations_by_skus( $skus ) {
            global $wpdb;
            if ( !isset( $skus['sku'] ) || !is_array( $skus['sku'] ) ) {
                return array();
            }
            $skus['sku'] = array_filter( $skus['sku'] );
            if ( empty( $skus['sku'] ) ) {
                return array();
            }
            $placeholders = implode( ',', array_fill( 0, count( $skus['sku'] ), '%s' ) );
            $sku_values = $skus['sku'];
            $query = $wpdb->prepare( "\n                SELECT p.ID, p.post_parent, p.post_title, m.meta_value AS sku\n                FROM {$wpdb->prefix}posts AS p\n                JOIN {$wpdb->prefix}postmeta AS m ON p.ID = m.post_id\n                WHERE p.post_type = 'product_variation'\n                AND m.meta_key = '_sku'\n                AND m.meta_value IN ({$placeholders})\n                AND p.post_status = 'publish'\n                ", ...$sku_values );
            $variations = $wpdb->get_results( $query, ARRAY_A );
            if ( is_array( $variations ) && count( $variations ) > 0 ) {
                $variations_by_parent = array();
                foreach ( $variations as $variation ) {
                    $parent_id = $variation['post_parent'] ?? $variation['ID'];
                    if ( !isset( $variations_by_parent[$parent_id] ) ) {
                        $variations_by_parent[$parent_id] = array();
                    }
                    $variations_by_parent[$parent_id][] = $variation['sku'];
                }
                foreach ( $variations_by_parent as $parent_id => $variation_skus ) {
                    if ( count( array_intersect( $skus['sku'], $variation_skus ) ) === count( $skus['sku'] ) ) {
                        return array(
                            'ID' => $parent_id,
                        );
                    }
                }
            }
            return $variations;
        }

        function check_product_with_all_skus( $skus ) {
            // Retrieve the variations with the specified SKUs
            $variations = $this->query_variations_by_skus( $skus );
            // Group variations by parent product ID
            $variations_by_parent = array();
            foreach ( $variations as $variation ) {
                $parent_id = $variation['post_parent'];
                if ( !isset( $variations_by_parent[$parent_id] ) ) {
                    $variations_by_parent[$parent_id] = array();
                }
                $variations_by_parent[$parent_id][] = $variation['sku'];
            }
            // Check if any parent product contains all the specified SKUs
            foreach ( $variations_by_parent as $parent_id => $variation_skus ) {
                // Check if all provided SKUs are in this parent's variations
                if ( count( array_intersect( $skus, $variation_skus ) ) === count( $skus ) ) {
                    return true;
                    // Found a product with all specified SKUs
                }
            }
            return false;
            // No product has all specified SKUs
        }

        private function query_by_title( $data ) {
            global $wpdb;
            $woocommerce_product_query = $wpdb->prepare( "\n\t\t\t\t\tSELECT p.ID, p.post_title, p.post_type, m.meta_key, m.meta_value\n\t\t\t\t\tFROM {$wpdb->posts} AS p\n\t\t\t\t\tJOIN {$wpdb->postmeta} AS m ON p.ID = m.post_id\n\t\t\t\t\tWHERE p.post_type = 'product'\n\t\t\t\t\tAND p.post_title = %s\n\t\t\t\t\tAND p.post_status = 'publish'\n\t\t\t\t", $data['title'] );
            $products = $wpdb->get_results( $woocommerce_product_query, ARRAY_A );
            return $products;
        }

        public function get_listings_by_shop( $params = array() ) {
            $query = http_build_query( $params );
            $url = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/listings" . '?';
            $url = $url . $query;
            $response = wp_remote_get( $url, array(
                'timeout'     => 120,
                'redirection' => 5,
                'blocking'    => true,
                'headers'     => array(
                    'Content-Type'  => 'application/json',
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                ),
            ) );
            return $response;
        }

        public function get_listing_inventory( $listing_id ) {
            $url = "https://openapi.etsy.com/v3/application/listings/{$listing_id}/inventory";
            $response = wp_remote_get( $url, array(
                'timeout'     => 120,
                'redirection' => 5,
                'blocking'    => true,
                'headers'     => array(
                    'Content-Type'  => 'application/json',
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                ),
            ) );
            return $response;
        }

        public function formatSku( $sku = null ) {
            if ( is_null( $sku ) ) {
                return '';
            }
            $sku = preg_replace( '/[\\n|\\r|+|\'|\\"|$|^]/m', '', $sku );
            return $sku;
        }

    }

}