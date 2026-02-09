<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Stop there!' );
}
require_once 'etsy-upload.php';
require_once 'ETCPF_Reverse_Sync.php';
require_once __DIR__ . '/../data/data_overrides.php';
require_once __DIR__ . '/../feeds/basicfeed.php';
require_once __DIR__ . '/../feeds/etsy/feed.php';
require_once __DIR__ . '/../data/ETCPF_Productsw.php';
class ETCPF_Product_uploadhoook extends ETCPF_EtsyUpload {


	/*
	 *
	 * defining private property
	 *      set from constructor
	 * */
	private $product;
	private $db;
	private $listing_table;
	private $feed_table;
	public $images_left;

	/*
	 *
	 * @product is the product id obtained from hook during product update
	 *
	 * */
	function __construct( $product ) {
		parent::__construct();
		$this->product = $product;
		global $wpdb;
		$this->db            = $wpdb;
		$this->listing_table = $this->db->prefix . 'etcpf_listings';
		$this->feed_table    = $this->db->prefix . 'etcpf_feeds';
	}

	/*
	 *
	 * check_if_eligible_toUpload() Checks if the product is already upload to etsy so that update can be done
	 *
	 * wc_get_product woocommerce global function
	 *
	 * getFeedDetails gets the related feed details
	 *
	 * getPreparedData prepares data for uploading to etsy
	 * */
	public function Invoker() {
		$result  = $this->check_if_eligible_toUpload( $this->product );
		if ( isset( $result ) && false !== $result && isset($result->listing_id) && null != $result->listing_id) {
			$product_data_from_etsy = parent::get_listing_price_from_etsy( $result->listing_id );
		} else {
			$product_data_from_etsy = null;
		}
		$product = wc_get_product( $this->product );
		if ( $product ) {
			$product_status = $product->get_status();
		} else {
			return false;
		}
		if ( $product_status == 'publish' ) {
			// CHECK IF THERE IS FLAG SET TO IS_REVERSE_SYNCED =1, IS_LINKED=1 && feed =0 THEN INITIATE DIFFERENT PROCESS AND RETURN FROM HERE BY UPDATING INVENTORY.
			if ( isset( $result ) && isset( $result->listing_id ) && '1' == $result->is_linked ) {
				$get_the_listing_data             = $this->get_listing_data_for_linked_product( $result->listing_id );
				$prepared_data_for_linked_product = $this->handle_linked_products( $get_the_listing_data, $this->product, $result->id, $product_data_from_etsy );
				return $prepared_data_for_linked_product;
			}
		} else {
			global $wpdb;
			$check_linked_status = $wpdb->get_var( $wpdb->prepare( "SELECT is_linked FROM $this->listing_table WHERE item_id = %s", array( $this->product ) ) );
			if ( $check_linked_status != 0 ) {
				$data['item_id']   = 0;
				$data['is_linked'] = 0;
				$data['feed_id']   = 0;
				$delete_from_db    = $wpdb->update( $this->listing_table, $data, array( 'item_id' => $this->product ) );
				if ( $delete_from_db ) {
					return true;
				} else {
					return false;
				}
			} elseif ( empty( $check_linked_status ) ) {
				return false;
			}
		}
		// If the product is uploaded from woo and reverse sync is not initiated then leave the current process as it is
		$feed = $this->check_if_eligible_for_new_Upload( $this->product );
		if ( get_post_type( $this->product ) === 'product' ) {
			$post_status = get_post_status( $this->product );
		}
		try {
			if ( isset( $post_status ) && $post_status === 'publish' ) {
				if ( isset( $feed ) && ! empty( $feed->id ) ) {
					if ( $feed->feed_type == '0' ) {
						$providerClass = 'ETCPF_EtsyFeed';
						$x             = new $providerClass();
						$x->feed_list  = ''; // For Aggregate Provider only
						$x->getFeedData( $feed->category, $feed->remote_category, $feed->filename, $feed->SHIPPING_TEMPLATE_ID, $feed->variation_upload_profile, $feed->variation_upload_type, $feed->production_partner_ids, $feed->processing_profile_id, $feed->id, $feed->category_path, $feed->texonomy_path, false );
					} else {
						global $wpdb;
						$custom_feed_table                 = $wpdb->prefix . 'etcpf_custom_feed_products';
						$check_the_current_product_in_feed = $wpdb->get_results(
							$wpdb->prepare(
								"SELECT feed_id FROM {$custom_feed_table} WHERE product_id = %d ORDER BY added_date DESC LIMIT 1",
								$this->product
							),
							'ARRAY_A'
						);
						if ( $check_the_current_product_in_feed ) {
							$feed_id_flattened = array_merge( ...$check_the_current_product_in_feed );
							$feedDetails       = $this->db
							->get_row(
								$this->db->prepare(
									"SELECT * FROM {$this->feed_table} WHERE id = %d",
									$feed_id_flattened['feed_id']
								)
							);

							if ( $feedDetails ) {
								$mappingClass                       = new ETCPF_Products_Store();
								$products_dataC                     = $mappingClass->getProductsOfParticularFeed( $feedDetails->id );
								$categoriesC                        = $mappingClass->getMappedCategoryOfParticularFeed( $feedDetails->id );
								$categoriesCustomFeed['categories'] = $categoriesC;
								$params                             = array(
									'filename'             => $feedDetails->filename,
									'categories'           => $categoriesCustomFeed,
									'products'             => $products_dataC,
									'feedtype'             => 1,
									'shipping_template_id' => $feedDetails->SHIPPING_TEMPLATE_ID,
									'variation_upload_profile' => $feedDetails->variation_upload_profile,
									'variation_upload_type' => $feedDetails->variation_upload_type,
									'production_partner_ids' => $feedDetails->production_partner_ids,
									'processing_profile_id' => $feedDetails->processing_profile_id,
								);
								$customFeedObj                      = new ETCPF_EtsyFeed();
								$check                              = $customFeedObj->checkIfFeedFileAlreadyExists( $feedDetails->filename );
								$results                            = $customFeedObj->updateCustomFeed( $feedDetails->id, $params, $check );
							} else {
								return false;
							}
						} else {
							return false;
						}
					}
				} else {
					return false;
				}
			} else {
				return false;
			}
		} catch ( Exception $e ) {
			error_log( 'Feed Update failed: ' . $e->getMessage() . ' ' . $feed->id );
		}
		$reupload             = true;
		$product_upload_count = get_option( 'etsy_product_upload_count' );

		if ( function_exists( 'efwpte_fs' ) ) {
			$fs = efwpte_fs();
		} else {
			global $efwpte_fs;
			$fs = $efwpte_fs;
		}

		// check if product is newly created but is linked with uploaded category.
		if ( $post_status === 'publish' ) {
			if ( ( $product_upload_count < 20 && ! $fs->is_paying__premium_only() ) || ( $product_upload_count <= 50 && $fs->is_trial() ) || $fs->is_paying__premium_only() ) {
				if ( ! isset( $result->listing_id ) && isset( $feed->id ) ) {
					if ( $feed->feed_type != '0' ) {
						return false;
					}
					// prepare the listing and write it to listing table.
					if ( $result && is_object( $result ) && isset($result->id) ) {
						$result = $result->id;
					} else {
						$result = null;
					}
					$prepared_listing = $this->prepare_individual_listing( $feed->id, $this->product, $result );
					if ( ! $prepared_listing ) {
						return false;
					}
					// now create $result for newly created product to upload it to etsy.
					$alt_result                    = new stdClass();
					$alt_result->feed_id 		   = isset($result->feed_id) ? $result->feed_id : ($feed->id ?? null);
					$alt_result->listing_id        = null;
					$alt_result->id 			   = (is_object($result) && isset($result->id)) ? $result->id : $prepared_listing;
					$alt_result->etsy_state 	   = (is_object($result) && isset($result->etsy_state)) ? $result->etsy_state : 'draft';
					$alt_result->upload_count_flag = 1;
					$reupload                      = false;
					$result                        = $alt_result;
				}
			} else {
				echo '<div class="notice notice-error is-dismissible"><p>Etsy Sync: Product Upload Limit has been reached. Please upgrade to Pro Plan for automatic collection upload!</p></div>';
				return false;
			}
		} else {
			return false;
		}

		/**
		 * The product and variation listings has been prepared and saved to respective listing tables if the product is newly created.
		 *
		 * @TODO: Prepare materials for auto upload on next version.
		 * @TODO: Prepare product when reuploading old product in next version.
		 */
		if ( isset( $result ) && false !== $result ) {
			try {
				if ( isset( $alt_result ) && $alt_result->upload_count_flag == 1 && null === $result->listing_id ) {
					$first_upload = true;
				} else {
					$first_upload = false;
				}
				$product_details        = wc_get_product( $this->product );
				$feed_details           = $this->getFeedDetails( $result->feed_id );
				$preparedData           = $this->getPreparedData( $product_details, $feed_details, $result, $product_data_from_etsy );
				if ( ! $product_details->is_type( 'variable' ) ) {
					if ( isset( $preparedData['use_sale_price'] ) ) {
						if ( $preparedData['use_sale_price'] === true && $preparedData['has_sale_price'] ) {
							$preparedData['price'] = $preparedData['sale_price'];
						} else {
							$preparedData['price'] = $preparedData['regular_price'];
						}
					} elseif ( isset( $preparedData['regular_price'] ) ) {
						$preparedData['price'] = $preparedData['regular_price'];
					}
					if ( $preparedData['price'] === '0' ) {
						if ( ! empty( $product_data_from_etsy ) ) {
							$product_data_from_etsy_new = $product_data_from_etsy->products[0];
							$price_from_etsy = $product_data_from_etsy_new->offerings[0]->price;
							if ( ! empty( $price_from_etsy ) ) {
								$price = strval( $price_from_etsy->amount / $price_from_etsy->divisor );
							}
							$preparedData['price'] = $price;
						}
					}
					if ( etcpf_get_etsy_settings( 'price_sync' ) == 'no' ) {
						if ( ! empty( $product_data_from_etsy ) ) {
							$product_data_from_etsy_new = $product_data_from_etsy->products[0];
							$price_from_etsy = $product_data_from_etsy_new->offerings[0]->price;
							if ( ! empty( $price_from_etsy ) ) {
								$price = strval( $price_from_etsy->amount / $price_from_etsy->divisor );
							}
						}
						if ( isset( $price ) ) {
							$preparedData['price'] = $price;
						}
					}
				} elseif ( $product_details->is_type( 'variable' ) && ! $reupload ) {
					$preparedData['price']    = 100;
					$preparedData['quantity'] = 1;
				}
				if ( ! isset( $preparedData['state'] ) || $preparedData['state'] == false ) {
					$preparedData['state'] = 'draft';
				}
				if ( $feed_details->SHIPPING_TEMPLATE_ID ) {
					$preparedData['shipping_template_id'] = $feed_details->SHIPPING_TEMPLATE_ID;
				}
				if ( 'no' === etcpf_get_etsy_settings( 'materials_sync' ) && $first_upload == false ) {
					unset( $preparedData['materials'] );
				}
				if ( $first_upload === false ) {
					unset( $preparedData['who_made'] );
					unset( $preparedData['is_supply'] );
					unset( $preparedData['when_made'] );
				}
				if ( isset( $prepared_listing ) && null !== $prepared_listing ) {
					$listing_id_in_db = $prepared_listing;
				} else {
					$listing_id_in_db = $result->id;
				}
				// Check the variation price before uploading to Etsy.
				if ( $product_details->is_type( 'variable' ) ) {
					$variation_upload_type = $feed_details->variation_upload_type;
					if ( $feed_details->variation_upload_type === 'single' ) {
						$variations_prepared_on_updatehook = $this->prepareVariationForUpload( $product_details, $product_details->get_available_variations(), $feed_details, $reupload );
					} else {
						$variations_prepared_on_updatehook = $this->prepareVariationForUpload( $product_details, $product_details->get_available_variations(), $feed_details, $reupload );
					}
					$check_the_eligibility_criteria = parent::validate_the_variations( $product_details->get_id(), $variation_upload_type, $listing_id_in_db, $product_data_from_etsy );
					if ( is_array( $check_the_eligibility_criteria ) && isset( $check_the_eligibility_criteria['current_etsy_state'] ) ) {
						if ( $check_the_eligibility_criteria['current_etsy_state'] === 'failed' ) {
							return false;
						}
					}
				}
				$upload = parent::_CURLFORUPLOAD( $result->listing_id, $reupload, false, $result->id, $this->product, $preparedData );
				if ( $upload === false ) {
					return false;
				}
				$listing_id = $result->listing_id ? $result->listing_id : $upload;
				$offering_price_for_variation = $this->get_data_for_offering_prices($product_data_from_etsy);

				// Check if $alt_result is an object and has the property 'upload_count_flag'.
				if ( isset( $alt_result ) && is_object( $alt_result ) && property_exists( $alt_result, 'upload_count_flag' ) && $alt_result->upload_count_flag == 1 && $upload != null ) {
					$product_upload_count = get_option( 'etsy_product_upload_count' );
					update_option( 'etsy_product_upload_count', ( intval( $product_upload_count ) + 1 ) );
				}
				if ( $product_details->is_type( 'variable' ) ) {
					if ( 'single' === $feed_details->variation_upload_type ) {
						if ( isset( $alt_result ) && $alt_result->upload_count_flag == 1 && $result->listing_id == null ) {
							$first_upload = true;
						} else {
							$first_upload = false;
						}
						$combined_variations = $this->prepareVariationForUpload( $product_details, $product_details->get_available_variations(), $feed_details, $reupload );
						$variationarray      = $this->testSinglyVariatedFormat( $product_details->get_id(), $combined_variations, $feed_details->id, $feed_details->variation_upload_profile, $listing_id, $first_upload, $reupload, $failed_flag = 0, $offering_price_for_variation );
					} else {
						$variationarray               = $this->prepareVariationForUpload( $product_details, $product_details->get_available_variations(), $feed_details, $reupload );
						$variationarray               = parent::getpreparedVariationDataforEtsy( $variationarray, $listing_id, $offering_price_for_variation, false, $product_data_from_etsy );
						$check_if_complete_variations = parent::check_combination_of_variation_attributes( $product_details->get_id() );
						if ( is_array( $check_if_complete_variations ) ) {
							foreach ( $check_if_complete_variations as $key => $remaining_products ) {
								$variation_data_push = array_push( $variationarray['products'], $remaining_products );
								unset( $check_if_complete_variations[ $key ] );
							}
						}
						if ( isset( $alt_result ) && $alt_result->upload_count_flag == 1 && $result->listing_id == null ) {
							$first_upload = true;
						} else {
							$first_upload = false;
						}
					}
					if ( $variationarray ) {
						$upload_results = parent::variationUpload( $listing_id, $variationarray );
						$this->handleImageUpload( $upload, $this->product, $preparedData['image_link'], $first_upload );
						if ( isset( $upload_results ) && ! empty( $upload_results->products ) ) {
							$this->variationImageManagement( $upload_results, $upload );
						}
						// $this->updateDimensionsForCalculatedShipping( $preparedData, $listing_id, $result );
						return $upload_results;
					}
				} else {
					if ( isset( $alt_result ) && $alt_result->upload_count_flag == 1 && $result->listing_id == null ) {
						$first_upload      = true;
						$upload_count_flag = 1;
					} else {
						$first_upload      = false;
						$upload_count_flag = 0;
					}
					$this->updateSingleProductInventory( $product_details, $upload, $preparedData, $product_data_from_etsy, $first_upload, $upload_count_flag );
					// $this->updateDimensionsForCalculatedShipping( $preparedData, $listing_id, $result );
					if ( isset( $preparedData['image_link'] ) ) {
						$this->handleImageUpload( $upload, $this->product, $preparedData['image_link'], $first_upload );
					}
				}
				return $upload;
			} catch ( Exception $e ) {
				$this->recordFailedProduct( $this->product );
			}
		}
		return false;
	}

