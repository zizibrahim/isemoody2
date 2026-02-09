<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( defined( 'ENV' ) && ENV === true ) {
    ini_set( 'display_startup_errors', 1 );
    ini_set( 'display_errors', 1 );
    error_reporting( E_ALL );
}
// Exit if accessed directly
require_once 'OAuth.php';
require_once 'SingleVariationUploadManager.php';
if ( !class_exists( 'ETCPF_EtsyUpload' ) ) {
    class ETCPF_EtsyUpload {
        public $list_prepared = 0;

        public $who_made;

        public $when_made;

        public $state;

        public $shipping_template_id;

        public $shop_id;

        private $listing = array();

        public $globalQuantity = null;

        public $uploadData;

        public $offeringValues;

        public $globalPrice = null;

        public $parent_quantity = null;

        public $sku = null;

        // Response Object
        public $variation_upload_message;

        public $failedReason;

        public $additionalMessages;

        public $etsy_api_limit = 0;

        public $listing_id;

        public $responseStatus;

        public $item_id;

        public $data;

        public $variation_result;

        public $imageId;

        public $timedifference;

        public $images_left;

        public $api_key;

        public $secret_key;

        private $oauth_token;

        private $oauth_token_secret;

        private $resposeData = array();

        private $feedID;

        public function __construct() {
            $this->get_settings();
            $this->etsy_api_limit = etcpf_get_etsy_settings( 'etsy_api_limit' );
            if ( get_option( 'last_api_hit_timestamp' ) ) {
                $temp = get_option( 'last_api_hit_timestamp' );
                if ( isset( $temp->date ) ) {
                    $datetime1 = new DateTime($temp->date);
                    // start time
                    // $now = new DateTime(date('y-m-d h:i:sa',strtotime('+12 hours')));//start time
                    $now = new DateTime(date( 'y-m-d h:i:sa' ));
                    // start time
                    $interval = $now->diff( $datetime1 );
                    $differenceinHour = $interval->h + $interval->days * 24;
                    $this->timedifference = $differenceinHour;
                    if ( intval( $differenceinHour ) > 12 ) {
                        $now = new DateTime(date( 'y-m-d h:i:sa' ));
                        // start time
                        update_option( 'last_api_hit_timestamp', $now );
                        update_option( 'etsy_api_count', 0 );
                    }
                } else {
                    $now = new DateTime(date( 'y-m-d h:i:sa' ));
                    // start time
                    update_option( 'last_api_hit_timestamp', $now );
                }
            } else {
                $now = new DateTime(date( 'y-m-d h:i:sa' ));
                // start time
                update_option( 'last_api_hit_timestamp', $now );
            }
            $this->shop_id = get_option( 'etcpf_shop_id' );
            $this->api_key = get_option( 'etcpf_api_key' );
            $this->secret_key = get_option( 'etcpf_secret_key' );
            $this->oauth_token = get_option( 'etcpf_oauth_token' );
            $this->oauth_token_secret = get_option( 'etcpf_oauth_token_secret' );
        }

        protected function _curlRequest( $request ) {
            $response = wp_remote_get( $request, array(
                'timeout'     => 120,
                'redirection' => 5,
                'blocking'    => true,
            ) );
            $httpCode = wp_remote_retrieve_response_code( $response );
            $response = wp_remote_retrieve_body( $response );
            if ( $httpCode != 200 ) {
                echo "Return code is {$httpCode} \n" . 'Response: ' . $response;
            }
            return $response;
        }

        public function updateListings( $url, $data ) {
            $response = wp_remote_request( $url, array(
                'method'      => 'PATCH',
                'timeout'     => 120,
                'redirection' => 5,
                'blocking'    => true,
                'headers'     => array(
                    'Content-Type'  => 'application/json',
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                ),
                'body'        => $data,
            ) );
            // $this->updateApiLimitVal( get_option( 'etsy_api_count' ) );
            // $current_function = __FUNCTION__;
            // $current_api_count = get_option( 'etsy_api_count' );
            // error_log("Current function hit:" . $current_function . $current_api_count );
            $result = wp_remote_retrieve_body( $response );
            return $result;
        }

        public function countEtsyProduct() {
            global $wpdb;
            $etsyDetails = array();
            $url = 'https://openapi.etsy.com/v3/application/shops/' . $this->shop_id . '/listings';
            // active product
            $results = $this->_curlGetRequestV3( $url );
            if ( $results ) {
                if ( isset( $results['count'] ) ) {
                    $etsyDetails['active'] = $results['count'];
                }
            }
            // draft product
            $params = array(
                'state' => 'draft',
            );
            $draft_url = $url . '?' . http_build_query( $params );
            $results = $this->_curlGetRequestV3( $draft_url );
            if ( $results ) {
                if ( isset( $results['count'] ) ) {
                    $etsyDetails['draft'] = $results['count'];
                }
            }
            // inactive product
            $params = array(
                'state' => 'inactive',
            );
            $inactive_url = $url . '?' . http_build_query( $params );
            $results = $this->_curlGetRequestV3( $inactive_url );
            if ( $results ) {
                if ( isset( $results['count'] ) ) {
                    $etsyDetails['inactive'] = $results['count'];
                }
            }
            return $etsyDetails;
        }

        public function findAllShopListingsActive( $startValue, $shop, $quantity = 25 ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_etsy_sync';
            if ( $startValue == 0 ) {
                $page = 1;
            }
            if ( $startValue > 0 ) {
                $page = (int) ($startValue / $quantity) + 1;
            }
            $limit = $quantity;
            $params = array(
                'offset' => $startValue,
                'limit'  => $limit,
                'page'   => $page,
            );
            $url = 'https://openapi.etsy.com/v3/application/shops/' . $this->shop_id . '/listings?' . http_build_query( $params );
            $data = json_encode( $this->_curlGetRequestV3( $url ) );
            if ( strpos( $data, 'does not exist' ) !== false ) {
                // No listing found indicate as job finish
                return true;
            } else {
                $results = json_decode( $data );
                if ( is_object( $results ) && $results->count > 0 ) {
                    $activeListing = $results->results;
                    foreach ( $activeListing as $key => $listings ) {
                        $listing_id = $listings->listing_id;
                        $title = $listings->title;
                        $sku = ( !empty( $listings->skus ) ? $listings->skus[0] : '' );
                        $quantity = $listings->quantity;
                        $state = $listings->state;
                        $prepare_data = json_encode( $listings );
                        $post_data = array(
                            'listing_id'   => $listing_id,
                            'title'        => $title,
                            'sku'          => $sku,
                            'quantity'     => $quantity,
                            'state'        => $state,
                            'prepare_data' => $prepare_data,
                        );
                        $result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE listing_id=%d AND state=%s", $listing_id, $state ) );
                        if ( $result ) {
                            $wpdb->update( $table, $post_data, array(
                                'listing_id' => $listing_id,
                            ) );
                        } else {
                            $wpdb->insert( $table, $post_data );
                        }
                    }
                    $startValue += $quantity;
                    // Indicate there are no product anymore
                    if ( is_null( $results->pagination->next_page ) ) {
                        return true;
                    }
                } else {
                    if ( $results->count == 0 ) {
                        // No listing found indicate as job finish
                        return true;
                    }
                }
            }
        }

        public function findAllShopListingsDraft( $startValue, $shop, $quantity = 25 ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_etsy_sync';
            if ( $startValue == 0 ) {
                $page = 1;
            }
            if ( $startValue > 0 ) {
                $page = (int) ($startValue / $quantity) + 1;
            }
            $limit = $quantity;
            $params = array(
                'state'  => 'draft',
                'offset' => $startValue,
                'limit'  => $limit,
                'page'   => $page,
            );
            $url = 'https://openapi.etsy.com/v3/application/shops/' . $this->shop_id . '/listings?' . http_build_query( $params );
            $data = json_encode( $this->_curlGetRequestV3( $url ) );
            if ( strpos( $data, 'does not exist' ) !== false ) {
                // No listing found indicate as job finish
                return true;
            } else {
                $results = json_decode( $data );
                if ( is_object( $results ) && $results->count > 0 ) {
                    $activeListing = $results->results;
                    foreach ( $activeListing as $key => $listings ) {
                        $listing_id = $listings->listing_id;
                        $title = $listings->title;
                        $sku = ( !empty( $listings->skus ) ? $listings->skus[0] : '' );
                        $quantity = $listings->quantity;
                        $state = $listings->state;
                        $prepare_data = json_encode( $listings );
                        $post_data = array(
                            'listing_id'   => $listing_id,
                            'title'        => $title,
                            'sku'          => $sku,
                            'quantity'     => $quantity,
                            'state'        => $state,
                            'prepare_data' => $prepare_data,
                        );
                        $result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE listing_id=%d AND state=%s", $listing_id, $state ) );
                        if ( $result ) {
                            $wpdb->update( $table, $post_data, array(
                                'listing_id' => $listing_id,
                            ) );
                        } else {
                            $wpdb->insert( $table, $post_data );
                        }
                    }
                    $startValue += $quantity;
                    // Indicate there are no product anymore
                    if ( is_null( $results->pagination->next_page ) ) {
                        return true;
                    }
                } else {
                    if ( $results->count == 0 ) {
                        // No listing found indicate as job finish
                        return true;
                    }
                }
            }
        }

        public function findAllShopListingsInactive( $startValue, $shop, $quantity = 25 ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_etsy_sync';
            if ( $startValue == 0 ) {
                $page = 1;
            }
            if ( $startValue > 0 ) {
                $page = (int) ($startValue / $quantity) + 1;
            }
            $limit = $quantity;
            $params = array(
                'state'  => 'inactive',
                'offset' => $startValue,
                'limit'  => $limit,
                'page'   => $page,
            );
            $url = 'https://openapi.etsy.com/v3/application/shops/' . $this->shop_id . '/listings?' . http_build_query( $params );
            $data = json_encode( $this->_curlGetRequestV3( $url ) );
            if ( strpos( $data, 'does not exist' ) !== false ) {
                // No listing found indicate as job finish
                return true;
            } else {
                $results = json_decode( $data );
                if ( is_object( $results ) && $results->count > 0 ) {
                    $activeListing = $results->results;
                    foreach ( $activeListing as $key => $listings ) {
                        $listing_id = $listings->listing_id;
                        $title = $listings->title;
                        $sku = ( !empty( $listings->skus ) ? $listings->skus[0] : '' );
                        $quantity = $listings->quantity;
                        $state = $listings->state;
                        $prepare_data = json_encode( $listings );
                        $post_data = array(
                            'listing_id'   => $listing_id,
                            'title'        => $title,
                            'sku'          => $sku,
                            'quantity'     => $quantity,
                            'state'        => $state,
                            'prepare_data' => $prepare_data,
                        );
                        $result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE listing_id=%d AND state=%s", $listing_id, $state ) );
                        if ( $result ) {
                            $wpdb->update( $table, $post_data, array(
                                'listing_id' => $listing_id,
                            ) );
                        } else {
                            $wpdb->insert( $table, $post_data );
                        }
                    }
                    $startValue += $quantity;
                    // Indicate there are no product anymore
                    if ( is_null( $results->pagination->next_page ) ) {
                        return true;
                    }
                } else {
                    if ( $results->count == 0 ) {
                        // No listing found indicate as job finish
                        return true;
                    }
                }
            }
        }

        public function mapEtsyProducts() {
            global $wpdb;
            $etsySyncTable = $wpdb->prefix . 'etcpf_etsy_sync';
            $productTable = $wpdb->prefix . 'etcpf_listings';
            $result = $wpdb->get_row( "SELECT sku,id FROM {$etsySyncTable} WHERE mapped_status=0 " );
            if ( !$result ) {
                return false;
            }
            $sku = ( !empty( $result->sku ) ? $result->sku : '' );
            $id = ( !empty( $result->id ) ? $result->id : '' );
            // Primary Key
            $response = array();
            if ( !empty( $sku ) ) {
                // Start mapping
                $data = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$productTable} WHERE sku=%s", $sku ) );
                if ( !empty( $data ) ) {
                    $response['error_status'] = 0;
                    $response['message'] = 'Product Mapped';
                    $response['sku'] = $sku;
                    $response['product_id'] = $id;
                    $response['mapped_status'] = 1;
                } else {
                    // Product not found
                    $response['error_status'] = 1;
                    $response['message'] = 'No SKU found. Failed to map';
                    $response['product_id'] = null;
                    $response['mapped_status'] = 2;
                }
            } else {
                $response['error_status'] = 1;
                $response['message'] = 'SKU from Etsy not found. Failed to map';
                $response['product_id'] = null;
                $response['mapped_status'] = 2;
            }
            $newData = array(
                'message'       => $response['message'],
                'error_status'  => $response['error_status'],
                'mapped_status' => $response['mapped_status'],
                'product_id'    => $response['product_id'],
            );
            $wpdb->update( $etsySyncTable, $newData, array(
                'id' => $id,
            ) );
            $response_data = array(
                'message' => $response['message'],
                'id'      => $id,
            );
            return $response_data;
        }

        public function prepareHash(
            $url,
            $type,
            $put = false,
            $actualparams = false
        ) {
            $api_key = get_option( 'etcpf_api_key' );
            $secret_key = get_option( 'etcpf_secret_key' );
            $oauth_token = get_option( 'etcpf_oauth_token' );
            $oauth_token_secret = get_option( 'etcpf_oauth_token_secret' );
            $hmac_method = new ETCPF_OAuthSignatureMethod_HMAC_SHA1();
            $consumer = new ETCPF_OauthConsumer($api_key, $secret_key);
            $token = new ETCPF_OauthConsumer($oauth_token, $oauth_token_secret);
            if ( $put ) {
                $params = array(
                    'method' => 'PUT',
                );
            } else {
                $params = array(
                    'method' => $type,
                );
            }
            if ( $actualparams !== false ) {
                $params = array_merge( $params, $actualparams );
            }
            $acc_req = ETCPF_OAuthRequest::from_consumer_and_token(
                $consumer,
                $token,
                $type,
                $url,
                $params
            );
            $acc_req->sign_request( $hmac_method, $consumer, $token );
            return $acc_req;
        }

        public function MultipartHash( $url, $type ) {
            $api_key = '1nm4z285gajxmpygv3pja7ik';
            $secret_key = 'lzl2rfq7s3';
            $oauth_token = get_option( 'etcpf_oauth_token' );
            $oauth_token_secret = get_option( 'etcpf_oauth_token_secret' );
            $access_token = 'e42ee350c0df731fd191889408dc3c';
            // get from db
            $access_token_secret = '5e60790707';
            // get from db
            $hmac_method = new ETCPF_OAuthSignatureMethod_HMAC_SHA1();
            $consumer = new ETCPF_OauthConsumer($api_key, $secret_key);
            $token = new ETCPF_OauthConsumer($access_token, $access_token_secret);
            $params = array(
                'method' => $type,
            );
            $acc_req = ETCPF_OAuthRequest::from_consumer_and_token(
                $consumer,
                $token,
                $type,
                $url,
                $params
            );
            $acc_req->sign_request( $hmac_method, $consumer, $token );
            return $acc_req;
        }

        public function prepare_the_list_from_feed( $id, $cron = false ) {
            $resubmit = false;
            if ( isset( $_REQUEST['resubmit'] ) ) {
                $resubmit = true;
            }
            $result = null;
            global $wpdb;
            $tbl = $wpdb->prefix . 'etcpf_feeds';
            $url = $wpdb->get_var( $wpdb->prepare( "SELECT url FROM {$tbl} WHERE id = %d", array($id) ) );
            $currentTitle = $wpdb->get_var( $wpdb->prepare( "SELECT feed_title FROM {$tbl} WHERE id = %d", $id ) );
            if ( $currentTitle !== 'uploading' ) {
                $wpdb->update( $tbl, array(
                    'feed_title' => 'listing_made',
                ), array(
                    'id' => $id,
                ) );
            }
            if ( !$url ) {
                return false;
            }
            $upload_dir = wp_upload_dir();
            $dir = $upload_dir['basedir'] . '/etsy_merchant_feeds/Etsy/';
            $url = $dir . basename( $url );
            $feed_content = json_decode( json_encode( simplexml_load_file( $url, 'SimpleXMLElement', LIBXML_NOCDATA ) ) );
            if ( isset( $feed_content->channel->item ) ) {
                $listings = $feed_content->channel->item;
            }
            if ( isset( $listings ) ) {
                if ( is_countable( $listings ) ) {
                    if ( is_array( $listings ) && count( $listings ) == 0 ) {
                        // error_log("listing copunt zero");
                        return true;
                    } elseif ( (is_array( $listings ) || is_object( $listings )) && @count( $listings ) == 1 ) {
                        $listings = array($feed_content->channel->item);
                    }
                } elseif ( (is_array( $listings ) || is_object( $listings )) && (is_countable( $listings ) && count( $listings ) == 0) ) {
                    return true;
                } elseif ( is_object( $listings ) ) {
                    $listings = array($feed_content->channel->item);
                }
                update_option( 'currently_uploading_feed_id', $id );
                // error_log("prepareing listing method");
                foreach ( $listings as $key => $listing ) {
                    if ( !empty( $listing->item_group_id ) ) {
                        $result = $this->insertVariation(
                            $listing->item_group_id,
                            $listing,
                            $id,
                            $resubmit
                        );
                    } else {
                        $table = $wpdb->prefix . 'etcpf_listing_variations';
                        $wpdb->delete( $table, array(
                            'parent_id' => $listing->id,
                        ) );
                        $result = $this->insertListings(
                            $listing,
                            $id,
                            $resubmit,
                            $cron
                        );
                    }
                }
            }
            if ( $result ) {
                return true;
            }
            return false;
        }

        public function insertListings(
            $listing,
            $itemid,
            $resubmit,
            $cron
        ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $failedupload = ( isset( $_REQUEST['uploadfailed'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['uploadfailed'] ) ) : false );
            $preparedListing = $this->prepareData( $listing );
            $listing_id = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM {$table} WHERE item_id = %d", $listing->id ) );
            if ( $listing_id ) {
                unset($preparedListing['when_made']);
                unset($preparedListing['who_made']);
                unset($preparedListing['is_supply']);
            }
            $datatobeinserted = array(
                'item_id'       => $listing->id,
                'title'         => $preparedListing['title'],
                'has_variation' => ( isset( $listing->has_variation ) ? $listing->has_variation : '0' ),
                'feed_id'       => $itemid,
                'data'          => maybe_serialize( $listing ),
                'prepared_data' => json_encode( $preparedListing ),
                'sku'           => $preparedListing['sku'],
                'etsy_state'    => "not uploaded",
            );
            if ( $listing_id ) {
                $get_current_data_in_etsy = $this->stateResolver( $listing_id, $listing->id, $preparedListing['state'] );
                if ( isset( $get_current_data_in_etsy ) ) {
                    $datatobeinserted['etsy_state'] = $get_current_data_in_etsy;
                }
            }
            if ( $data = $this->checkIFInserted( $listing->id, $table ) ) {
                if ( $failedupload == false && $resubmit == false && $cron == true ) {
                    $datatobeinserted['uploaded'] = 0;
                    /* If listing is not saved and marked as uploaded, change it to unuploaded */
                } elseif ( $failedupload == false && $resubmit == true ) {
                    $datatobeinserted['uploaded'] = 7;
                    /* Flag for resubmit */
                } elseif ( $failedupload == false && $resubmit == false && $data->uploaded == 7 ) {
                    $datatobeinserted['uploaded'] = 0;
                } elseif ( $data->uploaded == 3 ) {
                    $datatobeinserted['uploaded'] = 3;
                } elseif ( $failedupload == false && $resubmit == false && $data->uploaded == 3 ) {
                    $datatobeinserted['uploaded'] = 0;
                }
                if ( $wpdb->update( $table, $datatobeinserted, array(
                    'item_id' => $listing->id,
                ) ) ) {
                    return true;
                }
                return false;
            } else {
                if ( $resubmit == true ) {
                    $datatobeinserted['uploaded'] = 7;
                } else {
                    $datatobeinserted['uploaded'] = 0;
                }
                $datatobeinserted['item_group_id'] = null;
                $datatobeinserted['variation_upload_result'] = null;
                $datatobeinserted['error_message'] = null;
                $datatobeinserted['error'] = 'empty';
                if ( $wpdb->insert( $table, $datatobeinserted ) ) {
                    return true;
                }
                return false;
            }
        }

        public function insertVariation(
            $item_group_id,
            $listing,
            $id,
            $resubmit
        ) {
            /*
            =====================================================
            				 *For preparing variation listings from feed file*
            */
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listing_variations';
            $datatobeinserted = array(
                'item_id'   => $listing->id,
                'parent_id' => $item_group_id,
                'data'      => maybe_serialize( $listing ),
                'submitted' => date( 'Y-m-d h:i:sa' ),
                'updated'   => date( 'Y-m-d h:i:sa' ),
            );
            $datatobeinserted['upload'] = 0;
            if ( $wpdb->insert( $table, $datatobeinserted ) ) {
                return true;
            }
            return false;
        }

        public function checkIFInserted( $id, $listingtable ) {
            global $wpdb;
            $sql = $wpdb->prepare( 'SELECT * FROM ' . $listingtable . ' WHERE item_id=%d', array($id) );
            $result = $wpdb->get_row( $sql );
            return $result;
        }

        public function prepare_the_list_by_id( $id, $params ) {
            global $wpdb;
            $tbl = $wpdb->prefix . 'etcpf_listings';
            $sql = "SELECT * FROM {$tbl} WHERE id = {$id}";
            $row = $wpdb->get_row( $sql, 'ARRAY_A' );
            // $data = maybe_unserialize($row['data']);
            $preparedData = json_decode( $row['prepared_data'] );
            foreach ( $params as $key => $value ) {
                // $data->$key = $value;
                $preparedData->{$key} = $value;
            }
            $row['prepared_data'] = json_encode( $preparedData );
            return $row;
        }

        public function product_already_uploaded( $id, $item_group_id ) {
            global $wpdb;
            $tbl = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT id FROM {$tbl} WHERE item_id = %d OR item_group_id=%d", array($id, $id) );
            $knownID = $wpdb->get_var( $sql );
            if ( $knownID > 0 ) {
                return $knownID;
            } else {
                $sql = $wpdb->prepare( "SELECT id FROM {$tbl} WHERE item_id = %d OR item_group_id=%d", array($item_group_id, $item_group_id) );
                $knownID = $wpdb->get_var( $sql );
                return $knownID;
            }
            return false;
        }

        public function get_unsubmitted_listing( $itemid, $type ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $listing = $wpdb->get_row( "SELECT * FROM {$table} WHERE id = {$itemid} ORDER BY id ASC ", 'ARRAY_A' );
            if ( empty( $listing ) || is_array( $listing ) && count( $listing ) == 0 ) {
                $test = $wpdb->get_results( "SELECT * FROM {$table} WHERE feed_id = {$itemid} ORDER BY id ASC ", 'ARRAY_A' );
                return false;
            }
            $data = array(
                'uploaded' => 0,
            );
            $wpdb->update( $table, $data, array(
                'id' => $listing['id'],
            ) );
            return $listing;
        }

        public function check_failed_listing( $where = 0 ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $listing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE feed_id = %d AND uploaded=%d", array($where, 3) ), 'ARRAY_A' );
            if ( empty( $listing ) || is_array( $listing ) && count( $listing ) == 0 ) {
                return false;
            }
            $data = array(
                'uploaded' => 4,
            );
            $wpdb->update( $table, $data, array(
                'id' => $listing['id'],
            ) );
            return $listing;
        }

        public function check_resubmit_listing( $where = 0 ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $listing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE feed_id = %d AND uploaded=%d", array($where, 7) ), 'ARRAY_A' );
            if ( empty( $listing ) || is_array( $listing ) && count( $listing ) == 0 ) {
                return false;
            }
            $data = array(
                'uploaded' => 4,
            );
            $wpdb->update( $table, $data, array(
                'id' => $listing['id'],
            ) );
            return $listing;
        }

        public function get_offering_prices_from_etsy( $listing_id ) {
            $url = 'https://openapi.etsy.com/v3/application/listings/' . $listing_id . '/inventory';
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
            if ( wp_remote_retrieve_response_code( $response ) == 200 || wp_remote_retrieve_response_code( $response ) == 201 ) {
                $result = json_decode( wp_remote_retrieve_body( $response ) );
                $products = $result->products;
                if ( !empty( $products ) ) {
                    foreach ( $products as $key => $product ) {
                        $price_from_etsy = $product->offerings[0]->price;
                        $is_enabled = $product->offerings[0]->is_enabled;
                        $readiness_state_id = $product->offerings[0]->readiness_state_id;
                        $price_array_key = '';
                        foreach ( $product->property_values as $key => $property_value ) {
                            if ( $price_array_key !== '' ) {
                                $price_array_key .= '_-_';
                            }
                            $price_array_key .= html_entity_decode( $property_value->values[0], ENT_QUOTES, 'UTF-8' );
                        }
                        if ( !empty( $price_from_etsy ) ) {
                            $price = strval( $price_from_etsy->amount / $price_from_etsy->divisor );
                            $price_array[$price_array_key] = [
                                'price'              => $price,
                                'is_enabled'         => $is_enabled,
                                'readiness_state_id' => $readiness_state_id,
                            ];
                        }
                    }
                    return $price_array;
                } else {
                    return false;
                }
            }
            return false;
        }

        public function get_listing_price_from_etsy( $listing_id ) {
            $params = [
                'includes' => 'listing',
            ];
            $query = http_build_query( $params );
            $url = 'https://openapi.etsy.com/v3/application/listings/' . $listing_id . '/inventory' . '?';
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
            if ( wp_remote_retrieve_response_code( $response ) == 200 || wp_remote_retrieve_response_code( $response ) == 201 ) {
                $result = json_decode( wp_remote_retrieve_body( $response ) );
                if ( !empty( $result->products[0] ) ) {
                    return $result;
                } else {
                    return false;
                }
            }
            return false;
        }

        public function is_product_in_stock( $product_id ) {
            $total_stock = $this->get_stock_of_a_product( $product_id );
            if ( $total_stock > 0 ) {
                return true;
            } else {
                return false;
            }
        }

        public function get_stock_of_a_product( $product_id ) {
            $product = wc_get_product( $product_id );
            $total_stock = $product->get_stock_quantity();
            if ( $total_stock > 0 && $total_stock < 999 ) {
                return (int) floor( $total_stock );
            } elseif ( $total_stock > 0 && $total_stock > 999 ) {
                return 999;
            } elseif ( $product->get_manage_stock() === false && $product->get_stock_status() === 'instock' ) {
                return 999;
            } else {
                return 0;
            }
        }

        public function submit_listing_to_etsy(
            $itemid,
            $type,
            $feed_id,
            $essetials
        ) {
            $first_upload = false;
            $this->feedID = $feed_id;
            /** Checking if the api limit is reached */
            if ( get_option( 'etsy_api_count' ) ) {
                $current_api_hit = get_option( 'etsy_api_count' );
            } else {
                add_option( 'etsy_api_count' );
                $current_api_hit = 0;
            }
            /*Api limit check finished*/
            if ( intval( $current_api_hit ) < intval( $this->etsy_api_limit ) ) {
                $product_upload_count = get_option( 'etsy_product_upload_count' );
                if ( !$product_upload_count ) {
                    add_option( 'etsy_product_upload_count', 0 );
                    $product_upload_count = 0;
                }
                if ( function_exists( 'efwpte_fs' ) ) {
                    $fs = efwpte_fs();
                } else {
                    global $efwpte_fs;
                    $fs = $efwpte_fs;
                }
                $product_upload_limit = get_option( 'etsy_free_plan_product_upload_limit' );
                $product_upload_limit = ( $product_upload_limit ? $product_upload_limit : 20 );
                global $wpdb;
                $table_name = $wpdb->prefix . 'etcpf_listings';
                $query_for_listing_id = $wpdb->prepare( "SELECT listing_id\n\t\t\t\t\tFROM {$table_name}\n\t\t\t\t\tWHERE feed_id = %d", $feed_id );
                $listing_id = $wpdb->get_results( $query_for_listing_id, OBJECT_K );
                if ( $listing_id ) {
                    $listing_ids = array();
                    foreach ( $listing_id as $listing ) {
                        $listing_ids[] = $listing->listing_id;
                    }
                    if ( in_array( null, $listing_ids, true ) ) {
                        $flag = 0;
                    } else {
                        $flag = 1;
                    }
                }
                if ( $product_upload_limit == 'unlimited' || $flag == 1 || $type == 0 && $product_upload_count < 20 && !$fs->is_paying__premium_only() && !$fs->is_trial() || $type == 0 && $product_upload_count < 50 && $fs->is_trial() ) {
                    $price = null;
                    $rawData = $this->get_unsubmitted_listing( $itemid, $type );
                    if ( $rawData ) {
                        $etsyData = json_decode( $rawData['prepared_data'], true );
                        $InfoData = maybe_unserialize( $rawData['data'] );
                        $this->resposeData['id'] = $rawData['id'];
                        $this->resposeData['item_id'] = $rawData['item_id'];
                        $this->resposeData['data'] = $rawData;
                        if ( $rawData['error'] == 'empty' || empty( $rawData['error'] ) ) {
                            if ( $rawData['listing_id'] === false || $rawData['listing_id'] === null || empty( $rawData['listing_id'] ) ) {
                                $first_upload = true;
                                $updatetask = false;
                                $submissionCheck = $this->submissionCheck( $rawData['sku'] );
                                if ( $submissionCheck ) {
                                    $rawData['listing_id'] = $submissionCheck;
                                    if ( !empty( $rawData['has_variation'] ) && (isset( $essetials['failed_flag'] ) && $essetials['failed_flag'] != 1) ) {
                                        unset($etsyData['price']);
                                        unset($etsyData['quantity']);
                                    }
                                    $etsyListingstate = etcpf_get_etsy_settings( 'state' );
                                    if ( $etsyListingstate ) {
                                        $etsyData['state'] = $etsyListingstate;
                                    }
                                    $updatetask = true;
                                }
                                if ( isset( $essetials['failed_flag'] ) && $essetials['failed_flag'] == 1 ) {
                                    $etsyData['when_made'] = etcpf_get_etsy_settings( 'when_made' );
                                    $etsyData['who_made'] = etcpf_get_etsy_settings( 'who_made_it' );
                                    $etsyData['is_supply'] = etcpf_get_etsy_settings( 'is_supply' );
                                    $rawData['listing_id'] = null;
                                }
                                //Check the variation price before uploading to Etsy
                                if ( !empty( $InfoData->has_variation ) ) {
                                    $variation_upload_type = $essetials['uploadType'];
                                    $check_the_eligibility_criteria = $this->validate_the_variations( $rawData['item_id'], $variation_upload_type, $itemid );
                                    if ( $check_the_eligibility_criteria['current_etsy_state'] === "failed" ) {
                                        return $this->resposeData;
                                    }
                                }
                                $result = $this->_CURLFORUPLOAD(
                                    $rawData['listing_id'],
                                    $updatetask,
                                    true,
                                    $rawData['id'],
                                    $productId = 0,
                                    $etsyData
                                );
                            } else {
                                if ( !empty( $rawData['has_variation'] ) && (isset( $essetials['failed_flag'] ) && $essetials['failed_flag'] != 1) ) {
                                    unset($etsyData['price']);
                                    unset($etsyData['quantity']);
                                }
                                $price = $this->get_listing_price_from_etsy( $rawData['listing_id'] );
                                if ( etcpf_get_etsy_settings( 'price_sync' ) == 'no' && empty( $rawData['has_variation'] ) && (!isset( $essetials['failed_flag'] ) || $essetials['failed_flag'] == 0) ) {
                                    $price = $price->products[0];
                                    if ( $price ) {
                                        $price_offerings = $price->offerings;
                                        $price_to_set = $price_offerings[0];
                                        $price_from_etsy = $price_to_set->price;
                                        $price_to_resend = ( $price_from_etsy->divisor != 0 ? $price_from_etsy->amount / $price_from_etsy->divisor : 0.0 );
                                        $etsyData['price'] = $price_to_resend;
                                    }
                                }
                                if ( isset( $price->listing ) ) {
                                    $state_validation = $price->listing->state;
                                } else {
                                    $state_validation = null;
                                }
                                if ( etcpf_get_etsy_settings( 'title_sync' ) == 'no' && (!isset( $essetials['failed_flag'] ) || $essetials['failed_flag'] == 0) ) {
                                    unset($etsyData['title']);
                                }
                                if ( etcpf_get_etsy_settings( 'description_sync' ) == 'no' && (!isset( $essetials['failed_flag'] ) || $essetials['failed_flag'] == 0) ) {
                                    unset($etsyData['description']);
                                }
                                if ( etcpf_get_etsy_settings( 'tags_sync' ) == 'no' && (!isset( $essetials['failed_flag'] ) || $essetials['failed_flag'] == 0) ) {
                                    unset($etsyData['tag']);
                                }
                                if ( etcpf_get_etsy_settings( 'materials_sync' ) == 'no' && (!isset( $essetials['failed_flag'] ) || $essetials['failed_flag'] == 0) ) {
                                    unset($etsyData['materials']);
                                }
                                $etsyListingstate = $this->stateResolver( $rawData['listing_id'], $rawData['item_id'], $state_validation );
                                if ( $etsyListingstate ) {
                                    $etsyData['state'] = $etsyListingstate;
                                }
                                $updatetask = true;
                                $this->updateApiLimitVal( get_option( 'etsy_api_count' ) );
                                if ( isset( $essetials['failed_flag'] ) && $essetials['failed_flag'] == 1 ) {
                                    $etsyData['when_made'] = etcpf_get_etsy_settings( 'when_made' );
                                    $etsyData['who_made'] = etcpf_get_etsy_settings( 'who_made_it' );
                                    $etsyData['is_supply'] = etcpf_get_etsy_settings( 'is_supply' );
                                    $rawData['listing_id'] = null;
                                }
                                //Check the variation price before uploading to Etsy
                                if ( !empty( $InfoData->has_variation ) ) {
                                    $variation_upload_type = $essetials['uploadType'];
                                    $check_the_eligibility_criteria = $this->validate_the_variations(
                                        $rawData['item_id'],
                                        $variation_upload_type,
                                        $itemid,
                                        $price
                                    );
                                    if ( is_array( $check_the_eligibility_criteria ) && $check_the_eligibility_criteria['current_etsy_state'] === "failed" ) {
                                        return $this->resposeData;
                                    }
                                }
                                $result = $this->_CURLFORUPLOAD(
                                    $rawData['listing_id'],
                                    $updatetask,
                                    true,
                                    $rawData['id'],
                                    $productId = 0,
                                    $etsyData
                                );
                            }
                            $this->resposeData['listing_id'] = $result;
                            if ( empty( $rawData['has_variation'] ) ) {
                                if ( $price != null && isset( $price->products[0] ) ) {
                                    $product = $price;
                                } else {
                                    $product = $this->get_etsy_products( $result );
                                }
                                if ( !is_null( $product ) && isset( $product->products[0] ) ) {
                                    $product = (array) $product->products[0];
                                    if ( isset( $product['offerings'] ) && is_array( $product['offerings'] ) && isset( $product['offerings'][0] ) ) {
                                        $productDetails = wc_get_product( $rawData['item_id'] );
                                        $colors = array();
                                        if ( $productDetails && is_object( $productDetails ) ) {
                                            $color_attribute = $productDetails->get_attribute( 'pa_color' );
                                            if ( isset( $color_attribute ) && !empty( $color_attribute ) ) {
                                                $color_array = explode( ',', $color_attribute );
                                                if ( count( $color_array ) == 1 ) {
                                                    $get_properties_by_taxonomy_id = $this->get_properties_by_taxonomy_id( $etsyData['taxonomy_id'] );
                                                    $response = json_decode( $get_properties_by_taxonomy_id['response'] );
                                                    if ( isset( $response ) && $response->count > 0 ) {
                                                        $result_array = $response->results;
                                                        // Search for Primary color property (property_id 200)
                                                        $primary_color_property = null;
                                                        foreach ( $result_array as $property ) {
                                                            if ( $property->property_id == 200 && $property->name == 'Primary color' ) {
                                                                $primary_color_property = $property;
                                                                break;
                                                            }
                                                        }
                                                        if ( $primary_color_property && isset( $primary_color_property->possible_values ) ) {
                                                            $search_color = trim( $color_array[0] );
                                                            $matched_color = null;
                                                            // Search through possible values for a match
                                                            foreach ( $primary_color_property->possible_values as $possible_value ) {
                                                                if ( strcasecmp( $possible_value->name, $search_color ) === 0 ) {
                                                                    if ( !empty( $possible_value->scale_id ) ) {
                                                                        $matched_color = array(
                                                                            'value_ids' => $possible_value->value_id,
                                                                            'values'    => $possible_value->name,
                                                                            'scale_id'  => $possible_value->scale_id,
                                                                        );
                                                                        break;
                                                                    } else {
                                                                        $matched_color = array(
                                                                            'value_ids' => $possible_value->value_id,
                                                                            'values'    => $possible_value->name,
                                                                        );
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            if ( $matched_color ) {
                                                                $this->update_listing_property( $matched_color, $result, 200 );
                                                            }
                                                        }
                                                    }
                                                }
                                            } else {
                                                $custom_color_attribute = $productDetails->get_attribute( 'color' );
                                                if ( isset( $custom_color_attribute ) && !empty( $custom_color_attribute ) ) {
                                                    $custom_color_array = explode( '|', $custom_color_attribute );
                                                    if ( count( $custom_color_array ) == 1 ) {
                                                        $get_properties_by_taxonomy_id = $this->get_properties_by_taxonomy_id( $etsyData['taxonomy_id'] );
                                                        $response = json_decode( $get_properties_by_taxonomy_id['response'] );
                                                        if ( isset( $response ) && $response->count > 0 ) {
                                                            $result_array = $response->results;
                                                            // Search for Primary color property (property_id 200)
                                                            $primary_color_property = null;
                                                            foreach ( $result_array as $property ) {
                                                                if ( $property->property_id == 200 && $property->name == 'Primary color' ) {
                                                                    $primary_color_property = $property;
                                                                    break;
                                                                }
                                                            }
                                                            if ( $primary_color_property && isset( $primary_color_property->possible_values ) ) {
                                                                $search_color = trim( $custom_color_array[0] );
                                                                $matched_color = null;
                                                                // Search through possible values for a match
                                                                foreach ( $primary_color_property->possible_values as $possible_value ) {
                                                                    if ( strcasecmp( $possible_value->name, $search_color ) === 0 ) {
                                                                        if ( !empty( $possible_value->scale_id ) ) {
                                                                            $matched_color = array(
                                                                                'value_ids' => $possible_value->value_id,
                                                                                'values'    => $possible_value->name,
                                                                                'scale_id'  => $possible_value->scale_id,
                                                                            );
                                                                            break;
                                                                        } else {
                                                                            $matched_color = array(
                                                                                'value_ids' => $possible_value->value_id,
                                                                                'values'    => $possible_value->name,
                                                                            );
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                if ( $matched_color ) {
                                                                    $this->update_listing_property( $matched_color, $result, 200 );
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                        $etsy_currency = get_option( 'etcpf_currency_code_etsy' );
                                        $woo_currency = get_woocommerce_currency();
                                        if ( $etsy_currency != $woo_currency ) {
                                            $conversion_rate = (float) etcpf_get_etsy_settings( 'default_conversion_rate' );
                                        } else {
                                            $conversion_rate = 1;
                                        }
                                        if ( 0 === $conversion_rate || $conversion_rate < 0 ) {
                                            $conversion_rate = 1;
                                        }
                                        if ( !$first_upload && 'no' === etcpf_get_etsy_settings( 'price_sync' ) ) {
                                            $price = (float) $etsyData['price'];
                                        } else {
                                            $price = $conversion_rate * (float) $etsyData['price'];
                                        }
                                        $data = array(array(
                                            'price'              => $price,
                                            "quantity"           => (int) floor( $etsyData['quantity'] ),
                                            "is_enabled"         => ( isset( $product['offerings'][0]->is_enabled ) ? $product['offerings'][0]->is_enabled : null ),
                                            "readiness_state_id" => $etsyData['readiness_state_id'],
                                        ));
                                        $tempData['offerings'] = $data;
                                        $tempData['sku'] = $etsyData['sku'];
                                        $productData['products'] = array($tempData);
                                        $data = $productData;
                                        $this->variationUpload( $result, $data );
                                    }
                                }
                            }
                            $this->resposeData['failed_reason'] = $this->failedReason;
                            if ( $result ) {
                                if ( get_option( 'etsy_api_count' ) < $this->etsy_api_limit ) {
                                    if ( isset( $InfoData->primary_color ) || isset( $InfoData->color ) ) {
                                        $InfoData->primary_color = ( isset( $InfoData->primary_color ) ? $InfoData->primary_color : $InfoData->color );
                                        // if ( $etsyvaluesid = $this->changeColorstoEtsycolorcodes( $InfoData->primary_color ) ) {
                                        //     $primarycolorpush = $this->uploadColorTypes( $result, $updatetask, $etsyvaluesid, '200' );
                                        //     if ( $primarycolorpush === false ) {
                                        //         $this->additionalMessages = $primarycolorpush;
                                        //     }
                                        // }
                                    }
                                    // Uploading Image for etsy
                                    $overwrite = 1;
                                    $upload_additional = true;
                                    $image_link = ( isset( $InfoData->image_link ) ? $InfoData->image_link : null );
                                    if ( $rawData['listing_image_id'] ) {
                                        if ( $type == 7 ) {
                                            $upload_additional = true;
                                        }
                                        // $imageupload = $rawData['listing_image_id'];
                                        if ( $flag === 1 ) {
                                            if ( etcpf_get_etsy_settings( 'images_sync' ) === 'yes' || null == $rawData['listing_id'] ) {
                                                $imageupload = $this->submit_listing_images(
                                                    $result,
                                                    $rawData['id'],
                                                    $rawData['item_id'],
                                                    $image_link,
                                                    $overwrite,
                                                    $upload_additional
                                                );
                                            }
                                        } else {
                                            $imageupload = $rawData['listing_image_id'];
                                        }
                                    } else {
                                        $imageupload = $this->submit_listing_images(
                                            $result,
                                            $rawData['id'],
                                            $rawData['item_id'],
                                            $image_link,
                                            $overwrite,
                                            $upload_additional
                                        );
                                    }
                                    if ( !empty( $InfoData->has_variation ) ) {
                                        // Uploading Variation
                                        if ( isset( $essetials['uploadType'] ) && $essetials['uploadType'] === 'single' ) {
                                            if ( empty( $essetials['variation_profile'] ) ) {
                                                return array(
                                                    'status'  => 'error',
                                                    'message' => 'Profile Not selected for single variation',
                                                );
                                            }
                                            if ( $first_upload === true ) {
                                                $reupload = false;
                                            } else {
                                                $reupload = true;
                                            }
                                            $combined_variations = $this->get_variation_from_feed( $rawData['item_id'] );
                                            $variation_data = $this->testSinglyVariatedFormat(
                                                $rawData['item_id'],
                                                $combined_variations,
                                                $feed_id,
                                                $essetials['variation_profile'],
                                                $result,
                                                $first_upload,
                                                $reupload,
                                                $essetials['failed_flag']
                                            );
                                        } else {
                                            $variations = $this->get_variation_from_feed( $rawData['item_id'] );
                                            if ( $price && isset( $price->products[0] ) ) {
                                                $variation_data = $this->getpreparedVariationDataforEtsy(
                                                    $variations,
                                                    $result,
                                                    false,
                                                    $first_upload,
                                                    $price
                                                );
                                            } else {
                                                $variation_data = $this->getpreparedVariationDataforEtsy(
                                                    $variations,
                                                    $result,
                                                    false,
                                                    $first_upload
                                                );
                                            }
                                            $check_if_complete_variations = $this->check_combination_of_variation_attributes( $rawData['item_id'] );
                                            if ( !empty( $check_if_complete_variations ) ) {
                                                foreach ( $check_if_complete_variations as $key => $remaining_products ) {
                                                    $variation_data_push = array_push( $variation_data['products'], $remaining_products );
                                                    unset($check_if_complete_variations[$key]);
                                                }
                                            }
                                        }
                                        if ( is_array( $variation_data ) && count( $variation_data ) > 0 ) {
                                            $varationUploadresult = $this->variationUpload( $result, $variation_data );
                                            if ( isset( $essetials['uploadType'] ) && $essetials['uploadType'] === 'single' || count( $variation_data['products'] ) >= 1 ) {
                                                $this->variationImageManagement( $varationUploadresult, $result );
                                            }
                                            if ( $varationUploadresult ) {
                                                $this->resposeData['variation_result'] = $this->variation_upload_message;
                                            } else {
                                                $this->resposeData['variation_result'] = $this->variation_upload_message;
                                            }
                                        } else {
                                            $this->resposeData['variation_result'] = $variation_data;
                                        }
                                    } else {
                                        $this->resposeData['variation_result'] = false;
                                    }
                                    if ( $rawData['listing_id'] == null && $flag == 0 ) {
                                        update_option( 'etsy_product_upload_count', intval( $product_upload_count ) + 1 );
                                    }
                                    $this->resposeData['status'] = 'CONTINUE';
                                    $this->resposeData['image_id'] = $imageupload;
                                    $this->resposeData['updatetask'] = $updatetask;
                                } else {
                                    $this->resposeData['status'] = 'HAULT';
                                    $this->resposeData['message'] = 'The etsy Api Limit exceeded.';
                                    $this->resposeData['time'] = $this->timedifference;
                                }
                            } else {
                                if ( $type == 3 ) {
                                    $this->makelistingUnuploaded( $itemid, $rawData['id'], $type );
                                }
                                $this->resposeData['status'] = 'CONTINUE';
                                $this->resposeData['failed_reason'] = $this->failedReason;
                                $this->resposeData['time'] = $this->timedifference;
                            }
                        } else {
                            $this->resposeData['status'] = 'CONTINUE';
                            $this->resposeData['message'] = $rawData['error'];
                            $this->resposeData['time'] = $this->timedifference;
                        }
                    } else {
                        $this->resposeData['status'] = 'FINISHED';
                    }
                } else {
                    $this->resposeData['planStatus'] = 'UPGRADE';
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['message'] = 'Product upload limit exceeded.';
                    $this->resposeData['failed_reason'] = "You've reached the limit of your current plan.<br><a href='" . esc_url( efwpte_fs()->get_upgrade_url() ) . "' target='_blank'>Upgrade Account</a> |\n\t\t\t\t\t <a href='http://www.exportfeed.com/contact/' target='_blank'>Ask for Help</a>";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $wpdb->update( $table_name, $data, array(
                        'id' => $itemid,
                    ) );
                }
            } else {
                $this->resposeData['status'] = 'HAULT';
                $this->resposeData['message'] = 'The etsy Api Limit exceeded.';
                $this->resposeData['time'] = $this->timedifference;
            }
            return $this->resposeData;
        }

        public function get_properties_by_taxonomy_id( $taxonomy_id ) {
            $url = 'https://openapi.etsy.com/v3/application/seller-taxonomy/nodes/' . $taxonomy_id . '/properties';
            // $acc_req = $this->prepareHash( $url, 'PUT', $type = true );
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

        public function update_listing_property( $matched_color_data, $listing_id, $property_id ) {
            $shop_id = get_option( 'etcpf_shop_id' );
            $url = 'https://openapi.etsy.com/v3/application/shops/' . $shop_id . '/listings/' . $listing_id . '/properties/' . $property_id;
            $response = wp_remote_request( $url, array(
                'timeout'     => 120,
                'redirection' => 5,
                'blocking'    => true,
                'method'      => 'PUT',
                'headers'     => array(
                    'Content-Type'  => 'application/json',
                    'Expect'        => '',
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                ),
                'body'        => json_encode( $matched_color_data ),
            ) );
        }

        public function validate_the_variations(
            $product_id,
            $variation_upload_type,
            $prepared_listing,
            $product_data_from_etsy = null
        ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $parent_product = wc_get_product( $product_id );
            $is_deleted = $parent_product->get_status();
            $productId = (string) $product_id;
            $edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $productId ) );
            $etsy_currency = get_option( 'etcpf_currency_code_etsy' );
            $woo_currency = get_woocommerce_currency();
            // Determine the conversion rate between Etsy and WooCommerce currencies.
            if ( $etsy_currency != $woo_currency ) {
                $conversion_rate = (float) etcpf_get_etsy_settings( 'default_conversion_rate' );
            } else {
                $conversion_rate = 1;
            }
            // Ensure the conversion rate is valid.
            if ( $conversion_rate <= 0 ) {
                $conversion_rate = 1;
            }
            if ( $is_deleted !== "trash" ) {
                $variations = $parent_product->get_children();
                $existing_prices = array_map( function ( $variation ) use($conversion_rate) {
                    $variation_ids = wc_get_product( $variation );
                    $variation_price = $variation_ids->get_price();
                    // Adjust price according to the conversion rate
                    return (float) $variation_price * (float) $conversion_rate;
                }, $variations );
                $check_if_listing_id_is_present = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM {$table} WHERE id=%s", $prepared_listing ) );
                if ( null !== $check_if_listing_id_is_present ) {
                    if ( etcpf_get_etsy_settings( 'price_sync' ) == 'no' ) {
                        $offeringPrices = $this->get_data_for_offering_prices( $product_data_from_etsy );
                        // $offeringPrices = $this->get_offering_prices_from_etsy($check_if_listing_id_is_present);
                        $count_variation_in_woo = ( is_array( $existing_prices ) ? count( $existing_prices ) : 0 );
                        $count_variation_in_etsy = ( is_array( $offeringPrices ) ? count( $offeringPrices ) : 0 );
                        if ( $count_variation_in_woo !== $count_variation_in_etsy ) {
                            $this->resposeData['status'] = 'CONTINUE';
                            $this->resposeData['failed_reason'] = "Variation mismatch between WooCommerce and Etsy.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                            $this->resposeData['current_etsy_state'] = "failed";
                            $this->resposeData['data']['uploaded'] = "3";
                            $data = array(
                                'uploaded'      => 3,
                                'error_message' => $this->resposeData['failed_reason'],
                            );
                            $update_result = $wpdb->update( $table, $data, array(
                                'id' => $prepared_listing,
                            ) );
                            if ( $update_result !== false ) {
                                return $this->resposeData;
                            }
                        }
                    }
                }
                $has_empty_price = in_array( "", $existing_prices, true ) || in_array( "0", $existing_prices, true );
                if ( $has_empty_price ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "Variant price is missing. Please add the price.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                $has_price_in_range = array_reduce( $existing_prices, function ( $default, $item ) {
                    return $default && ($item >= 0.2 && $item <= 50000);
                }, true );
                $available_variations = $parent_product->get_available_variations();
                $get_the_current_values_of_attributes = array_map( function ( $item ) {
                    return $item['attributes'];
                }, $available_variations );
                $get_total_attribute_present_in_variations = array_map( function ( $item ) {
                    return count( $item['attributes'] );
                }, $available_variations );
                $total_attribute_used_in_variation = ( isset( $get_total_attribute_present_in_variations ) && !empty( $get_total_attribute_present_in_variations ) ? max( $get_total_attribute_present_in_variations ) : 0 );
                $check_if_empty_values = array_map( function ( $item ) {
                    return array_values( $item );
                }, $get_the_current_values_of_attributes );
                $map_through_attributes = array_map( function ( $item ) {
                    return in_array( "", array_values( $item ) );
                }, $check_if_empty_values );
                if ( in_array( true, $map_through_attributes ) ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "It might be that one of the attribute value is unused in the variations.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'>How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                $validate_sku_length = array_reduce( $available_variations, function ( $carry, $variation ) {
                    return $carry && strlen( $variation['sku'] ) <= 32;
                }, true );
                if ( !$validate_sku_length ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = " The SKU of variant is greater than 32 character. Etsy doesn't support SKU length more than 32 characters.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'>How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                $product_attributes = $parent_product->get_attributes();
                $product_attributes_keys = array_keys( $product_attributes );
                $product_attributes_values = array_values( $product_attributes );
                $check_attribute_values_limit = array_map( function ( $item ) {
                    return count( $item->get_options() );
                }, $product_attributes_values );
                // Check if any attribute value count is greater than 70
                $hasAttributeCountExceededLimit = in_array( true, array_map( function ( $count ) {
                    return $count > 70;
                }, $check_attribute_values_limit ) );
                if ( $hasAttributeCountExceededLimit ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "There might be more than 70 values for the attribute. Etsy supports less than 70 values for the attribute.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'>How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                if ( $total_attribute_used_in_variation > 2 && $variation_upload_type === "multiple" ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "If you have more than 3 attributes, please change the variation upload type to combined to one main variation in feed creation page.<br><a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                $has_empty_attribute_keys = in_array( "", $product_attributes_keys );
                $validate_attribute_title = array_reduce( $product_attributes_keys, function ( $carry, $item ) {
                    return ( strlen( $item ) > 45 ? false : $carry );
                }, true );
                if ( $has_empty_attribute_keys ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "One of the attribute values contains a special character or maybe empty. Please remove it.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'>How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                if ( !$validate_attribute_title ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "Title of the attribute is more than 45 characters and Etsy doesn't support title length more than 45 characters. <br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'>How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                $has_stock = array_map( function ( $variation ) {
                    $variation = wc_get_product( $variation );
                    if ( empty( $variation->get_stock_quantity() ) && $variation->is_in_stock() ) {
                        return $variation->is_in_stock();
                    }
                    $stock_quantity = (int) floor( $variation->get_stock_quantity() );
                    // Treat the product as out of stock if the floored quantity is 0.
                    if ( $stock_quantity <= 0 ) {
                        return false;
                    } else {
                        return true;
                    }
                }, $variations );
                $has_empty_stock = array_reduce( $has_stock, function ( $carry, $item ) {
                    return $carry && !$item;
                }, true );
                if ( !$has_price_in_range && $has_empty_stock && $has_empty_price ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "Etsy price must not be empty and should be between the range of USD 0.20 and USD 50000. The total quantity of product must be greater than 0. Please update the price and the quantity of the product before uploading to Etsy.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                if ( $has_empty_price && $has_empty_stock ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "One of the Variants price is zero and total quantity is zero. Please update your product to proceed.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                if ( !$has_price_in_range && $has_empty_stock ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "Etsy price must be between the range of USD 0.20 and USD 50000. The total quantity of the product is 0 .Please update the price and quantity of the product.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                if ( $has_empty_stock ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "Total quantity of the variation is empty. Please enter the quantity for atleast one product.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                if ( !$has_price_in_range ) {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['failed_reason'] = "Ensure the Etsy price, converted to USD, is between \$0.20 and \$50,000. Adjust the price using the conversion rate if Etsy and WooCommerce currencies differ before uploading to Etsy.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/category/549-product-variation' target='_blank'> How to upload variations in Etsy?</a>";
                    $this->resposeData['current_etsy_state'] = "failed";
                    $this->resposeData['data']['uploaded'] = "3";
                    $data = array(
                        'uploaded'      => 3,
                        'error_message' => $this->resposeData['failed_reason'],
                    );
                    $update_result = $wpdb->update( $table, $data, array(
                        'id' => $prepared_listing,
                    ) );
                    if ( $update_result !== false ) {
                        return $this->resposeData;
                    }
                }
                return true;
            } else {
                $this->resposeData['status'] = 'CONTINUE';
                $this->resposeData['failed_reason'] = "This variation product is deleted in WooCommerce.";
                $this->resposeData['current_etsy_state'] = "failed";
                $this->resposeData['data']['uploaded'] = "3";
                $data = array(
                    'uploaded'      => 3,
                    'error_message' => $this->resposeData['failed_reason'],
                );
                $update_result = $wpdb->update( $table, $data, array(
                    'id' => $prepared_listing,
                ) );
                if ( $update_result !== false ) {
                    return $this->resposeData;
                }
            }
        }

        public function get_data_for_offering_prices( $data ) {
            if ( !empty( $data->products ) && isset( $data->products ) ) {
                foreach ( $data->products as $key => $product ) {
                    $price_from_etsy = $product->offerings[0]->price;
                    $is_enabled = $product->offerings[0]->is_enabled;
                    $readiness_state_id = $product->offerings[0]->readiness_state_id;
                    $price_array_key = '';
                    foreach ( $product->property_values as $key => $property_value ) {
                        if ( $price_array_key !== '' ) {
                            $price_array_key .= '_-_';
                        }
                        $price_array_key .= html_entity_decode( $property_value->values[0], ENT_QUOTES, 'UTF-8' );
                    }
                    if ( !empty( $price_from_etsy ) ) {
                        $price = strval( $price_from_etsy->amount / $price_from_etsy->divisor );
                        $price_array[$price_array_key] = [
                            'price'              => $price,
                            'is_enabled'         => $is_enabled,
                            'readiness_state_id' => $readiness_state_id,
                        ];
                    }
                }
                return $price_array;
            } else {
                return false;
            }
        }

        public function check_combination_of_variation_attributes( $product_id ) {
            $parent_product = wc_get_product( $product_id );
            $existing_variations = $parent_product->get_available_variations();
            $existing_variation_attributes = array_map( function ( $variation ) {
                return $variation['attributes'];
            }, $existing_variations );
            $all_variations = $this->create_all_product_variations( $parent_product->get_id() );
            $existing_variation_keys = array_keys( $all_variations[0] );
            $all_variations_attributes = array_map( function ( $variation ) use($existing_variation_keys) {
                $mapped_variation = array();
                foreach ( $existing_variation_keys as $key ) {
                    $mapped_variation['attribute_' . $key] = $variation[$key];
                }
                return $mapped_variation;
            }, $all_variations );
            $all_variations_values = array_map( function ( $variation ) use($existing_variation_keys) {
                $combined_values = array_map( function ( $key ) use($variation) {
                    return $variation["attribute_" . $key];
                }, $existing_variation_keys );
                return implode( '|', $combined_values );
            }, $all_variations_attributes );
            $existing_variations_values = array_map( function ( $variation ) use($existing_variation_keys) {
                $combined_values = array_map( function ( $key ) use($variation) {
                    return $variation[$key];
                }, $existing_variation_keys );
                return implode( '|', $combined_values );
            }, $existing_variation_attributes );
            $missing_attributes_pair = array_diff( $all_variations_values, $existing_variations_values );
            $missing_attribute_pair = array();
            foreach ( $missing_attributes_pair as $value ) {
                $value_parts = explode( '|', $value );
                $missing_attribute_pair[] = array_combine( $existing_variation_keys, $value_parts );
            }
            if ( count( $missing_attributes_pair ) > 0 ) {
                $prepare_data_for_append_to_variations = $this->prepare_data_to_append_to_existing_variation( $missing_attribute_pair, $existing_variations, $parent_product );
                return $prepare_data_for_append_to_variations;
            }
            return false;
        }

        public function prepare_data_to_append_to_existing_variation( $missing_attributes_pair, $existing_variations, $parent_product ) {
            $properties = array();
            $productDataPrepare = new stdClass();
            $productDataPrepare->sku = $parent_product->get_id();
            $productDataPrepare->quantity = 0;
            $prices = array_map( function ( $variation ) {
                return ( $variation['display_price'] ? $variation['display_price'] : $variation['display_regular_price'] );
            }, $existing_variations );
            $productDataPrepare->price = ( $prices ? min( $prices ) : null );
            foreach ( $missing_attributes_pair as $key => $values ) {
                $temp = array();
                $newValues = array();
                foreach ( $values as $key => $value ) {
                    // Check if the key starts with any of the specified substrings
                    if ( strpos( $key, 'attribute_pa_' ) === 0 || strpos( $key, 'attribute_' ) === 0 || strpos( $key, 'pa_' ) === 0 ) {
                        $newKey = strtolower( preg_replace( '/^(attribute_pa_|attribute_|pa_)/i', '', $key ) );
                        $newValues[$newKey] = $value;
                    } else {
                        $newValues[strtolower( $key )] = $value;
                    }
                }
                $onpropertyValue = $this->checkOnProperty( $newValues );
                $count = count( $newValues );
                if ( is_array( $newValues ) && $count <= 2 ) {
                    if ( count( $newValues ) <= 0 ) {
                        continue;
                    }
                    $custom_attribute_is_used = false;
                    $propertyidsarray = [];
                    foreach ( $newValues as $k => $value ) {
                        $productDataPrepare->quantity += $productDataPrepare->quantity;
                        if ( empty( $properties[$k . ':' . $value] ) ) {
                            if ( is_object( $productDataPrepare->sku ) ) {
                                $sku = (array) $productDataPrepare->sku;
                                if ( empty( $sku ) ) {
                                    $productDataPrepare->sku = '';
                                } else {
                                    $productDataPrepare->sku = end( $sku );
                                }
                            }
                            $properties[$k . ':' . $value] = $productDataPrepare->price . ':' . $productDataPrepare->sku . ':' . $productDataPrepare->quantity;
                        }
                        $property_id = $this->checkPropertyOfEtsy( $k, $custom_attribute_is_used, $propertyidsarray );
                        if ( $property_id === 513 ) {
                            $custom_attribute_is_used = true;
                        }
                        $propertyidsarray[] = $property_id;
                        $property_name = $k;
                        $regexp = '/[0-9]-[0-9]/';
                        if ( preg_match( $regexp, $property_name ) ) {
                            $property_name = preg_replace( '/-/', '.', $property_name );
                        }
                        if ( preg_match( $regexp, $value ) ) {
                            $property_value = preg_replace( '/-/', '.', $value );
                        } else {
                            $property_value = $value;
                        }
                        if ( empty( $property_value ) ) {
                            $this->resposeData['empty_property_value_products'] = $productDataPrepare->sku;
                            continue;
                        }
                        /* $property_value = $value; */
                        $temp[] = array(
                            'property_id'   => $property_id,
                            'property_name' => $property_name,
                            'values'        => array($property_value),
                        );
                        if ( $k == $onpropertyValue ) {
                            $offerings = $onpropertyValue . ':' . $value;
                        }
                    }
                    if ( count( $temp ) > 0 ) {
                        $tempproductdata['property_values'] = $temp;
                        if ( isset( $properties[$offerings] ) ) {
                            global $wpdb;
                            $everythingNeeded = explode( ':', $properties[$offerings] );
                            $tempproductdata['sku'] = $productDataPrepare->sku;
                            if ( isset( $productDataPrepare->use_sale_price ) ) {
                                if ( $productDataPrepare->use_sale_price === true ) {
                                    $offeringPrice = ( isset( $productDataPrepare->sale_price ) ? $productDataPrepare->sale_price : (( isset( $productDataPrepare->regular_price ) ? $productData->regular_price : $productData->price )) );
                                } else {
                                    $offeringPrice = ( isset( $productDataPrepare->regular_price ) ? $productDataPrepare->regular_price : $productDataPrepare->price );
                                }
                            } else {
                                $offeringPrice = ( isset( $productDataPrepare->regular_price ) ? $productDataPrepare->regular_price : $productDataPrepare->price );
                            }
                            $tempproductdata['offerings'] = array(array(
                                'price'      => $offeringPrice,
                                'quantity'   => ( isset( $productDataPrepare->quantity ) ? ( $productDataPrepare->quantity <= 999 ? (int) floor( $productDataPrepare->quantity ) : 999 ) : 0 ),
                                'is_enabled' => true,
                            ));
                        } else {
                            $tempproductdata['offerings'] = array(array(
                                'price'      => $productDataPrepare->price,
                                'quantity'   => ( $productDataPrepare->quantity ? (int) floor( $productDataPrepare->quantity ) : 999 ),
                                'is_enabled' => true,
                            ));
                        }
                        // overwrite the variation proce with price from Etsy if price_sync is off.
                        if ( etcpf_get_etsy_settings( 'price_sync' ) == 'no' && is_array( $productDataPrepare->price ) && count( $productDataPrepare->price ) > 0 ) {
                            $price_array_key = '';
                            foreach ( $tempproductdata['property_values'] as $key => $value ) {
                                if ( $price_array_key !== '' ) {
                                    $price_array_key .= '_-_';
                                }
                                $price_array_key .= html_entity_decode( $value['values'][0], ENT_QUOTES, 'UTF-8' );
                            }
                            if ( isset( $offeringPrices[$price_array_key] ) ) {
                                $tempproductdata['offerings'][0]['price'] = $offeringPrices[$price_array_key];
                            }
                        }
                        $product[] = $tempproductdata;
                    }
                }
            }
            return $product;
        }

        public function create_all_product_variations( $product_id ) {
            //global $wpdb;
            $product = wc_get_product( $product_id );
            if ( $product && $product->is_type( 'variable' ) ) {
                $attributes = $product->get_attributes();
                $all_attributes = array();
                foreach ( $attributes as $attribute ) {
                    if ( $attribute->get_variation() ) {
                        $attribute_name = wc_variation_attribute_name( $attribute->get_name() );
                        // Get the terms (values) for the attribute
                        $check_if_taxonomy = $attribute->is_taxonomy();
                        if ( !$check_if_taxonomy ) {
                            $attribute_terms = $attribute->get_options();
                        } else {
                            $attribute_terms = wc_get_product_terms( $product_id, $attribute['name'], array(
                                'fields' => 'slugs',
                            ) );
                        }
                        if ( !empty( $attribute_terms ) ) {
                            $attribute_values = $attribute_terms;
                        }
                        $all_attributes[$attribute_name] = $attribute_values;
                    }
                }
                $all_variations = array();
                foreach ( $all_attributes as $attribute_name => $attribute_options ) {
                    $temp_variations = $all_variations;
                    $all_variations = array();
                    foreach ( $attribute_options as $option ) {
                        if ( empty( $temp_variations ) ) {
                            $all_variations[] = array(
                                $attribute_name => $option,
                            );
                        } else {
                            foreach ( $temp_variations as $temp_variation ) {
                                $temp_variation[$attribute_name] = $option;
                                $all_variations[] = $temp_variation;
                            }
                        }
                    }
                }
                // Now, $all_variations contains all possible variations
                return $all_variations;
            }
            return array();
        }

        public function UpoadListingByID(
            $id,
            $task,
            $feed_id,
            $failed_flag
        ) {
            $rawData = $this->getListingById( $id );
            $feed_id = $rawData['feed_id'];
            global $wpdb;
            $feed_table = $wpdb->prefix . 'etcpf_feeds';
            $variation_upload_type_query = $wpdb->prepare( "SELECT variation_upload_type, variation_upload_profile FROM {$feed_table} WHERE id = %d", $feed_id );
            $variation_upload_type = $wpdb->get_results( $variation_upload_type_query, ARRAY_A );
            $variation_upload_type = $variation_upload_type[0];
            $preparedData = json_decode( $rawData['prepared_data'] );
            $rawData['uploadType'] = $variation_upload_type['variation_upload_type'];
            $rawData['variation_profile'] = $variation_upload_type['variation_upload_profile'];
            $rawData['title'] = $preparedData->title;
            $rawData['sku'] = $preparedData->sku;
            $rawData['description'] = $preparedData->description;
            if ( isset( $failed_flag ) ) {
                $rawData['failed_flag'] = $failed_flag;
            }
            return $this->submit_listing_to_etsy(
                $id,
                $task,
                $feed_id,
                $rawData
            );
        }

        public function get_etsy_products( $listing_id ) {
            $url = 'https://openapi.etsy.com/v3/application/listings/' . intval( $listing_id ) . '/inventory';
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
            $decoded_response = json_decode( wp_remote_retrieve_body( $response ) );
            if ( isset( $decoded_response->products ) ) {
                return $decoded_response;
            }
            return null;
        }

        public function EtsyUploadById( $rawData, $update = false ) {
            if ( $rawData ) {
                $first_upload = ( !isset( $rawData['listing_id'] ) || $update == false ? true : false );
                $etsyData = json_decode( $rawData['prepared_data'], true );
                $InfoData = maybe_unserialize( $rawData['data'] );
                // response materials
                $this->resposeData['id'] = $rawData['id'];
                $this->resposeData['item_id'] = $rawData['item_id'];
                $this->resposeData['data'] = $rawData;
                if ( $rawData['error'] == 'empty' || empty( $rawData['error'] ) ) {
                    $this->updateApiLimitVal( get_option( 'etsy_api_count' ) );
                    if ( $update == true ) {
                        $updatetask = true;
                        if ( isset( $rawData['listing_id'] ) ) {
                            if ( $rawData['has_variation'] ) {
                                unset($etsyData['quantity']);
                                unset($etsyData['price']);
                            }
                            $etsyListingstate = $this->stateResolver( $rawData['listing_id'], $rawData['item_id'] );
                            if ( $etsyListingstate ) {
                                $etsyData['state'] = $etsyListingstate;
                            }
                            $result = $this->_CURLFORUPLOAD(
                                $rawData['listing_id'],
                                $updatetask,
                                true,
                                $rawData['id'],
                                $productId = 0,
                                $etsyData
                            );
                        } else {
                            $return_policy_id = get_option( 'etcpf_return_policies' );
                            if ( isset( $return_policy_id ) && !empty( $return_policy_id ) ) {
                                $etsyData['return_policy_id'] = $return_policy_id;
                            }
                            $result = $this->_CURLFORUPLOAD(
                                $rawData['listing_id'],
                                false,
                                true,
                                $rawData['id'],
                                $productId = 0,
                                $etsyData
                            );
                        }
                    } else {
                        $updatetask = false;
                        $etsy_state = etcpf_get_etsy_settings( 'state' );
                        $etsyData['state'] = $etsy_state;
                        $rawData['etsy_state'] = $etsy_state;
                        $result = $this->_CURLFORUPLOAD(
                            '',
                            $updatetask,
                            true,
                            $rawData['id'],
                            $productId = 0,
                            $etsyData
                        );
                    }
                    $this->resposeData['listing_id'] = $result;
                    $this->resposeData['failed_reason'] = $this->failedReason;
                    /* After Uploading main product, uploadiong variations now*/
                    if ( $result ) {
                        if ( get_option( 'etsy_api_count' ) < $this->etsy_api_limit ) {
                            if ( isset( $InfoData->primary_color ) || isset( $InfoData->color ) ) {
                                $InfoData->primary_color = ( isset( $InfoData->primary_color ) ? $InfoData->primary_color : $InfoData->color );
                                if ( $etsyvaluesid = $this->changeColorstoEtsycolorcodes( $InfoData->primary_color ) ) {
                                    $this->updateApiLimitVal( get_option( 'etsy_api_count' ) );
                                    $primarycolorpush = $this->uploadColorTypes(
                                        $result,
                                        $updatetask,
                                        $etsyvaluesid,
                                        '200'
                                    );
                                    if ( $primarycolorpush === false ) {
                                        $this->additionalMessages = $primarycolorpush;
                                    }
                                }
                            }
                            if ( !empty( $InfoData->has_variation ) ) {
                                // Uploading Variation
                                $variation_data = $this->get_variation_from_feed( $rawData['item_id'] );
                                $offeringPricesData = null;
                                if ( is_array( $variation_data ) && count( $variation_data ) > 0 ) {
                                    $variation_data = $this->getpreparedVariationDataforEtsy(
                                        $variation_data,
                                        $result,
                                        $offeringPricesData,
                                        $first_upload
                                    );
                                    $varationUploadresult = $this->variationUpload( $result, $variation_data );
                                    if ( $varationUploadresult ) {
                                        $this->resposeData['variation_result'] = $this->variation_upload_message;
                                    } else {
                                        $this->resposeData['variation_result'] = $this->variation_upload_message;
                                    }
                                } else {
                                    $this->resposeData['variation_result'] = 'Child Not Found';
                                }
                            } else {
                                $this->resposeData['variation_result'] = 'Variation not available for this item.';
                            }
                            // Uploading Image for etsy
                            $overwrite = true;
                            $upload_additional = true;
                            if ( $rawData['listing_image_id'] ) {
                                // $imageupload = $rawData['listing_image_id'];
                                $imageupload = $this->submit_listing_images(
                                    $result,
                                    $rawData['id'],
                                    $rawData['item_id'],
                                    $InfoData->image_link,
                                    $overwrite,
                                    $upload_additional
                                );
                            }
                            $this->resposeData['status'] = 'CONTINUE';
                            $this->resposeData['image_id'] = $imageupload;
                            $this->resposeData['updatetask'] = $updatetask;
                        } else {
                            $this->resposeData['status'] = 'HAULT';
                            $this->resposeData['message'] = 'The etsy Api Limit exceeded.';
                            $this->resposeData['time'] = $this->timedifference;
                        }
                    } else {
                        $this->resposeData['status'] = 'SUCCESS';
                        $this->resposeData['failed_reason'] = $this->failedReason;
                        $this->resposeData['time'] = $this->timedifference;
                    }
                } else {
                    $this->resposeData['status'] = 'CONTINUE';
                    $this->resposeData['message'] = $rawData['error'];
                    $this->resposeData['time'] = $this->timedifference;
                }
            } else {
                $this->resposeData['status'] = 'FINISHED';
            }
            return $this->resposeData;
        }

        public function stateResolver( $listing_id, $item_id, $state = null ) {
            if ( $state == null ) {
                $etsyListingstate = $this->checkStatusInEtsy( $listing_id );
            } else {
                $etsyListingstate = $state;
            }
            $defaultState = etcpf_get_etsy_settings( 'state' );
            if ( $etsyListingstate ) {
                if ( $etsyListingstate === 'removed' ) {
                    $state = $defaultState;
                } elseif ( $etsyListingstate === 'active' ) {
                    if ( !$this->is_product_in_stock( $item_id ) ) {
                        $state = 'inactive';
                    } else {
                        $state = 'active';
                    }
                } elseif ( $etsyListingstate === 'draft' ) {
                    $state = 'draft';
                } elseif ( $etsyListingstate === 'inactive' ) {
                    $state = 'inactive';
                } elseif ( $etsyListingstate === 'edit' ) {
                    $state = 'inactive';
                } elseif ( $etsyListingstate === 'sold_out' ) {
                    $state = 'active';
                }
                return $state;
            }
            return $defaultState;
        }

        public function variationImageManagement( $remotevarLists, $listing_id ) {
            $images = maybe_unserialize( get_option( 'etcpf_variation_image_linkls' ) );
            $imageArray = array();
            if ( !is_array( $images ) || count( $images ) <= 0 ) {
                $this->resposeData['variation_images'] = 'Variation images is not formed properly.';
                return false;
            }
            $count_products = $remotevarLists->products;
            if ( is_object( $remotevarLists ) && count( $count_products ) > 0 ) {
                global $wpdb;
                // Check for color property (code 200)
                $property = null;
                foreach ( $remotevarLists->price_on_property as $prop ) {
                    if ( $prop == 200 ) {
                        $property = $prop;
                        break;
                    }
                }
                // If color property not found, use the first property
                if ( $property === null ) {
                    $property = $remotevarLists->price_on_property[0];
                }
                $addedImageIds = array();
                // To keep track of added image ids.
                foreach ( $remotevarLists->products as $key => $product ) {
                    $imagename = ( isset( $images[$product->sku] ) ? $images[$product->sku] : null );
                    foreach ( $product->property_values as $p => $properties ) {
                        if ( !empty( $imageArray ) ) {
                            //since we cannot post multiple value ids
                            $already_prepared = array_filter( $imageArray, function ( $obj ) use($properties) {
                                return $obj['value_id'] == $properties->value_ids[0];
                            } );
                            if ( count( $already_prepared ) > 0 ) {
                                continue;
                            }
                        }
                        if ( $properties->property_id === $property ) {
                            if ( $properties->property_name === 'Primary color' ) {
                                $properties->property_name = 'color';
                            }
                            if ( null !== $imagename ) {
                                $remoteImageId = intval( $this->getImageFromImageLink( $imagename ) );
                                if ( $remoteImageId <= 0 ) {
                                    continue;
                                    // Skip if image id is invalid or already added
                                }
                                $imageArray[] = array(
                                    'property_id' => $properties->property_id,
                                    'value_id'    => $properties->value_ids[0],
                                    'image_id'    => $remoteImageId,
                                );
                            }
                        }
                    }
                }
            }
            error_log( "Image Array: " . print_r( $imageArray, true ) );
            if ( isset( $listing_id->listing_id ) ) {
                $listing_id = $listing_id->listing_id;
            }
            $url = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/listings/{$listing_id}/variation-images";
            try {
                $response = wp_remote_post( $url, array(
                    'timeout'     => 120,
                    'redirection' => 5,
                    'method'      => 'POST',
                    'blocking'    => true,
                    'headers'     => array(
                        'Content-Type'  => 'application/json',
                        'Expect'        => '',
                        'x-api-key'     => get_option( 'etcpf_api_key' ),
                        'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                    ),
                    'body'        => json_encode( [
                        "variation_images" => $imageArray,
                    ] ),
                ) );
                $http_status = wp_remote_retrieve_response_code( $response );
                $response = wp_remote_retrieve_body( $response );
                error_log( "Response Image: " . print_r( $response, true ) );
                if ( false === $response ) {
                    throw new Exception('wp_remote_post_error', $http_status);
                }
                if ( 200 != $http_status ) {
                    throw new Exception($response, $http_status);
                }
                if ( json_decode( $response ) ) {
                    $this->resposeData['variation_images'] = $response;
                    return true;
                }
            } catch ( Exception $e ) {
                $this->resposeData['variation_images'] = 'Variation image could not be linked, error was ' . $e->getMessage();
                return false;
            }
            return false;
        }

        public function getImageFromImageLink( $sku ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_image_links';
            $result = $wpdb->get_var( "SELECT remote_image_id FROM {$table} WHERE image_name='{$sku}'" );
            return ( $wpdb->last_error ? false : $result );
        }

        public function prepareData( $data ) {
            if ( isset( $data->taxonomy_path ) ) {
                if ( stripos( $data->taxonomy_path, '|' ) ) {
                    $current_taxonomy_id = explode( '|', $data->taxonomy_path );
                } else {
                    $current_taxonomy_id = explode( ',', $data->taxonomy_path );
                }
            }
            $arraytags = array();
            if ( isset( $data->tags ) ) {
                if ( is_object( $data->tags ) ) {
                    $data->tags = (array) $data->tags;
                } else {
                    $data->tags = explode( ',', $data->tags );
                }
                // removes # if first tags starts with hash #
                foreach ( $data->tags as $key => $tags ) {
                    if ( stripos( $tags, '#' ) === 0 ) {
                        $data->tags[$key] = substr( $tags, 1, strlen( $tags ) );
                    }
                    if ( strpos( $tags, '_' ) !== false ) {
                        $data->tags[$key] = ltrim( str_replace( '_', ' ', $tags ) );
                    }
                }
                $tag_array = array_filter( $data->tags, function ( $arrayEntry ) {
                    return preg_match( '/^[\\p{L}\\p{N}\\s\\-\']+$/u', $arrayEntry );
                } );
                $thtags = array_splice( $tag_array, 0, 13 );
                if ( is_array( $thtags ) && count( $thtags ) > 0 ) {
                    foreach ( $thtags as $arrayEntry ) {
                        if ( strlen( $arrayEntry ) <= 20 ) {
                            $tag_final[] = $arrayEntry;
                        } else {
                            $tag_final[] = substr( $arrayEntry, 0, 19 );
                        }
                    }
                    $data->tags = array_unique( $tag_final );
                } else {
                    $data->tags = null;
                }
            } else {
                $data->tags = '';
            }
            if ( isset( $data->title ) && strlen( $data->title ) > 140 ) {
                $chars = 130;
                preg_match( '/^.{0,' . $chars . '}(?:.*?)\\b/iu', $data->title, $title );
                $data->title = $title[0];
            } else {
                $data->title = ( isset( $data->title ) ? $data->title : 'No Title' );
            }
            if ( isset( $data->title ) && substr_count( $data->title, '$' ) > 0 ) {
                $data->title = html_entity_decode( str_replace( '$', 'USD ', $data->title ) );
            }
            $data->title = str_replace( '&amp;', ' and ', $data->title );
            $data->title = str_replace( '&', ' and ', $data->title );
            if ( stripos( $data->title, '.' ) === 0 || stripos( $data->title, '#' ) === 0 || stripos( $data->title, '"' ) === 0 ) {
                $data->title = substr( $data->title, 1, strlen( $data->title ) );
            }
            if ( substr( $data->title, -1 ) == '"' ) {
                $data->title = substr( $data->title, 0, -1 );
            }
            if ( isset( $data->weight ) && !empty( $data->weight ) && is_string( $data->weight ) ) {
                $weight_value_with_unit = explode( ' ', $data->weight );
                $weight_value = $weight_value_with_unit[0];
            }
            if ( isset( $data->length ) && !empty( $data->length ) && is_string( $data->length ) ) {
                $length_value_with_unit = explode( ' ', $data->length );
                $length_value = $length_value_with_unit[0];
            }
            if ( isset( $data->width ) && !empty( $data->width ) && is_string( $data->width ) ) {
                $width_value_with_unit = explode( ' ', $data->width );
                $width_value = $width_value_with_unit[0];
            }
            if ( isset( $data->height ) && !empty( $data->height ) && is_string( $data->height ) ) {
                $height_value_with_unit = explode( ' ', $data->height );
                $height_value = $height_value_with_unit[0];
            }
            $data->title = html_entity_decode( $data->title );
            $data->description = html_entity_decode( $data->description );
            $data->description = $this->purifyDescrpition( $data->description, $data->title );
            $datatobeuploadedOnEtsy = array(
                'title'                => strip_tags( $data->title ),
                'sku'                  => ( empty( $data->sku ) ? '' : $data->sku ),
                'description'          => ( is_string( $data->description ) ? strip_tags( $data->description ) : '' ),
                'shipping_template_id' => $this->shipping_template_id,
                'state'                => $data->state,
                'item_weight_unit'     => etcpf_get_etsy_settings( 'etsy_weight_unit' ),
                'item_dimensions_unit' => etcpf_get_etsy_settings( 'etsy_dimensions_unit' ),
                'taxonomy_id'          => ( !empty( $current_taxonomy_id ) ? intval( end( $current_taxonomy_id ) ) : 0 ),
                'tags'                 => $data->tags,
                'who_made'             => etcpf_get_etsy_settings( 'who_made_it' ),
                'is_supply'            => intval( etcpf_get_etsy_settings( 'is_supply' ) ),
                'when_made'            => etcpf_get_etsy_settings( 'when_made' ),
                'recipient'            => ( isset( $data->recipient ) ? $data->recipient : 'not_specified' ),
                'style'                => array('Avant garde'),
                'language'             => ( etcpf_get_etsy_settings( 'shop_language' ) ? etcpf_get_etsy_settings( 'shop_language' ) : substr( get_locale(), 0, 2 ) ),
            );
            $return_policy_id = get_option( 'etcpf_return_policies' );
            $tags_setting = etcpf_get_etsy_settings( 'tags_sync' );
            if ( 'no' === $tags_setting ) {
                unset($datatobeuploadedOnEtsy['tags']);
            }
            if ( isset( $data->weight ) ) {
                $datatobeuploadedOnEtsy['item_weight'] = (float) $weight_value;
            }
            if ( isset( $data->production_partners ) && is_string( $data->production_partners ) && !empty( $data->production_partners ) ) {
                $datatobeuploadedOnEtsy['production_partner_ids'] = $this->convertStringToArrayOfIntegers( $data->production_partners );
            }
            if ( isset( $data->processing_profile_id ) ) {
                $datatobeuploadedOnEtsy['readiness_state_id'] = $data->processing_profile_id;
            }
            if ( isset( $data->length ) ) {
                $datatobeuploadedOnEtsy['item_length'] = (float) $length_value;
            }
            if ( isset( $data->width ) ) {
                $datatobeuploadedOnEtsy['item_width'] = (float) $width_value;
            }
            if ( isset( $return_policy_id ) && !empty( $return_policy_id ) ) {
                $datatobeuploadedOnEtsy['return_policy_id'] = $return_policy_id;
            }
            if ( isset( $data->height ) ) {
                $datatobeuploadedOnEtsy['item_height'] = (float) $height_value;
            }
            if ( isset( $data->occasion ) ) {
                $datatobeuploadedOnEtsy['occasion'] = $data->occasion;
            }
            if ( isset( $data->holiday ) ) {
                $datatobeuploadedOnEtsy['holiday'] = $data->holiday;
            }
            if ( isset( $data->materials ) && !empty( $data->materials ) ) {
                $materials = trim( $data->materials, '"' );
                $material_array = json_decode( $materials, true );
                if ( json_last_error() === JSON_ERROR_NONE ) {
                    // Successfully decoded JSON
                    $datatobeuploadedOnEtsy['materials'] = $material_array;
                } else {
                    // Handle non-JSON string
                    $datatobeuploadedOnEtsy['materials'] = array_map( 'trim', explode( ',', $materials ) );
                }
            }
            if ( empty( $data->has_variation ) ) {
                $datatobeuploadedOnEtsy['quantity'] = ( $data->quantity > 0 ? ( $data->quantity < 999 ? (int) floor( $data->quantity ) : 999 ) : 0 );
                // Check if $data->price is set and is numeric
                if ( isset( $data->price ) && is_numeric( $data->price ) ) {
                    $datatobeuploadedOnEtsy['price'] = floatval( $data->price );
                } else {
                    $datatobeuploadedOnEtsy['price'] = 0.0;
                }
            } else {
                if ( !isset( $data->item_group_id ) && empty( $result['listing_id'] ) ) {
                    $datatobeuploadedOnEtsy['quantity'] = ( $data->quantity > 0 ? ( $data->quantity < 999 ? (int) floor( $data->quantity ) : 999 ) : 1 );
                    // Check if $data->price is set and is numeric
                    if ( isset( $data->price ) && is_numeric( $data->price ) && $data->price !== "0.00" ) {
                        $datatobeuploadedOnEtsy['price'] = ( !empty( $data->price ) ? floatval( $data->price ) : (( !empty( $data->sale_price ) ? floatval( $data->sale_price ) : null )) );
                    } else {
                        $parent_product = wc_get_product_id_by_sku( $data->sku );
                        if ( $parent_product == 0 ) {
                            $parent_product = wc_get_product( (int) $data->sku );
                        } else {
                            $parent_product = wc_get_product( $parent_product );
                        }
                        if ( gettype( $parent_product ) == "object" ) {
                            $variations = $parent_product->get_children();
                            $existing_prices = array_map( function ( $variation ) {
                                $variation_ids = wc_get_product( $variation );
                                $variation_price = $variation_ids->get_price();
                                return $variation_price;
                            }, $variations );
                            // Filter out any null values (for variations that may not exist)
                            $existing_prices = array_filter( $existing_prices, function ( $price ) {
                                return $price !== null;
                            } );
                            // Get the minimum price
                            $min_price = ( !empty( $existing_prices ) ? min( $existing_prices ) : 1.0 );
                            $datatobeuploadedOnEtsy['price'] = (float) $min_price;
                        } else {
                            $datatobeuploadedOnEtsy['price'] = 1.0;
                        }
                    }
                }
            }
            /*
            			$data->primary_color = 'Blue';
            			$data->secondary_color = 'Red';*/
            return $datatobeuploadedOnEtsy;
        }

        function convertStringToArrayOfIntegers( $str ) {
            $parts = explode( ',', $str );
            // Split the string by comma
            $integers = array_map( 'intval', $parts );
            // Convert each part to an integer
            return $integers;
        }

        public function purifyDescrpition( $desc, $title ) {
            //For empty description value is object sometimes
            if ( !is_string( $desc ) ) {
                $results = (array) $desc;
                if ( empty( $results ) ) {
                    $desc = $title;
                }
            }
            $cleaned_desc = trim( strip_tags( str_replace( ["\n", " ", "\\u00a0"], "", $desc ) ) );
            if ( strlen( $cleaned_desc ) == 0 ) {
                $formattedDesc = $title;
            } else {
                $formattedDesc = $desc;
            }
            $formattedDesc = preg_replace( [
                '/(?<=<li>)\\s*|\\s*(?=<\\/li>)/',
                '/\\<br(\\s*)?\\/?\\>/i',
                '/(<br)(.*?)(>)/',
                '/\\<\\/li(\\s*)?\\/?\\>/i',
                '/\\<\\/p(\\s*)?\\/?\\>/i',
                '/\\<li(\\s*)?\\/?\\>/i'
            ], [
                "",
                "\n",
                "\n",
                "\n",
                "\n",
                "* "
            ], $formattedDesc );
            $formattedDesc = str_replace( '\\n\\u00a0\\n', '', $formattedDesc );
            $formattedDesc = str_replace( '&nbsp;', ' ', $formattedDesc );
            $formattedDesc = substr( preg_replace( '#\\[[^\\]]+\\]#', '', strip_tags( $formattedDesc ) ), 0, 5000 );
            return strip_tags( $formattedDesc );
        }

        public function returnUploadedStatus( $result ) {
            $variationMessages = json_decode( $result['variation_upload_result'] );
            $responseData = array(
                'id'               => $result['id'],
                'item_id'          => $result['item_id'],
                'data'             => maybe_unserialize( $result['data'] ),
                'listing_id'       => $result['listing_id'],
                'variation_result' => ( isset( $variationMessages->results->products ) ? count( $variationMessages->results->products ) . ' child products were uploaded' : 'The product parent product' ),
                'image_id'         => $result['listing_image_id'],
                'updatetask'       => false,
            );
            return $responseData;
        }

        public function changeColorstoEtsycolorcodes( $colorname ) {
            $colorandcolorcodesArray = array(
                'beige'     => '1213',
                'black'     => '1',
                'blue'      => '2',
                'bronze'    => '1216',
                'brown'     => '3',
                'clear'     => '1219',
                'copper'    => '1218',
                'gold'      => '1214',
                'gray'      => '5',
                'green'     => '4',
                'orange'    => '6',
                'pink'      => '7',
                'purple'    => '8',
                'rainbow'   => '1220',
                'red'       => '9',
                'rose gold' => '1217',
                'silver'    => '1215',
                'white'     => '10',
                'yellow'    => '11',
            );
            if ( array_key_exists( strtolower( $colorname ), $colorandcolorcodesArray ) ) {
                return $colorandcolorcodesArray[strtolower( $colorname )];
            }
            return false;
        }

        public function uploadColorTypes(
            $listing_id,
            $type,
            $data,
            $attributetypes
        ) {
            if ( $listing_id ) {
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_listings';
                $url = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/listings/{$listing_id}/properties/{$attributetypes}";
                $response = wp_remote_post( $url, array(
                    'timeout'     => 60,
                    'redirection' => 5,
                    'blocking'    => true,
                    'headers'     => array(
                        'Content-Type'  => 'application/json',
                        'Expect'        => '',
                        'x-api-key'     => get_option( 'etcpf_api_key' ),
                        'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                    ),
                    'body'        => json_encode( array(
                        'value_ids' => array($data),
                    ) ),
                ) );
                $response_code = wp_remote_retrieve_response_code( $response );
                $body = wp_remote_retrieve_body( $response );
                return $response;
            }
            return 'NO_LISTING_ID_FOUND';
        }

        public function update_listing_by_id( $id, $args ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE id=%d", array($id) );
            $data = $wpdb->get_row( $sql );
            $response = $this->_CURLFORUPLOAD(
                $data->listing_id,
                'PUT',
                true,
                $data->id,
                $productId = 0,
                $args
            );
            if ( $response == true ) {
                return array(
                    'status'     => 'success',
                    'listing_id' => $data->listing_id,
                    'message'    => 'Item uploaded successfully',
                );
            } else {
                return array(
                    'status'     => 'error',
                    'listing_id' => $data->listing_id,
                    'message'    => $this->failedReason,
                );
            }
        }

        public function checkStatusInEtsy( $listingID ) {
            if ( is_array( $listingID ) ) {
                $listingIDData = $listingID[0];
                $listingID = $listingIDData->listing_id;
            }
            $url = "https://openapi.etsy.com/v3/application/listings/{$listingID}";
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
            if ( wp_remote_retrieve_response_code( $response ) == 200 || wp_remote_retrieve_response_code( $response ) == 201 ) {
                $result = json_decode( wp_remote_retrieve_body( $response ) );
                return $result->state;
            }
            return false;
        }

        public function _CURLFORUPLOAD(
            $listing_id,
            $type,
            $delete_listing_image,
            $id,
            $productId = 0,
            $data = array()
        ) {
            global $wpdb;
            if ( $listing_id == "" ) {
                $listing_id = null;
            }
            $table = $wpdb->prefix . 'etcpf_listings';
            $xml_state = $data['state'];
            $base = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/listings";
            if ( !is_null( $listing_id ) && $listing_id !== '' ) {
                $url = $base . '/' . $listing_id . '?legacy=false';
            } else {
                $url = $base . '?legacy=false';
            }
            $this->resposeData['api-url'] = $url;
            $this->resposeData['type'] = $type;
            $method = ( is_null( $listing_id ) ? 'POST' : 'PATCH' );
            if ( isset( $data['shipping_template_id'] ) ) {
                $data['shipping_profile_id'] = (int) $data['shipping_template_id'];
                unset($data['shipping_template_id']);
            }
            if ( isset( $data['return_policy_id'] ) ) {
                $data['return_policy_id'] = (int) $data['return_policy_id'];
            }
            $response = wp_remote_request( $url, array(
                'method'      => $method,
                'timeout'     => 120,
                'redirection' => 5,
                'blocking'    => true,
                'headers'     => array(
                    'Content-Type'  => 'application/json',
                    'Expect'        => '',
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                ),
                'body'        => json_encode( $data ),
            ) );
            if ( is_wp_error( $response ) ) {
                $error_message = $response->get_error_message();
                $this->failedReason = $error_message;
                $data = array(
                    'uploaded'      => 3,
                    'item_group_id' => 1,
                );
                $wpdb->update( $table, $data, array(
                    'id' => $id,
                ) );
            } else {
                if ( $response && ($response['response']['code'] == 200 || $response['response']['code'] == 201) ) {
                    $result = json_decode( $response['body'] );
                    if ( is_object( $result ) ) {
                        $listing = $result;
                        $this->listing_id = $listing->listing_id;
                        if ( $listing->listing_id ) {
                            $data = array(
                                'listing_id'    => $this->listing_id,
                                'upload_result' => maybe_serialize( $listing ),
                                'uploaded'      => 2,
                                'item_group_id' => 1,
                                'etsy_status'   => 'existing',
                                'error_message' => null,
                                'etsy_state'    => $listing->state,
                            );
                            $this->listing_id = $listing->listing_id;
                            $this->resposeData['current_etsy_state'] = $data['etsy_state'];
                            if ( $wpdb->update( $table, $data, array(
                                'id' => $id,
                            ) ) ) {
                                $this->resposeData['current_etsy_state'] = $data['etsy_state'];
                                return $listing->listing_id;
                            }
                            return $listing->listing_id;
                        } else {
                            $data = array(
                                'error_message' => maybe_serialize( $response['body'] ),
                                'uploaded'      => 3,
                                'item_group_id' => 1,
                            );
                            $this->failedReason = $response['body'];
                            if ( $wpdb->update( $table, $data, array(
                                'id' => $id,
                            ) ) ) {
                                $this->resposeData['current_etsy_state'] = $data['etsy_state'];
                                return $listing->listing_id;
                            }
                            return false;
                        }
                    }
                    $data = array(
                        'error_message' => (string) $response['response']['message'],
                        'uploaded'      => 3,
                        'item_group_id' => 1,
                    );
                    $wpdb->update( $table, $data, array(
                        'id' => $id,
                    ) );
                    $this->failedReason = $response;
                    return false;
                }
                if ( $response['body'] ) {
                    $message_production_partner = '';
                    if ( $productId !== 0 ) {
                        $productId = (string) $productId;
                        $edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $productId ) );
                    } else {
                        $edit_post_link = get_edit_post_link( $this->resposeData['item_id'] );
                    }
                    $quantity_condition = '[{"path":"\\/quantity","type":"empty","message":"cannot be empty"}]';
                    $price_quantity_condition = '[{"path":"\\/price","type":"empty","message":"cannot be empty"},{"path":"\\/quantity","type":"empty","message":"cannot be empty"}]';
                    $price_condition = '[{"path":"\\/price","type":"empty","message":"cannot be empty"}]';
                    $material_condition = '[{"path":"\\/materials","type":"invalid_characters","message":"contains invalid characters"}]';
                    $material_and_price_condition = '[{"path":"\\/price","type":"empty","message":"cannot be empty"},{"path":"\\/materials","type":"invalid_characters","message":"contains invalid characters"}]';
                    $error_message_decoded = json_decode( $response['body'] );
                    if ( is_array( $error_message_decoded ) ) {
                        $error_path = $error_message_decoded[0];
                        $message_production_partner = $error_path->message;
                    }
                    if ( stripos( $response['body'], 'removed' ) !== false ) {
                        $error_message = "This product is not found in your Etsy shop. Want to re-upload it ? <a class='relist-to-etsy' data-id=" . $id . " href='#_'> Yes </a><br>";
                    } elseif ( stripos( $response['body'], 'Shipping template does not exist.' ) !== false || stripos( $response['body'], 'Shipping profile name does not match the shipping profile type' ) !== false || stripos( $response['body'], "Expected int value for 'shipping_template_id'" ) !== false ) {
                        $error_message = 'Shipping template does not exist. <a href="admin.php?page=etsy-export-feed-shipping&fetch=true">Refetch Shipping Template.</a>';
                    } elseif ( stripos( $response['body'], 'Invalid Shipping Data' ) !== false ) {
                        $error_message = "Length must be greatest dimension or the weight must be in the range of shipping carrier. Please contact your shipping carrier for more details.<br><a href='{$edit_post_link}' target='_blank'>Edit Product</a> | <a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "The listing is missing 'item_weight', 'item_length', 'item_width', 'item_height', 'item_weight_unit' or 'item_dimensions_unit'" ) !== false ) {
                        $error_message = "For Calculated Shipping, Length, Width, Height, and Weight of Product is mandatory. <a href='{$edit_post_link}' target='_blank'>Click here</a> to check if anyone is missing.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "This listing uses a calculated shipping profile and must have a weight unit defined." ) !== false ) {
                        $error_message = "Product weight unit is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert weight and re-upload. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], $quantity_condition ) !== false ) {
                        $error_message = "Product quantity is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert quantity and re-upload.";
                    } elseif ( stripos( $response['body'], $material_condition ) !== false ) {
                        $error_message = "Product material contains invalid characters. <a href='{$edit_post_link}' target='_blank'>Click here</a> to remove invalid characters and re-upload.";
                    } elseif ( stripos( $response['body'], $material_and_price_condition ) !== false ) {
                        $error_message = "Product material contains invalid characters and price is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to edit product and re-upload.";
                    } elseif ( stripos( $response['body'], $price_quantity_condition ) !== false ) {
                        $error_message = "Product quantity and price is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to update product and re-upload.";
                    } elseif ( stripos( $response['body'], $price_condition ) !== false ) {
                        $error_message = "Product price is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert price and re-upload.";
                    } elseif ( stripos( $response['body'], "This listing uses a calculated shipping profile. Weight is required and must be greater than 0" ) !== false ) {
                        $error_message = "Product weight is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "This listing uses a calculated shipping profile. Length is required and must be greater than 0" ) !== false ) {
                        $error_message = "Product length is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "This listing uses a calculated shipping profile. Height is required and must be greater than 0" ) !== false ) {
                        $error_message = "Product height is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "Weight must be greater than 0." ) !== false ) {
                        $error_message = "Product Weight must be greater than zero. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "Height must be greater than 0." ) !== false ) {
                        $error_message = "Product Height must be greater than zero. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "Length must be greater than 0." ) !== false ) {
                        $error_message = "Product Length must be greater than zero.<a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "Width must be greater than 0." ) !== false ) {
                        $error_message = "Product Width must be greater than zero.<a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "This listing uses a calculated shipping profile. Width is required and must be greater than 0" ) !== false ) {
                        $error_message = "Product width is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert dimension and re-upload.<br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>";
                    } elseif ( stripos( $response['body'], "All combinations of property values must be supplied." ) !== false ) {
                        $error_message = "Please make sure that all value of attributes are present in variation before uploading to Etsy.<a href='{$edit_post_link}' target='_blank'>Edit Product</a>";
                    } elseif ( stripos( $error_message_decoded->error, "Expected float value for 'price' (got string)." ) !== false ) {
                        $error_message = "Product price is missing. <a href='{$edit_post_link}' target='_blank'>Click here</a> to insert price and re-upload.";
                    } elseif ( stripos( $message_production_partner, "Oh dear, you cannot sell this item on Etsy." ) !== false ) {
                        $error_message = "You may require a production partner to upload the product to Etsy. Please edit the feed in that case. If that is not the case please <a href='https://www.exportfeed.com/contact/ target='_blank'>contact support</a>.";
                    } elseif ( stripos( $error_message_decoded->error, "There was a problem with /materials : contains invalid characters" ) !== false ) {
                        $error_message = "Product material contains invalid characters.<a href='{$edit_post_link}' target='_blank'>Click here</a> to remove invalid characters and re-upload.";
                    } else {
                        $error_message = $response['response']['message'] . ': ' . $response['body'];
                    }
                } else {
                    $error_message = 'SOMETHING WENT WRONG WITH ETSY. NOTHING WAS GIVEN BACK AS RESPONSE. TRY AGAIN. THANKS';
                }
                $data = array(
                    'error_message' => $error_message,
                    'uploaded'      => 3,
                );
                if ( $response['body'] == "Can't move a listing from state removed to state draft" ) {
                    $data['etsy_status'] = 'removed';
                }
                if ( stripos( $response['body'], 'removed' ) !== false ) {
                    $data['etsy_status'] = 'removed';
                }
                $this->failedReason = $error_message;
                $this->resposeData['current_etsy_state'] = "failed";
                $data['etsy_state'] = $this->resposeData['current_etsy_state'];
                $wpdb->update( $table, $data, array(
                    'id' => $id,
                ) );
            }
            return false;
        }

        public function updateApiLimitVal( $current_api_set ) {
            $newvalue = intval( $current_api_set ) + 1;
            update_option( 'etsy_api_count', $newvalue );
            return true;
        }

        public function get_variation_from_feed( $parentId ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listing_variations';
            $qry = $wpdb->prepare( "SELECT * FROM {$table} WHERE parent_id=%d", array($parentId) );
            $variations = $wpdb->get_results( $qry );
            if ( is_array( $variations ) ) {
                return $variations;
            }
            return null;
        }

        public function get_variation( $idProduct ) {
            if ( function_exists( 'get_product' ) ) {
                $product = wc_get_product( $idProduct );
                if ( $product->is_type( 'variable' ) ) {
                    $product = new WC_Product_Variable($idProduct);
                    $available_variations = $product->get_available_variations();
                    // get all child variations
                    /*$variation_variations = $product->get_variation_attributes();*/
                    // get all attributes by variations
                    $result = array($available_variations);
                    // only to see the result you can use var_dump, error_log, etc.
                    $variation_data = array();
                    $variation_price = array();
                    $variation_price = array();
                    $variation_quantity = array();
                    $variation_sku = array();
                    $i = 0;
                    foreach ( $result[0] as $key => $value ) {
                        $variation_data[$i] = $value['attributes'];
                        if ( $value['display_price'] ) {
                            $variation_price[$i] = $value['display_price'];
                        }
                        $variation_sku[$i] = $value['sku'];
                        $variation_quantity[$i] = $value['max_qty'];
                        $i++;
                    }
                    $varresult = array(
                        'variation_data'  => $variation_data,
                        'variation_price' => $variation_price,
                        'variation_sku'   => $variation_sku,
                        'quantity'        => $variation_quantity,
                    );
                    return $varresult;
                } else {
                    return false;
                }
            }
        }

        public function get_images( $productId, $feature_image ) {
            if ( function_exists( 'WC_product' ) ) {
                $product = new WC_product($productId);
            } elseif ( function_exists( 'wc_get_product' ) ) {
                $product = wc_get_product( $productId );
            } else {
                return null;
            }
            if ( gettype( $product ) == 'boolean' ) {
                return null;
            }
            $attachmentIds = $product->get_gallery_image_ids();
            $imgUrls = array();
            foreach ( $attachmentIds as $attachmentId ) {
                $imgUrls[] = wp_get_attachment_url( $attachmentId );
            }
            $this->resposeData['product_type'] = $product->is_type( 'variable' );
            if ( $product->is_type( 'variable' ) ) {
                $variationImages = $this->getVariationImages( $product->get_available_variations(), $feature_image );
            } else {
                $variationImages = false;
            }
            if ( $imgUrls && $variationImages ) {
                return $this->mergeAndUnique( $variationImages, $imgUrls );
            } elseif ( $imgUrls ) {
                return array_values( array_unique( $imgUrls ) );
            } elseif ( $variationImages ) {
                return array_values( array_unique( $variationImages ) );
            } else {
                return false;
            }
        }

        function mergeAndUnique( $array1, $array2 ) {
            // Merge arrays
            $merged = array_merge( $array1, $array2 );
            // Remove duplicates while preserving keys
            $unique = [];
            foreach ( $merged as $key => $value ) {
                if ( !in_array( $value, $unique ) ) {
                    $unique[$key] = $value;
                }
            }
            // Re-index the array to ensure keys are in ascending order without gaps
            return array_values( $unique );
        }

        public function getVariationImages( $variations, $feature_image ) {
            $images = [];
            $attributeImages = [];
            $colorImages = [];
            // Define an array of color keywords in different languages
            $color_keywords = [
                'color',
                // English
                'couleur',
                // French
                'farbe',
                // German
                'cor',
                // Portuguese
                'colour',
                // British English
                'fárbe',
                // Another German variant
                'metal color',
                // Specific term
                'pa_color',
                'pa_couleur',
                'pa_farbe',
                'pa_cor',
                'pa_colour',
                'pa_fárbe',
                'pa_metal_color',
                'pa_attribute_color',
                'pa_attribute_couleur',
                'pa_attribute_farbe',
                'pa_attribute_cor',
                'pa_attribute_colour',
                'pa_attribute_fárbe',
                'pa_attribute_metal_color',
            ];
            foreach ( $variations as $variation ) {
                if ( !isset( $variation['image']['full_src'] ) ) {
                    continue;
                    // Skip this iteration if 'full_src' is not set.
                }
                if ( $feature_image === $variation['image']['full_src'] ) {
                    continue;
                    // Skip this iteration if it's the same as the feature image.
                }
                $hasColorAttribute = false;
                // Collect images based on their attributes.
                foreach ( $variation['attributes'] as $attribute => $value ) {
                    $lowerAttribute = strtolower( $attribute );
                    // Check if the attribute name matches any of the color keywords
                    if ( array_reduce( $color_keywords, function ( $carry, $keyword ) use($lowerAttribute) {
                        return $carry || preg_match( "/{$keyword}/i", $lowerAttribute );
                    }, false ) ) {
                        // Check if the color value has already been set
                        if ( !isset( $colorImages[$value] ) ) {
                            $colorImages[$value] = $variation['image']['full_src'];
                            $hasColorAttribute = true;
                        }
                    }
                    $attributeImages[$attribute][$value][] = $variation['image']['full_src'];
                }
                // If this variation doesn't have a color attribute, add its image to the main images array
                if ( !$hasColorAttribute ) {
                    $images[] = $variation['image']['full_src'];
                }
            }
            // If we have color-based images, use them
            if ( !empty( $colorImages ) ) {
                return array_values( $colorImages );
            }
            // If no color-based images, use the first attribute's images
            if ( empty( $images ) ) {
                foreach ( $attributeImages as $attribute => $values ) {
                    foreach ( $values as $value => $imagesByValue ) {
                        $images[] = $imagesByValue[0];
                    }
                    break;
                    // Only use the first attribute
                }
            }
            return $images;
        }

        public function submit_listing_images(
            $listing_id,
            $db_listing_id,
            $item_id,
            $feature_image,
            $overwrite,
            $upload_additional = false
        ) {
            $returnvalue = false;
            if ( $feature_image ) {
                $filename = 'temp.jpg';
                $result = $this->ManageImageForUplaod(
                    $item_id,
                    $feature_image,
                    $overwrite,
                    $listing_id,
                    $filename,
                    $rank = 1
                );
                if ( $result ) {
                    $data = array(
                        'listing_image_id' => $result,
                    );
                    $trans = $this->logUploadResult( $data, $listing_id );
                    $returnvalue = $result;
                } else {
                    $data = array(
                        'listing_image_id' => null,
                    );
                    $trans = $this->logUploadResult( $data, $listing_id );
                    $returnvalue = ( $trans ? $result : false );
                }
            }
            if ( $upload_additional == true ) {
                $additional_images = $this->get_images( $item_id, $feature_image );
                $this->resposeData['additional_images'] = $additional_images;
                $current_images_in_etsy = $this->get_listing_images_from_etsy( $listing_id );
                $count_current_images_in_etsy = $current_images_in_etsy->count;
                if ( $additional_images ) {
                    $additional_image_id = array();
                    $count = min( count( $additional_images ), 9 );
                    //9
                    for ($t = 0; $t < $count; $t++) {
                        $rank = ( $feature_image ? $t + 2 : $t + 1 );
                        $filename = 'temp' . $this->generateRandomString( 10 ) . '.jpg';
                        $result = $this->ManageImageForUplaod(
                            $item_id,
                            $additional_images[$t],
                            $overwrite,
                            $listing_id,
                            $filename,
                            $rank
                        );
                        if ( $result ) {
                            $additional_image_id[$t] = $result;
                        }
                    }
                    $count += ( $feature_image ? 1 : 0 );
                    if ( $count_current_images_in_etsy > $count ) {
                        $to_delete_images = array_filter( (array) $current_images_in_etsy->results, function ( $value ) use($count) {
                            return $value->rank > $count;
                        } );
                        foreach ( $to_delete_images as $image ) {
                            $matching_listing_id = $image->listing_id;
                            $matching_listing_image_id = $image->listing_image_id;
                            $this->delete_listing_image_from_etsy( $this->shop_id, $matching_listing_id, $matching_listing_image_id );
                        }
                    }
                    if ( $additional_image_id ) {
                        $data = array(
                            'additional_image_id' => implode( ',', $additional_image_id ),
                        );
                        $trans = $this->logUploadResult( $data, $listing_id );
                    } else {
                        $data = array(
                            'additional_image_id' => null,
                        );
                        $trans = $this->logUploadResult( $data, $listing_id );
                    }
                } else {
                    $count = 1;
                    if ( $count_current_images_in_etsy > $count ) {
                        $to_delete_images = array_filter( (array) $current_images_in_etsy->results, function ( $value ) use($count) {
                            return $value->rank > $count;
                        } );
                        foreach ( $to_delete_images as $image ) {
                            $matching_listing_id = $image->listing_id;
                            $matching_listing_image_id = $image->listing_image_id;
                            $this->delete_listing_image_from_etsy( $this->shop_id, $matching_listing_id, $matching_listing_image_id );
                        }
                    }
                }
            }
            return $returnvalue;
        }

        public function ManageImageForUplaod(
            $item_id,
            $image,
            $overwrite,
            $listing_id,
            $filename,
            $rank
        ) {
            if ( $image && stripos( $image, 'http' ) !== false ) {
                global $wpdb;
                $tbl = $wpdb->prefix . 'etcpf_listings';
                $wp_dir = wp_upload_dir( 'basedir' );
                $dir = $wp_dir['basedir'];
                if ( !file_exists( $dir . '/fetchedfiles' ) ) {
                    if ( is_writable( $dir ) ) {
                        mkdir( $dir . '/fetchedfiles' );
                    } else {
                        echo '<pre>';
                        print_r( 'Directory ' . $dir . ' is not writable. Please update the file permission' );
                        echo '</pre>';
                        exit;
                    }
                }
                $curlfiledDir = $dir . '/fetchedfiles/';
                $wp_dir = wp_upload_dir();
                $checkImageHost = parse_url( $image );
                $serverHost = sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) );
                if ( isset( $checkImageHost['host'] ) && preg_match_all( '#[-a-zA-Z0-9@:%_\\+.~\\#?&//=]{2,256}\\.[a-z]{2,4}\\b(\\/[-a-zA-Z0-9@:%_\\+.~\\#?&//=]*)?#si', $checkImageHost['host'], $serverHost ) ) {
                    $imagePath = str_replace( $wp_dir['baseurl'], $wp_dir['basedir'], $image );
                    $imageName = str_replace( $wp_dir['baseurl'], '', $image );
                    $array = explode( '/', $imageName );
                    $imageName = end( $array );
                    $realpath = realpath( $imagePath );
                    if ( !file_exists( $realpath ) ) {
                        // checks if the image is available to view
                        if ( !$this->check_wp_image_url_exists( $image ) ) {
                            $this->failedReason = "Image Doesn't Exists";
                            return null;
                        }
                        // Hosting providers like WPEngine supports viewing image directly from S3 buckets
                        // so save those images inside /fetchedfiles
                        $operation = $this->save_remote_image_if_exists( $image, $curlfiledDir, $filename );
                        if ( $operation ) {
                            $imagePath = realpath( $curlfiledDir . $filename );
                            $imageName = $filename;
                        }
                    }
                } else {
                    $operation = $this->save_remote_image_if_exists( $image, $curlfiledDir, $filename );
                    if ( !$operation ) {
                        $this->failedReason = 'IMAGE IS LOADED FROM CDN AND COULD NOT BE FETCHED';
                        return null;
                    }
                    $imagePath = realpath( $curlfiledDir . $filename );
                    $imageName = basename( $image );
                }
                if ( $imageName ) {
                    $result = $this->_CURLIMAGE_TO_ETSY(
                        $listing_id,
                        $imagePath,
                        $overwrite,
                        $rank
                    );
                    $this->defineImageAndIdLink( $result, $imageName, $item_id );
                    if ( $result ) {
                        return $result;
                    }
                    return null;
                }
                return null;
            }
            return 'empty image';
        }

        function check_wp_image_url_exists( $url ) {
            $ch = curl_init( $url );
            curl_setopt( $ch, CURLOPT_NOBODY, true );
            curl_exec( $ch );
            $response = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
            curl_close( $ch );
            if ( $response != 200 ) {
                return false;
            }
            return true;
        }

        public function save_remote_image_if_exists( $image, $curlfiledDir, $filename ) {
            $response = wp_remote_get( $image );
            $response_code = wp_remote_retrieve_response_code( $response );
            $body = wp_remote_retrieve_body( $response );
            if ( $response_code != 200 ) {
                return false;
            }
            $fp = fopen( $curlfiledDir . $filename, 'wb' );
            fwrite( $fp, $body );
            fclose( $fp );
            return true;
        }

        //Get listing Image from Etsy
        public function get_listing_images_from_etsy( $listing_id ) {
            $url = "https://openapi.etsy.com/v3/application/listings/{$listing_id}/images";
            $listing_images = wp_remote_get( $url, array(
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
            if ( !is_wp_error( $listing_images ) ) {
                $listing_images = json_decode( wp_remote_retrieve_body( $listing_images ) );
                return $listing_images;
            }
        }

        //Delete Listing Image from Etsy
        public function delete_listing_image_from_etsy( $shop_id, $listing_id, $listing_image_id ) {
            $delete_listing_image_url = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/listings/{$listing_id}/images/{$listing_image_id}";
            $delete_image_result = wp_remote_request( $delete_listing_image_url, array(
                'method'  => 'DELETE',
                'headers' => array(
                    'Content-Type'  => 'application/json',
                    'Expect'        => '',
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                ),
            ) );
            if ( !is_wp_error( $delete_image_result ) ) {
                return true;
            } else {
                return false;
            }
        }

        public function _CURLIMAGE_TO_ETSY(
            $listing_id,
            $image_file,
            $overwrite,
            $rank
        ) {
            $url = "https://openapi.etsy.com/v3/application/shops/{$this->shop_id}/listings/{$listing_id}/images";
            // $url_to_send = $this->prepareHash( $url, 'POST' );
            $boundary = wp_generate_password( 24 );
            $headers = array(
                'content-type'  => 'multipart/form-data; boundary=' . $boundary,
                'x-api-key'     => get_option( 'etcpf_api_key' ),
                'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
            );
            $payload = '';
            $payload .= '--' . $boundary;
            $payload .= "\r\n";
            $payload .= 'Content-Disposition: form-data; name="image"; filename="' . basename( $image_file ) . '"' . "\r\n";
            $payload .= "\r\n";
            $payload .= file_get_contents( $image_file );
            $payload .= "\r\n";
            $payload .= '--' . $boundary . "\r\n";
            $payload .= 'Content-Disposition: form-data; name="listing_id"' . "\r\n";
            $payload .= "\r\n";
            $payload .= $listing_id . "\r\n";
            $payload .= '--' . $boundary . "\r\n";
            $payload .= 'Content-Disposition: form-data; name="rank"' . "\r\n";
            $payload .= "\r\n";
            $payload .= $rank . "\r\n";
            $payload .= '--' . $boundary . "\r\n";
            $payload .= 'Content-Disposition: form-data; name="overwrite"' . "\r\n";
            $payload .= "\r\n";
            $payload .= $overwrite . "\r\n";
            $payload .= '--' . $boundary . '--' . "\r\n";
            $response = wp_remote_post( $url, array(
                'headers' => $headers,
                'body'    => $payload,
            ) );
            $result = ( !is_wp_error( $response ) ? json_decode( wp_remote_retrieve_body( $response ) ) : null );
            if ( $result && isset( $result->listing_image_id ) ) {
                $listing_image_id = $result->listing_image_id;
                return $listing_image_id;
            }
            return false;
        }

        public function defineImageAndIdLink( $id, $imageName, $item_id ) {
            if ( $id ) {
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_image_links';
                $getid = $wpdb->get_var( "SELECT id FROM {$table} WHERE image_name='{$imageName}'" );
                if ( $getid ) {
                    $wpdb->update( $table, array(
                        'remote_image_id' => $id,
                        'image_name'      => $imageName,
                    ), array(
                        'id' => $getid,
                    ) );
                } else {
                    $wpdb->insert( $table, array(
                        'parent_product_id' => $item_id,
                        'remote_image_id'   => $id,
                        'image_name'        => $imageName,
                    ) );
                }
                return ( $wpdb->last_error ? false : true );
            }
            return false;
        }

        public function logUploadResult( $data, $listing_id ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            if ( $wpdb->update( $table, $data, array(
                'listing_id' => $listing_id,
            ) ) ) {
                return true;
            }
            return false;
        }

        public function set_shipping_template_id( $shipping_template_id ) {
            $this->shipping_template_id = $shipping_template_id;
        }

        public function get_settings() {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_etsy_configuration';
            $settings = $wpdb->get_results( "SELECT * FROM {$table}" );
            foreach ( $settings as $setting ) {
                $title = $setting->configuration_title;
                $this->{$title} = $setting->configuration_value;
                // $this->etsy_api_limit = $setting->etsy_api_limit;
            }
            $feed_table = $wpdb->prefix . 'etcpf_feeds';
            $shipping_template_id_column_exists = $wpdb->get_results( "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$feed_table}' AND column_name = 'SHIPPING_TEMPLATE_ID' " );
            if ( isset( $_REQUEST['id'] ) && !empty( $shipping_template_id_column_exists ) ) {
                $feed_id = $_REQUEST['id'];
                $feed_shipping_template_id = $wpdb->get_results( "SELECT SHIPPING_TEMPLATE_ID FROM {$feed_table} WHERE id = '{$feed_id}'" );
                $this->shipping_template_id = ( empty( $feed_shipping_template_id ) ? get_option( 'etcpf_shipping_template_id' ) : $feed_shipping_template_id[0]->SHIPPING_TEMPLATE_ID );
            } else {
                $this->shipping_template_id = get_option( 'etcpf_shipping_template_id' );
            }
            $this->shop_id = get_option( 'etcpf_shop_id' );
        }

        public function get_submitted_listting( $itemid ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE uploaded > %d AND feed_id = %d", array(1, $itemid) );
            $listing = $wpdb->get_results( $sql );
            if ( count( $listing ) == 0 ) {
                return false;
            }
            return $listing;
        }

        public function get_remaining_listting( $itemid, $task ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE ( uploaded = %d ) AND feed_id = %d", array(intval( $task ), $itemid) );
            $listing = $wpdb->get_results( $sql );
            if ( count( $listing ) == 0 ) {
                return false;
            }
            return true;
        }

        public function checkuploadingListing( $itemid ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE (uploaded != %d AND uploaded!=%d) AND feed_id = %d", array(2, 3, $itemid) );
            $listing = $wpdb->get_results( $sql );
            if ( count( $listing ) == 0 ) {
                return false;
            }
            return $listing;
        }

        public function getListingById( $id ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $data = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} where id=%d", array($id) ), 'ARRAY_A' );
            if ( $data ) {
                return $data;
            }
            return false;
        }

        public function getListingWithflagNull( $itemid ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE ( item_group_id IS NULL) AND feed_id = %d", array($itemid) );
            $listing = $wpdb->get_results( $sql );
            if ( count( $listing ) == 0 ) {
                return true;
            }
            return false;
        }

        public function checkifListingNeedstobeuploaded( $itemid, $listing_id, $task ) {
            $data = array();
            $data['status_with_zero'] = false;
            $data['status_with_four'] = false;
            $data['status_with_five'] = false;
            $data['status_with_one'] = false;
            $data['status_with_three'] = false;
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE ( uploaded = %d ) AND feed_id = %d", array(intval( $task ), $itemid) );
            $listing = $wpdb->get_results( $sql );
            if ( count( $listing ) == 0 ) {
                $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE ( uploaded = %d ) AND feed_id = %d LIMIT 1", array(4, $itemid) );
                $result = $wpdb->get_row( $sql );
                if ( $result ) {
                    $data['status_with_four'] = true;
                    /* Uploading status */
                    if ( $result->listing_id ) {
                        $wpdb->update( $table, array(
                            'uploaded'      => 2,
                            'item_group_id' => null,
                        ), array(
                            'id' => $result->id,
                        ) );
                    } else {
                        $wpdb->update( $table, array(
                            'uploaded'      => 0,
                            'item_group_id' => null,
                        ), array(
                            'id' => $result->id,
                        ) );
                    }
                } else {
                    $data['status_with_four'] = false;
                }
                $data['status_with_three'] = false;
                /* Uploaded with unsuccessful result */
            } else {
                $data['status_with_' . $task] = true;
            }
            return $data;
        }

        public function checkFailedListing( $itemid, $faileduploadstatus ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE ( uploaded = %d ) AND feed_id = %d", array(intval( $faileduploadstatus ), $itemid) );
            $listing = $wpdb->get_results( $sql );
            if ( count( $listing ) > 0 ) {
                return $listing;
            }
            return false;
        }

        public function get_submitted_listing_by_id( $id ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", array($id) );
            $listing = $wpdb->get_row( $sql );
            if ( count( $listing ) == 0 ) {
                return false;
            }
            return $listing;
        }

        /*
        ==============================================================================================================
        			For now not needed.Can use later when etsy supports more than two variations attributes.
        			===============================================================================================================
        
        			public function manageVariation($data = array())
        			{
        			if ($this->globalQuantity == null) {
        			$this->globalQuantity = $this->parent_quantity;
        			}
        
        			$datatobesent = array();
        			$i = 0;
        			foreach ($data as $key => $value) {
        			$datatobesent[$i] = array_values($value);
        			$i++;
        			}
        			$productcombination = $this->combinations($datatobesent);
        
        			if (count($data) > 0) {
        			$k = 0;
        			$products = array();
        			if (count($data) == 1) {
        			foreach ($data as $key => $value) {
        			foreach ($value as $key => $val) {
        			$products[] = array(
        			'property_values' => $productcombination[$k],
        			'sku' => isset($val['sku']) ? $val['sku'] : $this->sku,
        			'offerings' => array(
        			array(
        			'price' => isset($val['price']) ? $val['price'] : $this->globalPrice,
        			'quantity' => isset($val['quantity']) ? $val['quantity'] : $this->globalQuantity,
        			'is_enabled' => 1,
        			),
        			),
        			);
        			$k++;
        			}
        			}
        			} else {
        			foreach ($data as $key => $value) {
        			foreach ($value as $key => $val) {
        			$products[] = array(
        			'property_values' => $productcombination[$k],
        			'sku' => isset($this->sku) ? $this->sku : $val['sku'],
        			'offerings' => array(
        			array(
        			'price' => isset($this->globalPrice) ? $this->globalPrice : $val['price'],
        			'quantity' => $this->globalQuantity,
        			'is_enabled' => 1,
        			),
        			),
        			);
        			$k++;
        			}
        			}
        			}
        
        			}
        			return $products;
        			}
        
        			public function combinations($arrays = array())
        			{
        			$result = array(array());
        			foreach ($arrays as $property => $property_values) {
        			foreach ($property_values as $k => $q) {
        			unset($property_values[$k]['quantity']);
        			unset($property_values[$k]['price']);
        			unset($property_values[$k]['sku']);
        			}
        			$tmp = array();
        			foreach ($result as $result_item) {
        			foreach ($property_values as $property_value) {
        			$array1 = array($property => $property_value);
        			unset($array1[0]['quantity']);
        			unset($array1[0]['price']);
        			unset($array1[0]['sku']);
        			$tmp[] = array_merge($result_item, $array1);
        
        			}
        			}
        			$result = $tmp;
        			}
        			return $result;
        			}
        */
        public function checkPropertyOfEtsy( $attributeName, $custom_attribute_is_used = false, $propertyidsarray = [] ) {
            $attributeName = strtolower( $attributeName );
            if ( (preg_match( '/color/', $attributeName ) || preg_match( '/metal color/', $attributeName ) || preg_match( '/farbe/', $attributeName ) || preg_match( "/fárbe/", strtolower( $attributeName ) ) || preg_match( '/cor/', $attributeName ) || preg_match( "/colour/", strtolower( $attributeName ) ) || preg_match( "/couleur/", strtolower( $attributeName ) )) && !in_array( 200, $propertyidsarray ) ) {
                return 200;
            }
            if ( $custom_attribute_is_used ) {
                return 514;
            }
            return 513;
        }

        public function getVariationDataforEtsy( $listing_id, $variation_data = array() ) {
            $properties = array();
            $product = array();
            $totalVariationAttributes = count( $variation_data['variation_data'][0] );
            if ( intval( $totalVariationAttributes ) <= 2 ) {
                if ( is_array( $variation_data['variation_data'] ) ) {
                    foreach ( $variation_data['variation_data'] as $key => $value ) {
                        if ( is_array( $value ) ) {
                            foreach ( $value as $k => $val ) {
                                $price = null;
                                $price = ( $variation_data['variation_price'][$key] ? $variation_data['variation_price'][$key] : '' );
                                $properties[$k . ':' . $val] = $price . ':' . $variation_data['variation_sku'][$key] . ':' . $variation_data['quantity'][$key];
                            }
                        }
                    }
                    $onpropertyValue = key( $variation_data['variation_data'][0] );
                    foreach ( $variation_data['variation_data'] as $key => $value ) {
                        if ( is_array( $value ) ) {
                            $tempproductdata = array();
                            $temp = array();
                            $custom_attribute_is_used = false;
                            $propertyidsarray = [];
                            foreach ( $value as $k => $val ) {
                                /*$properties[$k.':'.$val] = $variation_data['variation_price'][$key].':'.$variation_data['variation_sku'][$key].':'.$variation_data['quantity'][$key];*/
                                $property_id = $this->checkPropertyOfEtsy( $k, $custom_attribute_is_used, $propertyidsarray );
                                if ( $property_id === 513 ) {
                                    $custom_attribute_is_used = true;
                                }
                                $propertyidsarray[] = $property_id;
                                $property_name = str_replace( 'attribute_pa_', '', $k );
                                $regexp = '/[0-9]-[0-9]/';
                                if ( preg_match( $regexp, $property_name ) ) {
                                    $property_name = preg_replace( '/-/', '.', $property_name );
                                }
                                $property_value = $val;
                                $temp[] = array(
                                    'property_id'   => $property_id,
                                    'property_name' => $property_name,
                                    'values'        => $property_value,
                                );
                                if ( $k == $onpropertyValue ) {
                                    $offerings = $onpropertyValue . ':' . $val;
                                }
                            }
                            $explodedValue = explode( ':', $properties[$offerings] );
                            $tempproductdata['property_values'] = $temp;
                            $tempproductdata['sku'] = $explodedValue[1];
                            $tempproductdata['offerings'] = array(array(
                                'price'      => $explodedValue[0],
                                'quantity'   => ( $explodedValue[2] < 999 ? ( $explodedValue[2] > 0 ? (int) floor( $explodedValue[2] ) : 999 ) : 999 ),
                                'is_enabled' => true,
                            ));
                            $product[] = $tempproductdata;
                        }
                    }
                    $onpropertyId = $this->checkPropertyOfEtsy( $onpropertyValue );
                    $data = array(
                        'data' => array(
                            'products'             => json_encode( $product ),
                            'price_on_property'    => $onpropertyId,
                            'quantity_on_property' => $onpropertyId,
                            'sku_on_property'      => $onpropertyId,
                        ),
                    );
                    return $data;
                } else {
                    $data = array();
                    $data['data'] = 'Expected array value for variation data. Got ' . gettype( $variation_data['variation_data'] ) . ' value.';
                    return $data;
                }
            } else {
                $data = array();
                $data['data'] = 'MORE_THAN_TWO_VARIATION_ATTRIBUTES';
                return $data;
            }
            return null;
        }

        /*End of function*/
        public function getpreparedVariationDataforEtsy(
            $data,
            $listing_id,
            $offeringPrices = null,
            $first_upload = false,
            $productDataFromEtsy = null
        ) {
            $propertyidsarray = array();
            $images = array();
            $overallVariationQuantity = 0;
            $product = array();
            $properties = array();
            $count = 0;
            $offeringPrices = null;
            if ( $first_upload == false ) {
                // Build property mapping once for efficient O(1) lookups
                $property_mapping = [];
                // Build property mapping once for all variations to avoid O(n*m*p) complexity
                $property_mapping = $this->build_property_mapping_from_etsy_response( $productDataFromEtsy );
            }
            if ( $productDataFromEtsy == null ) {
                $offeringPrices = $this->get_offering_prices_from_etsy( $listing_id );
            } else {
                $offeringPrices = $this->get_data_for_offering_prices( $productDataFromEtsy );
            }
            if ( is_array( $data ) ) {
                $attribute_image_mapping = array();
                foreach ( $data as $key => $variation_data ) {
                    $temp = array();
                    $productData = null;
                    error_log( "Variation data111:" . print_r( $variation_data, true ) );
                    if ( isset( $variation_data->data ) ) {
                        $productData = maybe_unserialize( $variation_data->data );
                    }
                    if ( $productData === null && $variation_data !== null ) {
                        $productData = $variation_data;
                    }
                    error_log( "Product data111:" . print_r( $productData, true ) );
                    /**
                     * Forming images inaccordance with variation attribute and product sku
                     * This is later used in variation image upload
                     */
                    if ( isset( $productData->image_link ) && is_string( $productData->image_link ) ) {
                        $imgArray = explode( '/', $productData->image_link );
                        $imgname = end( $imgArray );
                        // Get the SKU.
                        $sku = ( isset( $productData->sku ) ? $productData->sku : $productData->id );
                        // Check for the first attribute.
                        if ( isset( $productData->variation_attributes ) ) {
                            $attributes = json_decode( $productData->variation_attributes, true );
                            $attributes = (array) $attributes;
                            // Check if color attribute exists (either 'color' or 'pa_color')
                            $color_keywords = [
                                'color',
                                // English
                                'couleur',
                                // French
                                'farbe',
                                // German
                                'cor',
                                // Portuguese
                                'colour',
                                // British English
                                'fárbe',
                                // Another German variant
                                'metal color',
                            ];
                            $color_attribute = null;
                            $color_value = null;
                            foreach ( $attributes as $attr_name => $attr_value ) {
                                if ( array_reduce( $color_keywords, function ( $carry, $keyword ) use($attr_name) {
                                    return $carry || preg_match( "/{$keyword}/i", $attr_name );
                                }, false ) ) {
                                    $color_attribute = $attr_name;
                                    $color_value = $attr_value;
                                    break;
                                }
                            }
                            // If color attribute exists, use it
                            if ( $color_attribute !== null ) {
                                $attribute_to_use = $color_attribute;
                                $attribute_value = $color_value;
                            } else {
                                // If no color attribute, use the first attribute (existing approach)
                                reset( $attributes );
                                $attribute_to_use = key( $attributes );
                                $attribute_value = $attributes[$attribute_to_use];
                            }
                            // Use the selected attribute's value as the key for the image
                            if ( isset( $attribute_value ) ) {
                                // Check if we already have an image assigned to this attribute value
                                if ( !isset( $attribute_image_mapping[$attribute_value] ) && !empty( $imgname ) ) {
                                    // If not, set the image name for this attribute value
                                    $attribute_image_mapping[$attribute_value] = $imgname;
                                }
                                // Set the image for the current SKU using the attribute value's image
                                if ( !isset( $images[$sku] ) ) {
                                    $images[$sku] = $attribute_image_mapping[$attribute_value] ?? null;
                                }
                            }
                        }
                    }
                    if ( isset( $productData->variation_attributes ) ) {
                        $attributes = json_decode( $productData->variation_attributes, true );
                        $attributes = (array) $attributes;
                        $onpropertyValue = $this->checkOnProperty( $attributes );
                        $count = count( $attributes );
                        if ( is_array( $attributes ) && $count <= 2 ) {
                            if ( count( $attributes ) <= 0 ) {
                                continue;
                            }
                            $custom_attribute_is_used = false;
                            $propertyidsarray = [];
                            foreach ( $attributes as $k => $value ) {
                                $overallVariationQuantity += $productData->quantity;
                                if ( empty( $properties[$k . ':' . $value] ) ) {
                                    if ( is_object( $productData->sku ) ) {
                                        $sku = (array) $productData->sku;
                                        if ( empty( $sku ) ) {
                                            $productData->sku = '';
                                        } else {
                                            $productData->sku = end( $sku );
                                        }
                                    }
                                    $properties[$k . ':' . $value] = $productData->price . ':' . $productData->sku . ':' . $productData->quantity;
                                }
                                if ( $first_upload == true ) {
                                    $property_id = $this->checkPropertyOfEtsy( $k, $custom_attribute_is_used, $propertyidsarray );
                                } else {
                                    // Use O(1) property mapping lookup instead of O(n*m) function call
                                    $property_id = $this->get_property_id_from_mapping( $property_mapping, $k );
                                    if ( $property_id == null ) {
                                        $property_id = $this->checkPropertyOfEtsy( $k, $custom_attribute_is_used, $propertyidsarray );
                                    }
                                }
                                if ( $property_id === 513 ) {
                                    $custom_attribute_is_used = true;
                                }
                                $propertyidsarray[] = $property_id;
                                $property_name = $k;
                                $regexp = '/[0-9]-[0-9]/';
                                if ( preg_match( $regexp, $property_name ) ) {
                                    $property_name = preg_replace( '/-/', '.', $property_name );
                                }
                                if ( preg_match( $regexp, $value ) ) {
                                    $property_value = preg_replace( '/-/', '.', $value );
                                } else {
                                    $property_value = $value;
                                }
                                if ( empty( $property_value ) ) {
                                    $this->resposeData['empty_property_value_products'] = $productData->sku;
                                    continue;
                                }
                                /* $property_value = $value; */
                                $temp[] = array(
                                    'property_id'   => $property_id,
                                    'property_name' => $property_name,
                                    'values'        => array($property_value),
                                );
                                if ( $k == $onpropertyValue ) {
                                    $offerings = $onpropertyValue . ':' . $value;
                                }
                            }
                            if ( count( $temp ) > 0 ) {
                                $tempproductdata['property_values'] = $temp;
                                $etsy_currency = get_option( 'etcpf_currency_code_etsy' );
                                $woo_currency = get_woocommerce_currency();
                                if ( $etsy_currency != $woo_currency ) {
                                    $conversion_rate = (float) etcpf_get_etsy_settings( 'default_conversion_rate' );
                                } else {
                                    $conversion_rate = 1;
                                }
                                if ( 0 === $conversion_rate || $conversion_rate < 0 ) {
                                    $conversion_rate = 1;
                                }
                                if ( isset( $properties[$offerings] ) ) {
                                    global $wpdb;
                                    $everythingNeeded = explode( ':', $properties[$offerings] );
                                    $tempproductdata['sku'] = $productData->sku;
                                    if ( isset( $productData->use_sale_price ) ) {
                                        if ( $productData->use_sale_price === true ) {
                                            $offeringPrice = ( isset( $productData->sale_price ) ? $productData->sale_price : (( isset( $productData->regular_price ) ? $productData->regular_price : $productData->price )) );
                                        } else {
                                            $offeringPrice = ( isset( $productData->regular_price ) ? $productData->regular_price : $productData->price );
                                        }
                                    } else {
                                        $offeringPrice = ( isset( $productData->regular_price ) ? $productData->regular_price : $productData->price );
                                    }
                                    if ( !$first_upload && 'no' === etcpf_get_etsy_settings( 'price_sync' ) ) {
                                        $price = (float) $offeringPrice;
                                    } else {
                                        $price = $conversion_rate * (float) $offeringPrice;
                                    }
                                    $variation_obj = new WC_Product_variation($productData->id);
                                    $quantity = $this->get_product_quantity( $variation_obj );
                                    $tempproductdata['offerings'] = array(array(
                                        'price'              => $price,
                                        'quantity'           => $quantity,
                                        'is_enabled'         => true,
                                        'readiness_state_id' => (int) $productData->processing_profile_id,
                                    ));
                                } else {
                                    $tempproductdata['offerings'] = array(array(
                                        'price'              => $price,
                                        'quantity'           => $quantity,
                                        'is_enabled'         => true,
                                        'readiness_state_id' => (int) $productData->processing_profile_id,
                                    ));
                                }
                                error_log( "Tempproductdata111:" . print_r( $productData, true ) );
                                // overwrite the variation price with price from Etsy if price_sync is off.
                                // $offeringPrices = $this->get_offering_prices_from_etsy( $listing_id );
                                $price_sync_setting = etcpf_get_etsy_settings( 'price_sync' );
                                error_log( "Offering prices111:" . print_r( $offeringPrices, true ) );
                                if ( is_array( $offeringPrices ) && count( $offeringPrices ) > 0 && !$first_upload ) {
                                    $price_array_key = '';
                                    foreach ( $tempproductdata['property_values'] as $value ) {
                                        if ( $price_array_key !== '' ) {
                                            $price_array_key .= '_-_';
                                        }
                                        $price_array_key .= html_entity_decode( $value['values'][0], ENT_QUOTES, 'UTF-8' );
                                    }
                                    error_log( "Price array key111:" . print_r( $price_array_key, true ) );
                                    if ( isset( $offeringPrices[$price_array_key] ) ) {
                                        if ( $price_sync_setting == 'no' ) {
                                            $tempproductdata['offerings'][0]['price'] = $offeringPrices[$price_array_key]['price'];
                                            // $tempproductdata['offerings'][0]['readiness_state_id'] = $offeringPrices[$price_array_key]['readiness_state_id'];
                                        }
                                        $tempproductdata['offerings'][0]['is_enabled'] = $offeringPrices[$price_array_key]['is_enabled'];
                                    }
                                }
                                $product[] = $tempproductdata;
                            }
                        } else {
                            return 'MORE_THAN_TWO_VARIATION_ATTRIBUTES';
                        }
                    } else {
                        continue;
                        // return false;
                    }
                }
                update_option( 'etcpf_variation_image_linkls', maybe_serialize( $images ) );
                $onpropertyId = $this->checkPropertyOfEtsy( $onpropertyValue );
                $data = array(
                    'products'                    => $product,
                    'price_on_property'           => array_unique( $propertyidsarray ),
                    'quantity_on_property'        => array_unique( $propertyidsarray ),
                    'sku_on_property'             => array_unique( $propertyidsarray ),
                    "readiness_state_on_property" => array_unique( $propertyidsarray ),
                );
                return $data;
            }
            return false;
        }

        /**
         * Build a property name to property_id mapping once for efficient lookups
         */
        public function build_property_mapping_from_etsy_response( $productDataFromEtsy ) {
            $property_mapping = [];
            $product = $productDataFromEtsy->products[0];
            // Single pass to build the complete mapping
            foreach ( $product->property_values as $property_value ) {
                // Skip invalid entries
                if ( empty( $property_value->property_name ) || empty( $property_value->values ) ) {
                    continue;
                }
                $property_name = strtolower( $property_value->property_name );
                $property_id = $property_value->property_id;
                // Map exact property names
                $property_mapping[$property_name] = $property_id;
                // Special mapping for color attributes
                if ( $property_name === 'Primary color' || $property_name === 'Secondary color' ) {
                    $property_mapping['color'] = $property_id;
                }
            }
            return $property_mapping;
        }

        /**
         * Get property_id using pre-built mapping (O(1) lookup)
         */
        public function get_property_id_from_mapping( $property_mapping, $attribute_name ) {
            $attribute_name = strtolower( $attribute_name );
            // Direct lookup from mapping
            if ( isset( $property_mapping[$attribute_name] ) ) {
                return $property_mapping[$attribute_name];
            }
            // Return defaults if not found
            return ( $attribute_name === 'color' ? 200 : null );
        }

        /**
         * @deprecated Use build_property_mapping_from_etsy_response() and get_property_id_from_mapping() instead
         */
        public function get_property_id_from_etsy_response( $productDataFromEtsy, $attribute_name ) {
            $is_color_search = $attribute_name === 'color';
            $target_names = ( $is_color_search ? ['Primary color', 'Secondary color'] : [$attribute_name] );
            // Single pass through all property_values
            foreach ( $productDataFromEtsy->products as $product ) {
                foreach ( $product->property_values as $property_value ) {
                    // Combined validation check
                    if ( empty( $property_value->property_name ) || empty( $property_value->values ) ) {
                        continue;
                    }
                    // Direct comparison using in_array for efficiency
                    if ( in_array( $property_value->property_name, $target_names, true ) ) {
                        return $property_value->property_id;
                    }
                }
            }
            // Return default for color if no Primary/Secondary color found
            return ( $is_color_search ? 200 : 513 );
        }

        public function get_product_quantity( $product ) {
            if ( $product->get_stock_quantity() > 0 && $product->get_stock_quantity() <= 999 ) {
                return (int) floor( $product->get_stock_quantity() );
            } elseif ( $product->get_stock_quantity() > 0 && $product->get_stock_quantity() > 999 ) {
                return 999;
            } elseif ( $product->get_manage_stock() === false && $product->get_stock_status() === 'instock' && null !== etcpf_get_etsy_settings( 'default_stock_quantity' ) ) {
                return (int) floor( etcpf_get_etsy_settings( 'default_stock_quantity' ) );
            } elseif ( $product->get_stock_status() === 'instock' && null === etcpf_get_etsy_settings( 'default_stock_quantity' ) ) {
                return 999;
            } elseif ( $product->get_manage_stock() === false && $product->get_stock_status() === 'outofstock' ) {
                return 0;
            } elseif ( $product->get_manage_stock() === true && $product->get_stock_quantity() === 0 ) {
                return 0;
            } else {
                return 0;
            }
        }

        public function checkOnProperty( $attributes ) {
            if ( $onpropertyvalue = get_option( 'etsy_variation_on_property_' . $this->feedID ) ) {
                if ( array_key_exists( $onpropertyvalue, $attributes ) ) {
                    return $onpropertyvalue;
                } else {
                    return key( array_reverse( $attributes ) );
                }
            } else {
                return key( $attributes );
            }
        }

        public function variationUpload( $listing_id, $variation_data = array() ) {
            /**
             * $preparedVariation = $this->testSinglyVariatedFormat();
             * $preparedVariation = $this->getpreparedVariationDataforEtsy($variation_data, $listing_id, $first_upload);
             * $preparedVariation = $this->getVariationDataforEtsy($variation_data, $listing_id);
             */
            $preparedVariation = $variation_data;
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            if ( is_array( $preparedVariation ) || count( $preparedVariation ) > 0 && (isset( $preparedVariation['data'] ) && $preparedVariation['data'] !== 'MORE_THAN_TWO_VARIATION_ATTRIBUTES') ) {
                $this->updateApiLimitVal( get_option( 'etsy_api_count' ) );
                $url = 'https://openapi.etsy.com/v3/application/listings/' . $listing_id . '/inventory';
                // $acc_req = $this->prepareHash( $url, 'PUT', $type = true );
                error_log( "Prepared Variation:" . print_r( $preparedVariation, true ) );
                $response = wp_remote_request( $url, array(
                    'timeout'     => 120,
                    'redirection' => 5,
                    'blocking'    => true,
                    'method'      => 'PUT',
                    'headers'     => array(
                        'Content-Type'  => 'application/json',
                        'Expect'        => '',
                        'x-api-key'     => get_option( 'etcpf_api_key' ),
                        'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                    ),
                    'body'        => json_encode( $preparedVariation ),
                ) );
                $response = wp_remote_retrieve_body( $response );
                $response_body = json_decode( $response );
                error_log( "Response Body111:" . print_r( $response_body, true ) );
                if ( !isset( $response_body->error ) ) {
                    $data = array(
                        'variation_upload_result' => $response,
                        'error_message'           => null,
                        'uploaded'                => 2,
                    );
                    $wpdb->update( $table, $data, array(
                        'listing_id' => $listing_id,
                    ) );
                    $VarResult = json_decode( $response );
                    if ( property_exists( $VarResult, 'products' ) ) {
                        return $VarResult;
                    } else {
                        $this->variation_upload_message = $response;
                        return true;
                    }
                } else {
                    if ( $listing_id ) {
                        $data = array(
                            'error_message' => json_encode( array(
                                'count'         => 0,
                                'result'        => 'Something went wrong on variation upload. You can reupload variations while listing upload is completed. Thanks.',
                                'uploaded'      => 2,
                                'error_message' => $response_body->error,
                            ) ),
                            'uploaded'      => 3,
                        );
                        $wpdb->update( $table, $data, array(
                            'listing_id' => $listing_id,
                        ) );
                        $this->failedReason = $response_body->error;
                        $this->variation_upload_message = $response_body->error;
                        // $this->variation_upload_message = "There was some problem uploading variation of this item, which etsy did not provide in response. Please try again later or <a href='https://www.exportfeed.com/contact'>contact</a> us";
                    }
                    return false;
                }
            } else {
                $data = array(
                    'error_message' => json_encode( array(
                        'count'  => 0,
                        'result' => 'Etsy supports only two variation attributes. It looks like you have more than two variation attributes. You better select alternative upload type and reuplad the product. Thank you.',
                    ) ),
                    'uploaded'      => 3,
                );
                $wpdb->update( $table, $data, array(
                    'listing_id' => $listing_id,
                ) );
                $this->variation_upload_message = 'Etsy supports only two variation attributes. It looks like you have more than two variation attributes. You better select alternative upload type and reuplad the product. Thank you.';
            }
            return null;
        }

        public function testSinglyVariatedFormat(
            $pid,
            $available_variations,
            $feed_id,
            $profileid,
            $listing_id,
            $first_upload,
            $reupload,
            $failed_flag,
            $offeringPricesFromEtsy = null
        ) {
            $product = new WC_Product_Variable($pid);
            $invoker = new ETCPF_singleVariationUploadManager();
            $available_variations_array = $product->get_available_variations();
            if ( $offeringPricesFromEtsy == null ) {
                $offeringPrices = $this->get_offering_prices_from_etsy( $listing_id );
            } else {
                $offeringPrices = $offeringPricesFromEtsy;
            }
            if ( is_array( $available_variations_array ) && count( $available_variations_array ) > 0 ) {
                $EtsyFormatVariation = $invoker->getFormattedVariation(
                    $available_variations_array,
                    $available_variations,
                    $feed_id,
                    $profileid,
                    $first_upload,
                    $reupload,
                    $failed_flag,
                    $pid,
                    $offeringPrices
                );
                $data = array(
                    'products'             => $EtsyFormatVariation,
                    'price_on_property'    => array(513),
                    'quantity_on_property' => array(513),
                    'sku_on_property'      => array(513),
                );
                return $data;
            }
            return false;
        }

        public function listing_report( $feedId ) {
            /*
             *
             * @Todo: Shoulod be implemented later
             * */
            echo '<pre>';
            print_r( 'came' );
            echo '</pre>';
            exit;
        }

        public function makelistingUnuploaded( $itemid, $id, $type ) {
            global $wpdb;
            $table = $wpdb->prefix . 'etcpf_listings';
            $wpdb->update( $table, array(
                'uploaded' => 6,
            ), array(
                'id'      => $id,
                'feed_id' => $itemid,
            ) );
            if ( !$wpdb->last_error ) {
                return true;
            }
            return false;
        }

        public function submissionCheck( $sku ) {
            global $wpdb;
            $syncTable = $wpdb->prefix . 'etcpf_etsy_sync';
            // $table = $wpdb->prefix . 'etcpf_listings';
            if ( $sku ) {
                $data = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM {$syncTable} WHERE sku=%s", array($sku) ) );
                if ( $data ) {
                    return $data;
                } else {
                    return false;
                }
            }
            return false;
        }

        public function generateRandomString( $length = 10 ) {
            $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
            $charactersLength = strlen( $characters );
            $randomString = '';
            for ($i = 0; $i < $length; $i++) {
                $randomString .= $characters[rand( 0, $charactersLength - 1 )];
            }
            return $randomString;
        }

        // This function updates order shipment details from woocommerce to etsy if the detail is not added
        public function update_etsy_order_shipment( $receipt_id, $tracking_details ) {
            require_once 'order_fulfillment.php';
            $fulfill = new Order_FulFillment();
            $shop_id = get_option( 'etcpf_shop_id' );
            $url = 'https://api.etsy.com/v3/application/shops/' . $shop_id . '/receipts/' . $receipt_id . '/tracking';
            return $fulfill->withTrackingDetails(
                $url,
                $tracking_details['tracking_code'],
                $tracking_details['carrier_name'],
                $tracking_details['send_bcc']
            );
        }

        public function _curlGetRequestV3( $url ) {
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
            return json_decode( wp_remote_retrieve_body( $response ), true );
        }

        /**
         * Checks it the receipt id has any shipment. If it contains then it returns true
         *
         * @param $shop_id
         * @param $receipt_id
         *
         * @return bool
         */
        public function check_if_order_contains_any_shipment( $shop_id, $receipt_id ) : bool {
            $url = 'https://api.etsy.com/v3/application/shops/' . $shop_id . '/receipts/' . $receipt_id;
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
            $api_response = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( !$api_response['is_shipped'] ) {
                return false;
            }
            return true;
        }

        public function get_listings_translations( $listing_id, $params ) {
            $query = http_build_query( $params );
            $url = 'https://openapi.etsy.com/v3/application/listings/' . $listing_id . '?';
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
            if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
                $result = json_decode( wp_remote_retrieve_body( $response ) );
                return $result;
            }
        }

        public function get_receipt_details( $receipt_id ) {
            $shop_id = get_option( 'etcpf_shop_id' );
            $url = 'https://api.etsy.com/v3/application/shops/' . $shop_id . '/receipts/' . $receipt_id;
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
            return json_decode( wp_remote_retrieve_body( $response ), true );
        }

    }

    /*End of Class*/
}