<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
require_once 'core/classes/etsyclient.php';
require_once 'core/classes/etsy-upload.php';

class ETCPF_Imported_From_Etsy extends WP_List_Table {

	function __construct() {
		global $status, $page;

		// Add hooks for AJAX and background processing
		add_action('wp_ajax_load_more_products', array($this, 'etcpf_ajax_load_more_products'));
		add_action('etcpf_update_product_counts', array($this, 'etcpf_update_product_counts'));

        $this->etcpf_maybe_optimize_tables();

        $this->etcpf_check_and_create_indexes();

		parent::__construct(
			array(
				'singular' => 'product',     // singular name of the listed records
				'plural'   => 'products',    // plural name of the listed records
				'ajax'     => true,        // does this table support ajax?
			)
		);
	}

	function column_default( $item, $column_name ) {
		global $wpdb;
		if ( is_array( $item ) ) {
			$data = json_decode( $item['upload_result'] );
		}

		if ( null === $data ) {
			$data = maybe_unserialize( $item['upload_result'] );
			if ( null == $data ) {
				$data = $item;
			}
		}

		if ( ! is_string( $data ) ) {
			if ( $item['item_id'] == 6506 ) {
				$ok = 1;
			}
			$prepared_data = $data;
			if ( is_array( $item ) ) {
				if(!empty($item['variation_upload_result'])){
					$sku_data_json = json_decode( $item['variation_upload_result'] );
				}
			} else {
				$sku_data_json = json_decode( $item->variation_upload_result );
			}
			if ( isset( $sku_data_json->products ) ) {
				if ( count( $sku_data_json->products ) >= 1 ) {
					$sku_data   = $sku_data_json->products[0];
					$sku_single = $sku_data->sku;
				}
			} elseif ( isset( $sku_data_json ) && is_array( $sku_data_json ) && count( $sku_data_json ) == 1 ) {
				$sku_data   = $sku_data_json[0];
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
		if ( ! empty( $image_data->images ) ) {
			$images     = $image_data->images[0];
			$image_view = $images->url_75x75;
		}

		if ( empty( $image_data->images ) && ! empty( $image_data->image_link ) ) {
			$image_view = $image_data->image_link;
		}
		if ( isset( $image_data->image_link ) && ( 'yes' === etcpf_get_etsy_settings( 'images_sync' ) ) && '1' == $item['uploaded_from_woo'] ) {
			$thumbnail_id = get_post_thumbnail_id( $item['item_id'] );

			if ( $thumbnail_id ) {
				// Get the URL of the featured image.
				$image_view = wp_get_attachment_url( $thumbnail_id );
			}
		}
		if ( ( 'yes' === etcpf_get_etsy_settings( 'images_sync' ) ) && '1' == $item['is_linked'] ) {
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
		if ( null == $prepared_data ) {
			$prepared_data = maybe_unserialize( $item['data'] );
			if ( isset( $item['listing_id'] ) && ! empty( $item['listing_id'] ) ) {
				$prepared_data->listing_id = $item['listing_id'];
			}
			if ( 'edit' === $prepared_data->state ) {
				$prepared_data->state = 'inactive';
			}
			$state = ucfirst( $prepared_data->state );
		}

		if ( isset( $prepared_data ) ) {
			switch ( $column_name ) {
				case 'imported_title':
					$option_val = get_option( 'etcpf_etsy_shops' );
					if ( empty( $option_val ) ) {
						$option_val              = array();
						$option_val['shop_name'] = get_option( 'etcpf_shop_name' );
					}
					if(is_array($option_val)){
						$shop_name= $option_val['shop_name'];
					} else {
						$shop_name = $option_val->shop_name;
					}
					$error_message = null;
					if ( is_array( $item ) ) {
						$error_from_db = $item['error_message'];
					} else {
						$error_from_db = $item->error_message;
					}
					if ( ! empty( $error_from_db ) ) {
						$error_message_decoded = json_decode( $error_from_db );

						if ( null === $error_message_decoded ) {
							$error_message = $error_from_db;
						} else {
							$error_message = $error_message_decoded->error_message;
						}
					}
					if ( ! empty( $error_message ) || null != $error_message ) {
						$error_message = $this->reformat_message( $error_message );
					}

					$error_icon = '';

					if ( ! empty( $error_message ) ) {
						$error_icon = '<span class="dashicons dashicons-warning" style="color: red; margin-left: 5px;" title="' . esc_attr( $error_message ) . '"></span>';
					}

					$image_html = '<div class="product-div-etsy">
						<img src="' . ( ! empty( $image_view ) ? $image_view : 'https://marketplace.exportfeed.com/no-image.jpg' ) . '" alt="Product image" width="40" height="40">
						<div style="display:grid;">';

					if ( isset( $prepared_data->listing_id ) && ! empty( $prepared_data->listing_id ) ) {
						$image_html .= '
							<span style="word-break: break-word; font-weight:bold;">
								<a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" style="font-size:14px; font-weight:600;">
									' . ucfirst( $prepared_data->title ) . '
								</a>
								— ' . $state . $error_icon . '
							</span>
							<span style="word-break: break-word;">Listing Id: ' . $prepared_data->listing_id . '</span>';
					} else {
						$image_html .= '
							<span style="word-break: break-word; font-weight:bold;">
								' . ucfirst( $prepared_data->title ) . '
								— ' . $state . $error_icon . '
							</span>';
					}

					$image_html .= '
						</div>
					</div>';

					return $image_html;

					break;
				case 'sku':
					$product_details_sku = wc_get_product( $item['item_id'] );
					if ( ! empty( $prepared_data->skus ) ) {
						$sku = $prepared_data->skus[0];
					} elseif ( ! is_string( $data ) ) {
						$sku = $sku_single ?? '';
					} else {
						$sku = '';
					}
					if ( empty( $sku ) && is_array( $item ) && isset( $item['sku'] ) && ! empty( $item['sku'] ) ) {
						$sku = $item['sku'];
					}
					if ( isset( $prepared_data->has_variations ) || isset( $prepared_data->has_variation ) ) {
						if ( isset( $prepared_data->has_variations ) ) {
							$variation_check = $prepared_data->has_variations;
							if ( ! $variation_check ) {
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
							if ( $product_details_sku ) {
								if ( $product_details_sku->is_type( 'simple' ) ) {
									return $sku;
								}
							}
							return $sku . '<br><strong>In variants</strong>';
						}
					}
					break;
				case 'checkbox_imported':
					$listing_id       = $item['listing_id'];
					$item_id          = $item['item_id'];
					$listing_ids      = array( $listing_id );
					$item_ids         = array( $item_id );
					$listing_ids_json = wp_json_encode( $listing_ids );
					$item_ids         = wp_json_encode( $item_ids );
					if ( isset( $item['item_id'] ) && $item['item_id'] != 0 ) {
						$import = 0;
					} else {
						$import = 1;
					}
					$combined_value = esc_attr( $listing_id ) . '|' . esc_attr( $import );
					echo '<input type="checkbox" class="import-checkbox-etsy" name="items[]" value="' . esc_attr( $combined_value ) . '" />';
					break;
				case 'quantity_imported':
					$variation_data = [];
					if ( isset( $prepared_data->has_variations ) || isset( $prepared_data->has_variation ) ) {
						if ( isset( $prepared_data->has_variations ) ) {
							$variation_check = $prepared_data->has_variations;
							if ( ! $variation_check ) {
								$variations = '0';
							} else {
								$variations = '1';
							}
						} else {
							$variations = $prepared_data->has_variation;
						}
						if ( is_array( $item ) ) {
							if ( ! empty( $item['variation_upload_result'] ) ) {
								$variation_data = json_decode( $item['variation_upload_result'] );
							}
						} else {
							$variation_data = json_decode( $item->variation_upload_result );
						}
						$number_of_variation = 0;
						if ( is_array( $variation_data ) && !empty($variation_data) ) {
							$number_of_variation = count( $variation_data );
						} elseif ( isset( $variation_data->products ) ) {
							$number_of_variation = count( $variation_data->products );
							$variation_data = $variation_data->products;
						}
						if ( isset( $variations ) && isset( $prepared_data->quantity ) ) {
							$quantity = $prepared_data->quantity;
							if ( $variations == '1' && $number_of_variation > 0 ) {
								$result        = array_map(
									function ( $product ) {
										$offerings       = $product->offerings;
										$price_info_data = $offerings[0];
										$quantity        = $price_info_data->quantity;

										return array(
											'quantity' => $quantity,
										);
									},
									$variation_data
								);
								$number_of_variation = count( $result );
								$quantities    = array_column( $result, 'quantity' );
								$quantity      = array_sum( $quantities );
								return "<span style='color:green;'>In stock</span> ($quantity)<br>$number_of_variation variations in Etsy";
							} else {
								return "<span style='color:green;'>In stock</span> ($quantity)";
							}
						} elseif ( $item && isset( $item ) ) {
							if ( isset( $variation_data ) && is_array( $variation_data ) ) {
								$result        = array_map(
									function ( $product ) {
										$offerings       = $product->offerings;
										$price_info_data = $offerings[0];
										$quantity        = $price_info_data->quantity;

										return array(
											'quantity' => $quantity,
										);
									},
									$variation_data
								);
								$total_variant = count( $result );
								$quantities    = array_column( $result, 'quantity' );

								$total_quantity = array_sum( $quantities );
								if ( $total_quantity == 0 ) {
									return "<span style='color:red;'>Out of stock</span> in Etsy";
								} else {
									return "<span style='color:green;'>In stock</span> ($total_quantity)";
								}
							}
						}
					}
					return 'N/A';
					break;
				case 'listing_id_imported_etsy':
					$option_val = get_option( 'etcpf_etsy_shops' );
					if ( empty( $option_val ) ) {
						$option_val              = array();
						$option_val['shop_name'] = get_option( 'etcpf_shop_name' );
					}

					$etsy_state = isset( $prepared_data->state ) ? $prepared_data->state : $prepared_data->etsy_state;

					if ( 'edit' === $etsy_state ) {
						$prepared_data->state = 'inactive';
					}
					if(is_array($option_val)){
						$shop_name= $option_val['shop_name'];
					} else {
						$shop_name = $option_val->shop_name;
					}					
					if ( isset( $item['item_id'] ) && $item['item_id'] != 0 ) {
						$edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $item['item_id'] ) );
						if ( isset( $prepared_data->listing_id ) && ! empty( $prepared_data->listing_id ) ) {
							return '<div class="etsy-container" style="position:relative; z-index: 1;">
										<a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" class="view-on-etsy" style="z-index: 1;">View on Etsy</a>
										<span style="margin: 0 0.3em;"></span>
										<div class="etsy-container" style="position:relative; z-index: 1;">
											<a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a>
											<span style="margin: 0 0.3em;"></span>
											<a href="' . $edit_post_link . '" target="_blank" style="color:#94660c; z-index: 2;"></a>
										</div>
									</div>';
						} else {
							return '<div class="etsy-container" style="position:relative; z-index: 1;">
										<a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a>
									</div>';
						}
					}

					if ( isset( $prepared_data->listing_id ) && ! empty( $prepared_data->listing_id ) ) {
						return '<div class="etsy-container" style="position:relative; z-index: 1;">
									<a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" class="view-on-etsy" style="z-index: 1;">View on Etsy</a>
								</div>';
					} else {
						return '<div class="etsy-container" style="position:relative; z-index: 1;">
									No Etsy listing available.
								</div>';
					}
					break;

				case 'price_imported':
					if ( isset( $prepared_data->has_variations ) || isset( $prepared_data->has_variation ) ) {
						if ( isset( $prepared_data->has_variations ) ) {
							$variation_check = $prepared_data->has_variations;
							if ( ! $variation_check ) {
								$variations = '0';
							} else {
								$variations = '1';
							}
						} else {
							$variations = $prepared_data->has_variation;
						}
						if ( $item && isset( $item ) ) {
							if ( is_array( $item ) ) {
								if(!empty($item['variation_upload_result'])){
									$variation_data = json_decode( $item['variation_upload_result'] );
								}
							} else {
								$variation_data = json_decode( $item->variation_upload_result );
							}
							if ( isset( $variation_data->error_message ) ) {
								return "<p style='color: #f00'>Upload Failed </p>";
							}
							if ( isset( $variation_data->products ) && is_array( $variation_data->products ) ) {
								$variation_data = $variation_data->products;
							}

							if ( isset( $variation_data ) && is_array( $variation_data ) ) {
								$result = array_map(
									function ( $product ) {
										$offerings       = $product->offerings;
										$price_info_data = $offerings[0];
										$price_info      = $price_info_data->price;
										$amount          = $price_info->amount / $price_info->divisor;
										$currency_code   = $price_info->currency_code;

										return array(
											'amount' => $amount,
											'currency_code' => $currency_code,
										);
									},
									$variation_data
								);
							} else {
								$result = 0;
							}
						} else {
							$result = 0;
						}
						if ( $result !== 0 ) {
							$amount        = array_map(
								function ( $item ) {
									return $item['amount'];
								},
								$result
							);
							$currency_code = array_map(
								function ( $item ) {
									return $item['currency_code'];
								},
								$result
							);

							$min_amount    = min( $amount );
							$max_amount    = max( $amount );
							$currency_code = array_unique( $currency_code );
							update_option( 'etcpf_currency_code_etsy', $currency_code[0] );

							if ( '0' !== $variations ) {
								$price_html = "$currency_code[0] $min_amount - $currency_code[0] $max_amount";
							} else {
								$price_html = "$currency_code[0] $min_amount";
							}

							return $price_html;
						} else {
							return 'Something went wrong on Upload. Please check remarks and update product.';
						}
					}
					return 'N/A';
					break;
				case 'upload_result':
					if ( isset( $item['item_id'] ) && $item['item_id'] != 0 ) {
						return '<span style="font-weight: 600"> Product Linked</span>';
					}
					return '<span style="font-weight: 600"> Product not Linked</span>';
					break;
				case 'action':
					$listing_id = $item['listing_id'];
					if ( $listing_id == 1774989073 ) {
						$ok = 1;
					}
					$item_id          = $item['item_id'];
					$listing_ids      = array( $listing_id );
					$item_ids         = array( $item_id );
					$listing_ids_json = wp_json_encode( $listing_ids );
					$item_ids         = wp_json_encode( $item_ids );
					$upload_flag      = $item['uploaded'];
					if ( $upload_flag == '3' ) {
						if ( ! empty( $item['error_message'] ) ) {
							$error_message   = $item['error_message'];
							$decoded_message = json_decode( $error_message );
							if ( isset( $decoded_message->error_message ) && ! empty( $decoded_message->error_message ) ) {
								return "<p style='color: #f00'>Upload Failed: $decoded_message->error_message </p>";
							} else {
								return "<p style='color: #f00'>Upload Failed: $error_message </p>";
							}
						} else {
							if ( is_array( $item ) ) {
								$variation_data = json_decode( $item['variation_upload_result'] );
							} else {
								$variation_data = json_decode( $item->variation_upload_result );
							}
							if ( isset( $variation_data->products ) && ! isset( $variation_data->error_message ) ) {
								if ( is_array( $item ) ) {
									$error_result = $item['upload_result'];
								} else {
									$error_result = $item->upload_result;
								}
								return "<p style='color: #f00'>Upload Failed : $error_result </p>";
							}
							if ( isset( $variation_data->error_message ) ) {
								return "<p style='color: #f00'>Upload Failed : $variation_data->error_message </p>";
							}
						}
					} elseif ( isset( $item['item_id'] ) && $item['item_id'] == 0 ) {
                        return '<button type="button" style="border-radius: 8px; color: #2271b1; padding: 8px; width:-webkit-fill-available; border: 1px solid #2271b1; background: transparent; cursor: pointer;" onclick=\'importToWooCommerce(' . $listing_ids_json . '); return false;\'>
                        <span class="dashicons dashicons-upload"></span><span> Import to WooCommerce </span></button>';
					} else {
						return '<button type="button" style="border-radius: 8px; width:-webkit-fill-available; color: red;padding: 8px; border: 1px solid #2271b1; border-color: #2271b1;" onclick=\'if(confirm("Are you sure you want to delete this item from WooCommerce?")) { deleteFromWooCommerce(' . $item_ids . '); } return false;\' style="color:red; border-radius: 8px;">
						<span class="dashicons dashicons-trash"></span> Delete from WooCommerce
					</button>';
					}
					break;
				case 'variation_imported':
					$get_columns   = $this->get_columns();
					$count_columns = count( $get_columns );
					if ( is_array( $item ) ) {
						$has_variation    = $item['has_variation'];
						$variation_result = $item['variation_upload_result'];
						if ( ! empty( $variation_result ) ) {
							$count_number_of_variations = json_decode( $variation_result );
							if ( is_array( $count_number_of_variations ) ) {
								$check_if_has_multiple_variation = count( $count_number_of_variations );
							} elseif ( isset( $count_number_of_variations ) && isset( $count_number_of_variations->products ) ) {
								$product_data_count              = count( $count_number_of_variations->products );
								$check_if_has_multiple_variation = $product_data_count;
							} else {
								$check_if_has_multiple_variation = 0;
							}
							$listing_id = $item['listing_id'];
							$item_id    = $item['item_id'];
						}
					} else {
						$has_variation    = $item->has_variation;
						$variation_result = $item->variation_upload_result;
						$listing_id       = $item->listing_id;
						$item_id          = $item->item_id;
					}
					if ( $variation_result && $variation_result !== null && ( $check_if_has_multiple_variation > 1 || $has_variation === '1' ) ) {
						if ( json_decode( $variation_result ) ) {
							$variation_count = json_decode( $variation_result );
							if ( is_object( $variation_count ) && isset( $variation_count->products ) ) {
								$variation_count = $variation_count->products;
							}
							$count     = isset( $variation_count ) && is_array( $variation_count ) ? count( $variation_count ) : '';
							$variation = isset( $count )
								? '<img src="' . ETCPF_URL . 'images/down1.png" id="variation-drop-'
									. $listing_id
									. '" onclick="etcpf_peekListingVariationsEtsy(\''
									. $listing_id
									. '\', ' . $count_columns . ');" alt="down" style="max-height:16px; position:absolute; top:50%; cursor: pointer; right:22px; margin-top:-9px;" />'
									. etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '25px' ), false, false, 'ripple.gif', ( 'etcpf-gif-loader-' . $item_id ) )
								: $variation_result;
						} else {
							$variation = '<p style="color: #f00"><b>Variation upload failed:</b><br/>' . $variation_result . '</p>';
						}
						return $variation;
					}
					break;
				default:
					return print_r( $item, true ); // Show the whole array for troubleshooting purposes
			}
		} else {
			return 'No Data Found.';
		}
	}
	function reformat_message( $message ) {
		switch ( $message ) {
			case 'Invalid or duplicated SKU.':
				$text = 'Unable to Import. SKU already exists in WooCommerce product.';
				return $text;
			default:
				return $message;
		}
	}

