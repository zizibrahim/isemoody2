<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
require_once 'core/classes/etsyclient.php';
require_once 'core/classes/etsy-upload.php';

class ETCPF_Need_Attention extends WP_List_Table {

	function __construct() {
		global $status, $page;

		// Set parent defaults
		parent::__construct(
			array(
				'singular' => 'product',     // singular name of the listed records
				'plural'   => 'products',    // plural name of the listed records
				'ajax'     => false,        // does this table support ajax?
			)
		);
	}

	function column_default( $item, $column_name ) {
		global $wpdb;
		if ( $item['title'] == 'Test New Issue Product' ) {
			$ok = 1;
		}
		if ( is_array( $item ) ) {
			if ( ! empty( $item['upload_result'] ) ) {
				$data = json_decode( $item['upload_result'] );
			} else {
				$data = null;
			}
		}
		if ( null != $data ) {
			// if ( $item['uploaded_from_woo'] == 0 ) {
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
					$prepared_data = $data;
					if ( is_array( $item ) ) {
						$sku_data_json = json_decode( $item['variation_upload_result'] );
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
							if ( $item['uploaded'] != 2 ) {
								if ( $item['uploaded'] == 3 || $item['uploaded'] == 6 ) {
									$listing_id    = $item['listing_id'];
									$upload_result = maybe_unserialize( $item['error_message'] );
									if ( is_array( $item ) && ! empty( $item['error_message'] ) ) {
										$decoded_message = json_decode( $item['error_message'] );
										if ( $decoded_message !== null ) {
											$variation_data = $decoded_message->error_message;
										} else {
											$variation_data = ! empty( $item['error_message'] ) ? $item['error_message'] : '';
										}
									} else {
										if ( is_array( $item ) ) {
											$error_message_item = $item['error_message'];
										} else {
											$error_message_item = $item->error_message;
										}
										$variation_data = is_null( $error_message_item ) ? '' : json_decode( $error_message_item );
									}
									$upload_result = 'Product Update failed. <br>';

									if ( isset( $variation_data->error_message ) && ! empty( $variation_data->error_message ) ) {
										$upload_result .= $variation_data->error_message;
									} else {
										$upload_result .= $variation_data;
									}

									$html = str_replace( 'Relist Item ?', '', $upload_result );
									$html = str_replace( 'Delete', '', $html );
									if ( strpos( $html, 'Bad Request' ) !== false ) {
										$html = '<p style="color: #f00"><b>Upload failed:</b><br/>' . $html . '</p>';
									}
									if ( strpos( $html, 'relist-to-etsy' ) !== false ) {
										$html = "This product is not found in your Etsy shop. Want to re-upload it? <a class='relist-to-etsy-need-attention' data-id='" . esc_attr( $item['id'] . '-' . $item['feed_id'] ) . "' href='#_'> Yes </a><br>";
									}
									if ( strpos( $html, 'Shipping template does not exist.' ) !== false ) {
										$html = 'Shipping template does not exist. <a class="fetch-shipping-template" data-id="' . esc_attr( $item['item_id'] ) . - esc_attr( $item['feed_id'] ) . - esc_attr( $item['id'] ) . '" href="#">Refetch Shipping Template.</a><div id ="shipping-' . esc_attr( $item['item_id'] ) . - esc_attr( $item['feed_id'] ) . - esc_attr( $item['id'] ) . '"><div style="display: none;" id="ajax-loader-cat-import"></div>';
									}
									return '<p id ="' . esc_attr( $item['id'] ) . '" style="color: #f00">' . $html . '</p>';
								} else {
									if ( isset( $item['listing_id'] ) ) {
										return 'Product update failed';
									}
									return 'Not uploaded';
								}
							} elseif ( $item['uploaded'] == 2 ) {
									return 'Product Update failed';
							} elseif ( $item['uploaded'] === '3' ) {
								return '<p style="color: #f00">Upload Failed</p>';
							} else {
								if ( isset( $item['listing_id'] ) ) {
									return 'Product Update failed';
								}
								return 'Uploading';
							}
							break;
						case 'quantity':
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
								$variation_data = json_decode( $item['variation_upload_result'] );
							} else {
								$variation_data = json_decode( $item->variation_upload_result );
							}
							if ( isset( $variations ) && isset( $prepared_data->quantity ) ) {
								$quantity = $prepared_data->quantity;
								return "<span style='color:green;'>In stock</span> ($quantity)";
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
							return 'N/A';
							break;
						case 'listing_id':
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
							return '<div class="etsy-container" style="position:relative; z-index: 1;"><a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $prepared_data->listing_id . '" target="_blank" class="view-on-etsy" style="z-index: 1;">View on Etsy</a></div>';
							break;

						case 'price':
							if ( $prepared_data->listing_id == 1731986248 ) {
								$ok = 1;
							}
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
									$variation_data = json_decode( $item['variation_upload_result'] );
								} else {
									$variation_data = json_decode( $item->variation_upload_result );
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

								if ( '0' !== $variations ) {
									$price_html = "$currency_code[0] $min_amount - $currency_code[0] $max_amount";
								} else {
									$price_html = "$currency_code[0] $min_amount";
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
							$get_columns   = $this->get_columns();
							$count_columns = count( $get_columns );
							if ( is_array( $item ) ) {
								$has_variation    = $item['has_variation'];
								$variation_result = $item['variation_upload_result'];
								$listing_id       = $item['listing_id'];
								$item_id          = $item['item_id'];
							} else {
								$has_variation    = $item->has_variation;
								$variation_result = $item->variation_upload_result;
								$listing_id       = $item->listing_id;
								$item_id          = $item->item_id;
							}
							if ( $variation_result && $variation_result !== null && 1 == $has_variation ) {
								if ( json_decode( $variation_result ) ) {
									$variation_count = json_decode( $variation_result );
									if ( is_object( $variation_count ) ) {
										$test            = 1;
										$variation_count = $variation_count->products;
									}
									$count     = isset( $variation_count ) ? count( $variation_count ) : '';
									$variation = isset( $count )
										? '<img src="' . ETCPF_URL . 'images/down1.png" id="variation-drop-'
											. $listing_id
											. '" onclick="etcpf_peekListingVariationsEtsy(\''
											. $listing_id
											. '\', ' . $count_columns . ');" alt="down" style="max-height:24px; position:absolute; top:50%; cursor: pointer; right:22px; margin-top:-9px;" />'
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
				}
		} else {
			$data         = maybe_unserialize( $item['upload_result'] );
			$preparedData = json_decode( $item['prepared_data'] );
			if ( null == $preparedData ) {
				$preparedData = maybe_unserialize( $item['data'] );
			}
			if ( ! empty( $preparedData->images ) ) {
				$images     = $preparedData->images[0];
				$image_view = $images->url_75x75;
			}
			$product_id      = $item['item_id'];
			$product_details = wc_get_product( $product_id );
			if ( $product_details ) {
				$is_deleted = $product_details->get_status();
			} else {
				$is_deleted = 'trash';
			}

			$get_currency_code = get_woocommerce_currency();
			$get_currency      = get_woocommerce_currency_symbol( $get_currency_code );

			if ( isset( $preparedData ) ) {
				switch ( $column_name ) {
					case 'imported_title':
						$option_val = get_option( 'etcpf_etsy_shops' );
						if ( isset( $image_view ) && $image_view ) {
							$image_html = '
							<div class="product-div-etsy">
								<img src="' . $image_view . '" alt="Product image" width="40" height="40"> ' . $preparedData->title . '
							</div>';
						} else {
							$image_html = '
							<div class="product-div-etsy">
								<img src="https://marketplace.exportfeed.com/no-image.jpg" alt="No image" width="40" height="40">
								' . $preparedData->title . '
							</div>';
						}
						return $image_html;
						break;
					case 'quantity':
						if ( $product_details ) {
							if ( $item['has_variation'] == 0 || $product_details->is_type( 'simple' ) ) {
								if ( $item['listing_id'] == null ) {
									if ( $is_deleted !== 'trash' ) {
										if ( $product_details ) {
											if ( $product_details->get_stock_quantity() > 0 ) {
												$quantity = $product_details->get_stock_quantity();
												return "$quantity in stock";
											} elseif ( $product_details->is_in_stock() ) {
												return "<span style='color:green;'>In Stock</span>";
											} else {
												return "<span style='color:red;'>Out Of Stock</span>";
											}
										} else {
											return "<span style='color:red;'>Product not available</span>";
										}
									} else {
										return 'Product not found in WooCommerce';
									}
								} else {
									$data_for_quantity = maybe_unserialize( $item['upload_result'] );
									if ( isset( $data_for_quantity->quantity ) && ! is_string( $data_for_quantity ) ) {
										$quantity = $data_for_quantity->quantity;
										return "<span style='color:green;'>In stock</span><br> $quantity stocks in Etsy";
									} else {
										return 'Something went wrong on Upload. Please check remarks and reupload.';
									}
								}
							} elseif ( $item['listing_id'] == null ) {
								if ( $is_deleted !== 'trash' ) {
									$available_variation = $product_details->get_available_variations();
									$number_of_variation = count( $available_variation );
									$has_stock           = array_map(
										function ( $variation ) {
											$variation_id = $variation['variation_id'];
											$variation    = wc_get_product( $variation_id );
											if ( $variation->is_in_stock() ) {
												return 1; // In stock
											} elseif ( $variation->get_stock_quantity() > 0 ) {
												return $variation->get_stock_quantity();
											} else {
												return 0;
											}
										},
										$available_variation
									);
									if ( in_array( 1, $has_stock ) ) {
										return "<span style='color:green;'>In stock</span><br>$number_of_variation variations in WooCommerce";
									} elseif ( in_array( 0, $has_stock ) ) {
										return "<span style='color:red;'>Out of stock</span><br>$number_of_variation variations in WooCommerce";
									}
									if ( isset( $data->quantity ) ) {
										return $data->quantity;
									}
								} else {
									return 'Product not found in WooCommerce';
								}
							} elseif ( null !== $item['variation_upload_result'] ) {
									$data = json_decode( $item['variation_upload_result'], true );
								if ( isset( $data ) && null !== $data ) {
									if ( isset( $data['products'] ) && is_array( $data['products'] ) ) {
										$result        = array_map(
											function ( $product ) {
												$quantityInEtsy = $product['offerings'][0]['quantity'];
												return array(
													'quantity' => $quantityInEtsy,
												);
											},
											$data['products']
										);
										$total_variant = count( $result );
										$quantities    = array_column( $result, 'quantity' );

										$totalQuantity = array_sum( $quantities );
										if ( $totalQuantity == 0 ) {
											return "<span style='color:red;'>Out of stock</span> in Etsy";
										} else {
											return "<span style='color:green;'>In stock</span><br>$totalQuantity stocks for $total_variant variations in Etsy";
										}
									} else {
										$result = 0;
										return 'Something went wrong on Upload. Please check remarks and update product.';
									}
								}
							} else {
								return 'Please check remarks and reupload';
							}
						}
						return 'N/A';
						break;
					case 'listing_id':
						// Make sure $prepared_data is defined before this code block
						// $prepared_data = ... (assign the appropriate value here)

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

						$etsy_state = isset( $prepared_data->state ) ? $prepared_data->state : ( isset( $prepared_data->etsy_state ) ? $prepared_data->etsy_state : '' );

						if ( 'edit' === $etsy_state ) {
							$prepared_data->state = 'inactive';
						}

						if ( isset( $item['item_id'] ) && $item['item_id'] != 0 ) {
							$edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $item['item_id'] ) );

							if ( isset( $item['listing_id'] ) && ! empty( $item['listing_id'] ) ) {
								return '<div class="etsy-container" style="position:relative; z-index: 1;">
											<a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $item['listing_id'] . '" target="_blank" class="view-on-etsy" style="z-index: 1;">View on Etsy</a>
											<span style="margin: 0 0.3em;"></span>
											<div class="etsy-container" style="position:relative; z-index: 1;">
												<a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a>
												<span style="margin: 0 0.3em;">
													<a href="' . $edit_post_link . '" target="_blank" style="color:#94660c; z-index: 2;"></a>
												</span>
											</div>
										</div>';
							} else {
								return '<div class="etsy-container" style="position:relative; z-index: 1;">
											<a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a>
										</div>';
							}
						}

						return '<div class="etsy-container" style="position:relative; z-index: 1;">
									N/A
								</div>';

						break;
					case 'price':
						if ( $product_details ) {
							if ( $item['has_variation'] == 0 || $product_details->is_type( 'simple' ) ) {
								if ( $item['listing_id'] == null ) {
									if ( $is_deleted !== 'trash' ) {
										$product_price = $product_details->get_price();
										if ( ! empty( $product_price ) ) {
											$price_html = "$get_currency $product_price";
											return $price_html;
										} else {
											return 'Price not set in WooCommerce';
										}
									} else {
										return 'Product not found in WooCommerce';
									}
								} else {
									$data_for_price = maybe_unserialize( $item['upload_result'] );
									if ( ! is_string( $data_for_price ) ) {
										$currency_code = $data_for_price->price->currency_code;
										$currency_code = get_woocommerce_currency_symbol( $currency_code );
										if ( $data_for_price && isset( $data_for_price ) && ! is_string( $data_for_price ) ) {
											$price = $data_for_price->price->amount / $data_for_price->price->divisor;
											return "$currency_code $price";
										} else {
											return 'Something went wrong on Upload. Please check remarks and reupload.';
										}
									} else {
										return 'Something went wrong on Upload. Please check remarks and reupload.';
									}
								}
							} elseif ( $item['listing_id'] == null ) {
								if ( $is_deleted !== 'trash' ) {
									$available_variation      = $product_details->get_available_variations();
									$variations               = $product_details->get_children();
									$existing_prices          = array_map(
										function ( $variation ) {
											$variation_ids   = wc_get_product( $variation );
											$variation_price = $variation_ids->get_price();
											return $variation_price;
										},
										$variations
									);
									$check_if_all_price_empty = array_reduce(
										$existing_prices,
										function ( $carry, $item ) {
											return $carry && ( empty( $item ) || $item === '0' );
										},
										true
									);

									if ( $check_if_all_price_empty ) {
										return "$get_currency 0";
									} else {
										$filtered_prices = array_filter(
											$existing_prices,
											function ( $price ) {
												return $price !== '';
											}
										);

										// Find the minimum and maximum prices
										$min_price     = ! empty( $filtered_prices ) ? min( $filtered_prices ) : 0;
										$largest_price = ! empty( $filtered_prices ) ? max( $filtered_prices ) : 0;
										return "$get_currency " . " $min_price - $get_currency " . " $largest_price";
									}
								} else {
									return 'Product not found in WooCommerce';
								}
							}
						} else {
							$data = isset($item['variation_upload_result']) ? json_decode( $item['variation_upload_result'], true ) : null;
							if ( $data && isset( $data ) ) {
								if ( isset( $data['products'] ) && is_array( $data['products'] ) ) {
									$result = array_map(
										function ( $product ) {
											$priceInfo    = $product['offerings'][0]['price'];
											$amount       = $priceInfo['amount'] / $priceInfo['divisor'];
											$currencyCode = $priceInfo['currency_code'];

											return array(
												'amount' => $amount,
												'currency_code' => $currencyCode,
											);
										},
										$data['products']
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
								$currencyCode  = get_woocommerce_currency_symbol( $currency_code[0] );

								if ( ! empty( $currencyCode ) ) {
									$price_html = "$currencyCode " . " $min_amount - $currencyCode " . " $max_amount";
								} else {
									$price_html = "$currencyCode " . " $min_amount - $currencyCode " . " $max_amount";
								}
								return $price_html;
							} else {
								return 'Something went wrong on Upload. Please check remarks and update product.';
							}
						}
						break;
					case 'sku':
						if ( $item['uploaded'] != 2 ) {
							if ( $item['uploaded'] == 3 || $item['uploaded'] == 6 ) {
								$listing_id    = $item['listing_id'];
								$upload_result = maybe_unserialize( $item['error_message'] );
								if ( is_array( $item ) ) {
									if ( ! empty( $item['error_message'] ) ) {
										$decoded_message = json_decode( $item['error_message'] );
										if ( $decoded_message !== null ) {
											$variation_data = $decoded_message->error_message;
										} else {
											$variation_data = ! empty( $item['error_message'] ) ? $item['error_message'] : '';
										}
									} else {
										$variation_data = '';
									}
								} else {
									$variation_data = is_null( $item->error_message ) ? '' : json_decode( $item->error_message );
								}
								$upload_result = 'Product Update failed. <br>';

								if ( isset( $variation_data->error_message ) && ! empty( $variation_data->error_message ) ) {
									$upload_result .= $variation_data->error_message;
								} elseif ( ! isset( $variation_data->error_message ) ) {
									$upload_result .= $variation_data;
								}
								$html = str_replace( 'Relist Item ?', '', $upload_result );
								$html = str_replace( 'Delete', '', $html );
								if ( strpos( $html, 'Bad Request' ) !== false ) {
									$html = '<p style="color: #f00"><b>Upload failed:</b><br/>' . $html . '</p>';
								}
								if ( strpos( $html, 'relist-to-etsy' ) !== false ) {
									$html = "This product is not found in your Etsy shop. Want to re-upload it? <a class='relist-to-etsy-need-attention' data-id='" . esc_attr( $item['id'] . '-' . $item['feed_id'] ) . "' href='#_'> Yes </a><br>";
								}
								if ( strpos( $html, 'Shipping template does not exist.' ) !== false ) {
									$html = 'Shipping template does not exist. <a class="fetch-shipping-template" data-id="' . esc_attr( $item['item_id'] ) . - esc_attr( $item['feed_id'] ) . - esc_attr( $item['id'] ) . '" href="#">Refetch Shipping Template.</a><div id ="shipping-' . esc_attr( $item['item_id'] ) . - esc_attr( $item['feed_id'] ) . - esc_attr( $item['id'] ) . '"><div style="display: none;" id="ajax-loader-cat-import"></div>';
								}
								return '<p id ="' . esc_attr( $item['id'] ) . '" style="color: #f00">' . $html . '</p>';
							} else {
								if ( isset( $item['listing_id'] ) ) {
									return 'Product Update failed';
								}
								return 'Not uploaded';
							}
						} elseif ( $item['uploaded'] == 2 ) {
								return 'Product update failed.';
						} elseif ( $item['uploaded'] === '3' ) {
							return '<p style="color: #f00">Upload Failed</p>';
						} else {
							if ( isset( $item['listing_id'] ) ) {
								return 'Product Update Failed';
							}
							return 'Uploading';
						}

						// case 'shipping_template_id':
						// $etsy     = new ETCPF_Etsy();
						// $shipping = $etsy->shipping_info( $preparedData->shipping_template_id );
						// $country  = isset( $shipping->country ) ? $shipping->country : '';
						// return isset( $shipping->title ) ? $shipping->title : '' . '(' . $country . ')';
						// break;
					case 'variation_imported':
						$get_columns   = $this->get_columns();
						$count_columns = count( $get_columns );
						if ( $item['has_variation'] == 0 || $item['has_variation'] == null ) {
							$variation = '';
						} elseif ( $item['variation_upload_result'] && $item['variation_upload_result'] !== null ) {
							if ( json_decode( $item['variation_upload_result'] ) ) {
								$count = isset( json_decode( $item['variation_upload_result'] )->results->products ) ? count( json_decode( $item['variation_upload_result'] )->results->products ) : '';
								if ( $item['uploaded_from_woo'] == 0 ) {
									$variation = isset( $count )
									? $count
										. '<img src="' . ETCPF_URL . 'images/down1.png" id="variation-drop-'
										. $item['listing_id']
										. '" onclick="etcpf_peekListingVariationsEtsy(\''
										. $item['listing_id']
										. '\', ' . $count_columns . ');" alt="down" style="max-height:16px; position:absolute; top:50%; cursor: pointer; right:22px; margin-top:-9px;" />'
										. etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '25px' ), false, false, 'ripple.gif', ( 'etcpf-gif-loader-' . $item['item_id'] ) )
									: $item['variation_upload_result'];
								} else {
									$variation = isset( $count )
										? $count
											. '<img src="' . ETCPF_URL . 'images/down1.png" id="variation-drop-'
											. $item['item_id']
											. '" onclick="etcpf_peekListingVariations(\''
											. $item['item_id']
											. '\', ' . $count_columns . ');" alt="down" style="max-height:16px; position:absolute; top:50%; cursor: pointer; right:22px; margin-top:-9px;" />'
											. etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '25px' ), false, false, 'ripple.gif', ( 'etcpf-gif-loader-' . $item['item_id'] ) )
										: $item['variation_upload_result'];
								}
							} else {
								$variation = '<p style="color: #f00"><b>Variation upload failed:</b><br/>' . $item['variation_upload_result'] . '</p>';
							}
						} else {
							$variation = '<img src="' . ETCPF_URL . 'images/down1.png" id="variation-drop-'
								. $item['item_id']
								. '" onclick="etcpf_peekListingVariations(\''
								. $item['item_id']
								. '\', ' . $count_columns . ');" alt="down" style="max-height:16px; position:absoulte; top:50%; cursor: pointer; right:22px; margin-top:-9px;" />'
								. etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '25px' ), false, false, 'ripple.gif', ( 'etcpf-gif-loader-' . $item['item_id'] ) );
						}
						return $variation;
							break;
					default:
						return print_r( $item, true ); // Show the whole array for troubleshooting purposes.
				}
			} else {
				return 'No Data Found.';
			}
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
			'variation_imported' => '',
			'imported_title'     => 'Etsy Product',
			'quantity'           => 'Stock',
			'price'              => 'Etsy Price',
			'listing_id'         => 'View On',
			'sku'                => 'Remarks',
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

		$data = $this->etcpf_get_items();
		function etcpf_usort_reorder( $a, $b ) {
			$orderby = ( ! empty( $_REQUEST['orderby'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : 'id'; // If no sort, default to title
			$order   = ( ! empty( $_REQUEST['order'] ) ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : 'asc'; // If no order, default to asc
			$result  = strcmp( $a[ $orderby ], $b[ $orderby ] ); // Determine sort order
			return ( $order === 'asc' ) ? $result : -$result; // Send final sort direction to usort
		}
		if ( isset( $_REQUEST['orderby'] ) ) {
			usort( $data, 'etcpf_usort_reorder' );
		}

		$current_page = $this->get_pagenum();

		$total_items = count( $data );

		$data = array_slice( $data, ( ( $current_page - 1 ) * $per_page ), $per_page );

		$this->items = $data;

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,                  // WE have to calculate the total number of items
				'per_page'    => $per_page,                     // WE have to determine how many items to show on a page
				'total_pages' => ceil( $total_items / $per_page ),   // WE have to calculate the total number of pages
			)
		);
	}
	function etcpf_add_tabs() {
		?>
		<h2 class="nav-tab-wrapper">
			<?php
				$tab_ = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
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

			if ( isset( $_GET['_wp_http_referer'] ) ) {
				$referrer_ = isset( $_GET['_wp_http_referer'] ) ? sanitize_text_field( wp_unslash( $_GET['_wp_http_referer'] ) ) : '';
				$urlParts  = parse_url( $referrer_ );

				$queryString = isset( $urlParts['query'] ) ? $urlParts['query'] : '';

				parse_str( $queryString, $queryParams );

				$tabValue = isset( $queryParams['tab'] ) ? $queryParams['tab'] : null;
			}
			if ( isset( $tabValue ) && ! empty( $tabValue ) ) {
				if ( $tabValue === 'need_attention' ) {
					$value = 'need_attention';
				} elseif ( $tabValue === 'synced_etsy' ) {
					$value = 'synced_etsy';
				} elseif ( $tabValue === 'imported_etsy' ) {
					$value = 'imported_etsy';
				} elseif ( $tabValue === 'uploaded_listings' ) {
					$value = 'uploaded_listings';
				} elseif ( $tabValue == 'synced_sku' ) {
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
					$referrer_ = isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
					$urlParts  = parse_url( $referrer_ );

					$queryString = isset( $urlParts['query'] ) ? $urlParts['query'] : '';

					parse_str( $queryString, $queryParams );
					$pattern = '/tab([^&]+)/';
					$check   = $queryParams['_wp_http_referer'];

					// Check if the pattern matches in the URL string
					if ( preg_match( $pattern, $check, $matches ) ) {
						// Get the value of the "tab" parameter
						$value = $matches[1];
					} else {
						$value = '';
					}
				}
			} elseif ( $tab_ === 'synced_etsy' ) {
				$value = 'synced_etsy';
			} elseif ( $tab_ === 'imported_etsy' ) {
				$value = 'imported_etsy';
			} elseif ( $tab_ === 'need_attention' ) {
				$value = 'need_attention';
			} elseif ( $tab_ === 'uploaded_listings' ) {
				$value = 'uploaded_listings';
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
					echo isset( $value ) && $value === 'imported_etsy' ? 'nav-tab-active' : '';
				?>
				" href="
				<?php
					echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=imported_etsy' ) );
				?>
				" id="imported-product-tab">
				All Products (<?php echo $imported_from_etsy; ?>)
			</a>
			<a class="nav-tab
				<?php
					echo isset( $value ) && $value === 'synced_etsy' ? 'nav-tab-active' : '';
				?>
				" href="
				<?php
					echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=synced_etsy' ) );
				?>
				" id="synced-product-tab">
				Linked Products (<?php echo $synced_from_etsy; ?>)
			</a>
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
				" id="not-linked-product-woo-tab">
				Not Imported (<?php echo $not_linked; ?>)
			</a>
			<a class="nav-tab
				<?php
					echo isset( $value ) && $value === 'need_attention' ? 'nav-tab-active' : '';
				?>
				" href="
				<?php
					echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-upload&tab=need_attention' ) );
				?>
				" id="need-attention-tab" style="color:red;">
				Needs Attention (<?php echo $need_attention_product_count; ?>)
			</a>
		</h2>

		<div id="tab2" class="etcpf-tab-content" style="<?php echo isset( $value ) && $value === 'need_attention' ? 'display:block;' : 'display:none;'; ?>">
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
			case 'need_attention':
				$this->display();
				break;
		}
	}


	function etcpf_get_items() {
		global $wpdb;
		$table  = $wpdb->prefix . 'etcpf_listings';
		$search = '';

		/* Perform search when search is present */
		if ( isset( $_REQUEST['s'] ) ) {
			$search = sanitize_text_field( wp_unslash( $_REQUEST['s'] ) );
		}
		$searchTermPattern = '%' . $wpdb->esc_like( $search ) . '%';

		$query  = "SELECT * FROM {$table} WHERE uploaded = 3";
		$params = array();

		if ( ! empty( $search ) ) {
			$query .= ' AND (listing_id = %s OR title LIKE %s';
			$params = array( $search, $searchTermPattern );

			// Adding SKU search conditions
			$query   .= ' OR sku = %s OR (JSON_VALID(sku) AND JSON_SEARCH(sku, "one", %s) IS NOT NULL)';
			$params[] = $search;
			$params[] = '"' . $search . '"';

			// Adding variation_upload_result search condition for nested SKUs anywhere in the JSON
			$query   .= ' OR (JSON_VALID(variation_upload_result) AND JSON_SEARCH(variation_upload_result, "one", %s) IS NOT NULL)';
			$params[] = $search;

			$query .= ')';
		}
		// Adding filter conditions
		if ( isset( $_REQUEST['filter-by-state'] ) && ! empty( $_REQUEST['filter-by-state'] ) ) {
			$filter_category = sanitize_text_field( wp_unslash( $_REQUEST['filter-by-state'] ) );
			$query          .= ' AND etsy_state = %s';
			$params[]        = $filter_category;
		}

		$query .= ' ORDER BY id ASC';

		if ( ! empty( $params ) ) {
			$query = $wpdb->prepare( $query, $params );
		}

		$data = $wpdb->get_results( $query, ARRAY_A );
		return $data;
	}
}