	public function check_product_type_and_update_inventory($item_id, $listing_id, $preparedData, $listing, $id){
		$get_product_details = wc_get_product($item_id);
		$get_the_listing_data             = $this->get_listing_data_for_linked_product( $listing_id );
		$prepared_data_array       = $this->get_prepared_data_for_link_products( $get_product_details, $item_id, $get_the_listing_data, $listing );
		if ( $get_product_details->is_type( 'simple' ) ) {
			$this->update_single_product_inventory( $item_id, $listing_id, $prepared_data_array['prepared_data'], $get_the_listing_data->variation_upload_result, $from_linked=true );
		} else {
			$feed_details                 = new stdClass();
			$feed_details->feed_overrides = null;
			$get_attributes               = $get_product_details->get_attributes();
			if ( is_array( $get_attributes ) && count( $get_attributes ) > 2 ) {
				$variation_upload_type = 'single';
			} else {
				$variation_upload_type = 'multiple';
			}
			$variations_prepared_on_updatehook = $this->prepareVariationForUpload( $get_product_details, $get_product_details->get_available_variations(), $feed_details, true );
			$check_the_eligibility_criteria    = parent::validate_the_variations( $get_product_details->get_id(), $variation_upload_type, $id, $listing->inventory );
			if ( is_array( $check_the_eligibility_criteria ) && isset( $check_the_eligibility_criteria['current_etsy_state'] ) ) {
				if ( $check_the_eligibility_criteria['current_etsy_state'] === 'failed' ) {
					return false;
				}
			}
			if ( $listing_id ) {
				return $this->handle_variation_product_linking( $get_product_details, $listing_id, $get_product_details->get_available_variations(), $feed_details, true, $listing, false );
			}
		}
	}


