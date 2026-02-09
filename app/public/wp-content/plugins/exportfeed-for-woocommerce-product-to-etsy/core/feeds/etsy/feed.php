<?php
require_once __DIR__ . '/../basicfeed.php';

class ETCPF_EtsyFeed extends ETCPF_XMLFeed {

	public $errorstatus = false;
	public $google_exact_title;
	public $google_combo_title;
	public $google_identifier;
	public $savedFeedID;
	public $products;

	function __construct() {
		parent::__construct();
		$this->providerName  = 'Etsy';
		$this->providerNameL = 'Etsy';
		$this->addAttributeMapping( 'id', 'id', false, true );
		$this->addAttributeMapping( 'title', 'title', true, true );
		$this->addAttributeMapping( 'sku', 'sku', true, true );
		$this->addAttributeMapping( 'has_variation', 'has_variation', false, true );
		$this->addAttributeMapping( 'is_variation', 'is_variation', false, true );
		$this->addAttributeMapping( 'variation_attributes', 'variation_attributes', true, false );
		$this->addAttributeMapping( 'item_group_id', 'item_group_id', false, true );
		$this->addAttributeMapping( 'stock_quantity', 'quantity', false, true );
		$this->addAttributeMapping( 'description', 'description', true, true );
		$this->addAttributeMapping( 'regular_sku', 'sku', true, true );
		$this->addAttributeMapping( 'sale_price', 'price', false, true );
		$this->addAttributeMapping( 'feature_imgurl', 'image_link', true, true );
		$this->addAttributeMapping( 'primary_color', 'color', true, true );
		$this->addAttributeMapping( 'secondary_color', 'secondary_color', true, true );
		$this->addAttributeMapping( 'occasion', 'occasion', true, true );
		$this->addAttributeMapping( 'holiday', 'holiday', true, true );
		$this->addAttributeMapping( 'state', 'state', false, true );

		$this->addAttributeMapping( 'who_made', 'who_made', true, true );
		$this->addAttributeMapping( 'when_made', 'when_made', false, true );
		$this->addAttributeMapping( 'is_supply', 'is_supply', false, true );
		$this->addAttributeDefault( 'local_category', 'none', 'ETCPF_CategoryTree' ); // store's local category tree

		// $this->addAttributeMapping('regular_sku', 'sku', false, true);
		$this->addAttributeMapping( 'sale_price', 'sale_price', false, false );
		$this->addAttributeMapping( 'sale_price_effective_date', 'sale_price_effective_date', true, false );

		$this->addAttributeMapping( 'current_category', 'etsy_category', true, true );
		$this->addAttributeMapping( '', 'category_id', false, false );
		$this->addAttributeMapping( '', 'processing_min', false, false );
		$this->addAttributeMapping( '', 'processing_max', false, false );
		$this->addAttributeMapping( '', 'taxonomy_id', false, false );

		$this->addAttributeMapping( 'shipping_template_id', 'shipping_template_id', true, true );
		$this->addAttributeMapping( 'productionPartners', 'production_partners', true, true );
		$this->addAttributeMapping( 'processingProfileId', 'processing_profile_id', true, true );
		$this->addAttributeMapping( '', 'shipping_template_id', true, true );

		$this->addAttributeMapping( 'weight', 'weight', false, false );
		$this->addAttributeMapping( 'length', 'length', false, false );
		$this->addAttributeMapping( 'width', 'width', false, false );
		$this->addAttributeMapping( 'height', 'height', false, false );
		$this->addAttributeMapping( 'weight_unit', 'weight_unit', true, false );
		$this->addAttributeMapping( 'dimension_unit', 'dimension_unit', true, false );

		$this->addAttributeMapping( 'listing_id', 'listing_id', true, true );
		$this->addAttributeMapping( 'materials', 'materials', true, false );
		$this->addAttributeMapping( 'tags', 'tags', true, false );
		$this->addAttributeMapping( 'currency', 'currency', false, false );
		$this->addAttributeMapping( 'color', 'color', true, false );
		$this->addAttributeMapping( 'size', 'size', true, false );
		$this->addAttributeMapping( '', 'default1', true, false );
		$this->addAttributeMapping( '', 'default2', true, false );
		$this->addAttributeMapping( 'remote_category_path', 'current_category', false, true );
		$this->addAttributeMapping( 'taxonomy_path', 'taxonomy_path', false, true );
		$this->addAttributeMapping( '', 'default3', true, false );
		$this->addAttributeDefault( 'additional_images', 'none', 'ETCPF_GoogleAdditionalImages' );

		$this->productLevelElement = 'item';
		$this->google_exact_title  = false;
		$this->google_combo_title  = false;
		// automatic identifier_exists=false function.
		// set google_identifier to false to disable
		$this->google_identifier = false;

		/*$this->addRule('status_standard', 'statusstandard');*/ // 'in stock' or 'out of stock'
		$this->addRule( 'price_rounding', 'pricerounding' ); // 2 decimals
		// shipping
		$this->addRule( 'weight_unit', 'weightunit' );
		$this->addRule( 'length_unit', 'dimensionunit', array( 'length' ) );
		$this->addRule( 'width_unit', 'dimensionunit', array( 'width' ) );
		$this->addRule( 'height_unit', 'dimensionunit', array( 'height' ) );

		$this->addRule( 'google_exact_title', 'googleexacttitle' ); // true disables ucowrds
		$this->addRule( 'google_combo_title', 'googlecombotitle' );
	}

