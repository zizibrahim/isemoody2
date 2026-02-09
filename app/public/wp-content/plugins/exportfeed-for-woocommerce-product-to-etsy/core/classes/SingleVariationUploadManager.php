<?php
class ETCPF_singleVariationUploadManager {

	private $db;
	private $preparationTable;
	private $profileTable;

	public function __construct() {
		global $wpdb;
		$this->db               = $wpdb;
		$this->preparationTable = $wpdb->prefix . 'etcpf_variationupload_preparation';
		$this->profileTable     = $wpdb->prefix . 'etcpf_profiles';
	}

	public function getCustomizedata( $feed_id, $attribute, $profileid ) {
		$attribute_with_spaces = str_replace( '-', ' ', $attribute );
		return $this->db->get_row(
			$this->db->prepare(
				"SELECT * FROM {$this->preparationTable} WHERE profile_id=%d AND (variation_attribute=%s OR variation_attribute=%s)",
				$profileid,
				$attribute,
				$attribute_with_spaces
			)
		);
	}

	public function getSeperator( $profileid ) {
		return $this->db->get_var(
			$this->db->prepare(
				"SELECT attribute_seperator FROM {$this->profileTable} WHERE id=%d",
				$profileid
			)
		);
	}

	private function getTermDetails( $attributes, $standardAttribute ) {
		$term_details = get_term_by( 'slug', $attributes, 'pa_' . $standardAttribute );
		return isset( $term_details->name ) ? $term_details->name : ( $attributes ? $attributes : 'any' );
	}

	private function getAttributeValues( $available_variation, $feed_id, $profileid, $seperator ) {
		$attributesNames  = array();
		$attributesValues = array();
		$s                = 100;

		foreach ( $available_variation['attributes'] as $key => $attributes ) {
			$standardAttribute = str_replace( array( 'attribute_pa_', 'attribute_' ), '', $key );
			$term_details      = $this->getTermDetails( $attributes, $standardAttribute );
			$customizedData    = $this->getCustomizedata( $feed_id, $standardAttribute, $profileid );

			if ( $customizedData ) {
				$attributesNames[ $customizedData->position ]  = $customizedData->variation_attribute;
				$attributes                                    = $customizedData->prefix ? $customizedData->prefix . ' ' . $term_details : $term_details;
				$attributes                                    = $customizedData->suffix ? $attributes . ' ' . $customizedData->suffix : $attributes;
				$attributesValues[ $customizedData->position ] = $attributes;
			} else {
				$attributesNames[ $s ]  = $standardAttribute;
				$attributesValues[ $s ] = $term_details;
				++$s;
			}
		}

		ksort( $attributesNames, SORT_NUMERIC );
		ksort( $attributesValues, SORT_NUMERIC );

		return array(
			'concatinatedName'  => implode( $seperator, $attributesNames ),
			'concatinatedValue' => implode( $seperator, $attributesValues ),
			'propertyValues'    => array(
				array(
					'property_id'   => 513,
					'property_name' => implode( $seperator, $attributesNames ),
					'values'        => (array) implode( $seperator, $attributesValues ),
				),
			),
		);
	}

	private function matchOfferingPrices( $offeringPrices, $concatinatedValue, $seperator ) {
		foreach ( $offeringPrices as $key_for_offering_price => $value ) {
			$key_values          = explode( $seperator, $key_for_offering_price );
			$concatenated_values = explode( $seperator, $concatinatedValue );
			sort( $key_values );
			sort( $concatenated_values );

			if ( $key_values === $concatenated_values ) {
				return $value;
			}
		}
		return null;
	}

