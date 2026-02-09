<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
    // Exit if accessed directly
}
if ( !class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
require_once 'core/classes/etsyclient.php';
require_once 'core/classes/etsy-upload.php';
class ETCPF_Synced_By_Sku extends WP_List_Table {
    private $cache_group = 'etcpf_sku_cache';

    private $cache_time = 86400;

    // 5 minutes
    function __construct() {
        global $status, $page;
        // Set parent defaults
        parent::__construct( array(
            'singular' => 'product',
            'plural'   => 'products',
            'ajax'     => true,
        ) );
        // Initialize optimizations
        $this->etcpf_init_optimizations();
    }

    private function etcpf_init_optimizations() {
        // Add hooks for AJAX loading
        add_action( 'wp_ajax_load_sku_products', [$this, 'ajax_load_products'] );
        // Add database optimization hooks
        $this->etcpf_maybe_optimize_tables();
        // Schedule cache cleanup
        if ( !wp_next_scheduled( 'etcpf_cleanup_cache' ) ) {
            wp_schedule_event( time(), 'hourly', 'etcpf_cleanup_cache' );
        }
    }

    function column_default( $item, $column_name ) {
        global $wpdb;
        $product_id = $item['item_id'];
        $product_details = wc_get_product( $product_id );
        if ( $product_details ) {
            $is_deleted = $product_details->get_status();
        } else {
            $is_deleted = 'trash';
        }
        if ( is_array( $item ) ) {
            $data = json_decode( $item['upload_result'] );
        }
        if ( null === $data ) {
            $data = maybe_unserialize( $item['upload_result'] );
            if ( null == $data ) {
                $data = $item;
            }
        }
        if ( !is_string( $data ) ) {
            $prepared_data = $data;
            if ( is_array( $item ) ) {
                $sku_data_json = json_decode( $item['variation_upload_result'] );
            } else {
                $sku_data_json = json_decode( $item->variation_upload_result );
            }
            if ( isset( $sku_data_json->products ) ) {
                if ( count( $sku_data_json->products ) >= 1 ) {
                    $sku_data = $sku_data_json->products[0];
                    $sku_single = $sku_data->sku;
                }
            } elseif ( isset( $sku_data_json ) && count( $sku_data_json ) == 1 ) {
                $sku_data = $sku_data_json[0];
                $sku_single = $sku_data->sku;
            }
        } else {
            $prepared_data = json_decode( $data );
        }
        if ( is_array( $item ) ) {
            $image_data = maybe_unserialize( $item['data'] );
        } else {
            $image_data = maybe_unserialize( $item->data );
        }
        if ( !empty( $image_data->images ) ) {
            $images = $image_data->images[0];
            $image_view = $images->url_75x75;
        }
        if ( empty( $image_data->images ) && !empty( $image_data->image_link ) ) {
            $image_view = $image_data->image_link;
        }
        if ( isset( $image_data->image_link ) && 'yes' === etcpf_get_etsy_settings( 'images_sync' ) && '1' == $item['uploaded_from_woo'] ) {
            $thumbnail_id = get_post_thumbnail_id( $item['item_id'] );
            if ( $thumbnail_id ) {
                // Get the URL of the featured image.
                $image_view = wp_get_attachment_url( $thumbnail_id );
            }
        }
        if ( 'yes' === etcpf_get_etsy_settings( 'images_sync' ) && '1' == $item['is_linked'] ) {
            $thumbnail_id = get_post_thumbnail_id( $item['item_id'] );
            if ( $thumbnail_id ) {
                // Get the URL of the featured image.
                $image_view = wp_get_attachment_url( $thumbnail_id );
            }
        }
        if ( isset( $prepared_data->state ) ) {
            if ( 'edit' === $prepared_data->state ) {
                $prepared_data->state = 'inactive';
            }
            $state = ucfirst( $prepared_data->state );
        }
        if ( isset( $prepared_data ) ) {
            switch ( $column_name ) {
                case 'imported_title_sku':
                    $option_val = get_option( 'etcpf_etsy_shops' );
                    if ( empty( $option_val ) ) {
                        $option_val = array();
                        $option_val['shop_name'] = get_option( 'etcpf_shop_name' );
                    }
                    if ( is_array( $option_val ) ) {
                        $shop_name = $option_val['shop_name'];
                    } else {
                        $shop_name = $option_val->shop_name;
                    }
                    if ( isset( $image_view ) && $image_view ) {
                        $image_html = '
						<div class="product-div-etsy">
							<img src="' . $image_view . '" alt="Product image" width="40" height="40">
							<div style="display:grid;">
								<span style="word-break: break-word; font-weight:bold;">
									<a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" style="font-size:14px; font-weight:600;">
										' . ucfirst( $prepared_data->title ) . '
									</a>
									—  ' . $state . '
								</span>
								<span style="word-break: break-word;">Listing Id: ' . $prepared_data->listing_id . '</span>
							</div>
						</div>';
                    } else {
                        $image_html = '
						<div class="product-div-etsy">
							<img src="https://marketplace.exportfeed.com/no-image.jpg" alt="No image" width="40" height="40">
							<div style="display:grid;">
								<span style="word-break: break-word; font-weight:bold;">
									<a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" style="font-size:14px; font-weight:600;">
										' . ucfirst( $prepared_data->title ) . '
									</a>
									—  ' . $state . '
								</span>
								<span style="word-break: break-word;">Listing Id: ' . $prepared_data->listing_id . '</span>
							</div>
						</div>';
                    }
                    return $image_html;
                    break;
                case 'sku':
                    if ( !empty( $prepared_data->skus ) ) {
                        $sku = $prepared_data->skus[0];
                    } elseif ( !is_string( $data ) ) {
                        $sku = $sku_single ?? '';
                    } else {
                        $sku = '';
                    }
                    if ( isset( $prepared_data->has_variations ) ) {
                        $variation_check = $prepared_data->has_variations;
                        if ( !$variation_check ) {
                            $variations = '0';
                        } else {
                            $variations = '1';
                        }
                    } else {
                        $variations = $prepared_data->has_variation;
                    }
                    if ( $variations == '0' ) {
                        return $sku;
                    } else {
                        $output = '';
                        if ( !empty( $item['found_skus'] ) ) {
                            $output .= implode( ', ', array_map( 'esc_html', $item['found_skus'] ) );
                        }
                        return $output;
                    }
                    break;
                case 'quantity':
                    $sku = ( is_array( $item ) ? $item['sku'] : $item->sku );
                    if ( isset( $sku ) && !is_array( $sku ) ) {
                        $product_id = wc_get_product_id_by_sku( $sku );
                        $product_details = wc_get_product( $product_id );
                        if ( $product_details ) {
                            $is_deleted = $product_details->get_status();
                        } else {
                            $is_deleted = 'trash';
                        }
                    }
                    if ( isset( $prepared_data->has_variations ) ) {
                        $variation_check = $prepared_data->has_variations;
                        if ( !$variation_check ) {
                            $variations = '0';
                        } else {
                            $variations = '1';
                        }
                    } else {
                        $variations = $prepared_data->has_variation;
                    }
                    if ( $variations === '1' ) {
                        $output = '<strong>stock in variations</strong>';
                        return $output;
                    } elseif ( $is_deleted !== 'trash' ) {
                        global $wpdb;
                        $output = '';
                        $found_sku = $product_details->get_sku();
                        $product_id = wc_get_product_id_by_sku( $found_sku );
                        $etsy_inventory = $this->get_etsy_inventory( $found_sku, $item );
                        $sku_counts = array();
                        $sku_counts_overall = array();
                        $woo_skus = $wpdb->get_col( "\n\t\t\t\t\t\t\tSELECT meta_value \n\t\t\t\t\t\t\tFROM {$wpdb->postmeta} pm\n\t\t\t\t\t\t\tJOIN {$wpdb->posts} p ON pm.post_id = p.ID\n\t\t\t\t\t\t\tWHERE pm.meta_key = '_sku' \n\t\t\t\t\t\t\tAND p.post_status = 'publish'\n\t\t\t\t\t\t\tAND pm.meta_value IS NOT NULL \n\t\t\t\t\t\t\tAND pm.meta_value <> ''\n\t\t\t\t\t\t\t" );
                        $woocommerce_count = ( isset( $woo_skus ) ? array_count_values( $woo_skus )[$found_sku] : 0 );
                        $query_result = $wpdb->prepare(
                            "SELECT * \n\t\t\t\t\t\t\tFROM {$wpdb->prefix}etcpf_listings \n\t\t\t\t\t\t\tWHERE (sku = %s OR JSON_VALID(sku) AND JSON_SEARCH(sku, 'one', %s) IS NOT NULL)\n\t\t\t\t\t\t\tAND item_id = %d",
                            $found_sku,
                            $found_sku,
                            0
                        );
                        $data_r = $wpdb->get_results( $query_result, ARRAY_A );
                        // For overall sku count.
                        $query_result_1 = $wpdb->prepare( "SELECT * \n\t\t\t\t\t\t\tFROM {$wpdb->prefix}etcpf_listings \n\t\t\t\t\t\t\tWHERE (sku = %s OR JSON_VALID(sku) AND JSON_SEARCH(sku, 'one', %s) IS NOT NULL)\n\t\t\t\t\t\t\t", $found_sku, $found_sku );
                        $data_sku = $wpdb->get_results( $query_result_1, ARRAY_A );
                        foreach ( $data_sku as $record ) {
                            if ( !isset( $sku_counts_overall[$found_sku] ) ) {
                                $sku_counts_overall[$found_sku] = 0;
                            }
                            ++$sku_counts_overall[$found_sku];
                        }
                        if ( !empty( $data_r ) ) {
                            foreach ( $data_r as $record ) {
                                if ( !isset( $sku_counts[$found_sku] ) ) {
                                    $sku_counts[$found_sku] = 0;
                                }
                                ++$sku_counts[$found_sku];
                            }
                        }
                        if ( $product_id ) {
                            $product = wc_get_product( $product_id );
                            if ( $product ) {
                                if ( $product->is_in_stock() ) {
                                    if ( $product->managing_stock() ) {
                                        $stock_quantity = $product->get_stock_quantity();
                                        $woocommerce_inventory_data[] = '<div class="etsy-container" style="position:relative; z-index: 1; cursor:pointer;"><div class="view-on-woo-inventory" style="z-index: 1;">View on Woo</div><span style="margin: 0 0.3em;">' . $stock_quantity . '(' . $woocommerce_count . ')</span></div></div>' . '<div class="etsy-container" style="position:relative; z-index: 1;"><div class="view-on-etsy-inventory" style="z-index: 1; cursor: pointer;">View on Woo</div><span style="margin: 0 0.3em;">' . $etsy_inventory . '(' . $sku_counts_overall[$sku_single] . ')</span></div> ';
                                    } else {
                                        $woocommerce_inventory_data[] = '<span style="color:green;">In stock  </span>
                                        <div class="etsy-container" style="position:relative; z-index: 1;">
                                            <div class="view-on-woo-inventory" style="z-index: 1;">View on Woo</div>
                                            <span style="margin: 0 0.3em;">
                                                <div style="color:#94660c; z-index: 2;"></div>
                                            </span>
                                        </div>';
                                    }
                                } else {
                                    $woocommerce_inventory_data[] = $found_sku . ': <span style="color:red;">WooCommerce: Out of stock</span><div class="etsy-container" style="position:relative; z-index: 1;"><div class="view-on-woo-inventory" style="z-index: 1;">View on Woo</div><span style="margin: 0 0.3em;"><div style="color:#94660c; z-index: 2;"></div></span></div>';
                                }
                            } else {
                                $woocommerce_inventory_data[] = 'WooCommerce: Product not found';
                            }
                        } else {
                            $woocommerce_inventory_data[] = 'WooCommerce: SKU not found';
                        }
                        if ( $product_details ) {
                            $output .= '<br>' . implode( '<br>', $woocommerce_inventory_data );
                        }
                        return $output;
                    }
                    return 'N/A in WooCommerce';
                    break;
                case 'listing_id':
                    $option_val = get_option( 'etcpf_etsy_shops' );
                    if ( empty( $option_val ) ) {
                        $option_val = array();
                        $option_val['shop_name'] = get_option( 'etcpf_shop_name' );
                    }
                    if ( is_array( $option_val ) ) {
                        $shop_name = $option_val['shop_name'];
                    } else {
                        $shop_name = $option_val->shop_name;
                    }
                    if ( isset( $prepared_data->state ) ) {
                        $etsy_state = $prepared_data->state;
                    } else {
                        $etsy_state = $prepared_data->etsy_state;
                    }
                    if ( 'edit' === $etsy_state ) {
                        $prepared_data->state = 'inactive';
                    }
                    if ( isset( $item['item_id'] ) && $item['item_id'] != 0 ) {
                        $edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $item['item_id'] ) );
                        return '<div class="etsy-container" style="position:relative; z-index: 1;"><a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" class="view-on-etsy" style="z-index: 1;">View on Etsy</a><span style="margin: 0 0.3em;"></span><div class="etsy-container" style="position:relative; z-index: 1;"><a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a><span style="margin: 0 0.3em;"><a href="' . $edit_post_link . '" target="_blank" style="color:#94660c; z-index: 2;"></a></span></div></div>';
                    }
                    return '<div class="etsy-container" style="position:relative; z-index: 1;"><a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" class="view-on-etsy" style="z-index: 1;">View on Etsy</a><span style="margin: 0 0.3em;"></span></div>';
                    break;
                case 'price':
                    if ( isset( $prepared_data->has_variations ) ) {
                        $variation_check = $prepared_data->has_variations;
                        if ( !$variation_check ) {
                            $variations = '0';
                        } else {
                            $variations = '1';
                        }
                    } else {
                        $variations = $prepared_data->has_variation;
                    }
                    if ( $item && isset( $item ) ) {
                        if ( is_array( $item ) ) {
                            $variation_data = json_decode( $item['variation_upload_result'] );
                        } else {
                            $variation_data = json_decode( $item->variation_upload_result );
                        }
                        if ( isset( $variation_data->products ) && is_array( $variation_data->products ) ) {
                            $variation_data = $variation_data->products;
                        }
                        if ( isset( $variation_data ) && is_array( $variation_data ) ) {
                            $result = array_map( function ( $product ) {
                                $offerings = $product->offerings;
                                $price_info_data = $offerings[0];
                                $price_info = $price_info_data->price;
                                $amount = $price_info->amount / $price_info->divisor;
                                $currency_code = $price_info->currency_code;
                                return array(
                                    'amount'        => $amount,
                                    'currency_code' => $currency_code,
                                );
                            }, $variation_data );
                        } else {
                            $result = 0;
                        }
                    } else {
                        $result = 0;
                    }
                    if ( $result !== 0 ) {
                        $amount = array_map( function ( $item ) {
                            return $item['amount'];
                        }, $result );
                        $currency_code = array_map( function ( $item ) {
                            return $item['currency_code'];
                        }, $result );
                        $min_amount = min( $amount );
                        $max_amount = max( $amount );
                        $currency_code = array_unique( $currency_code );
                        if ( '0' !== $variations ) {
                            $price_html = "{$currency_code[0]} {$min_amount} - {$currency_code[0]} {$max_amount}";
                        } else {
                            $price_html = "{$currency_code[0]} {$min_amount}";
                        }
                        return $price_html;
                    } else {
                        return 'Something went wrong on Upload. Please check remarks and update product.';
                    }
                    break;
                case 'upload_result':
                    if ( isset( $item['item_id'] ) && $item['item_id'] != 0 ) {
                        $edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $item['item_id'] ) );
                        return '<div class="etsy-container" style="position:relative; z-index: 1;"><a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a><span style="margin: 0 0.3em;"><a href="' . $edit_post_link . '" target="_blank" style="color:#94660c; z-index: 2;"></a></span></div>';
                    }
                    return 'Not Linked';
                    break;
                case 'variation_imported':
                    $get_columns = $this->get_columns();
                    $count_columns = count( $get_columns );
                    if ( is_array( $item ) ) {
                        $has_variation = $item['has_variation'];
                        $variation_result = $item['variation_upload_result'];
                        $listing_id = $item['listing_id'];
                        $item_id = $item['item_id'];
                    } else {
                        $has_variation = $item->has_variation;
                        $variation_result = $item->variation_upload_result;
                        $listing_id = $item->listing_id;
                        $item_id = $item->item_id;
                    }
                    if ( $variation_result && $variation_result !== null && 1 == $has_variation ) {
                        if ( json_decode( $variation_result ) ) {
                            $variation_count = json_decode( $variation_result );
                            if ( is_object( $variation_count ) ) {
                                $test = 1;
                                $variation_count = $variation_count->products;
                            }
                            $count = ( isset( $variation_count ) ? count( $variation_count ) : '' );
                            $found_skus_string = implode( ',', $item['found_skus'] );
                            $option_val = get_option( 'etcpf_etsy_shops' );
                            $variation = ( isset( $count ) ? '<img src="' . ETCPF_URL . 'images/down1.png" id="variation-drop-' . $listing_id . '" onclick="etcpf_peekListingVariationsEtsySKU(\'' . $listing_id . '\', \'' . $found_skus_string . '\', ' . $count_columns . ');" alt="down" style="max-height:16px; position:absolute; top:50%; cursor: pointer; right:22px; margin-top:-9px;" />' . etcpf_get_gif_loader(
                                'etcpf_gif_loader',
                                array(
                                    'max-height' => '25px',
                                ),
                                false,
                                false,
                                'ripple.gif',
                                'etcpf-gif-loader-' . $item_id
                            ) : $variation_result );
                        } else {
                            $variation = '<p style="color: #f00;"><b>Variation upload failed:</b><br/>' . $variation_result . '</p>';
                        }
                        return $variation;
                    }
                    return '';
                    break;
                default:
                    return print_r( $item, true );
            }
        } else {
            return 'No Data Found.';
        }
    }

    function get_etsy_inventory( $found_sku, $variation_data ) {
        $variation_json = json_decode( $variation_data['variation_upload_result'] );
        if ( isset( $variation_json->products ) ) {
            $variation_json = $variation_json->products;
        }
        $quantities = array_map( function ( $product ) use($found_sku) {
            if ( isset( $product->sku ) && $product->sku === $found_sku ) {
                $offerings = $product->offerings;
                $price_info_data = $offerings[0];
                return $price_info_data->quantity;
            }
            return false;
        }, $variation_json );
        $quantities = array_filter( $quantities );
        // Remove false values.
        return ( !empty( $quantities ) ? array_shift( $quantities ) : false );
    }

    function etcpf_showDetails( $message, $id ) {
        $action['view details'] = "<a href='" . admin_url() . 'admin.php?page=etsy-export-feed-upload&cmd=variationdetail&id=' . $id . "'>Update<a>";
        $always_visible = true;
        return sprintf( 
            '%1$s %2$s',
            /*$1%s*/
            $message,
            /*$2%s*/
            $this->row_actions( $action, $always_visible )
         );
        // return sprintf('<a href="%s" target="_blank">View details</a>', '?page=amwscpf-feed-orders&action=createorder&post='. $id);
    }

    function etcpf_column_title( $item ) {
        // $shop_id = get_option('etcpf_shop_id');
        // $shop = get_option('etcpf_etsy_shops');
        // $shop_name = $shop[$shop_id]->shop_name;
        $shop = get_option( 'etcpf_etsy_shops' );
        if ( $shop ) {
            foreach ( $shop as $shop_detail ) {
                $shop_name = $shop_detail->shop_name;
            }
        }
        $data = json_decode( $item['prepared_data'] );
        // Build row actions
        if ( isset( $data ) ) {
            if ( $data->state == 'active' ) {
                $actions['view'] = sprintf( '<a target="_blank" href="https://www.etsy.com/listing/%d">View Listing</a>', $item['listing_id'] );
            } else {
                $actions[' view'] = sprintf(
                    '<a target="_blank" href="https://www.etsy.com/your/shops/%s/listing-editor/edit/state:%s,sort:update_date,stats:true/%d">View Listing</a>',
                    $shop_name,
                    $data->state,
                    $item['listing_id']
                );
            }
        }
        $actions['delete'] = sprintf(
            '<a href="?page=%s&action=%s&id=%d">Delete From Etsy</a>',
            ( isset( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '' ),
            'delete_from_etsy',
            $item['id']
        );
        /*$actions['edit'] = sprintf('<a target="" href="?page=%s&action=%s&id=%d">Edit</a>', $_REQUEST['page'], 'edit', $item['id']);*/
        if ( isset( $data ) ) {
            if ( $data->state == 'draft' || $data->state == 'inactive' ) {
                $actions['state'] = sprintf(
                    '<a class="activate_in_etsy" href="?page=%s&action=%s&id=%d">Make Active in Etsy</a>',
                    ( isset( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '' ),
                    'state_change',
                    $item['id']
                );
            }
            /**
             * if ($data->state == 'active')
             * $actions['state'] = sprintf('<a class="inactive_etsy" href="?page=%s&action=%s&id=%d">Make Inactive in Etsy</a>', $_REQUEST['page'], 'state_inactive', $item['id']);
             */
            if ( null == $item['listing_id'] ) {
                $actions['msg'] = sprintf( '<br><span style="color:red">%s</span>', $item['upload_result'] );
            }
            $title = $data->title;
        } else {
            $title = "<p style='color:red;'>It seems that product didn't uploaded on etsy.Please select all and delete and then reupload.</p>";
            $actions[] = null;
        }
        // Return the title contents
        return sprintf(
            '%1$s <span style="color:silver">(id:%2$s)</span>%3$s',
            /*$1%s*/
            $title,
            /*$2%s*/
            $item['id'],
            /*$3%s*/
            $this->row_actions( $actions, true )
        );
    }

    function etcpf_column_cb( $item ) {
        return sprintf( 
            '<input type="checkbox" name="%1$s[]" value="%2$s" />',
            /*$1%s*/
            $this->_args['singular'],
            // Let's simply repurpose the table's singular label ("movie")
            /*$2%s*/
            $item['id']
         );
    }

    function get_columns() {
        $columns = array(
            'variation_imported' => '',
            'imported_title_sku' => 'Etsy Product',
            'sku'                => 'Linked WooCommerce SKU',
            'quantity'           => 'Linked Inventory',
        );
        return $columns;
    }

    function etcpf_get_bulk_actions() {
        $actions = array(
            'delete'           => 'delete from database',
            'delete_from_etsy' => 'delete from etsy',
            'make_all_active'  => 'Make All Active In Etsy',
        );
        return $actions;
    }

    function etcpf_process_bulk_action() {
        global $wpdb;
        $etsy = new ETCPF_Etsy();
        $etsyUploader = new ETCPF_EtsyUpload();
        $tbl = $wpdb->prefix . 'etcpf_listings';
        $action = $this->current_action();
        $allowed_actions = array(
            'delete',
            'edit',
            'state_change',
            'delete_from_etsy',
            'state_inactive',
            'make_all_active'
        );
        if ( !in_array( $action, $allowed_actions ) ) {
            return;
        }
        // security check
        if ( isset( $_REQUEST['_wpnonce'] ) ) {
            check_admin_referer( 'bulk-products' );
        }
        if ( $this->current_action() ) {
            if ( isset( $_REQUEST['id'] ) ) {
                $ids = array(( isset( $_REQUEST['id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['id'] ) ) : '' ));
            } else {
                $ids = ( isset( $_REQUEST['product'] ) ? ( is_array( $_REQUEST['product'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['product'] ) ) : sanitize_text_field( wp_unslash( $_REQUEST['product'] ) ) ) : null );
            }
            $action = $this->current_action();
            switch ( $action ) {
                case 'delete':
                case 'delete_from_etsy':
                    if ( !empty( $ids ) ) {
                        foreach ( $ids as $key => $id ) {
                            $listing_id = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM {$tbl} WHERE id = %d", array($id) ) );
                            $msg = 'd';
                            if ( $action == 'delete_from_etsy' && $listing_id ) {
                                $etsy->deleteFromEtsy( $listing_id );
                                $msg = 'de';
                            }
                            $delete = $wpdb->delete( $tbl, array(
                                'id' => $id,
                            ) );
                        }
                    } else {
                        $msg = 'Items Not Selected';
                    }
                    $url = admin_url( 'admin.php?page=etsy-export-feed-upload&msg=' . $msg );
                    echo '<script type="text/javascript">window.location.href = "' . esc_url( $url ) . '"</script>';
                    exit;
                    break;
                case 'edit':
                    $id = sanitize_text_field( wp_unslash( $_REQUEST['id'] ) );
                    $item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tbl} WHERE id = %d", array($id) ) );
                    echo wp_kses( $etsy->view( 'listing_edit_page', array(
                        'item' => $item,
                    ) ), etcpf_kses_criteria() );
                    exit;
                    break;
                case 'state_change':
                    $msg = 'Failed';
                    $id = sanitize_text_field( wp_unslash( $_REQUEST['id'] ) );
                    $params = array(
                        'state' => 'active',
                    );
                    $data = $etsyUploader->prepare_the_list_by_id( $id, $params );
                    $result = $etsyUploader->EtsyUploadById( (array) $data, true );
                    if ( isset( $result['status'] ) && $result['status'] == 'CONTINUE' ) {
                        $etsyUploader->logUploadResult( $data, $result['listing_id'] );
                        $title = $result['data']['title'];
                        $msg = 'e';
                    } else {
                        $title = 'Failed';
                        $msg = 'b';
                    }
                    /*
                    					$listing = $etsyUploader->get_submitted_listing_by_id($id);
                    					if ($listing) {
                    						$data = maybe_unserialize($listing->upload_result);
                    
                    					} else {
                    						$msg = 'b';
                    						$data = new stdClass();
                    						$data->title = 'n/a';
                    					}*/
                    $url = admin_url( 'admin.php?page=etsy-export-feed-upload&msg=' . esc_html( $msg ) . '&title=' . $title );
                    echo '<script type="text/javascript">window.location.href = "' . esc_url( $url ) . '"</script>';
                    exit;
                    break;
                case 'state_inactive':
                    $id = sanitize_text_field( wp_unslash( $_REQUEST['id'] ) );
                    $params = array(
                        'state' => 'inactive',
                    );
                    $etsyUploader->prepare_the_list_by_id( $id, $params );
                    $etsyUploader->submit_listing_to_etsy(
                        null,
                        null,
                        null,
                        null
                    );
                    $listing = $etsyUploader->get_submitted_listing_by_id( $id );
                    if ( $listing ) {
                        $data = maybe_unserialize( $listing->upload_result );
                        $msg = 'f';
                    } else {
                        $msg = 'b';
                        $data = new stdClass();
                        $data->title = 'n/a';
                    }
                    $url = admin_url( 'admin.php?page=etsy-export-feed-upload&msg=' . esc_html( $msg ) . '&title=' . $data->title );
                    echo '<script type="text/javascript">window.location.href = "' . esc_url( $url ) . '"</script>';
                    exit;
                    break;
                case 'make_all_active':
                    $data = new stdClass();
                    if ( is_array( $ids ) && count( $ids ) > 0 ) {
                        foreach ( $ids as $id ) {
                            $params = array(
                                'state' => 'active',
                            );
                            /**==========================================================================
                             * $etsyUploader->prepare_the_list_by_id($id, $params);
                             * $listing = $etsyUploader->get_submitted_listing_by_id($id);
                             * if ($listing) {
                             * $data = maybe_unserialize($listing->upload_result);
                             * $msg = 'g';
                             * } else {
                             * $msg = 'b';
                             * $data->title = 'n/a';
                             * }
                             * ===========================================================================*/
                            $transaction = $etsyUploader->update_listing_by_id( $id, $params );
                            $msg = $transaction['message'];
                            $data->title = $transaction['listing_id'];
                            sleep( 1 );
                        }
                    } else {
                        $msg = 'np';
                        $data->title = 'N/A';
                    }
                    $url = admin_url( 'admin.php?page=etsy-export-feed-upload&msg=' . $msg . '&title=' . $data->title );
                    wp_redirect( $url );
                    exit;
                    // echo '<script type="text/javascript">window.location.href = "' . $url . '"</script>';
                    break;
            }
        }
    }

    function etcpf_perform_export( $post_id ) {
        return true;
    }

    function etcpf_prepare_items() {
        global $wpdb;
        // Check user's plan
        if ( function_exists( 'efwpte_fs' ) ) {
            $fs = efwpte_fs();
        } else {
            global $efwpte_fs;
            $fs = $efwpte_fs;
        }
        // Set per_page based on plan
        if ( !$fs->is_paying__premium_only() && !$fs->is_trial() ) {
            $per_page = 20;
            // Free plan
        } elseif ( !$fs->is_paying__premium_only() && $fs->is_trial() ) {
            $per_page = 50;
            // Trial plan
        } else {
            $per_page = 20;
            // Premium plan: fetch all records
        }
        $columns = $this->get_columns();
        $hidden = array();
        $sortable = array();
        $this->_column_headers = array($columns, $hidden, $sortable);
        $this->etcpf_process_bulk_action();
        $data = $this->etcpf_get_items();
        if ( isset( $_REQUEST['orderby'] ) ) {
            usort( $data, 'etcpf_usort_reorder' );
        }
        $current_page = $this->get_pagenum();
        $total_items = $data['count'];
        // $data['result'] = array_slice($data, (($current_page - 1) * $per_page), $per_page);
        $total_items = count( $data['result'] );
        update_option( 'linked_sku_value_count', $total_items );
        $this->items = $data['result'];
        $this->set_pagination_args( array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ( $per_page > 0 ? ceil( $total_items / $per_page ) : 1 ),
        ) );
    }

    function etcpf_add_tabs() {
        ?>
		<h2 class="nav-tab-wrapper">
			<?php 
        $tab_ = ( isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '' );
        global $wpdb;
        $listings_table = $wpdb->prefix . 'etcpf_listings';
        $need_attention_product_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = %d", 3 ) );
        $uploaded_listing_product_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = 2 AND feed_id <> 0" );
        $imported_from_etsy = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$listings_table} WHERE (is_reverse_synced = %d OR uploaded = 2 OR uploaded = 3) AND is_deleted <> 1 ", 1 ) );
        $imported_woo = get_option( 'imported_to_woocommerce' );
        $not_linked = get_option( 'not_linked_product' );
        $synced_from_etsy = get_option( 'linked_product_count' );
        $linked_sku = get_option( 'linked_sku_value_count' );
        $need_attention_product_count = (int) $need_attention_product_count;
        $uploaded_listing_product_count = (int) $uploaded_listing_product_count;
        if ( isset( $_GET['_wp_http_referer'] ) ) {
            $referrer_ = ( isset( $_GET['_wp_http_referer'] ) ? sanitize_text_field( wp_unslash( $_GET['_wp_http_referer'] ) ) : '' );
            $urlParts = parse_url( $referrer_ );
            $queryString = ( isset( $urlParts['query'] ) ? $urlParts['query'] : '' );
            parse_str( $queryString, $queryParams );
            $tabValue = ( isset( $queryParams['tab'] ) ? $queryParams['tab'] : null );
        }
        if ( isset( $tabValue ) && !empty( $tabValue ) ) {
            if ( $tabValue === 'need_attention' ) {
                $value = 'need_attention';
            } elseif ( $tabValue === 'synced_etsy' ) {
                $value = 'synced_etsy';
            } elseif ( $tabValue === 'imported_etsy' ) {
                $value = 'imported_etsy';
            } elseif ( $tabValue === 'uploaded_listings' ) {
                $value = 'uploaded_listings';
            } elseif ( $tabValue === 'synced_sku' ) {
                $value = 'synced_sku';
            } elseif ( $tabValue === 'imported_woo' ) {
                $value = 'imported_woo';
            } elseif ( $tabValue === 'not_linked' ) {
                $value = 'not_linked';
            } else {
                $value = 'imported_etsy';
            }
        } elseif ( empty( $tab_ ) && empty( $tabValue ) ) {
            if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
                $referrer_ = ( isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '' );
                $urlParts = parse_url( $referrer_ );
                $queryString = ( isset( $urlParts['query'] ) ? $urlParts['query'] : '' );
                parse_str( $queryString, $queryParams );
                $pattern = '/tab([^&]+)/';
                $check = $queryParams['_wp_http_referer'];
                // Check if the pattern matches in the URL string
                if ( preg_match( $pattern, $check, $matches ) ) {
                    // Get the value of the "tab" parameter
                    $value = $matches[1];
                } else {
                    $value = '';
                }
            }
        } elseif ( $tab_ == 'need_attention' ) {
            $value = 'need_attention';
        } elseif ( $tab_ == 'imported_etsy' ) {
            $value = 'imported_etsy';
        } elseif ( $tab_ == 'synced_etsy' ) {
            $value = 'synced_etsy';
        } elseif ( $tab_ == 'synced_sku' ) {
            $value = 'synced_sku';
        } elseif ( $tab_ == 'imported_woo' ) {
            $value = 'imported_woo';
        } elseif ( $tab_ == 'not_linked' ) {
            $value = 'not_linked';
        } else {
            $value = 'imported_etsy';
        }
        ?>

			<a class="nav-tab
				<?php 
        echo ( isset( $value ) && $value === 'imported_etsy' ? 'nav-tab-active' : '' );
        ?>
				" href="
				<?php 
        echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=imported_etsy' ) );
        ?>
				" id="imported-product-tab">
				All Products (<?php 
        echo $imported_from_etsy;
        ?>)
			</a>
			<a class="nav-tab
				<?php 
        echo ( isset( $value ) && $value === 'synced_etsy' ? 'nav-tab-active' : '' );
        ?>
				" href="
				<?php 
        echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=synced_etsy' ) );
        ?>
				" id="synced-product-tab">
				Linked Products (<?php 
        echo $synced_from_etsy;
        ?>)
			</a>
			<a class="nav-tab
				<?php 
        echo ( isset( $value ) && $value === 'synced_sku' ? 'nav-tab-active' : '' );
        ?>
				" href="
				<?php 
        echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=synced_sku' ) );
        ?>
				" id="synced-product-sku-tab">
				Linked SKU (<?php 
        echo $linked_sku;
        ?>)
			</a>
			<a class="nav-tab
				<?php 
        echo ( isset( $value ) && $value === 'imported_woo' ? 'nav-tab-active' : '' );
        ?>
				" href="
				<?php 
        echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=imported_woo' ) );
        ?>
				" id="synced-product-woo-tab">
				Imported to WooCommerce (<?php 
        echo $imported_woo;
        ?>)
			</a>
			<a class="nav-tab
				<?php 
        echo ( isset( $value ) && $value === 'not_linked' ? 'nav-tab-active' : '' );
        ?>
				" href="
				<?php 
        echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=not_linked' ) );
        ?>
				" id="not-linked-product-woo-tab">
				Not Imported (<?php 
        echo $not_linked;
        ?>)
			</a>	
			<a class="nav-tab
				<?php 
        echo ( isset( $value ) && $value === 'need_attention' ? 'nav-tab-active' : '' );
        ?>
				" href="
				<?php 
        echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=need_attention' ) );
        ?>
				" id="need-attention-tab" style="color:red;">
				Needs Attention (<?php 
        echo $need_attention_product_count;
        ?>)
			</a>
		</h2>

		<div id="tab2" class="etcpf-tab-content" style="<?php 
        echo ( isset( $value ) && $value === 'need_attention' ? 'display:block;' : 'display:none;' );
        ?>">
		</div>

		<div id="tab3" class="etcpf-tab-content" style="<?php 
        echo ( isset( $_GET['tab'] ) && $_GET['tab'] === 'imported_etsy' ? 'display:block;' : 'display:none;' );
        ?>">
		</div>
		<div id="tab4" class="etcpf-tab-content" style="<?php 
        echo ( isset( $_GET['tab'] ) && $_GET['tab'] === 'synced_etsy' ? 'display:block;' : 'display:none;' );
        ?>">
		</div>
		<div id="tab5" class="etcpf-tab-content" style="<?php 
        echo ( isset( $_GET['tab'] ) && $_GET['tab'] === 'synced_sku' ? 'display:block;' : 'display:none;' );
        ?>">
		</div>
		<div id="tab6" class="etcpf-tab-content" style="<?php 
        echo ( isset( $_GET['tab'] ) && $_GET['tab'] === 'imported_woo' ? 'display:block;' : 'display:none;' );
        ?>">
		</div>
		<div id="tab7" class="etcpf-tab-content" style="<?php 
        echo ( isset( $_GET['tab'] ) && $_GET['tab'] === 'not_linked' ? 'display:block;' : 'display:none;' );
        ?>">
		</div>

		<script>
			// Use window.onload to ensure the page has fully loaded
			window.onload = function () {
				var tabs = document.querySelectorAll('.nav-tab');
				var tabContents = document.querySelectorAll('.etcpf-tab-content');

				tabs.forEach(function (tab, index) {
					tab.addEventListener('click', function (event) {
						// Prevent the default behavior to stop the link from being immediately followed
						event.preventDefault();

						// Open the link
						var href = tab.getAttribute('href');
						window.location.href = href;

						// Update active status after a short delay to allow the link to be loaded
						setTimeout(function () {
							tabs.forEach(function (t) {
								t.classList.remove('nav-tab-active');
							});

							tab.classList.add('nav-tab-active');

							tabContents.forEach(function (content) {
								content.style.display = 'none';
							});

							tabContents[index].style.display = 'block';
						}, 5000); // Adjust the delay if needed
					});
				});
			};
		</script>
		<?php 
    }

    function etcpf_render_table( $tableId ) {
        switch ( $tableId ) {
            case 'synced_sku':
                $this->display();
                break;
        }
    }

    function etcpf_get_items() {
        global $wpdb;
        // Build cache key
        $cache_key = $this->etcpf_get_detailed_cache_key();
        // Try to get cached data
        $cached_data = wp_cache_get( $cache_key, $this->cache_group );
        // Set pagination
        $per_page = 20;
        $page = $this->get_pagenum();
        $offset = ($page - 1) * $per_page;
        // Build and execute query
        $query = $this->etcpf_build_optimized_query( $per_page, $offset );
        try {
            // Execute main query
            $results = $wpdb->get_results( $query, ARRAY_A );
            $total_items = $wpdb->get_var( "SELECT FOUND_ROWS()" );
            update_option( 'linked_sku_value_count', $total_items );
            // Process results
            $processed_results = $this->etcpf_process_query_results( $results );
            // Prepare new data structure
            $new_data = [
                'result'    => $processed_results,
                'count'     => $total_items,
                'timestamp' => time(),
            ];
            // If we have cached data, compare results
            if ( false !== $cached_data ) {
                // Compare only the relevant data (excluding timestamp)
                if ( $this->etcpf_compare_result_sets(
                    $cached_data['result'],
                    $cached_data['count'],
                    $new_data['result'],
                    $new_data['count']
                ) ) {
                    // Results are the same, return cached data
                    return $cached_data;
                }
            }
            // Results are different or no cache exists, store new data
            wp_cache_set(
                $cache_key,
                $new_data,
                $this->cache_group,
                $this->cache_time
            );
            set_transient( $cache_key, $new_data, $this->cache_time );
            return $new_data;
        } catch ( Exception $e ) {
            error_log( 'ETCPF Query Error: ' . $e->getMessage() );
            return [
                'result' => [],
                'count'  => 0,
            ];
        }
    }

    /**
     * Compare two result sets efficiently
     *
     * @param array $old_results The cached results
     * @param array $new_results The new results
     * @return boolean True if results are the same, false if different
     */
    private function etcpf_compare_result_sets(
        $old_results,
        $old_count,
        $new_results,
        $new_count
    ) {
        // Quick checks first
        if ( (int) $old_count !== (int) $new_count ) {
            return false;
        }
        // Create comparison arrays with only relevant fields
        $old_comparable = $this->etcpf_prepare_for_comparison( $old_results );
        $new_comparable = $this->etcpf_prepare_for_comparison( $new_results );
        // Compare serialized versions for exact match
        return md5( serialize( $old_comparable ) ) === md5( serialize( $new_comparable ) );
    }

    /**
     * Prepare result set for comparison by removing dynamic fields
     *
     * @param array $results The result set to prepare
     * @return array Prepared results for comparison
     */
    private function etcpf_prepare_for_comparison( $results ) {
        $comparable = [];
        foreach ( $results as $item ) {
            // Remove dynamic fields that shouldn't trigger cache invalidation
            $clean_item = array_diff_key( $item, array_flip( ['timestamp', 'cache_time', 'last_updated'] ) );
            // Sort arrays to ensure consistent comparison
            if ( isset( $clean_item['found_skus'] ) && is_array( $clean_item['found_skus'] ) ) {
                sort( $clean_item['found_skus'] );
            }
            // Add to comparable array using listing_id as key for consistent ordering
            $comparable[$item['listing_id']] = $clean_item;
        }
        // Sort by listing_id for consistent comparison
        ksort( $comparable );
        return $comparable;
    }

    /**
     * Get cache key with version to handle schema changes
     */
    private function etcpf_get_detailed_cache_key() {
        $args = [
            'page'           => $this->get_pagenum(),
            'search'         => $_REQUEST['s'] ?? '',
            'orderby'        => $_REQUEST['orderby'] ?? '',
            'order'          => $_REQUEST['order'] ?? '',
            'per_page'       => 20,
            'schema_version' => '1.0',
        ];
        return 'etcpf_sku_' . md5( serialize( $args ) );
    }

    private function etcpf_build_optimized_query( $per_page, $offset ) {
        global $wpdb;
        $where_clauses = ["l.item_id = 0"];
        $params = [];
        // Add search conditions if present
        if ( !empty( $_REQUEST['s'] ) ) {
            $search = sanitize_text_field( $_REQUEST['s'] );
            $where_clauses[] = "(\n\t\t\t\tl.sku LIKE %s OR\n\t\t\t\tl.title LIKE %s\n\t\t\t)";
            $params = array_merge( $params, ['%' . $wpdb->esc_like( $search ) . '%', '%' . $wpdb->esc_like( $search ) . '%'] );
        }
        // Build the query that checks both simple products and variations
        $query = $wpdb->prepare( "\n\t\t\tSELECT SQL_CALC_FOUND_ROWS\n\t\t\t\tl.*,\n\t\t\t\tGROUP_CONCAT(DISTINCT pm.meta_value SEPARATOR ',') as found_skus\n\t\t\tFROM {$wpdb->prefix}etcpf_listings l\n\t\t\t/* Convert LEFT JOIN to INNER JOIN since we filter on pm.post_id */\n\t\t\tINNER JOIN (\n\t\t\t\t/* Combine queries with UNION ALL instead of UNION to avoid duplicate elimination */\n\t\t\t\tSELECT p.ID as post_id, pm.meta_value\n\t\t\t\tFROM {$wpdb->postmeta} pm\n\t\t\t\t/* Use indexed join */\n\t\t\t\tINNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'product' AND p.post_status != 'trash'\n\t\t\t\tWHERE pm.meta_key = '_sku'\n\n\t\t\t\tUNION ALL\n\n\t\t\t\tSELECT p.post_parent as post_id, pm.meta_value\n\t\t\t\tFROM {$wpdb->postmeta} pm\n\t\t\t\t/* Use indexed join */\n\t\t\t\tINNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'product_variation' AND p.post_status != 'trash'\n\t\t\t\tWHERE pm.meta_key = '_sku'\n\t\t\t) pm ON (\n\t\t\t\t/* Avoid LIKE and functions in join conditions where possible */\n\t\t\t\tl.sku = pm.meta_value OR\n\t\t\t\tl.sku LIKE CONCAT('%\"', pm.meta_value, '\"%') OR\n\t\t\t\tl.sku = CONCAT('[\"', pm.meta_value, '\"]')\n\t\t\t)\n\t\t\t/* Remove redundant join since post_id is already filtered in the subquery */\n\t\t\tWHERE " . implode( ' AND ', $where_clauses ) . "\n\t\t\tGROUP BY l.listing_id\n\t\t\t/* Add an ORDER BY clause if needed for consistent results */\n\t\t\tLIMIT %d OFFSET %d", array_merge( $params, [$per_page, $offset] ) );
        return $query;
    }

    private function etcpf_process_query_results( $results ) {
        if ( empty( $results ) ) {
            return [];
        }
        // Process in chunks to avoid memory issues
        $chunk_size = 50;
        $processed_results = [];
        foreach ( array_chunk( $results, $chunk_size ) as $chunk ) {
            foreach ( $chunk as $result ) {
                $processed_results[] = $this->etcpf_process_single_result( $result );
            }
            // Clear memory after each chunk
            gc_collect_cycles();
        }
        return $processed_results;
    }

    private function etcpf_process_single_result( $result ) {
        // Extract SKUs
        $result['found_skus'] = array_filter( explode( ',', $result['found_skus'] ?? '' ) );
        // Process variation data if present
        if ( !empty( $result['variation_upload_result'] ) ) {
            $result['variations'] = $this->etcpf_process_variations( $result['variation_upload_result'] );
        }
        return $result;
    }

    private function etcpf_process_variations( $variation_data ) {
        // Early return if data is invalid
        if ( empty( $variation_data ) ) {
            return [];
        }
        try {
            // Decode JSON data
            $variations = json_decode( $variation_data, true );
            // Handle different variation data structures
            if ( isset( $variations['products'] ) ) {
                $variations = $variations['products'];
            } elseif ( !is_array( $variations ) ) {
                return [];
            }
            // Process each variation
            $processed_variations = array_map( function ( $variation ) {
                $processed = [
                    'sku'           => $variation['sku'] ?? '',
                    'quantity'      => 0,
                    'price'         => 0,
                    'currency_code' => '',
                ];
                // Process offerings if they exist
                if ( !empty( $variation['offerings'] ) && is_array( $variation['offerings'] ) ) {
                    $offering = reset( $variation['offerings'] );
                    // Get first offering
                    // Get quantity
                    $processed['quantity'] = $offering['quantity'] ?? 0;
                    // Process price
                    if ( !empty( $offering['price'] ) ) {
                        $price_info = $offering['price'];
                        $processed['price'] = ($price_info['amount'] ?? 0) / ($price_info['divisor'] ?? 1);
                        $processed['currency_code'] = $price_info['currency_code'] ?? '';
                    }
                }
                return $processed;
            }, $variations );
            return array_filter( $processed_variations );
            // Remove empty variations
        } catch ( Exception $e ) {
            error_log( 'Error processing variations: ' . $e->getMessage() );
            return [];
        }
    }

    public function etcpf_maybe_optimize_tables() {
        // Run optimization weekly
        $last_optimization = get_option( 'etcpf_last_table_optimization' );
        if ( !$last_optimization || time() - $last_optimization > WEEK_IN_SECONDS ) {
            global $wpdb;
            $wpdb->query( "OPTIMIZE TABLE {$wpdb->prefix}etcpf_listings" );
            update_option( 'etcpf_last_table_optimization', time() );
        }
    }

}