	// handles the update of dimension and weight.
	public function updateDimensionsForCalculatedShipping( $preparedData, $listing_id, $result ) {

		// for handling shipping templates for empty weight and width.
		global $wpdb;
		$shipping_template_id  = $preparedData['shipping_template_id'];
		$shipping_profile_type = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT profile_type FROM {$wpdb->prefix}etcpf_shipping_template WHERE shipping_template_id = %d",
				$shipping_template_id
			)
		);
		if ( null !== $shipping_profile_type ) {
			$shop_id    = get_option( 'etcpf_shop_id' );
			$update_url = 'https://openapi.etsy.com/v3/application/shops/' . $shop_id . '/listings/' . $listing_id;
			if ( isset( $preparedData['item_weight'] ) && ! empty( $preparedData['item_weight'] ) ) {
				$item_weight = $preparedData['item_weight'];
			} else {
				$item_weight = null; // Set a default value or handle the missing key scenario.
			}
			if ( isset( $preparedData['item_length'] ) && ! empty( $preparedData['item_length'] ) ) {
				$item_length = $preparedData['item_length'];
			} else {
				$item_length = null; // Set a default value or handle the missing key scenario.
			}
			if ( isset( $preparedData['item_width'] ) && ! empty( $preparedData['item_width'] ) ) {
				$item_width = $preparedData['item_width'];
			} else {
				$item_width = null; // Set a default value or handle the missing key scenario.
			}
			if ( isset( $preparedData['item_height'] ) && ! empty( $preparedData['item_height'] ) ) {
				$item_height = $preparedData['item_height'];
			} else {
				$item_height = null; // Set a default value or handle the missing key scenario.
			}

			// Code for calculated shipping.
			$edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $this->product ) );
			if ( 'calculated' === $shipping_profile_type ) {

				$data           = array(
					'item_weight'          => $item_weight,
					'item_length'          => $item_length,
					'item_width'           => $item_width,
					'item_height'          => $item_height,
					'item_weight_unit'     => etcpf_get_etsy_settings( 'etsy_weight_unit' ),
					'item_dimensions_unit' => etcpf_get_etsy_settings( 'etsy_dimensions_unit' ),
				);
				$updated_data   = json_encode( $data );
				$result         = parent::updateListings( $update_url, $updated_data );
				$check_if_error = json_decode( $result );

				if ( ! isset( $check_if_error->error ) ) {
					$data = array(
						'upload_result' => $result,
						'error_message' => null,
						'uploaded'      => 2, /* Uploading process completed successfully */
					);
					if ( $wpdb->update( $this->listing_table, $data, array( 'id' => $result->id ) ) ) {
						return true;
					}
				} else {
					$data = array(
						'error_message' => "You have used calculated shipping to upload this listing. <a href='$edit_post_link' target='_blank'>Click here</a> to insert dimensions and re-upload.<br> <a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'>How to use calculated shipping ? </a>",
						'uploaded'      => 3, /* Uploading process completed successfully */
					);
					if ( $wpdb->update( $this->listing_table, $data, array( 'id' => $result->id ) ) ) {
						return false;
					}
				}
			} elseif ( 'manual' === $shipping_profile_type ) {
				if ( isset( $item_weight ) || isset( $item_length ) || isset( $item_width ) || isset( $item_height ) ) {
					$data         = array(
						'item_weight'          => $item_weight,
						'item_length'          => $item_length,
						'item_width'           => $item_width,
						'item_height'          => $item_height,
						'item_weight_unit'     => etcpf_get_etsy_settings( 'etsy_weight_unit' ),
						'item_dimensions_unit' => etcpf_get_etsy_settings( 'etsy_dimensions_unit' ),
					);
					$updated_data = json_encode( $data );
					$result       = parent::updateListings( $update_url, $updated_data );
				}
			} else {
				$data = array(
					'error_message' => "You have used calculated shipping to upload this listing. <a href='$edit_post_link' target='_blank'>Click here</a> to insert dimensions and re-upload.<br> <a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'>How to use calculated shipping ? </a>",
					'uploaded'      => 3, /* Uploading process completed successfully */
				);
				if ( $wpdb->update( $this->listing_table, $data, array( 'id' => $result->id ) ) ) {
					return false;
				}
			}
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>Etsy Sync: Please refresh the shipping template after updating the plugins database</p></div>';
		}
	}

	public function updateSingleProductInventory( $product_details, $upload, $preparedData, $product, $first_upload, $collection_upload_flag = 0 ) {
		if ( $product == false && $collection_upload_flag == 0 ) {
			return false;
		}
		$color_attribute = $product_details->get_attribute( 'pa_color' );
        if ( isset( $color_attribute ) && ! empty( $color_attribute ) ) {
            $color_array = explode(',', $color_attribute);
            if(count($color_array) == 1){
                $get_properties_by_taxonomy_id = $this->get_properties_by_taxonomy_id($preparedData['taxonomy_id']);
                $response = json_decode($get_properties_by_taxonomy_id['response']);
                if(isset($response) && $response->count > 0){
                    $result_array = $response->results;
                    
                    // Search for Primary color property (property_id 200)
                    $primary_color_property = null;
                    foreach($result_array as $property) {
                        if($property->property_id == 200 && $property->name == 'Primary color') {
                            $primary_color_property = $property;
                            break;
                        }
                    }
                    
                    if($primary_color_property && isset($primary_color_property->possible_values)) {
                        $search_color = trim($color_array[0]);
                        $matched_color = null;
                        
                        // Search through possible values for a match
                        foreach($primary_color_property->possible_values as $possible_value) {
                            if(strcasecmp($possible_value->name, $search_color) === 0) {
                                if(!empty($possible_value->scale_id)){
                                    $matched_color = array(
                                        'value_ids' => $possible_value->value_id,
                                        'values' => $possible_value->name,
                                        'scale_id' => $possible_value->scale_id
                                    );
                                    break;
                                } else {
                                    $matched_color = array(
                                        'value_ids' => $possible_value->value_id,
                                        'values' => $possible_value->name
                                    );
                                    break;
                                }
                            }
                        }
                        
                        if($matched_color) {
                            $this->update_listing_property($matched_color, $upload, 200);
                        }
                    }
                }
            }
        } else {
            $custom_color_attribute = $product_details->get_attribute('color');
            if ( isset( $custom_color_attribute ) && ! empty( $custom_color_attribute ) ) {
                $custom_color_array = explode('|', $custom_color_attribute);
                if(count($custom_color_array) == 1){
                    $get_properties_by_taxonomy_id = $this->get_properties_by_taxonomy_id($preparedData['taxonomy_id']);
                    $response = json_decode($get_properties_by_taxonomy_id['response']);
                    if(isset($response) && $response->count > 0){
                        $result_array = $response->results;
                        
                        // Search for Primary color property (property_id 200)
                        $primary_color_property = null;
                        foreach($result_array as $property) {
                            if($property->property_id == 200 && $property->name == 'Primary color') {
                                $primary_color_property = $property;
                                break;
                            }
                        }
                        
                        if($primary_color_property && isset($primary_color_property->possible_values)) {
                            $search_color = trim($custom_color_array[0]);
                            $matched_color = null;
                            
                            // Search through possible values for a match
                            foreach($primary_color_property->possible_values as $possible_value) {
                                if(strcasecmp($possible_value->name, $search_color) === 0) {
                                    if(!empty($possible_value->scale_id)){
                                        $matched_color = array(
                                            'value_ids' => $possible_value->value_id,
                                            'values' => $possible_value->name,
                                            'scale_id' => $possible_value->scale_id
                                        );
                                        break;
                                    } else {
                                        $matched_color = array(
                                            'value_ids' => $possible_value->value_id,
                                            'values' => $possible_value->name
                                        );
                                        break;
                                    }
                                }
                            }
                            
                            if($matched_color) {
                                $this->update_listing_property($matched_color, $upload, 200);
                            }
                        }
                    }
                }
            }
        }
		$etsy_currency = get_option( 'etcpf_currency_code_etsy' );
		$woo_currency  = get_woocommerce_currency();
		if ( $etsy_currency != $woo_currency ) {
			$conversion_rate = (float) etcpf_get_etsy_settings( 'default_conversion_rate' );
		} else {
			$conversion_rate = 1;
		}
		if ( 0 === $conversion_rate || $conversion_rate < 0 ) {
			$conversion_rate = 1;
		}
		if ( ! $first_upload && 'no' === etcpf_get_etsy_settings( 'price_sync' ) ) {
			$price = (float) $preparedData['price'];
		} else {
			$price = $conversion_rate * (float) $preparedData['price'];
		}
		$data                    = array(
			array(
				'price'      => $price,
				'quantity'   => (int) floor( $preparedData['quantity'] ),
				'is_enabled' => true,
                'readiness_state_id' => $preparedData['readiness_state_id']
			),
		);
		$tempData['offerings']   = $data;
		$tempData['sku']         = $preparedData['sku'] ? $preparedData['sku'] : 'ET-' . $this->product;
		$productData['products'] = array( $tempData );
		$data                    = $productData;

		$this->variationUpload( $upload, $data );
	}

	public function prepare_individual_listing( $feed_id, $product_id, $stored_listing = null ) {
		// TODO: handle state false and other things
		global $wpdb;
		$table         = $wpdb->prefix . 'etcpf_listings';
		$prepared_data = $this->prepare_listing_data( $product_id, $feed_id );

		$datatobeinserted                            = array(
			'item_id'       => $product_id,
			'title'         => isset( $prepared_data['prepared_data']['title'] ) ? $prepared_data['prepared_data']['title'] : '',
			'has_variation' => $prepared_data['listing_data']->has_variation ? $prepared_data['listing_data']->has_variation : '',
			'feed_id'       => $feed_id,
			'data'          => maybe_serialize( $prepared_data['listing_data'] ),
			'prepared_data' => json_encode( $prepared_data['prepared_data'] ),
			'sku'           => isset( $prepared_data['prepared_data']['sku'] ) ? $prepared_data['prepared_data']['sku'] : '',
		);
		$datatobeinserted['uploaded']                = 0;
		$datatobeinserted['item_group_id']           = null;
		$datatobeinserted['variation_upload_result'] = null;
		$datatobeinserted['error']                   = 'empty';

		if ( $stored_listing ) {
			if ( $wpdb->update( $table, $datatobeinserted, array( 'id' => $stored_listing ) ) ) {
				return $stored_listing;
			}
		} elseif ( $wpdb->insert( $table, $datatobeinserted ) ) {
			return $wpdb->insert_id;
		}
		return $stored_listing;
	}

	/**
	 * @param $product_id
	 * @param $feed_id
	 * @return mixed
	 */
	public function prepare_listing_data( $product_id, $feed_id ) {
		$product_details = wc_get_product( $product_id );
		$feed_details    = $this->getFeedDetails( $feed_id );
		$preparedData    = $this->getPreparedData( $product_details, $feed_details, null );

		$listing_data                      = new stdClass();
		$listing_data->id                  = $product_details->get_id();
		$listing_data->sku                 = $preparedData['sku'] ?? null;
		$listing_data->title               = $preparedData['title'] ?? null;
		$listing_data->description         = $preparedData['description'] ?? null;
		$listing_data->price               = $preparedData['price'] ?? null;
		$listing_data->quantity            = $preparedData['quantity'] ?? null;
		$listing_data->state               = $preparedData['state'] ?? null;
		$listing_data->tags                = $preparedData['tags'] ?? null;
		$listing_data->etsy_category       = $feed_details->remote_category ?? null;
		$listing_data->image_link          = $preparedData['image_link'] ?? null;
		$listing_data->sale_price          = $preparedData['sale_price'] ?? null;
		$listing_data->taxonomy_path       = $feed_details->texonomy_path ?? null;
		$listing_data->has_variation       = $product_details->is_type( 'variable' ) ? '1' : '0';
		$listing_data->dimention_unit      = get_option( 'woocommerce_dimension_unit' ) ?? null;
		$listing_data->weight_unit         = get_option( 'woocommerce_weight_unit' ) ?? null;
		$listing_data->etsy_dimension_unit = etcpf_get_etsy_settings( 'etsy_dimensions_unit' );
		$listing_data->etsy_weight_unit    = etcpf_get_etsy_settings( 'etsy_weight_unit' );
		$listing_data->currency            = get_woocommerce_currency() ?? null;

		return array(
			'listing_data'  => $listing_data,
			'prepared_data' => $preparedData,
		);
	}


	public function prepareVariationForUpload( $product, $variations, $feed_details, $reupload = true ) {
		$variationArray        = array();
		$wc_product_attributes = $product->get_attributes();
		$wc_attributes         = array();
		foreach ( $wc_product_attributes as $wc_product_attribute_key => $wc_product_attribute_value ) {
			$wc_attribute_name                          = $wc_product_attribute_value['name'];
			$wc_attributes[ $wc_product_attribute_key ] = $wc_attribute_name;
			if ( rawurldecode( $wc_product_attribute_key ) !== $wc_product_attribute_key ) {
				$wc_attributes[ rawurldecode( $wc_product_attribute_key ) ] = $wc_attribute_name;
			}
		}
		// Check if the product id is present in the wp_etcpf_listing_variations table, if present, delete and insert new one
		global $wpdb;
		$product_id       = $product->get_id();
		$parent_id_exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}etcpf_listing_variations WHERE parent_id = %d",
				$product_id
			)
		);
		if ( (int) $parent_id_exists > 0 ) {
			$table = $wpdb->prefix . 'etcpf_listing_variations';
			$wpdb->delete( $table, array( 'parent_id' => $product_id ) );
		}
		if ( is_array( $variations ) && count( $variations ) > 0 ) {
			foreach ( $variations as $key => $variation ) {
				$priceToUpload                           = $this->getProductPrice( $variation['display_regular_price'], $variation['display_price'] );
				$variationData                           = new stdClass();
				$variationData->id                       = $variation['variation_id'];
				$variationData->sku                      = ! empty( $variation['sku'] ) ? $variation['sku'] : 'ET-' . $variation['variation_id'];
				$variationData->is_variation             = true;
				$variationData->item_group_id            = $product->get_id();
				$variationData->has_sale_price           = $variation['display_price'] ? true : false;
				$variationData->sale_price               = $variation['display_price'] ? $variation['display_price'] : 0.00;
				$variationData->regular_price            = $variation['display_regular_price'] ? $variation['display_regular_price'] : 0.00;
				$variationData->use_sale_price           = $this->isSalePriceMappedToPrice();
				$variationData->price                    = $priceToUpload ? $priceToUpload : $product->get_price();
				$variationData->variation_images_details = $variation['image'];
				$variationData->additional_image_link    = isset( $variation['image']['full_src'] ) ? $variation['image']['full_src'] : '';
				$variationData->image_link               = isset( $variation['image']['full_src'] ) ? $variation['image']['full_src'] : '';
				$variationData->variation_image_id       = $variation['image_id'];
				$variationData->in_stock                 = $variation['is_in_stock'] ? 'in_stock' : 'out_of_stock';
				$variationData->quantity                 = $variation['is_in_stock'] ? ( $variation['max_qty'] ? $variation['max_qty'] :
																( etcpf_get_etsy_settings( 'default_stock_quantity' ) ? (int) floor( etcpf_get_etsy_settings( 'default_stock_quantity' ) ) : 999 ) )
																: 0;
				$variationData->variation_is_active      = $variation['variation_is_active'];
				$variationData->variation_is_visible     = $variation['variation_is_visible'];
				$variationData->processing_profile_id    = ! empty( $feed_details->processing_profile_id )
					? $feed_details->processing_profile_id
					: get_option( 'etcpf_processing_profile_id' );

				if ( is_array( $variation['attributes'] ) ) {
					foreach ( $variation['attributes'] as $key => $attr_values ) {
						if ( ! $attr_values ) {
							continue;
						}
						if ( stripos( $key, 'attribute_pa_' ) !== false ) {
							$attr = str_replace( 'attribute_pa_', '', $key );
						} elseif ( stripos( $key, 'attribute_' ) !== false ) {
							$attr = str_replace( 'attribute_', '', $key );
						} else {
							$attr = $key;
						}

						if ( @$wc_attributes[ $attr ] ) {
							$attr = $wc_attributes[ $attr ];
						}
						$term_details = get_term_by( 'slug', $attr_values, $key );

						if ( empty( $term_details ) ) {
							if ( $attr_values ) {
								$variationData->$attr                         = $attr_values;
								$variationData->variation_attributes[ $attr ] = $attr_values;
							}
						} else {
							$variationData->$attr                         = $term_details->name;
							$variationData->variation_attributes[ $attr ] = $term_details->name;
						}
					}
					if ( isset( $variationData->variation_attributes ) ) {
						$variation_updated                   = 1;
						$variationData->variation_attributes = json_encode( $variationData->variation_attributes );
						$variationData                       = (object) $this->ImplementOverride( $variationData, $feed_details->feed_overrides, $product, $variation_updated );

						$variationArray[] = $variationData;

						// Insert Variation to table at last.
						global $wpdb;
						$table                      = $wpdb->prefix . 'etcpf_listing_variations';
						$datatobeinserted           = array(
							'item_id'   => $variation['variation_id'],
							'parent_id' => $product->get_id(),
							'data'      => maybe_serialize( $variationData ),
							'submitted' => date( 'Y-m-d h:i:sa' ),
							'updated'   => date( 'Y-m-d h:i:sa' ),
						);
						$datatobeinserted['upload'] = 0;
						$wpdb->insert( $table, $datatobeinserted );
						$variationData = null;
					}
				}
			}
			return $variationArray;
		}
		return false;
	}

	private function isSalePriceMappedToPrice() {
		$mappings = get_option( 'etcpf_attribute_user_map_Etsy' );
		if ( $mappings ) {
			$mappings = json_decode( $mappings );
			if ( isset( $mappings->price ) && $mappings->price && 'sale_price' !== $mappings->price ) {
				return false;
			}
		}
		return true;
	}

	public function getProductPrice( $regular_price, $sale_price ) {
		$price = null;
		if ( $this->isSalePriceMappedToPrice() ) {
			if ( $sale_price ) {
				$price = $sale_price;
			} elseif ( $regular_price ) {
				$price = $regular_price;
			}
		} elseif ( $regular_price ) {
			$price = $regular_price;
		}
		return $price;
	}


	/*
	 *
	 * Ensures the product provided is already listed in etsy
	 *
	 * @pid product id with which query is performed
	 *
	 *  */
	public function check_if_eligible_toUpload( $pid ) {
		$get_listing_state = $this->db->get_row( "SELECT id,listing_id,feed_id, etsy_state,is_reverse_synced,is_linked FROM {$this->listing_table} WHERE item_id = {$pid}" );
		if ( $get_listing_state !== null ) {
			if ( $get_listing_state->is_reverse_synced == 1 && $get_listing_state->feed_id == 0 && $get_listing_state->is_linked == 1 ) {
				return $get_listing_state;
			}
			$check_if_uploading = $this->db->get_row( "SELECT feed_title FROM {$this->feed_table} WHERE id = $get_listing_state->feed_id " );
			if ( null === $check_if_uploading ) {
				return $get_listing_state;
			}
		} else {
			return false;
		}
		if ( 'uploading' === $check_if_uploading->feed_title || $get_listing_state->etsy_state === 'failed' ) {
			return $get_listing_state;
		} else {
			return false;
		}
	}

	/*
	 *
	 * Ensures the product provided is in an uploaded category
	 *
	 * @pid product id with which queries are performed
	 *
	 **/
	public function check_if_eligible_for_new_Upload( $pid ) {
		$categories = wc_get_product_term_ids( $pid, 'product_cat' );
		if ( ! $categories || count( $categories ) < 1 ) {
			return false;
		}
		$get_listing_state = $this->db->get_row( "SELECT feed_id FROM {$this->listing_table} WHERE item_id = {$pid}" );
		if ( $get_listing_state !== null ) {
			$check_if_uploading = $this->db->get_row( "SELECT * FROM {$this->feed_table} WHERE id = $get_listing_state->feed_id " );
			if ( $check_if_uploading->feed_type == 1 ) {
				return $check_if_uploading;
			}
		}

		foreach ( $categories as $categoriy ) {
			$feed = $this->db
			->get_row(
				$this->db->prepare(
					"SELECT * FROM {$this->feed_table} WHERE
						(category LIKE '%,"
					. $categoriy . ",%' OR category LIKE '%,"
					. $categoriy . "' OR category LIKE '"
					. $categoriy . ",%' OR category LIKE '"
					. $categoriy . "')
						AND feed_title = 'uploading'
						ORDER BY updated_at DESC
						LIMIT 1"
				)
			);

			if ( $feed ) {
				return $feed;
			}
		}

		return false;
	}

	/*
	 *
	 * @fid feed id to perform the query
	 *
	 * returns the result obtained from query
	 *
	 * */
	public function getFeedDetails( $fid ) {
		return $this->db->get_row( $this->db->prepare( "SELECT * FROM {$this->feed_table} WHERE id=%d", array( $fid ) ) );
	}

	/*
	 * Prepares the data to make upload to etsy
	 *
	 * Communicates with multiple method as
	 *
	 * @product wc_get_product , @feed_details, @listingdata
	 *
	 * returns preparedData
	 * */
	public function getPreparedData( $product, $feed_details, $listingdata, $product_data_from_etsy=null ) {
		// Etsy accepts json_encoded array values
		$preparedData = array(
			'title'                => strip_tags( $product->get_name() ),
			'sku'                  => ! empty( $product->get_sku() ) ? $product->get_sku() : 'ET-' . $product->get_id(),
			'description'          => parent::purifyDescrpition( html_entity_decode( strip_tags( $product->get_description() ) ), html_entity_decode( strip_tags( $product->get_name() ) ) ),
			'shipping_template_id' => $feed_details->SHIPPING_TEMPLATE_ID,
			'state'                => $this->getValidListingState( $product, $listingdata, $product_data_from_etsy ),
			'taxonomy_id'          => intval( $this->getTaxonomy( $feed_details, $product ) ),
			'tags'                 => $this->getValidTags( $product ),
			'who_made'             => etcpf_get_etsy_settings( 'who_made_it' ),
			'is_supply'            => intval( etcpf_get_etsy_settings( 'is_supply' ) ),
			'when_made'            => etcpf_get_etsy_settings( 'when_made' ),
			'recipient'            => 'not_specified',
			'item_weight_unit'     => etcpf_get_etsy_settings( 'etsy_weight_unit' ),
			'item_dimensions_unit' => etcpf_get_etsy_settings( 'etsy_dimensions_unit' ),
			'style'                => array( 'Avant garde' ),
			'language'             => etcpf_get_etsy_settings( 'shop_language' ) ? etcpf_get_etsy_settings( 'shop_language' ) : substr( get_locale(), 0, 2 ),
		);

		if ( isset( $feed_details->production_partner_ids ) && ! empty( $feed_details->production_partner_ids ) ) {
			$preparedData['production_partner_ids'] = parent::convertStringToArrayOfIntegers( $feed_details->production_partner_ids );
		}

        if ( isset( $feed_details->processing_profile_id ) && ! empty( $feed_details->processing_profile_id ) ) {
			$preparedData['readiness_state_id'] = $feed_details->processing_profile_id;
		} else {
            $preparedData['readiness_state_id'] = get_option('etcpf_processing_profile_id');
        }

		require_once __DIR__ . '/../feeds/etsy/attributemapping.php';

		// If product is variable,
		// We don't need quantity and price to upload in etsy.
		require_once __DIR__ . '/../feeds/etsy/feed.php';

		$weightAndDimensionConversion = new ETCPF_EtsyFeed();
		global $wpdb;
		$shipping_template_id = $preparedData['shipping_template_id'];
		error_log( 'SHIPPING TEMPLATE ID: ' . $shipping_template_id );
		$shipping_profile_type = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT profile_type FROM {$wpdb->prefix}etcpf_shipping_template WHERE shipping_template_id = %d",
				$shipping_template_id
			)
		);
		error_log( 'Shipping Profile Type: ' . $shipping_profile_type );
		$weight = $product->get_weight();
		$height = $product->get_height();
		$length = $product->get_length();
		$width  = $product->get_width();

		error_log( 'Dimensions: ' . $weight . $height . $length . $width );

		// Check for weight for calculated shipping while updating the product.
		$woo_weight_unit = get_option( 'woocommerce_weight_unit' );
		$woo_length_unit = get_option( 'woocommerce_dimension_unit' );

		$weight_value                = $weightAndDimensionConversion->changeWeightDimension( $woo_weight_unit, $product->get_weight(), $preparedData['item_weight_unit'] );
		$preparedData['item_weight'] = ( ! empty( $weight_value ) && $weight_value !== 0 ) ? $weight_value : null;

		// Check for lengths dimension and update.
		$length_value                = $weightAndDimensionConversion->changeLengthDimension( $product->get_length(), $woo_length_unit, $preparedData['item_dimensions_unit'] );
		$preparedData['item_length'] = ( ! empty( $length_value ) && $length_value !== 0 ) ? $length_value : null;

		$width_value                = $weightAndDimensionConversion->changeLengthDimension( $product->get_width(), $woo_length_unit, $preparedData['item_dimensions_unit'] );
		$preparedData['item_width'] = ( ! empty( $width_value ) && $width_value !== 0 ) ? $width_value : null;

		$height_value                = $weightAndDimensionConversion->changeLengthDimension( $product->get_height(), $woo_length_unit, $preparedData['item_dimensions_unit'] );
		$preparedData['item_height'] = ( ! empty( $height_value ) && $height_value !== 0 ) ? $height_value : null;

		$preparedData['regular_price']  = $product->get_regular_price();
		$preparedData['has_sale_price'] = $product->get_sale_price() ? true : false;
		$preparedData['sale_price']     = $preparedData['has_sale_price'] ? $product->get_sale_price() : ( ( false !== $preparedData['regular_price'] && ! empty( $preparedData['regular_price'] ) ) ? $preparedData['regular_price'] : 0 );
		$featured_image_id              = get_post_thumbnail_id( $product->get_id() );
		$featured_image_url             = is_array( $image_data = wp_get_attachment_image_src( $featured_image_id, 'full' ) ) ? $image_data[0] : '';
		$preparedData['image_link']     = $featured_image_url ?? '';
		$return_policy_id               = get_option( 'etcpf_return_policies' );
		if ( isset( $return_policy_id ) && ! empty( $return_policy_id ) ) {
			$preparedData['return_policy_id'] = $return_policy_id;
		}

		if ( ! $product->is_type( 'variable' ) ) {
			$priceToUpload                  = $this->getProductPrice( $product->get_regular_price(), $product->get_sale_price() );
			$preparedData['use_sale_price'] = $this->isSalePriceMappedToPrice();
			$preparedData['quantity']       = $this->getstockofAproduct( $product );
			$preparedData['price']          = $priceToUpload ? $priceToUpload : $product->get_price();
		}
		if ( $preparedData['state'] == 'active' ) {
			if ( ( $product->get_manage_stock() === false && $product->get_stock_status() === 'outofstock' ) ||
			( $product->get_manage_stock() === true && $product->get_stock_quantity() === 0 ) ) {
				$preparedData['state']    = 'inactive';
				$preparedData['quantity'] = 1;
			}
		}
		// Update the material of the product.
		$product_id         = $product->get_id();
		$material_terms     = wc_get_product( $product_id );
		$material_attribute = $material_terms->get_attribute( 'pa_material' );
		error_log( 'Material Attribute' . print_r( $material_attribute, true ) );
		$materials = array();
		if ( isset( $material_attribute ) && ! empty( $material_attribute ) ) {
			$material_array = explode( ',', $material_attribute );
			$material_array = array_map( 'trim', $material_array );
			foreach ( $material_array as $material ) {
				$materials[] = $material;
			}
			$preparedData['materials'] = $materials;
		} else {
			$custom_material_attribute = $material_terms->get_attribute( 'material' );
			if ( ! empty( $custom_material_attribute ) ) {
				$custom_material_array = explode( '|', $custom_material_attribute );
				foreach ( $custom_material_array as $material ) {
					$material    = trim( $material );
					$materials[] = $material;
				}
				$preparedData['materials'] = $materials;
			}
		}
		$sync_settings = [
			'title'       => etcpf_get_etsy_settings('title_sync'),
			'description' => etcpf_get_etsy_settings('description_sync'),
			'tags'        => etcpf_get_etsy_settings('tags_sync'),
		];
		$check_language_of_etsy = 'en-US';
		if(null != $product_data_from_etsy){
			$check_language_of_etsy = $product_data_from_etsy->listing->language;
			if ($check_language_of_etsy == 'en-US') {
				foreach ($sync_settings as $key => $sync) {
					if ($sync === 'no') {
						unset($preparedData[$key]);
					}
				}
			}
		}
		// Get the translations of the title, description, and categories.
		if ( isset( $listingdata->listing_id )  && 'en-US' != $check_language_of_etsy ) {
			$listing_translations = parent::get_listings_translations( $listingdata->listing_id, array( 'includes' => 'translations' ) );
			if ( isset( $listing_translations ) ) {
				$current_etsy_language = $listing_translations->language;
				$language_data         = $listing_translations->translations->$current_etsy_language;

				if ( 'no' === etcpf_get_etsy_settings( 'title_sync' ) && $listingdata->listing_id ) {
					if ( ! empty( $current_etsy_language ) && strtolower( $current_etsy_language ) != 'en-us' ) {
						$preparedData['title'] = $language_data->title;
					} else {
						unset( $preparedData['title'] );
					}
				}

				if ( 'no' === etcpf_get_etsy_settings( 'description_sync' ) && $listingdata->listing_id ) {
					if ( ! empty( $current_etsy_language ) && strtolower( $current_etsy_language ) != 'en-us' ) {
						$preparedData['description'] = $language_data->description;
					} else {
						unset( $preparedData['description'] );
					}
				}

				if ( 'no' === etcpf_get_etsy_settings( 'tags_sync' ) && $listingdata->listing_id ) {
					if ( ! empty( $current_etsy_language ) && strtolower( $current_etsy_language ) != 'en-us' ) {
						$preparedData['tags'] = $language_data->tags;
					} else {
						unset( $preparedData['tags'] );
					}
				}
			}
		}
		if ( ! empty( get_option( 'etcpf_attribute_user_map_Etsy' ) ) ) {
			$custom_attribute_mapping = (array) json_decode( get_option( 'etcpf_attribute_user_map_Etsy' ) );
			foreach ( $custom_attribute_mapping as $key => $value ) {
				$attribute_mapping = new AttributeMappingUpdate( $key, $value );
				$mapped_attribute  = $attribute_mapping->mapUserAttributeOnUpdate( $product );
				if ( ( $key === 'materials' || $key === 'tags' ) && $mapped_attribute === '' ) {
					$mapped_attribute = '';
				} elseif ( $key === 'materials' || $key === 'tags' ) {
					$mapped_attribute = (array) $mapped_attribute;
				}
				$preparedData[ $key ] = $mapped_attribute;
			}
		}
		return $this->ImplementOverride( $preparedData, $feed_details->feed_overrides, $product, $selected_variation = 0 );
	}

	/*
		* If product quantity is 0 and item is uploaded to etsy
		*    make it inactive and send
		*
		* @qty: quantity of product
		*
		* @listingData: data containing all listed items detail
		*
		*
	*/

	public function getValidListingState( $product, $listingData, $state_data_from_etsy=null ) {
		if ( isset( $listingData->listing_id ) ) {
			$listing_id = $listingData->listing_id;
		} else {
			$listing_id = $listingData;
		}
		if ( is_object( $listing_id ) && $listingData->listing_id === null ) {
			return etcpf_get_etsy_settings( 'state' );
		}
		error_log( 'Listing ID:' . print_r( $listing_id, true ) );
		if ( $listing_id === null || ( is_object( $listingData ) && $listingData->listing_id === null ) ) {
			return etcpf_get_etsy_settings( 'state' );
		}
		if($state_data_from_etsy != null && isset($state_data_from_etsy->listing->state)){
			$etsyListingstate = $state_data_from_etsy->listing->state;
		} else {
			$etsyListingstate = $this->checkStatusInEtsy( $listing_id );
		}
		$defaultState     = etcpf_get_etsy_settings( 'state' );
		if ( $etsyListingstate ) {
			if ( $etsyListingstate === 'removed' ) {
				$state = $defaultState;
			} elseif ( $etsyListingstate === 'active' ) {
				if ( $this->getstockofAproduct( $product ) <= 0 ) {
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

	/*
	* return taxonomy id of a etsy category
	*
	*/
	public function getTaxonomy( $details, $product ) {
		if ( $details->feed_type > 0 ) {
			include_once 'ETCPF_Customfeed.php';
			$CustomObj = new ETCPF_Customfeed( 1 );
			$params    = array(
				'filename'   => $details->filename,
				'categories' => $CustomObj->getMappedCategoryOfParticularFeed( $details->id ),
				'products'   => $CustomObj->getProductsOfParticularFeed( $details->id ),
				'feedtype'   => 1,
			);
		}
		$localCategoriesArray = get_the_terms( $product->get_id(), 'product_cat' );
		$localcatString       = '';
		foreach ( $localCategoriesArray as $key => $values ) {
			if ( strlen( $localcatString ) > 3 ) {
				$localcatString .= ',';
			}
			$localcatString .= html_entity_decode( $values->name );
		}
		// Split, sort and re-join the local categories string
		$localCategoriesArray = explode( ',', $localcatString );
		// sort( $localCategoriesArray );
		$sortedLocalcatString = implode( ',', $localCategoriesArray );

		$incaselocalstring = explode( ',', $localcatString );

		if ( isset( $params['categories'][ $sortedLocalcatString ] ) ) {
			$details->texonomy_path = $params['categories'][ $sortedLocalcatString ]['taxonomy_path'];
		} else {
			foreach ( $incaselocalstring as $key => $value ) {
				if ( isset( $params['categories'][ $value ] ) ) {
					$details->texonomy_path = $params['categories'][ $value ]['taxonomy_path'];
				}
			}
		}
		if ( stripos( $details->texonomy_path, '|' ) ) {
			$current_taxonomy_id = explode( '|', $details->texonomy_path );
		} else {
			$current_taxonomy_id = explode( ',', $details->texonomy_path );
		}
		return end( $current_taxonomy_id );
	}

	/*
	* @returns valid woocommerce tags
	*
	*
	*/
	public function getValidTags( $product ) {
		$valid_tags = array();
		$tags = get_the_terms( $product->get_id(), 'product_tag');

		// Check if tags are retrieved successfully
		if ( is_array( $tags ) && count( $tags ) > 0 ) {
			// Filter valid tags based on length and pattern
			foreach ( $tags as $tag ) {
				if (strlen($tag->name) <= 20 && preg_match('/^[\p{L}\p{N}\s\-\']+$/u', $tag->name)) {
					$valid_tags[] = $tag->name;
				}
			}
			// Limit to the first 12 valid tags
			$valid_tags = array_splice( $valid_tags, 0, 13 );
		}

		// Return a comma-separated string of valid tags or null if none found
		return !empty($valid_tags) ? implode(',', $valid_tags) : null;
	}

	/*
	*
	* Handling externally added attributes
	*
	* @params product data
	*
	* returns formulated data to calling function
	*
	*/
	public function ImplementOverride( $data, $overrides, $product, $selected_variation ) {
		if ( $overrides == null ) {
			$overrides = get_option( 'Etsy-etsy-merchant-settings' );
		}
		$invoker = new ETCPF_Data_overrides( $overrides );
		return $invoker->implementOverrides( $data, $product, $selected_variation );
	}

	public function recordFailedProduct( $pid ) {
		/* @TODO : record in db */
		return $pid;
	}

	public function getstockofAproduct( $product ) {
		if ( $product->get_stock_quantity() > 0 && ( $product->get_stock_quantity() <= 999 ) ) {
			return (int) floor( $product->get_stock_quantity() );
		} elseif ( $product->get_stock_quantity() > 0 && ( $product->get_stock_quantity() > 999 ) ) {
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

	public function handleImageUpload( $listing_id, $product_id, $featured_image_url, $first_upload ) {
		if ( ( 'yes' === etcpf_get_etsy_settings( 'images_sync' ) ) || true === $first_upload ) {
			parent::submit_listing_images( $listing_id, 0, $product_id, $featured_image_url, true, true );
		}
	}
	public function get_listing_data_for_linked_product( $listing_id ) {
		$get_listing_data = $this->db->get_row( "SELECT * FROM {$this->listing_table} WHERE listing_id = {$listing_id}" );
		return $get_listing_data;
	}

	public function handle_linked_products( $data_from_etsy, $product_details, $id, $product_data_from_etsy ) {
		$is_variation                 = $data_from_etsy->has_variation;
		$listing_id                   = $data_from_etsy->listing_id;
		$product_details_object       = wc_get_product( $product_details );
		$price_from_etsy              = json_decode( $data_from_etsy->variation_upload_result );
		// Prefer feed details when feed_id is present, even for linked/reverse-synced products
		$feed_details = null;
		if ( isset( $data_from_etsy->feed_id ) && (int) $data_from_etsy->feed_id > 0 ) {
			$feed_details_check = $this->getFeedDetails( (int) $data_from_etsy->feed_id );
		}
		if ( empty( $feed_details ) ) {
			$feed_details                 = new stdClass();
			$feed_details->feed_overrides = null;
		}
        if(!empty($feed_details_check) && isset($feed_details_check->processing_profile_id) && !empty($feed_details_check->processing_profile_id)){
            $feed_details->processing_profile_id = $feed_details_check->processing_profile_id;
        }
		$get_product_details          = wc_get_product( $product_details );
		$is_from_import_process = false;

		if(!$is_from_import_process){
			if ( $get_product_details->is_type( 'simple' ) ) {
				$get_listing_id = $this->handle_single_product_linking( $price_from_etsy, $listing_id, $product_details, $id, $data_from_etsy,$product_data_from_etsy );
				if ( $get_listing_id ) {
					$prepared_data_array       = $this->get_prepared_data_for_link_products( $get_product_details, $product_details, $data_from_etsy, $product_data_from_etsy );
					$featured_image_id         = get_post_thumbnail_id( $product_details );
					$featured_image_url        = is_array( $image_data = wp_get_attachment_image_src( $featured_image_id, 'full' ) ) ? $image_data[0] : '';
					$update_data['image_link'] = $featured_image_url ?? '';
					$this->update_single_product_inventory( $product_details, $listing_id, $prepared_data_array['prepared_data'], $data_from_etsy );
					$caller_info              = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 5 );
					$found_classes            = ['ETCPF_Reverse_Sync', 'ETCPF_Import_to_WooCommerce'];
					$found_etcpf_class        = false;

					// Iterate through the backtrace array to check for specific classes.
					foreach ( $caller_info as $call ) {
						if ( isset( $call['class'] ) && in_array( $call['class'], $found_classes, true ) ) {
							$found_etcpf_class = true;
							break;
						}
					}
					if ( isset( $featured_image_url ) && ! $found_etcpf_class && ! $is_from_import_process ) {
						$this->handleImageUpload( $listing_id, $this->product, $update_data['image_link'], false );
					}
					// Check if the file path contains ETCPF_Reverse_Sync.php.
					if ( ! $found_etcpf_class && ! $is_from_import_process ) {
						$this->check_sku_and_update_inventory( $prepared_data_array['prepared_data'], $product_details );
					}
				} else {
					return false;
				}
			} else {
				if ( $product_details_object->is_type( 'variable' ) ) {
					// Reuse feed details when available; fallback to blank overrides
					if ( isset( $data_from_etsy->feed_id ) && (int) $data_from_etsy->feed_id > 0 ) {
						$feed_details_check = $this->getFeedDetails( (int) $data_from_etsy->feed_id );
					}
                    $feed_details                 = new stdClass();
                    $feed_details->feed_overrides = null;
                    if(! empty($feed_details_check) && isset($feed_details_check->processing_profile_id) && !empty($feed_details_check->processing_profile_id)){
                        $feed_details->processing_profile_id = $feed_details_check->processing_profile_id;
                    }
					$get_attributes               = $product_details_object->get_attributes();
					if ( is_array( $get_attributes ) && count( $get_attributes ) > 2 ) {
						$variation_upload_type = 'single';
					} else {
						$variation_upload_type = 'multiple';
					}
					$variations_prepared_on_updatehook = $this->prepareVariationForUpload( $product_details_object, $product_details_object->get_available_variations(), $feed_details, true );
					$check_the_eligibility_criteria    = parent::validate_the_variations( $product_details_object->get_id(), $variation_upload_type, $id, $product_data_from_etsy );
					if ( is_array( $check_the_eligibility_criteria ) && isset( $check_the_eligibility_criteria['current_etsy_state'] ) ) {
						if ( $check_the_eligibility_criteria['current_etsy_state'] === 'failed' ) {
							return false;
						}
					}
				}
				$get_listing_id = $this->handle_single_product_linking( $price_from_etsy, $listing_id, $product_details, $id, $data_from_etsy, $product_data_from_etsy );
				if ( $get_listing_id ) {
					return $this->handle_variation_product_linking( $product_details_object, $listing_id, $product_details_object->get_available_variations(), $feed_details, true, $product_data_from_etsy, $is_from_import_process );
				}
			}
		}
	}

	public function check_sku_and_update_inventory( $prepared_data, $id ) {
		$check_for_the_listing_ids_in_db = $this->check_listing_ids_in_db( $prepared_data['sku'], $id );
		if ( is_array( $check_for_the_listing_ids_in_db ) && count( $check_for_the_listing_ids_in_db ) > 0 ) {
			$listing_ids = array_map(
				function ( $result ) {
					return $result->listing_id;
				},
				$check_for_the_listing_ids_in_db
			);
			$this->updateEtsyInventory( $listing_ids, $prepared_data['quantity'], $prepared_data['sku'] );
		}
	}

	public function updateEtsyInventory( $listing_ids, $quantity, $sku ) {
		global $wpdb;
		$reverse_sync = new ETCPF_Reverse_Sync();
		foreach ( $listing_ids as $listing_id ) {
			$inventory_data = $reverse_sync->get_listing_inventory( $listing_id );
			if ( wp_remote_retrieve_response_code( $inventory_data ) == 200 || wp_remote_retrieve_response_code( $inventory_data ) == 201 ) {
				$prepared_inventory_data = $this->prepareEtsyInventoryData( $inventory_data, $quantity, $sku );
				$update_response         = $this->updateListingInventory( $listing_id, $prepared_inventory_data );
				if ( wp_remote_retrieve_response_code( $update_response ) == 200 || wp_remote_retrieve_response_code( $update_response ) == 201 ) {
					$update_response = wp_remote_retrieve_body( $update_response );
					$response_body   = json_decode( $update_response );
					if ( ! isset( $response_body->error ) ) {
						$data = array(
							'variation_upload_result' => $update_response,
							'error_message'           => null,
							'uploaded'                => 2, /* Uploading process completed successfully */
						);
						$wpdb->update( $this->listing_table, $data, array( 'listing_id' => $listing_id ) );
					}
				}
			}
		}
	}
	public function updateListingInventory( $listing_id, $prepared_inventory_data ) {
		$url      = 'https://openapi.etsy.com/v3/application/listings/' . $listing_id . '/inventory';
		$response = wp_remote_request(
			$url,
			array(
				'timeout'     => 120,
				'redirection' => 5,
				'blocking'    => true,
				'method'      => 'PUT',
				'headers'     => array(
					'Content-Type'  => 'application/json',
					'Expect'        => '',
					'x-api-key'     => get_option( 'etcpf_api_key' ),
					'Authorization' => 'Bearer '
										. get_option( 'etcpf_oauth_token' ),

				),
				'body'        => json_encode( $prepared_inventory_data ),
			)
		);

		return $response;
	}

	public function prepareEtsyInventoryData( $inventory_data, $quantity, $sku ) {
		$inventory_data = json_decode( wp_remote_retrieve_body( $inventory_data ) );
		if ( $quantity > 999 ) {
			$quantity = 999;
		}

		$is_single = false;
		// $inventory_data = $inventory_data['response'];
		if ( sizeof( $inventory_data->products[0]->property_values ) == 0 ) {
			$is_single = true;
		}
		if ( $is_single ) {
			$prepared_data = array();
		} else {
			$prepared_data = array(
				'price_on_property'    => $inventory_data->price_on_property,
				'quantity_on_property' => $inventory_data->quantity_on_property,
				'sku_on_property'      => $inventory_data->sku_on_property,
			);
		}
		$products                   = array();
		$first_variant_property_ids = array();
		foreach ( $inventory_data->products as $index => $variant ) {
			$each_product      = new \stdClass();
			$each_product->sku = $variant->sku;
			$property_values   = array();
			foreach ( $variant->property_values as $property_value ) {
				$new_property_value = new \stdClass();
				if ( $index == 0 ) {
					$first_variant_property_ids[] = $property_value->property_id;
				}
				$new_property_value->property_id   = $property_value->property_id;
				$new_property_value->scale_id      = $property_value->scale_id ?? null;
				$new_property_value->property_name = $property_value->property_name;
				$new_property_value->values        = $property_value->values;
				$property_values[]                 = $new_property_value;
			}
			$each_product->property_values = $property_values;

			$variant_offering          = $variant->offerings[0];
			$offering                  = new \stdClass();
			$offering->quantity        = ( $sku == $variant->sku ) ? (int) floor( $quantity ) : (int) floor( $variant_offering->quantity );
			$offering->price           = $variant_offering->price->amount / $variant_offering->price->divisor;
			$offering->is_enabled      = $variant_offering->is_enabled;
			$each_product->offerings[] = $offering;
			$products[]                = $each_product;
		}

		$prepared_data['products'] = $products;
		if ( empty( $prepared_data['quantity_on_property'] ) ) {
			$prepared_data['quantity_on_property'] = $first_variant_property_ids;
		}

		if ( empty( $prepared_data['price_on_property'] ) ) {
			$prepared_data['price_on_property'] = $first_variant_property_ids;
		}

		if ( empty( $prepared_data['sku_on_property'] ) ) {
			$prepared_data['sku_on_property'] = $first_variant_property_ids;
		}

		return $prepared_data;
	}

	private function is_json( $string ) {
		json_decode( $string );
		return ( json_last_error() == JSON_ERROR_NONE );
	}
	private function check_listing_ids_in_db( $sku, $id ) {
		global $wpdb;
		$sku              = (string) $sku;
		$json_encoded_sku = json_encode( array( $sku ) );
		$query            = $wpdb->prepare(
			"SELECT listing_id FROM $this->listing_table 
			WHERE (sku = %s OR (JSON_VALID(sku) AND JSON_CONTAINS(sku, %s)))
			AND item_id != %d",
			$sku,
			$json_encoded_sku,
			$id
		);

		$results = $wpdb->get_results( $query );

		return $results;
	}
	public function get_updated_material( $id ) {
		$material_terms     = wc_get_product( $id );
		$material_attribute = $material_terms->get_attribute( 'pa_material' );
		$materials          = array();
		if ( isset( $material_attribute ) && ! empty( $material_attribute ) ) {
			$material_array = explode( ',', $material_attribute );
			$material_array = array_map( 'trim', $material_array );
			foreach ( $material_array as $material ) {
				$materials[] = $material;
			}
			return $materials;
		} else {
			$custom_material_attribute = $material_terms->get_attribute( 'material' );
			if ( ! empty( $custom_material_attribute ) ) {
				$custom_material_array = explode( '|', $custom_material_attribute );
				foreach ( $custom_material_array as $material ) {
					$material    = trim( $material );
					$materials[] = $material;
				}
				return $materials;
			}
		}
	}
	public function handle_single_product_linking( $price_from_etsy, $listing_id, $product_details, $id, $data_from_etsy, $product_data_from_etsy ) {
		$get_product_details   = wc_get_product( $product_details );
		$prepared_data_array   = $this->get_prepared_data_for_link_products( $get_product_details, $product_details, $data_from_etsy, $product_data_from_etsy );
		$update_data           = $prepared_data_array['update_data'];
		$update_draft_listings = parent::_CURLFORUPLOAD( $listing_id, true, false, $id, $product_details, $update_data );
		return $update_draft_listings;
	}

	public function get_prepared_data_for_link_products( $get_product_details, $product_details, $data_from_etsy, $product_data_from_etsy ) {
		$title                           = strip_tags( $get_product_details->get_name() );
		$description                     = parent::purifyDescrpition( html_entity_decode( strip_tags( $get_product_details->get_description() ) ), html_entity_decode( strip_tags( $get_product_details->get_name() ) ) );
		$tags                            = $this->getValidTags( $get_product_details );
		$sku                             = ! empty( $get_product_details->get_sku() ) ? $get_product_details->get_sku() : $get_product_details->get_id();
		$prepared_data['sku']            = $sku;
		$prepared_data['regular_price']  = $get_product_details->get_regular_price();
		$prepared_data['has_sale_price'] = $get_product_details->get_sale_price() ? true : false;
		$prepared_data['sale_price']     = $prepared_data['has_sale_price'] ? $get_product_details->get_sale_price() : ( ( false !== $prepared_data['regular_price'] || null !== $prepared_data['regular_price'] ) ? $prepared_data['regular_price'] : 0 );
		$price_to_upload                 = $this->getProductPrice( $get_product_details->get_regular_price(), $get_product_details->get_sale_price() );
		$prepared_data['quantity']       = $this->getstockofAproduct( $get_product_details );
		$prepared_data['price']          = $price_to_upload ? $price_to_upload : $get_product_details->get_price();
		$title_sync_enabled              = etcpf_get_etsy_settings( 'title_sync' );
		$description_sync_enabled        = etcpf_get_etsy_settings( 'description_sync' );
		$tags_sync_enabled               = etcpf_get_etsy_settings( 'tags_sync' );
		$materials_sync_enabled          = etcpf_get_etsy_settings( 'materials_sync' );
		$materials                       = $this->get_updated_material( $product_details );

		if ( 'yes' === $title_sync_enabled ) {
			$update_data['title'] = $title;
		}
		if ( 'yes' === $description_sync_enabled ) {
			$update_data['description'] = $description;
		}
		if ( 'yes' === $tags_sync_enabled ) {
			$update_data['tags'] = $tags;
		}

		if ( 'yes' === $materials_sync_enabled ) {
			$update_data['materials'] = $materials;
		}
		$update_data['state'] = $this->getValidListingState( $get_product_details, $data_from_etsy->listing_id, $product_data_from_etsy );

		// Image sync.
		$featured_image_id         = get_post_thumbnail_id( $product_details );
		$featured_image_url        = is_array( $image_data = wp_get_attachment_image_src( $featured_image_id, 'full' ) ) ? $image_data[0] : '';
		$update_data['image_link'] = $featured_image_url ?? '';

		return array(
			'update_data'   => $update_data,
			'prepared_data' => $prepared_data,
		);
	}
	public function update_single_product_inventory( $product_details, $listing_id, $prepared_data, $price_from_etsy, $from_linked=false ) {
		$get_product_details = wc_get_product( $product_details );
		$price_sync_enabled  = etcpf_get_etsy_settings( 'price_sync' );
        $taxonomy_id_data = maybe_unserialize($price_from_etsy->upload_result);
        if(!empty($taxonomy_id_data)){
            $prepared_data['taxonomy_id'] = $taxonomy_id_data->taxonomy_id;
            $prepared_data['readiness_state_id'] = $taxonomy_id_data->readiness_state_id;
        }
        if(empty($prepared_data['readiness_state_id'])){
            $prepared_data['readiness_state_id'] = get_option('etcpf_processing_profile_id');
        }
		if ( 'no' === $price_sync_enabled ) {
			if($from_linked){
				$prices = json_decode($price_from_etsy);
				$prices = $prices[0];
			} else {
				$prices = parent::get_listing_price_from_etsy( $listing_id );
				$prices = $prices->products[0];
			}
			if ( $prices ) {
				$price_offerings        = $prices->offerings;
				$price_to_set           = $price_offerings[0];
				$price_from_etsy        = $price_to_set->price;
				$price_to_resend        = $price_from_etsy->divisor != 0 ? ( $price_from_etsy->amount / $price_from_etsy->divisor ) : 0.00;
				$prepared_data['price'] = $price_to_resend;
			}
		}
		$this->updateSingleProductInventory( $get_product_details, $listing_id, $prepared_data, true, false, 1 );
		return true;
	}

	public function handle_variation_product_linking( $product_details, $listing_id, $available_variations, $feed_details, $reupload, $product_data_from_etsy, $is_from_import_process ) {
		// check the product attributes is greater than 2, if this is true then do in variation profile way else normal way.
		// Doing for normal products first
		$update_data                  = array();
		$featured_image_id            = get_post_thumbnail_id( $product_details->get_id() );
		$featured_image_url           = is_array( $image_data = wp_get_attachment_image_src( $featured_image_id, 'full' ) ) ? $image_data[0] : '';
		$update_data['image_link']    = $featured_image_url ?? '';
		$first_upload                 = false;
		$variationarray               = $this->prepareVariationForUpload( $product_details, $available_variations, $feed_details, $reupload );
        error_log("Variation array1110:" . print_r($variationarray, true) );
        error_log("Feed details1110:" . print_r($feed_details, true) );
		$variationarray               = parent::getpreparedVariationDataforEtsy( $variationarray, $listing_id, false , false, $product_data_from_etsy );
		$check_if_complete_variations = parent::check_combination_of_variation_attributes( $product_details->get_id() );
		if ( is_array( $check_if_complete_variations ) ) {
			foreach ( $check_if_complete_variations as $key => $remaining_products ) {
				$variation_data_push = array_push( $variationarray['products'], $remaining_products );
				unset( $check_if_complete_variations[ $key ] );
			}
		}
		if ( $variationarray ) {
			// get previous variation upload result from db using listing id or say get from etsy.
			global $wpdb;
			$query = $wpdb->prepare(
				"SELECT variation_upload_result FROM {$this->listing_table} WHERE listing_id = %d",
				$listing_id
			);

			$get_previous_variation_upload_result = $wpdb->get_results( $query );

			foreach ( $get_previous_variation_upload_result as $prev_variation_result ) {
				$prev_json_result = $prev_variation_result->variation_upload_result;
				$variation_result = is_string( $prev_json_result ) ? json_decode( $prev_json_result ) : '';
			}

			$sku_mapping    = $this->sku_mapping( $variationarray, $variation_result );
			$upload_results = parent::variationUpload( $listing_id, $variationarray );
			$caller_info              = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 5 );
			$found_classes            = ['ETCPF_Reverse_Sync', 'ETCPF_Import_to_WooCommerce'];
			$found_etcpf_class        = false;

			// Iterate through the backtrace array to check for specific classes.
			foreach ( $caller_info as $call ) {
				if ( isset( $call['class'] ) && in_array( $call['class'], $found_classes, true ) ) {
					$found_etcpf_class = true;
					break;
				}
			}
			if ( isset( $featured_image_url ) && ! $found_etcpf_class  && !$is_from_import_process) {
				$this->handleImageUpload( $listing_id, $this->product, $update_data['image_link'], $first_upload );
			}
			if ( isset( $upload_results ) && ! empty( $upload_results->products ) ) {
				$this->variationImageManagement( $upload_results, $listing_id );
			}
			// Check if the file path contains ETCPF_Reverse_Sync.php.
			if ( ! $found_etcpf_class && ! $is_from_import_process ) {
				if ( is_array( $sku_mapping ) && count( $sku_mapping ) > 0 ) {
					foreach ( $sku_mapping as $prepared_data ) {
						$this->check_sku_and_update_inventory( $prepared_data, $this->product );
					}
				}
			}
			return $upload_results;
		}
		return false;
	}
	public function sku_mapping( $current_variation, $prev_variation ) {
		$different_products = array();

		// Extract products from both arrays.
		$c_variation = $current_variation['products'];
		if ( isset( $prev_variation->products ) ) {
			$p_variation = $prev_variation->products;
		} else {
			$p_variation = $prev_variation;
		}
		foreach ( $c_variation as $cu_variation ) {
			$sku1  = $cu_variation['sku'];
			$found = false;

			// Find corresponding product in $p_variation.
			foreach ( $p_variation as $pr_variation ) {
				if ( $pr_variation->sku == $sku1 ) {
					$pr_offering = $pr_variation->offerings;
					$pr_quantity = $pr_offering[0];
					// Compare quantities.
					if ( (int) floor( $cu_variation['offerings'][0]['quantity'] ) !== $pr_quantity->quantity ) {
						// Store the entire product data when a difference is found.
						$different_products[] = array(
							'sku'      => $sku1,
							'quantity' => (int) floor( $cu_variation['offerings'][0]['quantity'] ),
						);
					}
					$found = true;
					break;
				}
			}
		}
		if ( ! empty( $different_products ) ) {
			return $different_products;
		} else {
			return false;
		}
	}
}