	private function getPrice( $available_variations_listing, $available_variation ) {
		foreach ( $available_variations_listing as $available_variation_price ) {
			if ( isset( $available_variation_price->data ) ) {
				$price_data = maybe_unserialize( $available_variation_price->data );
			} else {
				$sale_price    = $available_variation_price->sale_price ? $available_variation_price->sale_price : 0;
				$regular_price = $available_variation_price->regular_price ? $available_variation_price->regular_price : 0;

				$price_data = $this->getProductPrice( $regular_price, $sale_price );
			}
			$price_field =
			$price_data !== null
			? ( isset( $price_data->price ) ? $price_data->price : $price_data )
			: $available_variation_price->price;

			if ( $available_variation_price->item_id == $available_variation['variation_id'] || $available_variation_price->id == $available_variation['variation_id'] ) {
				return floatval( $price_field );
			}
		}
		return 0.0;
	}
	private function isSalePriceMappedToPrice() {
		$mappings = get_option( 'etcpf_attribute_user_map_Etsy' );
		if ( $mappings ) {
			$mappings = json_decode( $mappings );
			if ( $mappings->price && 'sale_price' !== $mappings->price ) {
				return false;
			}
		}
		return true;
	}

	private function getProductPrice( $regular_price, $sale_price ) {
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

	private function getQuantity( $available_variation ) {
		$variation_obj = new WC_Product_variation( $available_variation['variation_id'] );
		$quantity      = $this->get_product_quantity( $variation_obj );
		return $quantity;
	}

	public function get_product_quantity( $product ) {
		if ( $product->get_stock_quantity() > 0 && ( $product->get_stock_quantity() <= 999 ) ) {
			return (int) floor( $product->get_stock_quantity() );
		} elseif ( $product->get_stock_quantity() > 0 && ( $product->get_stock_quantity() > 999 ) ) {
			return 999;
		} elseif ( $product->get_manage_stock() === false && $product->get_stock_status() === 'instock' && null !== etcpf_get_etsy_settings( 'default_stock_quantity' ) ) {
			return (int) floor( etcpf_get_etsy_settings( 'default_stock_quantity' ) );
		} elseif ( $product->get_manage_stock() === false && $product->get_stock_status() === 'outofstock' ) {
			return 0;
		} elseif ( $product->get_manage_stock() === true && $product->get_stock_quantity() === 0 ) {
			return 0;
		} elseif ( $product->get_stock_status() === 'instock' && null === etcpf_get_etsy_settings( 'default_stock_quantity' ) ) {
			return 999;
		} else {
			return 0;
		}
	}

	public function getFormattedVariation( $available_variations, $available_variations_listing, $feed_id, $profileid, $first_upload, $reupload, $failed_flag, $pid, $offeringPrices = null ) {
		$seperator           = $this->getSeperator( $profileid );
		if (empty($seperator)) {
			$seperator = '-';
		}
		$EtsyFormatVariation = array();
		$images              = array();
		$previous_price      = '';

		foreach ( $available_variations as $available_variation ) {
			$attributeValues   = $this->getAttributeValues( $available_variation, $feed_id, $profileid, $seperator );
			$concatinatedValue = $attributeValues['concatinatedValue'];
			$propertyValues    = $attributeValues['propertyValues'];
			$previous_price    = $available_variation['display_price'];

			$offeringPriceMatch = $this->matchOfferingPrices( $offeringPrices, $concatinatedValue, $seperator );
			$is_enabled         = $offeringPriceMatch['is_enabled'] ?? true;

			if ( etcpf_get_etsy_settings( 'price_sync' ) == 'no' && is_array( $offeringPrices ) && count( $offeringPrices ) > 0 && ( ! $first_upload ) && $reupload ) {
				$count_offering_price = count( $offeringPrices );
				if ( $count_offering_price >= 1 && $offeringPriceMatch != null ) {
					$previous_price = $offeringPriceMatch['price'];
                    $readiness_state_id = $offeringPriceMatch['readiness_state_id'];
				} else {
					foreach ( $available_variations_listing as $key => $available_variation_price ) {
						$previous_price = 0.0;
						$price_data     = maybe_unserialize( $available_variation_price->data );
						if ( $price_data !== null ) {
							if ( ( $available_variation_price->item_id == $available_variation['variation_id'] ) || ( $available_variation_price->id == $available_variation['variation_id'] ) ) {
								$previous_price = floatval( $price_data->price );
								break;
							}
						} elseif ( ( $available_variation_price->item_id == $available_variation['variation_id'] ) || ( $available_variation_price->id == $available_variation['variation_id'] ) ) {
							$previous_price = floatval( $available_variation_price->price );
							break;
						}
					}
				}
			} elseif ( etcpf_get_etsy_settings( 'price_sync' ) == 'yes' || $first_upload === true || $failed_flag == 1 ) {
				$item_price = 0.0;
				foreach ( $available_variations_listing as $key => $available_variation_price ) {
					// Check if the data property exists before trying to maybe_unserialize it.
					if ( isset( $available_variation_price->data ) ) {
						$price_data = maybe_unserialize( $available_variation_price->data );
					} else {
						$price_data = null;
					}
					if ( $price_data !== null ) {
						if ( ( isset( $available_variation_price->item_id ) && $available_variation_price->item_id == $available_variation['variation_id'] ) || ( isset( $available_variation_price->id ) && $available_variation_price->id == $available_variation['variation_id'] ) ) {
							$item_price = floatval( $price_data->price );
                            $readiness_state_id = $price_data->processing_profile_id;
							break;
						}
					} elseif ( ( isset( $available_variation_price->item_id ) && $available_variation_price->item_id == $available_variation['variation_id'] ) || ( isset( $available_variation_price->id ) && $available_variation_price->id == $available_variation['variation_id'] ) ) {
						$item_price = floatval( $available_variation_price->price );
                        $readiness_state_id = $available_variation_price->processing_profile_id;
						break;
					}
				}
			} else {
				$item_price     = $this->getPrice( $available_variations_listing, $available_variation );
				$previous_price = $item_price;
			}

			$quantity = $this->getQuantity( $available_variation );
			$price    = $previous_price;

			if ( etcpf_get_etsy_settings( 'price_sync' ) === 'no' && $failed_flag == 1 ) {
				$price = $previous_price;
			} elseif ( ( $first_upload && ! $reupload ) || ( $reupload && etcpf_get_etsy_settings( 'price_sync' ) === 'yes' ) || $failed_flag == 1 ) {
				$price         = $item_price;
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
				$price = $conversion_rate * $price;
			}

			$EtsyFormatVariation[] = array(
				'property_values' => $propertyValues,
				'sku'             => ! empty( $available_variation['sku'] ) ? $available_variation['sku'] : 'ET-' . $available_variation['variation_id'],
				'offerings'       => array(
					array(
						'price'      => floatval($price),
						'quantity'   => (int) floor( $quantity ),
						'is_enabled' => $is_enabled,
                        'readiness_state_id' => (int) $readiness_state_id
					),
				),
			);

			if ( isset( $available_variation['image']['full_src'] ) ) {
				$featured_image_id  = get_post_thumbnail_id( $pid );
				$featured_image_url = is_array( $image_data = wp_get_attachment_image_src( $featured_image_id, 'full' ) ) ? $image_data[0] : '';

				if ( $featured_image_url !== $available_variation['image']['full_src'] ) {
					$imgArray = explode( '/', $available_variation['image']['full_src'] );
					$imgname  = end( $imgArray );
				} else {
					unset( $imgname );
				}

				// Get the SKU.
				$sku = ! empty( $available_variation['sku'] ) ? $available_variation['sku'] : 'ET-' . $available_variation['variation_id'];

				// Check for the first attribute.
				if ( isset( $available_variation['attributes'] ) && is_array( $available_variation['attributes'] ) ) {
					$attributes = $available_variation['attributes'];
					reset( $attributes ); // Move the array pointer to the first element.
					$first_attribute = key( $attributes ); // Get the key of the first attribute.

					// Use the first attribute's value as the key for the image.
					if ( isset( $attributes[ $first_attribute ] ) ) {
						$first_attribute_value = $attributes[ $first_attribute ];

						// Check if we already have an image assigned to this attribute value.
						if ( ! isset( $attribute_image_mapping[ $first_attribute_value ] ) && ! empty( $imgname ) ) {
							// If not, set the image name for this attribute value.
							$attribute_image_mapping[ $first_attribute_value ] = $imgname;
						}

						// Set the image for the current SKU using the attribute value's image.
						if ( ! isset( $images[ $sku ] ) ) {
							$images[ $sku ] = $attribute_image_mapping[ $first_attribute_value ];
						}
					}
				}
			}
		}
		update_option( 'etcpf_variation_image_linkls', maybe_serialize( $images ) );
		return $EtsyFormatVariation;
	}
}