	function etcpf_showDetails( $message, $id ) {
		$action['view details'] = "<a href='" . admin_url() . 'admin.php?page=etsy-export-feed-upload&cmd=variationdetail&id=' . $id . "'>Update<a>";
		$always_visible         = true;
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
				$actions[' view'] = sprintf( '<a target="_blank" href="https://www.etsy.com/your/shops/%s/listing-editor/edit/state:%s,sort:update_date,stats:true/%d">View Listing</a>', $shop_name, $data->state, $item['listing_id'] );
			}
		}
		$actions['delete'] = sprintf( '<a href="?page=%s&action=%s&id=%d">Delete From Etsy</a>', isset( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '', 'delete_from_etsy', $item['id'] );
		/*$actions['edit'] = sprintf('<a target="" href="?page=%s&action=%s&id=%d">Edit</a>', $_REQUEST['page'], 'edit', $item['id']);*/

		if ( isset( $data ) ) {
			if ( $data->state == 'draft' || $data->state == 'inactive' ) {
				$actions['state'] = sprintf( '<a class="activate_in_etsy" href="?page=%s&action=%s&id=%d">Make Active in Etsy</a>', isset( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '', 'state_change', $item['id'] );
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
			$title     = "<p style='color:red;'>It seems that product didn't uploaded on etsy.Please select all and delete and then reupload.</p>";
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
			$this->_args['singular'],  // Let's simply repurpose the table's singular label ("movie")
			/*$2%s*/
			$item['id']                // The value of the checkbox should be the record's id
		);
	}

	function get_columns() {
		$columns = array(
			'checkbox_imported'        => '<input type="checkbox" class="select-all-checkbox" />',
			'variation_imported'       => '',
			'imported_title'           => 'Etsy Product',
			'sku'                      => 'SKU',
			'quantity_imported'        => 'Stock',
			'price_imported'           => 'Price',
			'listing_id_imported_etsy' => 'View On',
			'upload_result'            => 'WooCommerce Linking Status',
			'action'                   => 'Action',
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
		$etsy         = new ETCPF_Etsy();
		$etsyUploader = new ETCPF_EtsyUpload();
		$tbl          = $wpdb->prefix . 'etcpf_listings';

		$action          = $this->current_action();
		$allowed_actions = array( 'delete', 'edit', 'state_change', 'delete_from_etsy', 'state_inactive', 'make_all_active' );
		if ( ! in_array( $action, $allowed_actions ) ) {
			return;
		}
		// security check
		if ( isset( $_REQUEST['_wpnonce'] ) ) {
			check_admin_referer( 'bulk-products' );
		}

		if ( $this->current_action() ) {
			if ( isset( $_REQUEST['id'] ) ) {
				$ids = array( isset( $_REQUEST['id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['id'] ) ) : '' );
			} else {
				$ids = isset( $_REQUEST['product'] ) ? is_array( $_REQUEST['product'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['product'] ) ) : sanitize_text_field( wp_unslash( $_REQUEST['product'] ) ) : null;
			}
			$action = $this->current_action();
			switch ( $action ) {
				case 'delete':
				case 'delete_from_etsy':
					if ( ! empty( $ids ) ) {
						foreach ( $ids as $key => $id ) {
							$listing_id = $wpdb->get_var( $wpdb->prepare( "SELECT listing_id FROM $tbl WHERE id = %d", array( $id ) ) );
							$msg        = 'd';
							if ( $action == 'delete_from_etsy' && $listing_id ) {
								$etsy->deleteFromEtsy( $listing_id );
								$msg = 'de';
							}
							$delete = $wpdb->delete( $tbl, array( 'id' => $id ) );

						}
					} else {
						$msg = 'Items Not Selected';
					}
					$url = admin_url( 'admin.php?page=etsy-export-feed-upload&msg=' . $msg );
					echo '<script type="text/javascript">window.location.href = "' . esc_url( $url ) . '"</script>';
					exit();
					break;

				case 'edit':
					$id   = sanitize_text_field( wp_unslash( $_REQUEST['id'] ) );
					$item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tbl WHERE id = %d", array( $id ) ) );
					echo wp_kses(
						$etsy->view(
							'listing_edit_page',
							array(
								'item' => $item,
							)
						),
						etcpf_kses_criteria()
					);
					exit();
					break;

				case 'state_change':
					$msg    = 'Failed';
					$id     = sanitize_text_field( wp_unslash( $_REQUEST['id'] ) );
					$params = array( 'state' => 'active' );
					$data   = $etsyUploader->prepare_the_list_by_id( $id, $params );
					$result = $etsyUploader->EtsyUploadById( (array) $data, true );
					if ( isset( $result['status'] ) && $result['status'] == 'CONTINUE' ) {
						$etsyUploader->logUploadResult( $data, $result['listing_id'] );
						$title = $result['data']['title'];
						$msg   = 'e';
					} else {
						$title = 'Failed';
						$msg   = 'b';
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
					exit();
					break;
				case 'state_inactive':
					$id     = sanitize_text_field( wp_unslash( $_REQUEST['id'] ) );
					$params = array( 'state' => 'inactive' );
					$etsyUploader->prepare_the_list_by_id( $id, $params );
					$etsyUploader->submit_listing_to_etsy( null, null, null, null );
					$listing = $etsyUploader->get_submitted_listing_by_id( $id );

					if ( $listing ) {
						$data = maybe_unserialize( $listing->upload_result );

						$msg = 'f';
					} else {
						$msg         = 'b';
						$data        = new stdClass();
						$data->title = 'n/a';
					}
					$url = admin_url( 'admin.php?page=etsy-export-feed-upload&msg=' . esc_html( $msg ) . '&title=' . $data->title );
					echo '<script type="text/javascript">window.location.href = "' . esc_url( $url ) . '"</script>';
					exit();
					break;
				case 'make_all_active':
					$data = new stdClass();
					if ( is_array( $ids ) && count( $ids ) > 0 ) {
						foreach ( $ids as $id ) {
							$params = array( 'state' => 'active' );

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
							$msg         = $transaction['message'];
							$data->title = $transaction['listing_id'];
							sleep( 1 );
						}
					} else {
						$msg         = 'np';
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
		global $wpdb; // This is used only if making any database queries

		/**
		 * First, lets decide how many records per page to show
		 */
		$per_page = 20;

		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = array();

		$this->_column_headers = array( $columns, $hidden, $sortable );

		$this->etcpf_process_bulk_action();
		$table                = $wpdb->prefix . 'etcpf_listings';
		$data = $this->etcpf_get_items();
		$total_products = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE (uploaded_from_woo = 1 OR is_reverse_synced = 1) AND (uploaded = 2 OR uploaded = 4 OR uploaded = 3) AND is_deleted = 0 AND listing_id IS NOT NULL");
		function etcpf_usort_reorder( $a, $b ) {
			$orderby = ( ! empty( $_REQUEST['orderby'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : 'id'; // If no sort, default to title
			$order   = ( ! empty( $_REQUEST['order'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : 'asc'; // If no order, default to asc
			$result  = strcmp( $a[ $orderby ], $b[ $orderby ] ); // Determine sort order
			return ( $order === 'asc' ) ? $result : -$result; // Send final sort direction to usort
		}
		if ( isset( $_REQUEST['orderby'] ) ) {
			usort( $data, 'etcpf_usort_reorder' );
		}

		// $current_page = $this->get_pagenum();

		// $total_items = count( $data );

		// $data = array_slice( $data, ( ( $current_page - 1 ) * $per_page ), $per_page );

		$this->items = $data;

		$this->set_pagination_args(
			array(
				'total_items' => (float) $total_products,                  // WE have to calculate the total number of items
				'per_page'    => $per_page,                     // WE have to determine how many items to show on a page
				'total_pages' => ceil( $total_products / $per_page ),   // WE have to calculate the total number of pages
			)
		);
	}
	function etcpf_add_tabs() {
		?>
		<?php
			global $wpdb;
			$listings_table                 = $wpdb->prefix . 'etcpf_listings';
			$need_attention_product_count   = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = %d", 3 ) );
			$uploaded_listing_product_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = 2 AND feed_id <> 0" );
			$imported_from_etsy             = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$listings_table} WHERE (is_reverse_synced = %d OR uploaded = 2 OR uploaded = 3) AND is_deleted <> 1 ", 1 ) );
			$imported_woo                   = get_option( 'imported_to_woocommerce' );
			$not_linked                     = get_option( 'not_linked_product' );
			$synced_from_etsy               = get_option( 'linked_product_count' );
			$linked_sku                     = get_option( 'linked_sku_value_count' );
			$need_attention_product_count   = (int) $need_attention_product_count;
			$uploaded_listing_product_count = (int) $uploaded_listing_product_count;
		?>
		<h2 class="nav-tab-wrapper">
			<a class="nav-tab nav-tab-active" href="<?php echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=imported_etsy' ) ); ?>">All Products(<?php echo $imported_from_etsy; ?>)</a>
			<a class="nav-tab <?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'synced_etsy' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=synced_etsy' ) ); ?>">Linked Products(<?php echo $synced_from_etsy; ?>)</a>
			<a class="nav-tab
				<?php
					echo isset( $value ) && $value === 'synced_sku' ? 'nav-tab-active' : '';
				?>
				" href="
				<?php
					echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=synced_sku' ) );
				?>
				" id="synced-product-sku-tab">
				Linked SKU (<?php echo $linked_sku; ?>)
			</a>
			<a class="nav-tab
				<?php
					echo isset( $value ) && $value === 'imported_woo' ? 'nav-tab-active' : '';
				?>
				" href="
				<?php
					echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=imported_woo' ) );
				?>
				" id="synced-product-woo-tab">
				Imported to WooCommerce (<?php echo $imported_woo; ?>)
			</a>
			<a class="nav-tab
				<?php
					echo isset( $value ) && $value === 'not_linked' ? 'nav-tab-active' : '';
				?>
				" href="
				<?php
					echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=not_linked' ) );
				?>
				" id="no-linked-product-woo-tab">
				Not Imported (<?php echo $not_linked; ?>)
			</a>
			<a class="nav-tab <?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'need_attention' ? 'nav-tab-active' : ''; ?>" id="need-attention-tab" style="color:red;" href="<?php echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=need_attention' ) ); ?>" style="color:red;">Needs Attention(<?php echo $need_attention_product_count; ?>)</a>
		</h2>

		<div id="tab2" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'need_attention' ? 'display:block;' : 'display:none;'; ?>">
		</div>

		<div id="tab3" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'imported_etsy' ? 'display:block;' : 'display:none;'; ?>">
		</div>

		<div id="tab4" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'synced_etsy' ? 'display:block;' : 'display:none;'; ?>">
		</div>
		<div id="tab5" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'synced_sku' ? 'display:block;' : 'display:none;'; ?>">
		</div>
		<div id="tab6" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'imported_woo' ? 'display:block;' : 'display:none;'; ?>">
		</div>
		<div id="tab7" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'not_linked' ? 'display:block;' : 'display:none;'; ?>">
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
			case 'imported_etsy':
				$this->display();
				break;
		}
	}


	function etcpf_get_items() {
		global $wpdb;
		$table = $wpdb->prefix . 'etcpf_listings';

		// Cache key based on current page and search parameters
		$cache_key = 'etcpf_products_' . md5(serialize($_REQUEST));
		$cached_results = wp_cache_get($cache_key);

		if (false !== $cached_results && ( is_array($cached_results) && count($cached_results) != 0)) {
			return $cached_results;
		}

		// Pagination setup
		$page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
		$per_page = 20;
		$offset = ($page - 1) * $per_page;

		// Prepare base query
		$query_args = array();
		$where_clauses = array(
			"(uploaded_from_woo = 1 OR is_reverse_synced = 1)",
			"(uploaded = 2 OR uploaded = 4 OR uploaded = 3)",
			"is_deleted = 0",
			"listing_id IS NOT NULL"
		);

		// Handle search
		if (!empty($_REQUEST['s'])) {
			$search = sanitize_text_field(wp_unslash($_REQUEST['s']));
			$where_clauses[] = $wpdb->prepare(
				"(listing_id = %s OR title LIKE %s OR sku = %s OR
				(JSON_VALID(sku) AND JSON_SEARCH(sku, 'one', %s) IS NOT NULL) OR
				(JSON_VALID(variation_upload_result) AND JSON_SEARCH(variation_upload_result, 'one', %s) IS NOT NULL))",
				$search,
				'%' . $wpdb->esc_like($search) . '%',
				$search,
				$search,
				$search
			);
		}

		// Handle state filter
		if (!empty($_REQUEST['filter-by-state'])) {
			$state = sanitize_text_field(wp_unslash($_REQUEST['filter-by-state']));
			$where_clauses[] = $wpdb->prepare("etsy_state = %s", $state);
		}

		// Build final query
		$where_clause = implode(' AND ', $where_clauses);
		$query = "SELECT SQL_CALC_FOUND_ROWS * FROM {$table} WHERE {$where_clause} ORDER BY id ASC LIMIT %d OFFSET %d";

		// Execute query with pagination
		$query = $wpdb->prepare($query, $per_page, $offset);
		$results = $wpdb->get_results($query, ARRAY_A);

		// Get total count for pagination
		$total_items = $wpdb->get_var("SELECT FOUND_ROWS()");

		// Cache the results
		wp_cache_set($cache_key, $results, '', 300); // Cache for 5 minutes

		// Update counts using background processing
		if (!wp_next_scheduled('etcpf_update_product_counts')) {
			wp_schedule_single_event(time(), 'etcpf_update_product_counts');
		}

		return $results;
	}

	// Add this new method for background count updates
	public function etcpf_update_product_counts() {
		global $wpdb;

		// Use transients to prevent multiple simultaneous updates
		if (get_transient('etcpf_updating_counts')) {
			return;
		}
		set_transient('etcpf_updating_counts', true, 5 * MINUTE_IN_SECONDS);

		// Update linked products count
		$linked_query = $wpdb->prepare("
			SELECT COUNT(*) FROM {$wpdb->prefix}etcpf_listings l
			JOIN {$wpdb->posts} p ON l.item_id = p.ID
			WHERE l.item_id <> 0
			AND l.uploaded <> 0
			AND l.uploaded <> 3
			AND l.is_deleted = 0
			AND p.post_status = 'publish'
		");
		$linked_count = $wpdb->get_var($linked_query);
		update_option('linked_product_count', $linked_count);

		// Update imported products count
		$imported_query = $wpdb->prepare("
			SELECT COUNT(*) FROM {$wpdb->prefix}etcpf_listings l
			JOIN {$wpdb->posts} p ON l.item_id = p.ID
			WHERE l.is_imported <> 0
			AND l.is_deleted = 0
			AND p.post_status = 'publish'
		");
		$imported_count = $wpdb->get_var($imported_query);
		update_option('imported_to_woocommerce', $imported_count);

		delete_transient('etcpf_updating_counts');
	}

	public function etcpf_ajax_load_more_products() {
		check_ajax_referer('etcpf_ajax_nonce', 'nonce');

		$page = isset($_POST['page']) ? absint($_POST['page']) : 1;
		$search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
		$filter = isset($_POST['filter']) ? sanitize_text_field($_POST['filter']) : '';

		$_REQUEST['paged'] = $page;
		$_REQUEST['s'] = $search;
		$_REQUEST['filter-by-state'] = $filter;

		$items = $this->etcpf_get_items();

		wp_send_json_success(array(
			'items' => $items,
			'pagination' => $this->pagination_args
		));
	}

	public function etcpf_maybe_optimize_tables() {
		// First check if indexes exist

		$this->etcpf_check_and_create_indexes();
		// Then run weekly optimization
		$last_optimization = get_option('etcpf_last_table_optimization');
		if (!$last_optimization || (time() - $last_optimization) > WEEK_IN_SECONDS) {
			global $wpdb;
			$table_name = $wpdb->prefix . 'etcpf_listings';

			// Check if table exists before optimizing
			if ($this->etcpf_table_exists($table_name)) {
				$wpdb->query("OPTIMIZE TABLE {$table_name}");
				update_option('etcpf_last_table_optimization', time());
			}
		}
	}

	/**
	 * Check and create necessary database indexes
	 */
	public function etcpf_check_and_create_indexes() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'etcpf_listings';

		// Get existing indexes
		$existing_indexes = $wpdb->get_results("SHOW INDEX FROM {$table_name}", ARRAY_A);
		$existing_index_names = wp_list_pluck($existing_indexes, 'Key_name');

		// Define required indexes
		$required_indexes = array(
			'idx_listing_status' => array(
				'columns' => array('uploaded_from_woo', 'is_reverse_synced', 'uploaded', 'is_deleted'),
				'exists' => false
			),
			'idx_item_status' => array(
				'columns' => array('item_id', 'uploaded', 'is_deleted'),
				'exists' => false
			)
		);

		// Check which indexes already exist
		foreach ($existing_index_names as $index_name) {
			if (isset($required_indexes[$index_name])) {
				$required_indexes[$index_name]['exists'] = true;
			}
		}

		// Create missing indexes
		foreach ($required_indexes as $index_name => $index_info) {
			if (!$index_info['exists']) {
				try {
					$columns = implode(', ', $index_info['columns']);
					$sql = "ALTER TABLE {$table_name} ADD INDEX {$index_name} ({$columns})";

					// Log the operation for debugging
					error_log("Creating index {$index_name} on {$table_name}");

					// Execute the query
					$result = $wpdb->query($sql);

					if ($result === false) {
						error_log("Failed to create index {$index_name}: " . $wpdb->last_error);
					} else {
						// Store the creation timestamp in options
						update_option("etcpf_index_{$index_name}_created", time());
						error_log("Successfully created index {$index_name}");
					}
				} catch (Exception $e) {
					error_log("Exception while creating index {$index_name}: " . $e->getMessage());
				}
			}
		}

		// Store last check timestamp
		update_option('etcpf_indexes_last_checked', time());
	}

	/**
	 * Check if table exists before creating indexes
	 */
	private function etcpf_table_exists($table_name) {
		global $wpdb;
		$query = $wpdb->prepare(
			"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
			DB_NAME,
			$table_name
		);
		return (bool) $wpdb->get_var($query);
	}
}
