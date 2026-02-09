<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// Exit if accessed directly
if ( !class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
class ETCPF_Orderdisplay extends WP_List_Table {
    public $perpage = 10;

    public $order_sync_left = false;

    public function __construct() {
        global $status, $page;
        // Set parent defaults
        parent::__construct( array(
            'singular' => 'etsyorder',
            'plural'   => 'etsyorders',
            'ajax'     => true,
        ) );
    }

    public function etcpf_prepare_items() {
        global $wpdb;
        /* Comments */
        $per_page = $this->perpage;
        /* Item per page */
        $data = $this->etcpf_get_items();
        usort( $data, array($this, 'etcpf_usort_reorder') );
        // pagination feature
        $current_page = $this->get_pagenum();
        $total_items = count( $data );
        $this->set_pagination_args( array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ) );
        $this->items = array_slice( $data, ($current_page - 1) * $per_page, $per_page );
        $columns = $this->get_columns();
        /* Get the table headers */
        $hidden = array();
        /* Define if any hidden items exists */
        $sortable = array();
        /* Get Sortables columns */
        $this->_column_headers = array($columns, $hidden, $sortable);
    }

    public function get_columns() {
        $columns = array(
            'receipt_id'        => '<strong>Order Id</strong>',
            'woo_order_page'    => '<strong>Order Remarks</strong>',
            'updated_timestamp' => '<strong>Order Updated On</strong>',
            'was_paid'          => '<strong>Payment</strong>',
            'state'             => '<strong>Order Status</strong>',
            'customer'          => '<strong>Customer</strong>',
            'price'             => '<strong>Total</strong>',
            'quantity'          => '<strong>Products</strong>',
        );
        return $columns;
    }

    public function etcpf_get_items() {
        $current_page = ( isset( $_GET['paged'] ) ? intval( $_GET['paged'] ) : 1 );
        $searched_order_id = ( isset( $_GET['s'] ) ? esc_html( trim( $_GET['s'] ) ) : '' );
        $offset = ($current_page - 1) * $this->perpage;
        global $wpdb;
        $table = $wpdb->prefix . 'etcpf_orders';
        $query = "SELECT * FROM {$table}";
        if ( !empty( $searched_order_id ) ) {
            $query .= $wpdb->prepare( ' WHERE receipt_id LIKE %s OR parent_sku LIKE %s', '%' . $wpdb->esc_like( $searched_order_id ) . '%', '%' . $wpdb->esc_like( $searched_order_id ) . '%' );
        }
        $query .= ' GROUP BY receipt_id ORDER BY updated_timestamp DESC';
        $data = $wpdb->get_results( $query );
        $items = array();
        if ( is_array( $data ) && count( $data ) > 0 ) {
            foreach ( $data as $key => $datum ) {
                $buyers_info = json_decode( $datum->buyers_info );
                $tax_cost = $buyers_info->total_tax_cost;
                $vat_cost = ( $buyers_info->vat_details->divisor != 0 ? $buyers_info->vat_details->amount / $buyers_info->vat_details->divisor : 0.0 );
                $discount_amount = ( $buyers_info->discount_details->divisor != 0 ? $buyers_info->discount_details->amount / $buyers_info->discount_details->divisor : 0.0 );
                $items[$key]['id'] = $datum->id;
                $items[$key]['receipt_id'] = $datum->receipt_id;
                $items[$key]['quantity'] = intval( $wpdb->get_var( $wpdb->prepare( "SELECT SUM(quantity) FROM {$table} WHERE receipt_id=%s", array($datum->receipt_id) ) ) );
                $items[$key]['price'] = number_format( $wpdb->get_var( $wpdb->prepare( "SELECT SUM(price * quantity) FROM {$table} WHERE receipt_id=%s", array($datum->receipt_id) ) ) - $discount_amount + $datum->shipping_cost + $tax_cost + $vat_cost, 2 );
                $items[$key]['state'] = $datum->is_shipped;
                $items[$key]['shipping_cost'] = $datum->shipping_cost;
                $items[$key]['ordered_date'] = $datum->ordered_date;
                $items[$key]['currency_code'] = $datum->currency_code;
                $items[$key]['buyers_info'] = $datum->buyers_info;
                $items[$key]['updated_timestamp'] = $datum->updated_timestamp;
                $items[$key]['was_paid'] = $datum->was_paid;
                $items[$key]['shipped_tsz'] = $datum->shipped_tsz;
                $items[$key]['paid_tsz'] = $datum->paid_tsz;
                $items[$key]['inventory_error_message'] = $datum->inventory_error_message;
            }
        }
        return $items;
    }

    public function get_total_items() {
        global $wpdb;
        $table = $wpdb->prefix . 'etcpf_orders';
        return $wpdb->get_var( $wpdb->prepare( "SELECT COUNT( DISTINCT  %s ) as total_orders FROM {$table}", array('receipt_id') ) );
    }

    public function etcpf_usort_reorder( $a, $b ) {
        $orderby = ( !empty( $_REQUEST['orderby'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) ) : 'updated_timestamp' );
        // If no sort, default to creation_tsz
        $order = ( !empty( $_REQUEST['order'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) : 'desc' );
        // If no order, default to desc
        $result = strcmp( $a[$orderby], $b[$orderby] );
        // Determine sort order
        return ( $order === 'asc' ? $result : -$result );
        // Send final sort direction to usort
    }

    public function column_default( $data, $column_name ) {
        switch ( $column_name ) {
            case 'quantity':
                $html = $data['quantity'];
                return $html;
            case 'state':
                $html = $data['state'];
                if ( '1' === $html ) {
                    $html = 'Shipped';
                } else {
                    $html = 'Unshipped';
                }
                return $html;
            case 'woo_order_page':
                return $this->etcpf_woo_order_page_message( $data['inventory_error_message'], $data['receipt_id'] );
            case 'updated_timestamp':
                $date = date( 'j F, Y', strtotime( $data['updated_timestamp'] ) );
                return $date;
            case 'price':
                $html = $data['price'];
                return $data['currency_code'] . ' ' . number_format( $html, 2 );
            case 'buyers_info':
                $raw = json_decode( $data['buyers_info'] );
                $html = "<p>Name: {$raw->name}<br>City:{$raw->city}<br>State:{$raw->state}<p>";
                return $html;
            case 'was_paid':
                $html = ( 1 == $data['was_paid'] || true == $data['was_paid'] ? 'Paid' : 'Pending' );
                return $html;
            case 'customer':
                $customer_data = json_decode( $data['buyers_info'] );
                $customer_name = $customer_data->name;
                return $customer_name;
            default:
                return print_r( $data, true );
        }
    }

    public function etcpf_process_bulk_action() {
        global $wpdb;
        $action = $this->current_action();
        $allowed_actions = array('edit');
        if ( !in_array( $action, $allowed_actions ) ) {
            return;
        }
    }

    public function column_cb( $item ) {
        return sprintf( '<input type="checkbox" name="%1$s[]" value="%2$s" />', $this->_args['singular'], $item['id'] );
    }

    public function column_receipt_id( $item ) {
        $action['View'] = '<a id="order-detail-btn-' . $item['receipt_id'] . '" class="etsy-detail-order-view-btn" data-id="' . $item['id'] . '" data-receipt-id="' . $item['receipt_id'] . '" data-expanded="false" data-details=' . "'" . json_encode( $item ) . "'" . ' href="javascript:void(0);">View Detail</a>';
        return sprintf(
            '%1$s %3$s',
            /*$1%s*/
            '#' . '<strong>' . $item['receipt_id'] . '</strong>',
            /*$2%s*/
            $item['id'],
            /*$3%s*/
            $this->row_actions( $action, 'visible' )
        );
    }

    public function etcpf_perform_export( $post_id ) {
        return true;
    }

    public function etcpf_woo_order_page_message( $message, $receipt_id ) {
        global $wpdb;
        $setting_table = $wpdb->prefix . 'etcpf_settings';
        $create_woo_order = $wpdb->get_var( "SELECT _settings_mvalue FROM {$setting_table} WHERE _settings_mkey = 'woo_order_page_sync'" );
        $order_limit_val = get_option( 'etcpf_order_limit' );
        $orders_table = $wpdb->prefix . 'etcpf_orders';
        $receipt_product_data = $wpdb->get_var( "SELECT parent_sku FROM {$orders_table} WHERE receipt_id = {$receipt_id}" );
        $product_id = wc_get_product_id_by_sku( $receipt_product_data );
        $reciept_match_with_orders = wc_get_orders( array(
            'meta_key'   => 'etcpf_etsy_receipt_id',
            'meta_value' => "{$receipt_id}",
        ) );
        switch ( $message ) {
            case 'Inventory sync turned off.':
            case 'Backorder not allowed.':
            case 'Inventory update failed.':
            case 'Inventory replenished successfully.':
            case 'Order and Inventory synced successfully.':
            case 'Inventory synced successfully.':
            case 'Stock not managed.':
            case 'Variation stock not managed and "Reduce parent Inventory" is turned off in Order Management Settings.':
                $order_id = '';
                if ( $reciept_match_with_orders ) {
                    foreach ( $reciept_match_with_orders as $receipt_order ) {
                        $order_id = $receipt_order->get_id();
                    }
                    return "This order is synced to Woocommerce's order page. <a href='post.php?post={$order_id}&action=edit' target='_blank'>Click here!</a>";
                } elseif ( $create_woo_order == 'no' ) {
                    return 'The orders from Etsy will not sync to WooCommerce as you have turned off the order syncing feature in the plugin.';
                } elseif ( $product_id != 0 ) {
                    $order_limit_val = get_option( 'etcpf_order_limit' );
                    $order_sync_limit = 10;
                    if ( $order_sync_limit == 'unlimited' || $order_sync_limit > $order_limit_val || efwpte_fs()->is_trial() && $order_limit_val <= 20 ) {
                        return 'This order has not been synced to WooCommerces order page. <a href="javascript:void(0);" class="button-primary etcpf-order-sync-left anchor-like-button" onclick="etcpf_sync_order_manually(' . $receipt_id . ')" style="text-decoration: none; color: #0000FF; border: none; background: none; padding: 0; margin: 0; cursor: pointer;">Sync this order.</a>
						';
                    } else {
                        return "This order has not been synced to WooCommerce's order page as the order limit has been exceeded.";
                    }
                } else {
                    return "This order has not been synced to Woocommerce's order page as this order was fetched with old version of this plugin.";
                }
            case 'Product not found.':
                return "Order has not been created to Woocommerce order page as this product's SKU doesn't match to any of your woocommerce product.";
        }
    }

}

/* Class Ends Here */
$orderTable = new ETCPF_Orderdisplay();
$orderTable->etcpf_prepare_items();
$searched_order_id = ( isset( $_GET['s'] ) ? trim( $_GET['s'] ) : '' );
$iconurl = plugins_url( '/../../../images/exf-sm-logo.png', __FILE__ );
?>
<script>
	jQuery(document).ready(function (jQuery) {
		jQuery("#search_id-search-input").attr('placeholder', 'Search by SKU and receipt id...');
	});
</script>
<div class="etcpf_card etcpf_card_sticky etcpf_card_sticky--header">
	<div class="etcpf_card_body">
		<div class="etcpf_logo_wrapper">
			<a target="_blank" href="https://dpl.company/woocommerce-etsy-integration/">
				<img class="exf-logo-style" src='<?php 
echo esc_url( $iconurl );
?>' alt="shopping cart logo">
			</a>
			<div class="d-flex ai-c flex-wrap">
				<button type="button" style="margin-right: 10px;" class="btn btn-outline-primary btn-sm"
					onclick="window.open('<?php 
echo esc_url( 'https://www.exportfeed.com/contact/' );
?>', '_blank');">
					<?php 
echo esc_html__( 'Contact Support', 'etsy-exportfeed-strings' );
?>
				</button>
				<button type="button" class="btn btn-outline-primary btn-sm"
					onclick="window.open('<?php 
echo esc_url( 'https://exportfeed.helpscoutdocs.com/collection/536-woocommerce-etsy-integration/' );
?>', '_blank');">
					<?php 
echo esc_html__( 'FAQ', 'etsy-exportfeed-strings' );
?>
				</button>
			</div>
		</div>
	</div>
</div>
<div style="display: none;" id="ajax-loader-cat-import"><span id="gif-message-span"></span></div>
<div class='etcpf_page_heading'>
	<h3>
		Etsy Orders
	</h3>
	<div class="banner-info">
		<div class="banner-content">
			<span>All the orders you have received in Etsy after installing the plugin are shown here.<a href="https://exportfeed.helpscoutdocs.com/article/568-how-order-sync-works-in-woocommerce" target="_blank"> How Etsy orders are synced? </a></span>
		</div>
	</div>
	<?php 
$order_limit_count = get_option( 'etcpf_order_limit' );
$etcf_etsy_to_woo_order_sync_left = get_option( 'etcf_etsy_to_woo_order_sync_left' );
if ( $etcf_etsy_to_woo_order_sync_left > 0 ) {
    if ( efwpte_fs()->is_trial() && get_option( 'etcpf_order_limit' ) >= 20 ) {
        ?>
			<div id="message" class="notice notice-error" style="margin-bottom: 15px;padding: 20px; display: flex; align-items:center;">
				<h4>Since you are in a free trial, only 20 orders has been synced to
					your WooCommerce's order page.</h4>
				<a href=<?php 
        echo efwpte_fs()->get_upgrade_url();
        ?>>
					<button style="margin-left: 10px;" class="btn btn-primary">Click here to upgrade.</button>
				</a>
			</div>
			<?php 
    } elseif ( get_option( 'etcpf_order_limit' ) >= 10 ) {
        ?>
			<div id="message" class="notice notice-error" style="margin-bottom: 15px;padding: 20px; display: flex; align-items:center;">
				<h4>Since you are in a free plan, only 10 orders has been synced to
					your WooCommerce's order page.</h4>
				<a href=<?php 
        echo efwpte_fs()->get_upgrade_url();
        ?>>
					<button style="margin-left: 10px;" class="btn btn-primary">Click here to upgrade.</button>
				</a>
			</div>
			<?php 
    }
}
?>

</div>
<div class="wrap">
	<div id="poststuff">
		<div id="postbox-container-2" class="postbox-container">
		</div>
	</div>
	<div class="clear"></div>
	<div id="post-body" class="metabox-holder columns-2" style="float: right;
		<?php 
echo ( count( $orderTable->items ) <= 0 && empty( $searched_order_id ) ? '' : 'display:none' );
?>
			">
		<!-- <div id="postbox-container-2" class="postbox-container">
			<select id="etsy-manual-order-sync-dropdown" name="days" value="">
				<option value="">Since latest order received</option>
				<option value="1">1 Days</option>
				<option value="2">2 Days</option>
				<option value="3">3 Days</option>
				<option value="5">5 Days</option>
				<option value="6">8 Days</option>
				<option value="14">2 Weeks</option>
				<option value="30">1 Month</option>
				<option value="90">3 Months</option>
				<option value="182">6 Months</option>
				<option value="365">1 year</option>
				<option value="750">2 year</option>
			</select>
			<button class="button button-primary button-update-order ">Fetch Order from Etsy</button>
			<img class="amwscpf_update_order" style="display:none"
				src="<?php 
echo esc_url( ETCPF_URL . 'images/ajax-loader.gif' );
?>"
				height="25" width="30">
			<p id="amwscp_order_update_msg"></p>
		</div> -->
</div>

	<div class="clear"></div>
	<?php 
if ( etcpf_get_etsy_settings( 'woo_order_page_sync' ) === 'yes' ) {
    ?>
		<form id="etcpf-orders" method="get">
			<input type="hidden" name="page"
				value="<?php 
    echo ( isset( $_REQUEST['page'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) : '' );
    ?>" />
			<?php 
    $orderTable->search_box( 'search', 'search_id' );
    $orderTable->display();
    ?>
		</form>
	<?php 
} else {
    ?>
		<div>
			Please Check <b>"Sync Etsy's Order with WooCommerce's Order"</b> option in Order Management Section in <a
				href="admin.php?page=etsy-export-feed-setting"> Settings page </a> to view the orders !
		</div>
	<?php 
}
?>
</div>

<script>
	(function ($) {
		let loader = $('#ajax-loader-cat-import');
		$(document).on('click', '.etsy-detail-order-view-btn', function () {
			$('.hidden-order-tr').remove();
			selector = this;
			let identifier = this.id,
				row_index = $(identifier).closest('tr').index();
			let order_id = $(selector).attr('data-receipt-id');
			let id = $(selector).attr('data-id'),
				order_detail_button = $('#order-detail-btn-' + order_id),
				etsy_order_detail_view_btn = $('.etsy-detail-order-view-btn');

			loader.show();
			etsy_order_detail_view_btn.html('View Details');
			etsy_order_detail_view_btn.not(this).attr('data-expanded', 'false');

			if ($(this).attr('data-expanded') === 'true' && typeof $('.etsy-order-detail').val() !== 'undefined') {
				$('.etsy-order-detail').remove();
				order_detail_button.attr('data-expanded', 'false');
				loader.hide();
			} else {
				etcpf_getOrderDetailItems(order_id, function (html) {
					$('.etsy-order-detail').remove();
					order_detail_button.attr('data-expanded', 'true');
					order_detail_button.html('Close');
					order_detail_button.closest('tr').after(html);
					loader.hide();
				})
			}
		});

		$(document).on('click', '.order_detail_close', function () {
			$(".etsy-order-detail").remove();
			$(".etsy-detail-order-view-btn").html('View Details')
		});

		showOrderMessage();

		function showOrderMessage() {
			if (!(jQuery(document).find('.etcpf-order-sync-left').length)) {
				jQuery('#etcpf-order-message').hide();
			}
		}

		let etcpf_getOrderDetailItems = function (id, callback) {

			let payload = {
				action: 'exportfeed_etsy',
				feedpath: ETCPF.cmd_get_order_details,
				security: ETCPF.ETCPF_nonce,
				order_id: id,
				perform: 'fetch_shipping_providers',
			}
			etcpf_globalAjax(this, payload, function (error, data) {
				if (error) {
					return '<tr class="hidden-order-tr" style="display: none"></tr><tr><td style="text-align:center;" colspan="7">No details Found</td></tr>'
				}
				let parent_data = $('#order-detail-btn-' + id).data('details'),
					buyer_info = JSON.parse(parent_data.buyers_info),
					dattee = parent_data.ordered_date.split(" ");
				discount_amount = buyer_info.discount_details.amount / buyer_info.discount_details.divisor;
				vat_amount =buyer_info.vat_details.amount/buyer_info.vat_details.divisor;
				total_tax_amount = buyer_info.total_tax_cost;
				total_vat_amount =vat_amount;
				time = new Date(parent_data.ordered_date);
				ordered_date = (time.getDate() <= 9 ? '0' + time.getDate() : time.getDate()) + "/" + ((time.getMonth() + 1) <= 9 ? '0' + time.getMonth() : time.getMonth()) + "/" + time.getFullYear();
				let html = '<tr class="hidden-order-tr" style="display: none"></tr>' +
							'<tr class="etsy-order-detail">\n' +
							'    <td colspan="8" style="border: #cccccc solid 1px; border-top: 0;">\n' +
							'        <span class="dashicons dashicons-no-alt order_detail_close" style="font-size: 25px; float:right; color: #0073aa; cursor: pointer;"></span>' +
							'        <div style="display: flex;">\n' + // Use flexbox for layout
							'            <div id="order-table" style="width: 65%;     border: 1px solid #dcd2d2;    border-radius: 8px;">\n' +
							'                <table class="order_detail_page" id="order_data" style="border-style: hidden;width:100%">\n' +
							'                    <tbody>\n' +
							'                        <tr>\n' +
							'                            <td colspan="8">\n' +
							'                                <table style="width:100%; border-style:hidden;" class="order_items_list_rows">\n' +
							'                                    <thead align="left">\n' +
							'                                        <tr>\n' +
							'                                            <th>Items Name</th>\n' +
							'                                            <th>SKU</th>\n' +
							'                                            <th>Items Qty</th>\n' +
							'                                            <th>Items Cost</th>\n' +
							'                                            <th style="float: right;border-style: none;">Total Cost</th>\n' +
							'                                        </tr>\n' +
							'                                    </thead>\n' +
							'                                    <tbody>\n';

						// Append rows for each item in the data
						$(data).each(function(index, data) {
							let order_status_message = data.inventory_error_message ? data.inventory_error_message : '';
							let order_status = data.inventory_status ? data.inventory_status : '';
							let order_status_html = '';

							if ('error' === order_status) {
								order_status_html = '<p style="color: red;">' + order_status_message + '</p>';
							} else if ('deducted' === order_status || 'replenished_back' === order_status) {
								order_status_html = '<p style="color: green;">' + order_status_message + '</p>';
							} else if ('not_deducted' === order_status) {
								order_status_html = '<p style="color: blue;">' + order_status_message + '</p>';
							}

							html +=
								'<tr>\n' +
								'    <td>' + data.title + '</td>\n' +
								'    <td>' + (data.parent_sku ? data.parent_sku : "") + '</td>\n' +
								'    <td>' + data.quantity + '</td>\n' +
								'    <td>' + parseFloat(data.price).toFixed(2) + '</td>\n' +
								'    <td style="float: right;border-style: none;">' + (parseInt(data.quantity) * parseFloat(data.price)).toFixed(2) + '</td>\n' +
								'</tr>\n';
						});

						// Add the rest of the code for discounts, shipping, tax, and total cost
						html +=
							'                    </tbody>\n' + // Close the <tbody> tag for the order table
							'                    <tfoot>\n' + // Start the <tfoot> tag for additional rows
							'                        <tr style="border-bottom: solid 1px #999999;">\n' + // Row for discount
							'                            <td colspan="3"></td>\n' + // Column for discount title
							'                            <td><strong>Discount:</strong></td>\n' + // Column for discount title
							'                            <td style="text-align:right;">' + '-' + parseFloat(discount_amount).toFixed((2)) + '</td>\n' + // Column for discount amount
							'                        </tr>\n' +
							'                        <tr style="border-bottom: solid 1px #999999;">\n' + // Row for shipping
							'                            <td colspan="3"></td>\n' + // Column for shipping title
							'                            <td><strong>Shipping:</strong></td>\n' + // Column for shipping title
							'                            <td style="text-align:right;">' + parseFloat(parent_data.shipping_cost).toFixed((2)) + '</td>\n' + // Column for shipping cost
							'                        </tr>\n' +
							'                        <tr style="border-bottom: solid 1px #999999;">\n' + // Row for tax
							'                            <td colspan="3"></td>\n' + // Column for shipping title
							'                            <td><strong>Tax:</strong></td>\n' + // Column for tax title
							'                            <td style="text-align:right;">' + parseFloat(total_tax_amount).toFixed((2)) + '</td>\n' + // Column for tax amount
							'                        </tr>\n' +
							'                        <tr style="border-bottom: solid 1px #999999;">\n' + // Row for tax
							'                            <td colspan="3"></td>\n' + // Column for shipping title
							'                            <td><strong>Vat:</strong></td>\n' + // Column for tax title
							'                            <td style="text-align:right;">' + parseFloat(vat_amount).toFixed((2)) + '</td>\n' + // Column for tax amount
							'                        </tr>\n' +
							'                        <tr>\n' + // Row for total cost
							'                            <td colspan="3"></td>\n' + // Column for shipping title
							'                            <td><strong>Total Cost: </strong></td>\n' + // Column for total cost title
							'                            <td style="text-align:right;" >' + parent_data.currency_code + ' ' + parseFloat(parent_data.price).toFixed(2) + '</td>\n' + // Column for total cost
							'                        </tr>\n' +
							'                    </tfoot>\n' + // Close the <tfoot> tag
							'                </table>\n' + // Close the inner table
							'            </td>\n' +
							'        </tr>\n' +
							'    </tbody>\n' +
							'</table>\n' + // Close the outer table
							'</div>\n' + // Close the div for the order table
							'<div id="billing-address">\n' + // Move the "Billing Address" section to the right side
							'    <h4>Customer Details</h4>\n' +
							'    <div style="display: grid;grid-template-columns: 1fr 5fr;"><strong>Name: </strong>' + buyer_info.name + '</div>\n' +
							'    <div style="display: grid;grid-template-columns: 1fr 5fr;"><strong>Address: </strong>' + buyer_info.formatted_address + '</div>\n' +
							'</div>\n' +
						'</td>\n' +
						'</tr>';


				// Call the callback function with the HTML
				callback(html);


			});
		};
	})(jQuery)


</script>
