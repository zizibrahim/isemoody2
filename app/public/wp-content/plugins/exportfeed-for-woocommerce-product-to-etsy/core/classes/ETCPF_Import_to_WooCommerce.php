<?php

require_once 'etsy-upload.php';
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( 'ETCPF_Import_to_WooCommerce' ) ) {
    class ETCPF_Import_to_WooCommerce {
        protected $shop_id;

        protected $api_key;

        protected $secret_key;

        protected $oauth_token;

        public function __construct() {
            $this->shop_id = get_option( 'etcpf_shop_id' );
            $this->api_key = get_option( 'etcpf_api_key' );
            $this->secret_key = get_option( 'etcpf_secret_key' );
            $this->oauth_token = get_option( 'etcpf_oauth_token' );
        }

        public function importToWooCommerce( $listing_id ) {
            try {
                global $wpdb;
                $listing_table = $wpdb->prefix . 'etcpf_listings';
                $product_row = $wpdb->get_row( "SELECT * FROM {$listing_table} WHERE listing_id = {$listing_id}" );
                $is_variation = $product_row->has_variation;
                $is_limit_reached = $this->check_if_limit_reached();
                if ( !$is_limit_reached ) {
                    if ( '0' === $is_variation ) {
                        $handle_single_product_import = $this->handleSingleProductImport( $product_row );
                        return $handle_single_product_import;
                    } else {
                        $handle_variation_product_import = $this->handleVariationProductImport( $product_row );
                        return $handle_variation_product_import;
                    }
                } else {
                    global $wpdb;
                    $table = $wpdb->prefix . 'etcpf_listings';
                    $data = array(
                        'error_message' => 'Etsy Sync: Your Product Import Limit have been reached. Please upgrade to Premium version for unlimited Imports of Etsy Product to WooCommerce.',
                    );
                    $wpdb->update( $table, $data, array(
                        'listing_id' => $product_row->listing_id,
                    ) );
                    return array(
                        'status'  => 'CONTINUE',
                        'success' => false,
                        'message' => 'Product Import Limit Reached',
                    );
                }
            } catch ( \Exception $e ) {
                return array(
                    'status'  => 'CONTINUE',
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        public function deleteFromWooCommerce( $item_id, $listing_id ) {
            try {
                if ( !function_exists( 'wc_get_product' ) ) {
                    return array(
                        'success' => false,
                        'message' => "delete function doesn't exist",
                    );
                }
                $product = wc_get_product( $item_id );
                if ( $product ) {
                    global $wpdb;
                    wp_delete_post( $item_id, false );
                    return array(
                        'success' => true,
                        'message' => 'Deleted Successfully',
                    );
                } else {
                    return array(
                        'success' => false,
                        'message' => 'Product doesnt exist',
                    );
                }
            } catch ( \Exception $e ) {
                return array(
                    'success' => false,
                    'message' => 'There is problem deleting the product from WooCommerce. Please contact support for more help',
                );
            }
        }

        public function deleteFromEtsy( $listing_id ) {
            $delete_from_etsy = $this->delete_from_etsy( $listing_id );
            if ( $delete_from_etsy['success'] ) {
                $delete_data_from_db = $this->delete_from_db( $listing_id );
                if ( $delete_data_from_db['success'] ) {
                    return array(
                        'success' => true,
                        'message' => 'Product deleted successfully.',
                    );
                } else {
                    return array(
                        'success' => false,
                        'message' => 'Deletion Operation Failed',
                    );
                }
            } else {
                return array(
                    'succees' => false,
                    'message' => 'Etsy Deletion failed.',
                );
            }
        }

        protected function delete_from_db( $listing_id ) {
            global $wpdb;
            $listing_table = $wpdb->prefix . 'etcpf_listings';
            $data['is_deleted'] = 1;
            // Check if the product is linked or not, if linked then unlink it after deletion.
            $check_linked_status = $wpdb->get_var( $wpdb->prepare( "SELECT item_id FROM {$listing_table} WHERE listing_id = %s", array($listing_id) ) );
            if ( !empty( $check_linked_status ) ) {
                $data['item_id'] = 0;
                $data['is_linked'] = 0;
            }
            $delete_from_db = $wpdb->update( $listing_table, $data, array(
                'listing_id' => $listing_id,
            ) );
            if ( $delete_from_db ) {
                return array(
                    'success' => true,
                    'message' => 'Product deleted Successfully',
                );
            } else {
                return array(
                    'success' => false,
                    'message' => 'There is error deleting product from database',
                );
            }
        }

        protected function delete_from_etsy( $listing_id ) {
            $url = "https://openapi.etsy.com/v3/application/listings/{$listing_id}";
            try {
                $response = wp_remote_request( $url, array(
                    'timeout'     => 120,
                    'redirection' => 5,
                    'method'      => 'DELETE',
                    'blocking'    => true,
                    'headers'     => array(
                        'Content-Type'  => 'application/json',
                        'Expect'        => '',
                        'x-api-key'     => get_option( 'etcpf_api_key' ),
                        'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                    ),
                ) );
                $http_status = wp_remote_retrieve_response_code( $response );
                $response = wp_remote_retrieve_body( $response );
                // if ( false === $response ) {
                // throw new Exception( 'wp_remote_post_error', $http_status );
                // }
                if ( 204 == $http_status ) {
                    return array(
                        'success' => true,
                        'message' => $response,
                    );
                } else {
                    return array(
                        'success' => false,
                        'message' => $response,
                    );
                }
            } catch ( \Exception $e ) {
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function handleSingleProductImport( $etsy_product ) {
            try {
                $data_to_import = $this->uploadWooDataForSingle( $etsy_product );
                if ( $data_to_import['success'] ) {
                    $this->update_import_limit();
                    $add_attributes_to_product = $this->addAttributesToProduct( $data_to_import['product'], $etsy_product );
                    $update_db = $this->updateDatabaseForProduct( $data_to_import['data'], $data_to_import['listing_id'] );
                    if ( $update_db['success'] ) {
                        return array(
                            'success' => true,
                            'status'  => 'CONTINUE',
                            'message' => 'Imported Successfully',
                        );
                    } else {
                        return array(
                            'success' => true,
                            'status'  => 'CONTINUE',
                            'message' => 'Database Operation Failed',
                        );
                    }
                } else {
                    return array(
                        'success' => $data_to_import['success'],
                        'status'  => 'CONTINUE',
                        'message' => $data_to_import['message'] . 'Please re-upload the product.',
                    );
                }
            } catch ( \Exception $e ) {
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_listings';
                $data = array(
                    'error_message' => $e->getMessage(),
                );
                $wpdb->update( $table, $data, array(
                    'listing_id' => $etsy_product->listing_id,
                ) );
                return array(
                    'success' => false,
                    'status'  => 'CONTINUE',
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function check_if_limit_reached() {
            if ( function_exists( 'efwpte_fs' ) ) {
                $fs = efwpte_fs();
            } else {
                global $efwpte_fs;
                $fs = $efwpte_fs;
            }
            $woocommerce_product_import_count = get_option( 'etcpf_imported_to_woocommerce' );
            if ( !$woocommerce_product_import_count ) {
                add_option( 'etcpf_imported_to_woocommerce', 0 );
                $woocommerce_product_import_count = 0;
            }
            $woocommerce_product_import_limit = get_option( 'etsy_free_plan_product_import_limit' );
            $woocommerce_product_import_limit = ( $woocommerce_product_import_limit ? $woocommerce_product_import_limit : 20 );
            $product_import_limit = 20;
            if ( 'unlimited' !== $product_import_limit && $woocommerce_product_import_count >= 20 && !$fs->is_paying__premium_only() && !$fs->is_trial() || 'unlimited' !== $product_import_limit && $woocommerce_product_import_count >= 50 && !$fs->is_paying__premium_only() && $fs->is_trial() ) {
                return true;
            } else {
                return false;
            }
        }

        protected function update_import_limit() {
            $woocommerce_product_import_count = get_option( 'etcpf_imported_to_woocommerce' );
            if ( !$woocommerce_product_import_count ) {
                add_option( 'etcpf_imported_to_woocommerce', 0 );
                $woocommerce_product_import_count = 0;
            }
            $woocommerce_product_import_limit = get_option( 'etsy_free_plan_product_import_limit' );
            $woocommerce_product_import_limit = ( $woocommerce_product_import_limit ? $woocommerce_product_import_limit : 20 );
            update_option( 'etcpf_imported_to_woocommerce', intval( $woocommerce_product_import_count ) + 1 );
        }

        protected function handleVariationProductImport( $etsy_product ) {
            try {
                $data_to_import = $this->createVariableProduct( $etsy_product );
                if ( $data_to_import['success'] ) {
                    $add_attributes_to_product = $this->addAttributesToProduct( $data_to_import['product'], $etsy_product );
                    if ( $add_attributes_to_product['success'] ) {
                        $product_data = $data_to_import['product'];
                        $create_product_variation = $this->createProductVariation( $product_data->get_id(), $etsy_product );
                    } else {
                        return array(
                            'status'  => 'CONTINUE',
                            'success' => $add_attributes_to_product['success'],
                            'message' => $add_attributes_to_product['message'],
                        );
                    }
                    if ( $create_product_variation['success'] ) {
                        $this->update_import_limit();
                        $update_db = $this->updateDatabaseForProduct( $data_to_import['data'], $data_to_import['listing_id'] );
                        if ( $update_db['success'] ) {
                            return array(
                                'status'  => 'CONTINUE',
                                'success' => true,
                                'message' => 'Imported Successfully',
                            );
                        } else {
                            return array(
                                'status'  => 'CONTINUE',
                                'success' => false,
                                'message' => 'Database Operation Failed',
                            );
                        }
                    } else {
                        if ( $create_product_variation['message'] == "Duplicate SKU found" ) {
                            $data['error_message'] = "Invalid or duplicated SKU.";
                            $update_db = $this->updateDatabaseForProduct( $data, $data_to_import['listing_id'] );
                        }
                        wp_delete_post( $create_product_variation['item_id'], false );
                        return array(
                            'status'  => 'CONTINUE',
                            'success' => $create_product_variation['success'],
                            'message' => $create_product_variation['message'],
                        );
                    }
                } else {
                    return array(
                        'status'  => 'CONTINUE',
                        'success' => $data_to_import['success'],
                        'message' => $data_to_import['message'],
                    );
                }
            } catch ( \Exception $e ) {
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_listings';
                $data = array(
                    'error_message' => $e->getMessage(),
                );
                $wpdb->update( $table, $data, array(
                    'listing_id' => $etsy_product->listing_id,
                ) );
                return array(
                    'status'  => 'CONTINUE',
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function createVariableProduct( $etsy_product ) {
            global $wpdb;
            try {
                if ( isset( $etsy_product->upload_result ) ) {
                    $product = new WC_Product_Variable();
                    $title_etsy = $etsy_product->title;
                    $etsy_data = json_decode( $etsy_product->upload_result );
                    if ( null === $etsy_data ) {
                        $etsy_data = maybe_unserialize( $etsy_product->upload_result );
                    }
                    $inventory_data = json_decode( $etsy_product->variation_upload_result );
                    $description_etsy = $etsy_data->description;
                    // Prepare for Price.
                    $price_etsy = $etsy_data->price->amount / $etsy_data->price->divisor;
                    $conversion_rate_price = $this->after_conversion_rate( $price_etsy, $etsy_data );
                    $product_type = $etsy_data->listing_type;
                    if ( 'download' === $product_type ) {
                        $product->set_downloadable( true );
                    }
                    $tags_array = $etsy_data->tags;
                    $tag_ids = $this->createTagsInWooCommerce( $tags_array );
                    $product->set_tag_ids( $tag_ids );
                    // Shipping Dimensions.
                    $product_weight = ( isset( $etsy_data->item_weight ) && !empty( $etsy_data->item_weight ) ? $etsy_data->item_weight : 0 );
                    $product_length = ( isset( $etsy_data->item_length ) && !empty( $etsy_data->item_length ) ? $etsy_data->item_length : 0 );
                    $product_width = ( isset( $etsy_data->item_width ) && !empty( $etsy_data->item_width ) ? $etsy_data->item_width : 0 );
                    $product_height = ( isset( $etsy_data->item_height ) && !empty( $etsy_data->item_height ) ? $etsy_data->item_height : 0 );
                    // Inventory Data.
                    if ( isset( $inventory_data->products ) || is_array( $inventory_data ) && !empty( $inventory_data ) ) {
                        // Set Product Data.
                        $product->set_name( $title_etsy );
                        $product->set_description( $description_etsy );
                        $product->set_regular_price( $conversion_rate_price );
                        $product->set_weight( $product_weight );
                        $product->set_length( $product_length );
                        $product->set_width( $product_width );
                        $product->set_height( $product_height );
                        // Image.
                        // $etsy_upload       = new ETCPF_EtsyUpload();
                        $images_urls = array();
                        $gallery_image_ids = array();
                        $etsy_images = maybe_unserialize( $etsy_product->data );
                        // $images_from_etsy  = $etsy_upload->get_listing_images_from_etsy( $etsy_data->listing_id );
                        // $images            = $images_from_etsy->results;
                        if ( is_array( $etsy_images->images ) && !empty( $etsy_images->images ) ) {
                            foreach ( $etsy_images->images as $image ) {
                                $images_urls[] = $image->url_fullxfull;
                            }
                            $featured_image_url = array_shift( $images_urls );
                            $featured_image_id = $this->import_image_from_url( $featured_image_url );
                            $product->set_image_id( $featured_image_id );
                            foreach ( $images_urls as $gallery_image_url ) {
                                $gallery_image_ids[] = $this->import_image_from_url( $gallery_image_url );
                            }
                            $product->set_gallery_image_ids( $gallery_image_ids );
                        }
                        set_transient( 'etcpf_coming_from_product_import', true );
                        $product->save();
                        delete_transient( 'etcpf_coming_from_product_import' );
                        // After saving update the listing_id and set item_id and imported_to_woocommerce flag.
                        // 1. Get product id.
                        $product_id = $product->get_id();
                        $listing_id = $etsy_data->listing_id;
                        $imported_to_woocommerce = 1;
                        $data['item_id'] = $product_id;
                        $data['is_imported'] = $imported_to_woocommerce;
                        $data['is_linked'] = 1;
                        $data['error_message'] = null;
                        if ( $product ) {
                            return array(
                                'success'    => true,
                                'message'    => 'Product Created on WooCommerce Successfully',
                                'data'       => $data,
                                'product'    => $product,
                                'listing_id' => $listing_id,
                            );
                        } else {
                            return array(
                                'success' => false,
                                'message' => 'Failed to create Product on WooCommerce',
                            );
                        }
                    }
                } else {
                    return array(
                        'success' => false,
                        'message' => 'There was some error uploading product on Etsy',
                    );
                }
            } catch ( \Exception $e ) {
                if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
                    delete_transient( 'etcpf_coming_from_product_import' );
                }
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_listings';
                $data = array(
                    'error_message' => $e->getMessage(),
                );
                $update = $wpdb->update( $table, $data, array(
                    'listing_id' => $etsy_product->listing_id,
                ) );
                if ( $update === false ) {
                    error_log( 'DB update failed: ' . $wpdb->last_error );
                } elseif ( $update === 0 ) {
                    error_log( 'No rows updated. Listing ID may not exist.' . $etsy_product->listing_id );
                }
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function addAttributesToProduct( $product, $etsy_product ) {
            try {
                // 1. Set attributes.
                $attributes_data = array();
                $inventory_data = json_decode( $etsy_product->variation_upload_result );
                if ( isset( $inventory_data->products ) || is_array( $inventory_data ) && !empty( $inventory_data ) ) {
                    $attributes = ( isset( $inventory_data->products ) ? $inventory_data->products : $inventory_data );
                    $attribute_value_pair = array();
                    foreach ( $attributes as $attribute ) {
                        // Preapare key-value pair for attribute-value.
                        if ( !empty( $attribute->property_values ) && is_array( $attribute->property_values ) ) {
                            foreach ( $attribute->property_values as $attribute_pair ) {
                                $property_name = $attribute_pair->property_name;
                                $property_values = $attribute_pair->values;
                                // Initialize the property_name array if it doesn't exist.
                                if ( !isset( $attribute_value_pair[$property_name] ) ) {
                                    $attribute_value_pair[$property_name] = array();
                                }
                                // Append the new value(s) to the existing array.
                                $attribute_value_pair[$property_name] = array_merge( $attribute_value_pair[$property_name], (array) $property_values );
                                // Ensure unique values.
                                $attribute_value_pair[$property_name] = array_unique( $attribute_value_pair[$property_name] );
                            }
                        }
                    }
                    if ( !empty( $attribute_value_pair ) && is_array( $attribute_value_pair ) ) {
                        foreach ( $attribute_value_pair as $attr_key => $attr_value ) {
                            $attribute = new WC_Product_Attribute();
                            $attribute->set_name( $attr_key );
                            $attribute->set_options( $attr_value );
                            // Set options directly from the array of unique values.
                            $attribute->set_position( 0 );
                            $attribute->set_visible( 1 );
                            $attribute->set_variation( 1 );
                            $attributes_data[] = $attribute;
                        }
                        $product->set_attributes( $attributes_data );
                        set_transient( 'etcpf_coming_from_product_import', true );
                        $product->save();
                        delete_transient( 'etcpf_coming_from_product_import' );
                    }
                    return array(
                        'success' => true,
                        'message' => 'Attributes added successfully',
                    );
                } else {
                    return array(
                        'success' => false,
                        'message' => 'Etsy Variation not found',
                    );
                }
            } catch ( \Exception $e ) {
                if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
                    delete_transient( 'etcpf_coming_from_product_import' );
                }
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function createProductVariation( $item_id, $etsy_product ) {
            try {
                $inventory_data = json_decode( $etsy_product->variation_upload_result );
                if ( isset( $inventory_data->products ) || is_array( $inventory_data ) && !empty( $inventory_data ) ) {
                    $inventories = ( isset( $inventory_data->products ) ? $inventory_data->products : $inventory_data );
                    // Step 1: Gather SKUs with array_map to check uniqueness.
                    $skus = array_map( function ( $inventory ) {
                        return ( $inventory->sku ?: $this->generate_sku_variable( $inventory ) );
                    }, $inventories );
                    // Step 2: Check for duplicate SKUs
                    if ( count( $skus ) !== count( array_unique( $skus ) ) ) {
                        return array(
                            'success' => false,
                            'item_id' => $item_id,
                            'message' => "Duplicate SKU found",
                        );
                    }
                    $get_variation_image_data = $this->callVariationApi( $this->shop_id, $etsy_product->listing_id );
                    // Step 3: Process variations if no duplicate SKUs were found
                    $variation_data = array_map( function ( $inventory ) use($item_id, $etsy_product, $get_variation_image_data) {
                        $inventory_data = $inventory->offerings[0];
                        $sku = ( $inventory->sku ?: $this->generate_sku_variable( $inventory ) );
                        $etsy_quantity = $inventory_data->quantity;
                        $price_etsy = $inventory_data->price->amount / $inventory_data->price->divisor;
                        $conversion_rate_price = $this->after_conversion_rate( $price_etsy, $inventory_data );
                        $variation_attributes = $this->getVariationAttributes( $inventory->property_values );
                        // Only import image if not cached
                        $attachment_id = null;
                        $get_variation_image_ids = $this->getVariationImageIds( $etsy_product, $inventory, $get_variation_image_data );
                        if ( $get_variation_image_ids['success'] ) {
                            $get_image = $this->getImageByImageId( $etsy_product, $get_variation_image_ids );
                            if ( $get_image['success'] ) {
                                $image_data = json_decode( $get_image['response'] );
                                if ( $image_data && ($image_url = $image_data->url_fullxfull) ) {
                                    $attachment_id = $this->import_image_from_url( $image_url );
                                }
                            }
                        }
                        return [
                            'parent_id'      => $item_id,
                            'regular_price'  => $conversion_rate_price,
                            'sku'            => $sku,
                            'manage_stock'   => true,
                            'stock_quantity' => $etsy_quantity,
                            'attributes'     => $variation_attributes,
                            'image_id'       => $attachment_id,
                        ];
                    }, $inventories );
                    // Step 4: Batch creation of variations
                    foreach ( $variation_data as $data ) {
                        $variation = new WC_Product_Variation();
                        $variation->set_parent_id( $data['parent_id'] );
                        $variation->set_regular_price( $data['regular_price'] );
                        $variation->set_sku( $data['sku'] );
                        $variation->set_manage_stock( $data['manage_stock'] );
                        $variation->set_stock_quantity( $data['stock_quantity'] );
                        $variation->set_attributes( $data['attributes'] );
                        if ( $data['image_id'] ) {
                            $variation->set_image_id( $data['image_id'] );
                        }
                        set_transient( 'etcpf_coming_from_product_import', true );
                        $variation->save();
                        delete_transient( 'etcpf_coming_from_product_import' );
                    }
                    return array(
                        'success' => true,
                        'item_id' => $item_id,
                        'message' => 'Variation created successfully',
                    );
                } else {
                    return array(
                        'success' => false,
                        'item_id' => $item_id,
                        'message' => 'Inventory data not found',
                    );
                }
            } catch ( \Exception $e ) {
                if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
                    delete_transient( 'etcpf_coming_from_product_import' );
                }
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_listings';
                $data = array(
                    'error_message' => $e->getMessage(),
                );
                $wpdb->update( $table, $data, array(
                    'listing_id' => $etsy_product->listing_id,
                ) );
                return array(
                    'success' => false,
                    'item_id' => $item_id,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function getVariationAttributes( $property_values ) {
            $variation_attributes = array();
            foreach ( $property_values as $attribute_pair ) {
                $property_name = $attribute_pair->property_name;
                $property_values = $attribute_pair->values;
                // Ensure proper formatting of property values.
                $formatted_values = array_map( function ( $value ) {
                    return str_replace( '&quot;', '"', $value );
                    // Replace HTML entities with actual quotes
                }, $property_values );
                // Set the first formatted value as the attribute.
                $variation_attributes['attribute_' . sanitize_title( $property_name )] = $formatted_values[0];
            }
            return $variation_attributes;
        }

        protected function getImageByImageId( $etsy_product, $image_id ) {
            $etsy_data = json_decode( $etsy_product->upload_result );
            if ( null === $etsy_data ) {
                $etsy_data = maybe_unserialize( $etsy_product->upload_result );
            }
            $listing_id = $etsy_data->listing_id;
            if ( is_array( $image_id ) && isset( $image_id['success'] ) && $image_id['success'] == true ) {
                if ( isset( $image_id['listing_image_ids'] ) && is_array( $image_id['listing_image_ids'] ) && !empty( $image_id['listing_image_ids'] ) ) {
                    $image_id = $image_id['listing_image_ids'][0];
                    error_log( 'Image ID: ' . print_r( $image_id, true ) );
                    $url = "https://openapi.etsy.com/v3/application/listings/{$listing_id}/images/{$image_id}";
                    try {
                        $response = wp_remote_get( $url, array(
                            'timeout'     => 120,
                            'redirection' => 5,
                            'method'      => 'GET',
                            'blocking'    => true,
                            'headers'     => array(
                                'Content-Type'  => 'application/json',
                                'Expect'        => '',
                                'x-api-key'     => get_option( 'etcpf_api_key' ),
                                'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                            ),
                        ) );
                        $http_status = wp_remote_retrieve_response_code( $response );
                        $response = wp_remote_retrieve_body( $response );
                        if ( false === $response ) {
                            throw new Exception('wp_remote_get_error', $http_status);
                        }
                        if ( 200 != $http_status ) {
                            throw new Exception($response, $http_status);
                        }
                        if ( json_decode( $response ) ) {
                            return array(
                                'success'  => true,
                                'response' => $response,
                            );
                        }
                    } catch ( \Exception $e ) {
                        return array(
                            'success' => false,
                            'message' => $e->getMessage(),
                        );
                    }
                } else {
                    return array(
                        'success' => false,
                        'message' => 'No valid image IDs found',
                    );
                }
            } else {
                return array(
                    'success' => false,
                    'message' => 'Empty or invalid image ID',
                );
            }
        }

        protected function uploadWooDataForSingle( $data_from_db ) {
            global $wpdb;
            try {
                if ( isset( $data_from_db->upload_result ) ) {
                    $product = new WC_Product_Simple();
                    $title_etsy = $data_from_db->title;
                    $etsy_data = json_decode( $data_from_db->upload_result );
                    if ( null === $etsy_data ) {
                        $etsy_data = maybe_unserialize( $data_from_db->upload_result );
                    }
                    $inventory_data = json_decode( $data_from_db->variation_upload_result );
                    $description_etsy = $etsy_data->description;
                    // Prepare for Price.
                    $price_etsy = $etsy_data->price->amount / $etsy_data->price->divisor;
                    $conversion_rate_price = $this->after_conversion_rate( $price_etsy, $etsy_data );
                    $sku_etsy = $data_from_db->sku;
                    if ( empty( $sku_etsy ) ) {
                        $sku_etsy = $this->generate_sku_single( $etsy_data->listing_id );
                    }
                    $product_type = $etsy_data->listing_type;
                    if ( 'download' === $product_type ) {
                        $product->set_downloadable( true );
                    }
                    $tags_array = $etsy_data->tags;
                    $tag_ids = $this->createTagsInWooCommerce( $tags_array );
                    $product->set_tag_ids( $tag_ids );
                    // Shipping Dimensions.
                    $product_weight = ( isset( $etsy_data->item_weight ) && !empty( $etsy_data->item_weight ) ? $etsy_data->item_weight : 0 );
                    $product_length = ( isset( $etsy_data->item_length ) && !empty( $etsy_data->item_length ) ? $etsy_data->item_length : 0 );
                    $product_width = ( isset( $etsy_data->item_width ) && !empty( $etsy_data->item_width ) ? $etsy_data->item_width : 0 );
                    $product_height = ( isset( $etsy_data->item_height ) && !empty( $etsy_data->item_height ) ? $etsy_data->item_height : 0 );
                    // Inventory Data.
                    if ( isset( $inventory_data->products ) || is_array( $inventory_data ) && !empty( $inventory_data ) ) {
                        $inventories = ( isset( $inventory_data->products ) ? $inventory_data->products : $inventory_data );
                        foreach ( $inventories as $inventory ) {
                            $inventory_data = $inventory->offerings[0];
                            $etsy_quantity = $inventory_data->quantity;
                            $product->set_manage_stock( true );
                            $product->set_stock_quantity( $etsy_quantity );
                        }
                        // Set Product Data.
                        $product->set_name( $title_etsy );
                        $product->set_description( $description_etsy );
                        $product->set_regular_price( $conversion_rate_price );
                        $product->set_sku( $sku_etsy );
                        $product->set_weight( $product_weight );
                        $product->set_length( $product_length );
                        $product->set_width( $product_width );
                        $product->set_height( $product_height );
                        // Image.
                        $etsy_upload = new ETCPF_EtsyUpload();
                        $images_urls = array();
                        $gallery_image_ids = array();
                        // $images_from_etsy  = $etsy_upload->get_listing_images_from_etsy( $etsy_data->listing_id );
                        // $images            = $images_from_etsy->results;
                        $etsy_images = maybe_unserialize( $data_from_db->data );
                        // $images_from_etsy  = $etsy_upload->get_listing_images_from_etsy( $etsy_data->listing_id );
                        // $images            = $images_from_etsy->results;
                        if ( is_array( $etsy_images->images ) && !empty( $etsy_images->images ) ) {
                            foreach ( $etsy_images->images as $image ) {
                                $images_urls[] = $image->url_fullxfull;
                            }
                            $featured_image_url = array_shift( $images_urls );
                            $featured_image_id = $this->import_image_from_url( $featured_image_url );
                            $product->set_image_id( $featured_image_id );
                            foreach ( $images_urls as $gallery_image_url ) {
                                $gallery_image_ids[] = $this->import_image_from_url( $gallery_image_url );
                            }
                            $product->set_gallery_image_ids( $gallery_image_ids );
                        }
                        set_transient( 'etcpf_coming_from_product_import', true );
                        $product->save();
                        delete_transient( 'etcpf_coming_from_product_import' );
                        update_post_meta( $product->get_id(), '_imported_by_etcpf', true );
                        // After saving update the listing_id and set item_id and imported_to_woocommerce flag.
                        $product_id = $product->get_id();
                        $listing_id = $etsy_data->listing_id;
                        $imported_to_woocommerce = 1;
                        $data['item_id'] = $product_id;
                        $data['is_imported'] = $imported_to_woocommerce;
                        $data['is_linked'] = 1;
                        $data['error_message'] = null;
                        if ( $product ) {
                            return array(
                                'success'    => true,
                                'message'    => 'Product Created on WooCommerce Successfully',
                                'product'    => $product,
                                'data'       => $data,
                                'listing_id' => $listing_id,
                            );
                        } else {
                            return array(
                                'success' => false,
                                'message' => 'Failed to create Product on WooCommerce',
                            );
                        }
                    } else {
                        return array(
                            'success' => false,
                            'message' => $inventory_data->error_message,
                        );
                    }
                } else {
                    return array(
                        'success' => false,
                        'message' => 'data not found',
                    );
                }
            } catch ( \Exception $e ) {
                if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
                    delete_transient( 'etcpf_coming_from_product_import' );
                }
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_listings';
                $data = array(
                    'error_message' => $e->getMessage(),
                );
                $update = $wpdb->update( $table, $data, array(
                    'listing_id' => $data_from_db->listing_id,
                ) );
                if ( $update === false ) {
                    error_log( 'DB update failed: ' . $wpdb->last_error );
                } elseif ( $update === 0 ) {
                    error_log( 'No rows updated. Listing ID may not exist.' . $data_from_db->listing_id );
                }
                return array(
                    'success' => false,
                    'status'  => 'CONTINUE',
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function generate_sku_single( $lising_id ) {
            return "ET-{$lising_id}";
        }

        protected function generate_sku_variable( $product ) {
            return "ET-{$product->product_id}";
        }

        protected function after_conversion_rate( $price, $etsy_data ) {
            $get_current_conversion_rate = (float) etcpf_get_etsy_settings( 'default_conversion_rate' );
            if ( 0 === $get_current_conversion_rate || $get_current_conversion_rate < 0 ) {
                $get_current_conversion_rate = 1;
            }
            $get_etsy_currency = $etsy_data->price->currency_code;
            $get_woocommerce_currency = get_woocommerce_currency();
            if ( $get_etsy_currency == $get_woocommerce_currency ) {
                return $price;
            } else {
                $converted_price = (float) ($price / $get_current_conversion_rate);
                return $converted_price;
            }
        }

        public function updateDatabaseForProduct( $data, $listing_id ) {
            try {
                global $wpdb;
                $listings_table = $wpdb->prefix . 'etcpf_listings';
                // Update the database.
                $update_db = $wpdb->update( $listings_table, $data, array(
                    'listing_id' => $listing_id,
                ) );
                if ( $update_db ) {
                    return array(
                        'success'    => true,
                        'message'    => 'Updated db Successfully',
                        'data'       => $data,
                        'listing_id' => $listing_id,
                    );
                } else {
                    return array(
                        'success' => false,
                        'message' => 'Database Update Failed',
                    );
                }
            } catch ( \Exception $e ) {
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function import_image_from_url( $image_url ) {
            try {
                // Get the filename from the URL.
                $filename = basename( $image_url );
                // Check if the image with the same filename already exists in the media library.
                global $wpdb;
                $query = $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_title = %s", sanitize_file_name( $filename ) );
                $attachment_id = $wpdb->get_var( $query );
                // If the image exists, return the attachment ID.
                if ( $attachment_id ) {
                    return $attachment_id;
                }
                // If the image doesn't exist, proceed with the import.
                $upload_dir = wp_upload_dir();
                // Use wp_remote_get to fetch the image data
                $response = wp_remote_get( $image_url, array(
                    'timeout' => 60,
                ) );
                // Check for errors
                if ( is_wp_error( $response ) ) {
                    throw new Exception($response->get_error_message());
                }
                // Check if the response body contains data
                $image_data = wp_remote_retrieve_body( $response );
                if ( empty( $image_data ) ) {
                    throw new Exception('Failed to retrieve image data from URL.');
                }
                // Save image data to the file
                if ( wp_mkdir_p( $upload_dir['path'] ) ) {
                    $file = $upload_dir['path'] . '/' . $filename;
                } else {
                    $file = $upload_dir['basedir'] . '/' . $filename;
                }
                file_put_contents( $file, $image_data );
                // Set attachment metadata and save to the database
                $wp_filetype = wp_check_filetype( $filename, null );
                $attachment = array(
                    'post_mime_type' => $wp_filetype['type'],
                    'post_title'     => sanitize_file_name( $filename ),
                    'post_content'   => '',
                    'post_status'    => 'inherit',
                );
                $attach_id = wp_insert_attachment( $attachment, $file );
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $attach_data = wp_generate_attachment_metadata( $attach_id, $file );
                wp_update_attachment_metadata( $attach_id, $attach_data );
                return $attach_id;
            } catch ( Exception $e ) {
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function createTagsInWooCommerce( $tags ) {
            try {
                $tag_ids = array();
                foreach ( $tags as $tag_name ) {
                    $term = get_term_by( 'name', $tag_name, 'product_tag' );
                    if ( !$term ) {
                        $new_term = wp_insert_term( $tag_name, 'product_tag' );
                        if ( !is_wp_error( $new_term ) ) {
                            $tag_ids[] = $new_term['term_id'];
                        }
                    } else {
                        $tag_ids[] = $term->term_id;
                    }
                }
                return $tag_ids;
            } catch ( \Exception $e ) {
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function getVariationImageIds( $etsy_product, $inventory, $get_variation_image_data ) {
            try {
                $etsy_data = json_decode( $etsy_product->upload_result );
                if ( null === $etsy_data ) {
                    $etsy_data = maybe_unserialize( $etsy_product->upload_result );
                }
                // $shop_id                  = $etsy_data->shop_id;
                // $listing_id               = $etsy_data->listing_id;
                // $get_variation_image_data = $this->callVariationApi( $shop_id, $listing_id );
                if ( $get_variation_image_data['success'] ) {
                    $get_variation_data = json_decode( $get_variation_image_data['response'] );
                    if ( isset( $get_variation_data->results ) && !empty( $get_variation_data->results ) ) {
                        $value_id_to_image_id = array();
                        $listing_image_ids = array();
                        foreach ( $get_variation_data->results as $value ) {
                            $value_id_to_image_id[$value->value_id] = $value->image_id;
                        }
                        foreach ( $inventory->property_values as $property_value ) {
                            foreach ( $property_value->value_ids as $value_id ) {
                                if ( isset( $value_id_to_image_id[$value_id] ) ) {
                                    $listing_image_ids[] = $value_id_to_image_id[$value_id];
                                }
                            }
                        }
                        return array(
                            'success'           => true,
                            'listing_image_ids' => $listing_image_ids,
                        );
                    } else {
                        return array(
                            'success' => false,
                            'message' => 'No images found',
                        );
                    }
                }
            } catch ( \Exception $e ) {
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

        protected function callVariationApi( $shop_id, $listing_id ) {
            $url = "https://openapi.etsy.com/v3/application/shops/{$shop_id}/listings/{$listing_id}/variation-images";
            try {
                $response = wp_remote_get( $url, array(
                    'timeout'     => 120,
                    'redirection' => 5,
                    'method'      => 'GET',
                    'blocking'    => true,
                    'headers'     => array(
                        'Content-Type'  => 'application/json',
                        'Expect'        => '',
                        'x-api-key'     => get_option( 'etcpf_api_key' ),
                        'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                    ),
                ) );
                $http_status = wp_remote_retrieve_response_code( $response );
                $response = wp_remote_retrieve_body( $response );
                if ( false === $response ) {
                    throw new Exception('wp_remote_post_error', $http_status);
                }
                if ( 200 != $http_status ) {
                    throw new Exception($response, $http_status);
                }
                if ( json_decode( $response ) ) {
                    return array(
                        'success'  => true,
                        'response' => $response,
                    );
                }
            } catch ( \Exception $e ) {
                return array(
                    'success' => false,
                    'message' => $e->getMessage(),
                );
            }
        }

    }

}