	function formatProduct( $product ) {
		$this->errorstatus = false;
		$productid         = $product->id;
		if ( isset( $product->attributes['item_group_id'] ) ) {
			$parentId = $product->attributes['item_group_id'];
		} else {
			$parentId = null;
		}
		$etsy_weight_unit           = etcpf_get_etsy_settings( 'etsy_weight_unit' ) ? etcpf_get_etsy_settings( 'etsy_weight_unit' ) : 'oz';
		$etsy_dimension_unit        = etcpf_get_etsy_settings( 'etsy_dimensions_unit' ) ? etcpf_get_etsy_settings( 'etsy_dimensions_unit' ) : 'in';
		$woocommerce_weight_unit    = $product->attributes['weight_unit'];
		$woocommerce_dimension_unit = $product->attributes ['dimension_unit'];

		global $wpdb;
		$shipping_profile_type = '';
		if ( isset( $_POST['shipping_template_id'] ) ) {
			$shipping_template_id = sanitize_text_field( wp_unslash( $_POST['shipping_template_id'] ) );
		}
        // Processing days UI removed; no longer updating shipping profile via min/max processing days here.
		if ( isset( $shipping_template_id ) && ! empty( $shipping_template_id ) ) {
			$shipping_profile_type = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT profile_type FROM {$wpdb->prefix}etcpf_shipping_template WHERE shipping_template_id = %d",
					$shipping_template_id
				)
			);
		}
		// convert weight for calculated shipping
		if ( $woocommerce_weight_unit != $etsy_weight_unit ) {
			if ( ! empty( $product->attributes['weight'] ) ) {
				$weight_value                  = explode( ' ', $product->attributes['weight'] );
				$converted_weight              = $this->changeWeightDimension( $woocommerce_weight_unit, $weight_value, $etsy_weight_unit );
				$combined_new_weight           = $converted_weight . ' ' . $etsy_weight_unit;
				$product->attributes['weight'] = $combined_new_weight;
			} elseif ( $shipping_profile_type == 'calculated' && empty( $product->attributes['weight'] ) ) {
				$zero_weight_value             = 0;
				$combined_new_weight           = $zero_weight_value . ' ' . $etsy_weight_unit;
				$product->attributes['weight'] = $combined_new_weight;
			} else {
				$product->attributes['weight'] = null;
			}
		}

		// convert dimension for calculated shipping
		if ( $etsy_dimension_unit != $woocommerce_dimension_unit ) {
			$dimensions = array( 'length', 'width', 'height' );
			foreach ( $dimensions as $dimension ) {
				if ( ! empty( $product->attributes[ $dimension ] ) ) {
					$dimension_array = explode( ' ', $product->attributes[ $dimension ] );
					if ( is_array( ( $dimension_array ) ) ) {
						$dimension_value = $dimension_array[0];
					}
					$converted_dimension               = $this->changeLengthDimension( $dimension_value, $woocommerce_dimension_unit, $etsy_dimension_unit );
					$combined_new_dimension            = $converted_dimension . ' ' . $etsy_dimension_unit;
					$product->attributes[ $dimension ] = $combined_new_dimension;
				} elseif ( $shipping_profile_type == 'calculated' && empty( $product->attributes[ $dimension ] ) ) {
					$zero_dimension                    = 0;
					$product->attributes[ $dimension ] = $zero_dimension . ' ' . $etsy_dimension_unit;
				} else {
					$product->attributes[ $dimension ] = null;
				}
			}
		}

		// Format material for single products.
		$material_terms     = wc_get_product( $productid );
		$material_attribute = $material_terms->get_attribute( 'pa_material' );
		$materials          = array();
		if ( isset( $material_attribute ) && ! empty( $material_attribute ) ) {
			$material_array = explode( ',', $material_attribute );
			$material_array = array_map( 'trim', $material_array );
			foreach ( $material_array as $material ) {
				$materials[] = $material;
			}
			$product->attributes['materials'] = $materials;
			$product->attributes['material']  = $materials;
		} else {
			$custom_material_attribute = $material_terms->get_attribute( 'material' );
			if ( ! empty( $custom_material_attribute ) ) {
				$custom_material_array = explode( '|', $custom_material_attribute );
				foreach ( $custom_material_array as $material ) {
					$material    = trim( $material );
					$materials[] = $material;
				}
				$product->attributes['materials'] = $materials;
				$product->attributes['material']  = $materials;
			}
		}
		if ( is_array( $product->imgurls ) && count( $product->imgurls ) > 0 ) {
			$product->attributes['additional_image'] = implode( ',', $product->imgurls );
		}
		if ( empty( $product->attributes['sku'] ) ) {
			$product->attributes['sku'] = 'ET-' . $product->id;
		}
		if ( empty( $product->attributes['tags'] ) ) {
			$product->attributes['tags'] = '';
			$tags                        = get_the_terms( $product->id, 'product_tag' );
			if ( ! empty( $tags ) ) {
				foreach ( $tags as $tag ) {
					$product->attributes['tags'] = $tag->name . ',' . $product->attributes['tags'];
				}
			}
		}

		if ( floatval( $product->attributes['sale_price'] ) <= 0 && isset( $product->attributes['regular_price'] ) ) {
			$product->attributes['sale_price'] = $product->attributes['regular_price'];
		}

		if ( floatval( $product->attributes['sale_price'] ) <= 0 && isset( $product->attributes['price'] ) ) {
			$product->attributes['sale_price'] = $product->attributes['price'];
		}

		if ( isset( $product->attributes['is_variation'] ) ) {
			$product->attributes['feature_imgurl'] = $product->attributes['image_link'];
		}
		if ( empty( $product->attributes['sale_price'] ) || floatval( $product->attributes['sale_price'] ) == 0 ) {
			$code  = 5203;
			$value = $this->getValueFromErrorCode( $code, $productid );
			if ( $value ) {
				$product->attributes['sale_price'] = $value;
			} else {
				$mappedattributes = $this->checkmappingForParticular( 'price' );
				if ( empty( $product->attributes[ $mappedattributes ] ) ) {
					$this->errorstatus = true;
					$this->prepareErrorReports( $parentId, $product->id, isset( $product->attributes['sku'] ) ? $product->attributes['sku'] : 'n/a', $product->attributes['title'], 'Missing Attribute Sale Price', 'Error', $code, '0', $product->attributes['localCategory'] );
				}
			}
		}

		if ( $product->attributes['valid'] == true &&
			( empty( $product->attributes['stock_quantity'] ) || $product->attributes['stock_quantity'] == 0 ) ) {
			if ( $product->attributes['stock_quantity'] >= 999 ) {
				$stockmessage = 'Product Quantity on Etsy cannot be more than 999';
			} else {
				$stockmessage = 'Product Quantity must be greater than zero';
			}
			$code  = 5204;
			$value = $this->getValueFromErrorCode( $code, $productid );
			if ( $value ) {
				$product->attributes['stock_quantity'] = $value;
			} else {
				$mappedattributes = $this->checkmappingForParticular( 'stock_quantity' );
				if ( empty( $product->attributes[ $mappedattributes ] ) ) {
					$this->errorstatus = true;
					$this->prepareErrorReports( $parentId, $product->id, isset( $product->attributes['sku'] ) ? $product->attributes['sku'] : 'n/a', $product->attributes['title'], $stockmessage, 'Error', $code, '-1', $product->attributes['localCategory'] );
				}
			}
		}
		if ( $this->errorstatus == false ) {
			$this->insertintodb = true;
			$code               = 5000; /* 5000 is a success code */
			$this->prepareErrorReports( $parentId, $product->id, isset( $product->attributes['sku'] ) ? $product->attributes['sku'] : 'n/a', $product->attributes['title'], 'Product Free of error', 'Success', $code, '1', $product->attributes['localCategory'] );
		} else {
			$this->insertintodb = true;
		}
		if ( empty( $product->attributes['current_category'] ) ) {
			$product->attributes['current_category'] = $this->remote_category_path;
		}
		if ( empty( $product->attributes['taxonomy_path'] ) ) {
			$product->attributes['taxonomy_path'] = $this->full_taxonomy_path;
		}
		return parent::formatProduct( $product );
	}

    function get_shipping_info_v3() {
        global $wpdb;

        $shop_id = get_option( 'etcpf_shop_id' );
        $url     = "https://openapi.etsy.com/v3/application/shops/$shop_id/shipping-profiles";

        $response = wp_remote_get(
            $url,
            array(
                'timeout' => 10,
                'headers' => array(
                    'x-api-key'     => get_option( 'etcpf_api_key' ),
                    'Authorization' => 'Bearer ' . get_option('etcpf_oauth_token'),
                ),
            )
        );

        $data = wp_remote_retrieve_body( $response );
        $data = json_decode( $data );

        if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
            $etcpf_shipping_template_table = $wpdb->prefix . 'etcpf_shipping_template';
            $wpdb->query( "TRUNCATE TABLE {$etcpf_shipping_template_table}" );

            $default_shipping_template              = get_option( 'etcpf_shipping_template_id' );
            $is_default_shipping_template_available = false;

            $shipping_profiles = $data->results;

            if ( count( $shipping_profiles ) > 0 ) {
                foreach ( $shipping_profiles as $shipping_profile ) {
                    $input = array(
                        'shipping_template_id'          => $shipping_profile->shipping_profile_id,
                        'title'                         => $shipping_profile->title,
                        'processing_days_display_label' => $shipping_profile->processing_days_display_label,
                        'country'                       => $shipping_profile->origin_country_iso,
                        'profile_type'                  => $shipping_profile->profile_type,
                        'postal_code'                   => $shipping_profile->origin_postal_code,
                    );

                    if ( $default_shipping_template == $shipping_profile->shipping_profile_id ) {
                        $is_default_shipping_template_available = true;
                    }
                    $status = $wpdb->insert( $etcpf_shipping_template_table, $input );

                    if ( ! $status ) {
                        return false;
                    }
                }

                if ( ! $is_default_shipping_template_available ) {
                    update_option( 'etcpf_shipping_template_id', $shipping_profiles[0]->shipping_profile_id );
                }
            }

            // update_option( 'etcpf_stage', 5 );

            return true;
        } else {
            return false;
        }
	}
    // Removed updateShopShippingProfile: processing days change is no longer supported via plugin.
	function changeWeightDimension( $woocommerce_weight_unit, $weight_value, $etsy_weight_unit ) {
		$converted_weight = 0;
		if ( $woocommerce_weight_unit == 'kg' && $etsy_weight_unit == 'oz' ) {
			if ( is_array( $weight_value ) ) {
				$converted_weight = (float) $weight_value[0] * 35.27396195;
			} else {
				$converted_weight = (float) $weight_value * 35.27396195;
			}
		}

		if ( $woocommerce_weight_unit == 'kg' && $etsy_weight_unit == 'g' ) {
			if ( is_array( $weight_value ) ) {
				$converted_weight = (float) $weight_value[0] * 1000;
			} else {
				$converted_weight = (float) $weight_value * 1000;
			}
		}

		if ( ( $woocommerce_weight_unit == 'lb' || $woocommerce_weight_unit == 'lbs' ) && $etsy_weight_unit == 'oz' ) {
			if ( is_array( $weight_value ) ) {
				$converted_weight = (float) $weight_value[0] * 16;
			} else {
				$converted_weight = (float) $weight_value * 16;
			}
		}

		if ( $woocommerce_weight_unit == 'oz' && $etsy_weight_unit == 'g' ) {
			if ( is_array( $weight_value ) ) {
				$converted_weight = (float) $weight_value[0] * 28.34952;
			} else {
				$converted_weight = (float) $weight_value * 28.34952;
			}
		}

		if ( $woocommerce_weight_unit == 'g' && $etsy_weight_unit == 'oz' ) {
			if ( is_array( $weight_value ) ) {
				$converted_weight = (float) $weight_value[0] / 28.34952;
			} else {
				$converted_weight = (float) $weight_value / 28.34952;
			}
		}

		if ( ( $woocommerce_weight_unit == 'lb' || $woocommerce_weight_unit == 'lbs' ) && $etsy_weight_unit == 'g' ) {
			if ( is_array( $weight_value ) ) {
				$converted_weight = (float) $weight_value[0] * 453.592;
			} else {
				$converted_weight = (float) $weight_value * 453.592;
			}
		}
		if ( $etsy_weight_unit === $woocommerce_weight_unit ) {
			return $weight_value;
		} else {
			return $converted_weight;
		}
	}

	function changeLengthDimension( $dimension_value, $woocommerce_dimension_unit, $etsy_dimension_unit ) {
		switch ( true ) {
			// for inch
			case ( ( $woocommerce_dimension_unit == 'mm' || $woocommerce_dimension_unit == 'millimeters' ) && $etsy_dimension_unit == 'in' ):
				return (float) $dimension_value / 25.4;
				break;
			case ( ( $woocommerce_dimension_unit == 'cm' || $woocommerce_dimension_unit == 'centimeters' ) && $etsy_dimension_unit == 'in' ):
				return (float) $dimension_value / 2.54;
				break;
			case ( ( $woocommerce_dimension_unit == 'm' || $woocommerce_dimension_unit == 'meters' ) && $etsy_dimension_unit == 'in' ):
				return (float) $dimension_value * 39.37;
				break;
			case ( ( $woocommerce_dimension_unit == 'ft' || $woocommerce_dimension_unit == 'feets' || $woocommerce_dimension_unit == 'foots' || $woocommerce_dimension_unit == 'feet' ) && $etsy_dimension_unit == 'in' ):
				return (float) $dimension_value * 12;
				break;
			case ( ( $woocommerce_dimension_unit == 'yd' || $woocommerce_dimension_unit == 'yards' ) && $etsy_dimension_unit == 'in' ):
				return (float) $dimension_value * 36;
				break;
			// for millimeters
			case ( ( $woocommerce_dimension_unit == 'in' || $woocommerce_dimension_unit == 'inches' ) && $etsy_dimension_unit == 'mm' ):
				return (float) $dimension_value * 25.4;
				break;
			case ( ( $woocommerce_dimension_unit == 'cm' || $woocommerce_dimension_unit == 'centimeters' ) && $etsy_dimension_unit == 'mm' ):
				return (float) $dimension_value * 10;
				break;
			case ( ( $woocommerce_dimension_unit == 'm' || $woocommerce_dimension_unit == 'meters' ) && $etsy_dimension_unit == 'mm' ):
				return (float) $dimension_value * 1000;
				break;
			case ( ( $woocommerce_dimension_unit == 'yd' || $woocommerce_dimension_unit == 'yards' ) && $etsy_dimension_unit == 'mm' ):
				return (float) $dimension_value * 914;
				break;
			// for centimeter
			case ( ( $woocommerce_dimension_unit == 'in' || $woocommerce_dimension_unit == 'inches' ) && $etsy_dimension_unit == 'cm' ):
				return (float) $dimension_value * 2.54;
				break;
			case ( ( $woocommerce_dimension_unit == 'mm' || $woocommerce_dimension_unit == 'millimeters' ) && $etsy_dimension_unit == 'cm' ):
				return (float) $dimension_value / 10;
				break;
			case ( ( $woocommerce_dimension_unit == 'm' || $woocommerce_dimension_unit == 'meters' ) && $etsy_dimension_unit == 'cm' ):
				return (float) $dimension_value * 100;
				break;
			case ( ( $woocommerce_dimension_unit == 'yd' || $woocommerce_dimension_unit == 'yards' ) && $etsy_dimension_unit == 'cm' ):
				return (float) $dimension_value * 91.44;
				break;
			// for meter
			case ( ( $woocommerce_dimension_unit == 'in' || $woocommerce_dimension_unit == 'inches' ) && $etsy_dimension_unit == 'm' ):
				return (float) $dimension_value / 39.37;
				break;
			case ( ( $woocommerce_dimension_unit == 'mm' || $woocommerce_dimension_unit == 'millimeters' ) && $etsy_dimension_unit == 'm' ):
				return (float) $dimension_value / 1000;
				break;
			case ( ( $woocommerce_dimension_unit == 'cm' || $woocommerce_dimension_unit == 'centimeters' ) && $etsy_dimension_unit == 'm' ):
				return (float) $dimension_value / 100;
				break;
			case ( ( $woocommerce_dimension_unit == 'yd' || $woocommerce_dimension_unit == 'yards' ) && $etsy_dimension_unit == 'm' ):
				return (float) $dimension_value / 1.094;
				break;
			// for feet
			case ( ( $woocommerce_dimension_unit == 'in' || $woocommerce_dimension_unit == 'inches' ) && $etsy_dimension_unit == 'ft' ):
				return (float) $dimension_value / 12;
				break;
			case ( ( $woocommerce_dimension_unit == 'mm' || $woocommerce_dimension_unit == 'millimeters' ) && $etsy_dimension_unit == 'ft' ):
				return (float) $dimension_value / 305;
				break;
			case ( ( $woocommerce_dimension_unit == 'cm' || $woocommerce_dimension_unit == 'centimeters' ) && $etsy_dimension_unit == 'ft' ):
				return (float) $dimension_value / 30.48;
				break;
			case ( ( $woocommerce_dimension_unit == 'm' || $woocommerce_dimension_unit == 'meters' ) && $etsy_dimension_unit == 'ft' ):
				return (float) $dimension_value * 3.281;
				break;
			case ( ( $woocommerce_dimension_unit == 'yd' || $woocommerce_dimension_unit == 'yards' ) && $etsy_dimension_unit == 'ft' ):
				return (float) $dimension_value * 3;
				break;
			// for yard
			case ( ( $woocommerce_dimension_unit == 'in' || $woocommerce_dimension_unit == 'inches' ) && $etsy_dimension_unit == 'yd' ):
				return (float) $dimension_value / 36;
				break;
			case ( ( $woocommerce_dimension_unit == 'mm' || $woocommerce_dimension_unit == 'millimeters' ) && $etsy_dimension_unit == 'yd' ):
				return (float) $dimension_value / 914;
				break;
			case ( ( $woocommerce_dimension_unit == 'cm' || $woocommerce_dimension_unit == 'centimeters' ) && $etsy_dimension_unit == 'yd' ):
				return (float) $dimension_value / 91.44;
				break;
			case ( ( $woocommerce_dimension_unit == 'm' || $woocommerce_dimension_unit == 'meters' ) && $etsy_dimension_unit == 'yd' ):
				return (float) $dimension_value * 1.094;
				break;
			default:
				return (float) $dimension_value;
		}
	}

	function getFeedFooter( $file_name, $file_path ) {
		$output = '</channel></rss>';
		return $output;
	}

	function getFeedHeader( $file_name, $file_path ) {
		$array  = explode( '/', $file_name );
		$title  = end( $array );
		$output = '<?xml version="1.0" encoding="UTF-8" ?>
                    <rss version="2.0">
                      <channel>
                        <title>' . $title . '</title>
                        <link><![CDATA[' . $file_path . ']]></link>';
		return $output;
	}

	function getValueFromErrorCode( $code, $pid ) {
		global $wpdb;
		$table       = $wpdb->prefix . 'etcpf_resolved_product_data';
		$productdata = $wpdb->get_row( $wpdb->prepare( "SELECT value FROM {$table} WHERE product_id=%s AND error_code=%s", array( $pid, $code ) ) );
		if ( ! empty( $productdata->value ) ) {
			return $productdata->value;
		}
		return null;
	}

	function checkmappingForParticular( $checkattribute ) {
		if ( is_array( $this->usermappedAttributes ) && array_key_exists( $checkattribute, $this->usermappedAttributes ) ) {
			return $this->usermappedAttributes[ $checkattribute ];
		}
		return false;
		/*
		foreach ($this->attributeMappings as $key => $attribute) {
			$attributename = $attribute->mapTo;
			if ($checkattribute == $attributename) {
				return $attribute->attributeName;
			}
		}*/
	}
}
