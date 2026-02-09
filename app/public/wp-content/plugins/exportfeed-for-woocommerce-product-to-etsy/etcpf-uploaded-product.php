<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
require_once 'core/classes/etsyclient.php';
require_once 'core/classes/etsy-upload.php';

class ETCPF_Product_Uploaded extends WP_List_Table {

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
		$data         = maybe_unserialize( $item['upload_result'] );
		$product_data = maybe_unserialize( $item['data'] );
		$preparedData = json_decode( $item['prepared_data'] );
		$product_id = $item['item_id'];
		$product_details = wc_get_product($product_id);
		if($product_details){
			$is_deleted = $product_details->get_status();
		} else {
			$is_deleted = 'trash';
		}
		$get_currency_code = get_woocommerce_currency();
		$get_currency = get_woocommerce_currency_symbol($get_currency_code);
		if ( isset( $preparedData ) ) {
			switch ( $column_name ) {
				case 'title':
					if(isset($data) && $data->title != null){
						return $data->title;
					} else {
						return 'Error in fetching title';
					}
					break;
				case 'quantity':
					if ( $item['has_variation'] == 0 ) {
						if($item['listing_id'] == null){
							if( $is_deleted !== "trash" ){
								if($product_details){
									if ($product_details->get_stock_quantity() > 0){
										$quantity = $product_details->get_stock_quantity();
										return "$quantity in stock";
									} else if($product_details->is_in_stock()){
										return "<span style='color:green;'>In Stock</span>";
									} else {
										return "<span style='color:red;'>Out Of Stock</span>";
									}
								} else {
									return "<span style='color:red;'>Product not available</span>";
								}
							} else {
								return "Product not found in WooCommerce";
							}
						} else {
							$data_for_quantity = maybe_unserialize($item['upload_result']);
							$quantity = $data_for_quantity->quantity;
							return "<span style='color:green;'>In stock</span><br> $quantity stocks in Etsy";
						}
					} else {
						if($item['listing_id'] == null){
							if( $is_deleted !== "trash" ){
								$variations = $product_details->get_children();
								$existing_prices = array_map(function($variation) {
									$variation_ids = wc_get_product($variation);
									$variation_price = $variation_ids->get_price();
									return $variation_price;
								}, $variations);
								$check_if_all_price_empty = array_reduce($existing_prices, function ($carry, $item) {
									return $carry && (empty($item) || $item === '0');
								}, true);
								
								if ($check_if_all_price_empty) {								
									return "$get_currency 0";
								} else {
									$largest_price = !empty($existing_prices) ? max($existing_prices) : 0;
									$min_price = !empty($existing_prices) ? min($existing_prices) : 0;
									return "$get_currency "." $min_price - $get_currency "." $largest_price";
								}
							} else {
								return "Product not found in WooCommerce";
							}
						} else {
							$data = json_decode($item['variation_upload_result'], true);
							if ($data && isset($data)) {
								if (isset($data['products']) && is_array($data['products'])) {
									$result = array_map(function ($product) {
										$quantityInEtsy = $product['offerings'][0]['quantity'];
										return [
											'quantity' => $quantityInEtsy
										];
									}, $data['products']);
									$total_variant = count($result);
									$quantities = array_column($result, 'quantity');

									$totalQuantity = array_sum($quantities);
									if($totalQuantity == 0){
										return "<span style='color:red;'>Out of stock</span> in Etsy";
									} else {
										return "<span style='color:green;'>In stock</span><br>$totalQuantity stocks for $total_variant variations in Etsy";
									}
								} else {
									$result = 0;
									return "Variation not found in Etsy";
								}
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
					$listing_id = $item['listing_id'];
					if(!is_string($data)){
						$current_etsy_state = isset($data->state) || isset($listing_id) ? $data->state : "Not Uploaded";
					} else {
						$current_etsy_state = isset($listing_id) ? "Uploaded" : "";
					}
					return $listing_id
					? '<div class="etsy-container"><a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $item['listing_id'] . '" target="_blank" class="view-on-etsy">View on Etsy</a><div class="state-badge" data="Uploaded"><span style="margin: 0 0.3em;"><a href="https://www.etsy.com/your/shops/' . $shop_name . '/listing-editor/edit/' . $item['listing_id'] . '" target="_blank" style="color:#94660c;">' . "$current_etsy_state" . '</a></span></div></div>'
					: 'N/A';
				break;
				case 'price':
					if ( $item['has_variation'] == 0 ) {
						if($item['listing_id'] == null){
							if( $is_deleted !== "trash" ){
								$product_price = $product_details->get_price();
								if(!empty($product_price)){
									$price_html = "$get_currency "." $product_price";
									return $price_html;
								} else {
									return "Price not set in WooCommerce";
								}
							} else {
								return "Product not found in WooCommerce";
							}
						} else {
							$data_for_price = maybe_unserialize($item['upload_result']);
							$currency_code = $data_for_price->price->currency_code;
							$currency_code = get_woocommerce_currency_symbol($currency_code);
							if ($data_for_price && isset($data_for_price)) {
								$price = $data_for_price->price->amount / $data_for_price->price->divisor;
								return "$currency_code $price";
							}
						}
					} else {
						if($item['listing_id'] == null){
							if( $is_deleted !== "trash" ){
								$variations = $product_details->get_children();
								$existing_prices = array_map(function($variation) {
									$variation_ids = wc_get_product($variation);
									$variation_price = $variation_ids->get_price();
									return $variation_price;
								}, $variations);
								$check_if_all_price_empty = array_reduce($existing_prices, function ($carry, $item) {
									return $carry && (empty($item) || $item === '0');
								}, true);
								
								if ($check_if_all_price_empty) {								
									return "$get_currency 0";
								} else {
									$filtered_prices = array_filter($existing_prices, function($price) {
										return $price !== "";
									});
									
									// Find the minimum and maximum prices
									$min_price = !empty($filtered_prices) ? min($filtered_prices) : 0;
									$largest_price = !empty($filtered_prices) ? max($filtered_prices) : 0;
									return "$get_currency "." $min_price - $get_currency "." $largest_price";
								}
							} else {
								return "Product not found in WooCommerce";
							}
						} else {
							$data = json_decode($item['variation_upload_result'], true);
							if ($data && isset($data)) {
								if (isset($data['products']) && is_array($data['products'])) {
									$result = array_map(function ($product) {
										$priceInfo = $product['offerings'][0]['price'];
										$amount = $priceInfo['amount'] / $priceInfo['divisor'];
										$currencyCode = $priceInfo['currency_code'];

										return [
											'amount' => $amount,
											'currency_code' => $currencyCode,
										];
									}, $data['products']);
								} else {
									$result = 0;
								}
							} else {
								$result = 0;
							}
							if($result !== 0){
								$amount = array_map(function($item){
									return $item['amount'];
								},$result);
								$currency_code = array_map(function($item){
									return $item['currency_code'];
								},$result);


								$min_amount = min($amount);
								$max_amount = max($amount);
								$currency_code = array_unique($currency_code);
								$currencyCode = get_woocommerce_currency_symbol($currency_code[0]);
								if(!empty($currencyCode)){
									$price_html = "$currencyCode "." $min_amount - $currencyCode "." $max_amount";
								} else {
									$price_html = "$currencyCode "." $min_amount - $currencyCode "." $max_amount";
								}
								return $price_html;
							} else {
								return "Price not set in Etsy.";
							}
						}
					}
				break;
	
				case 'variation':
					$get_columns = $this->get_columns();
					$count_columns = count($get_columns);
					if ( $item['has_variation'] == 0 ) {
						$variation = 'Single Product';
					} else {
						if ( $item['variation_upload_result'] && $item['variation_upload_result'] !== null ) {
							if ( json_decode( $item['variation_upload_result'] ) ) {
								$count     = isset( json_decode( $item['variation_upload_result'] )->results->products ) ? count( json_decode( $item['variation_upload_result'] )->results->products ) : '';
								$variation = isset($count)
								? $count . ' Variation Product '
									. '<img src="' . ETCPF_URL . 'images/down.png" id="variation-drop-'
									. $item['item_id']
									. '" onclick="etcpf_peekListingVariations(\''
									. $item['item_id']
									. '\', ' . $count_columns . ');" alt="down" style="max-height:8px; position:relative; top:2px; cursor: pointer;" />'
									. etcpf_get_gif_loader('etcpf_gif_loader', array('max-height' => '25px'), false, false, 'ripple.gif', ('etcpf-gif-loader-' . $item['item_id']))
								: $item['variation_upload_result'];
							} else {
								$variation = '<p style="color: #f00"><b>Variation upload failed:</b><br/>' . $item['variation_upload_result'] . '</p>';
							}
						} else {
							$variation = 'Variation Product <img src="' . ETCPF_URL . 'images/down.png" id="variation-drop-'
							. $item['item_id']
							. '" onclick="etcpf_peekListingVariations(\''
							. $item['item_id']
							. '\', ' . $count_columns . ');" alt="down" style="max-height:8px; position:relative; top:2px; cursor: pointer;" />'
							. etcpf_get_gif_loader('etcpf_gif_loader', array('max-height' => '25px'), false, false, 'ripple.gif', ('etcpf-gif-loader-' . $item['item_id']));
						}
					}
					// if ( $item['variation_upload_result'] == null ) {
					// return $variation;
					// }
					// return $this->etcpf_showDetails( $variation, $item['id'] );
					return $variation;
					break;
				default:
					return print_r( $item, true ); // Show the whole array for troubleshooting purposes
			}
		} else {
			return 'No Data Found.';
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
			// 'cb'            => '<input type="checkbox" />', // Render a checkbox instead of text
			'title'         => 'Title',
			'listing_id'    => 'View On Etsy',
			'price'         => 'Price',
			'quantity'      => 'Quantity',
			'variation'     => 'Variations',
		);
		return $columns;
	}

	function etcpf_get_sortable_columns() {
		$sortable_columns = array(
			/*
			'state' => array('state', false),     //true means it's already sorted
			'title' => array('title', false),
			'price' => array('price', false),
			'quantity' => array('quantity', false),
			*/
			// 'last_updated' => array( 'last_updated', false ),
		);
		return $sortable_columns;
	}

	function etcpf_get_bulk_actions() {
		$actions = array(
			'delete'           => 'delete from database',
			'delete_from_etsy' => 'delete from etsy',
			// 'make_all_active' => 'Make All Active In Etsy'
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
					$etsyUploader->submit_listing_to_etsy( null, null, null );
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
		$sortable = $this->etcpf_get_sortable_columns();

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
		<?php
			global $wpdb;
			$listings_table = $wpdb->prefix . "etcpf_listings";
			$need_attention_product_count   = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = %d", 3 ) );
			$uploaded_listing_product_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded = 2 AND feed_id <> 0" );
			$imported_from_etsy             = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$listings_table} WHERE (is_reverse_synced = %d OR uploaded = 2 OR uploaded = 3) AND is_deleted <> 1 ", 1 ) );
			$synced_from_etsy               = $wpdb->get_var( "SELECT COUNT(*) FROM {$listings_table} WHERE uploaded <> 0 AND item_id <> 0 AND uploaded <> 3" );
			$need_attention_product_count = (int) $need_attention_product_count;
			$uploaded_listing_product_count = (int) $uploaded_listing_product_count;
		?>
		<h2 class="nav-tab-wrapper">
			<a class="nav-tab nav-tab-active" href="<?php echo esc_url(admin_url('admin.php?page=etsy-export-feed-upload&tab=uploaded_listings')); ?>">Uploaded Listings(<?php echo $uploaded_listing_product_count; ?>)</a>
			<a class="nav-tab <?php echo isset($_GET['tab']) && $_GET['tab'] === 'imported_etsy' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=etsy-export-feed-upload&tab=imported_etsy')); ?>">All Products(<?php echo $imported_from_etsy; ?>)</a>
			<a class="nav-tab <?php echo isset($_GET['tab']) && $_GET['tab'] === 'synced_etsy' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=etsy-export-feed-upload&tab=synced_etsy')); ?>">Linked Products(<?php echo $synced_from_etsy; ?>)</a>
			<a class="nav-tab <?php echo isset($_GET['tab']) && $_GET['tab'] === 'need_attention' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=etsy-export-feed-upload&tab=need_attention')); ?>" style="color:red;">Needs Attention(<?php echo $need_attention_product_count; ?>)</a>
		</h2>

		<div id="tab1" class="etcpf-tab-content" style="<?php echo isset($_GET['tab']) && $_GET['tab'] === 'uploaded_listings' ? 'display:block;' : 'display:none;'; ?>">
		</div>

		<div id="tab2" class="etcpf-tab-content" style="<?php echo isset($_GET['tab']) && $_GET['tab'] === 'need_attention' ? 'display:block;' : 'display:none;'; ?>">
		</div>

		<div id="tab3" class="etcpf-tab-content" style="<?php echo isset($_GET['tab']) && $_GET['tab'] === 'imported_etsy' ? 'display:block;' : 'display:none;'; ?>">
		</div>

		<div id="tab4" class="etcpf-tab-content" style="<?php echo isset( $_GET['tab'] ) && $_GET['tab'] === 'synced_etsy' ? 'display:block;' : 'display:none;'; ?>">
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
	function etcpf_render_table($tableId)
	{
		switch ($tableId) {
            case 'uploaded_listings':
                $this->display();
                break;

            default:
                $this->display();	
        }
	}


	function etcpf_get_items() {
		global $wpdb;
		$table = $wpdb->prefix . 'etcpf_listings';
		$search = '';
		/* Perform search when search is present */
		if ( isset( $_REQUEST['s'] ) ) {
			$search = sanitize_text_field( wp_unslash( $_REQUEST['s'] ) );
		}
		$uploadedStatus = 2;
		$searchTermPattern = "%" . $wpdb->esc_like($search) . "%";
		$query = "SELECT * FROM {$table}
				WHERE uploaded = %d AND feed_id <> 0";

		$params = array($uploadedStatus);

		if (!empty($search)) {
			$query .= " AND (feed_id = %s OR item_id = %s OR listing_id = %s OR title LIKE %s)";
			$params = array_merge($params, array($search, $search, $search, $searchTermPattern));
		}

		$query .= " ORDER BY id ASC";
		$data = $wpdb->get_results($wpdb->prepare($query, $params), ARRAY_A);
		return $data;
	}
}
