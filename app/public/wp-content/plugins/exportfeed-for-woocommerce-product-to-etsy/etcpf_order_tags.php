<?php

// Creates custom order column in Woo Order
add_action( 'manage_edit-shop_order_columns', 'add_custom_order_column', 20 );
add_action( 'manage_woocommerce_page_wc-orders_columns', 'add_custom_order_column', 20 );
function add_custom_order_column( $columns ) {
	$reordered_columns = array();

// Inserting columns to a specific location
	foreach ( $columns as $key => $column ) {
		$reordered_columns[ $key ] = $column;
		if ( $key == 'order_status' ) {
			// Inserting after "Status" column
			$reordered_columns['etcpf_order_tags'] = __( 'Tags' );
		}
	}

	return $reordered_columns;
}

// Creates tag inside newly created column
add_action( 'manage_shop_order_posts_custom_column', 'custom_order_column_content', 20, 2 );
add_action( 'manage_woocommerce_page_wc-orders_custom_column','custom_order_column_content_hpos', 10, 2 );
function custom_order_column_content( $column, $post_id ) {
	// Get custom post meta data
	if ( $column == 'etcpf_order_tags' ) {
		$etsy_receipt_id = get_post_meta( $post_id, 'etcpf_etsy_receipt_id', true );
		if ( ! empty( $etsy_receipt_id ) ) {
			echo '<mark class="order-status status-on-hold">';
			echo '<span> Etsy </span>';
			echo '</mark>';
		}
	}
}
function custom_order_column_content_hpos( $column, $order ) {
	// Get custom post meta data
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );

	if ( $column == 'etcpf_order_tags' ) {
		$etsy_receipt_id = $order->get_meta( 'etcpf_etsy_receipt_id' );
		if ( ! empty( $etsy_receipt_id ) ) {
			echo '<mark class="order-status status-on-hold">';
			echo '<span> Etsy </span>';
			echo '</mark>';
		}
	}
}

// Creates filter button in woo orders
add_action( 'restrict_manage_posts', 'filter_etcpf_tags', 20 );
add_action( 'woocommerce_order_list_table_restrict_manage_orders', 'filter_etcpf_tags_hpos', 20, 2 );

function filter_etcpf_tags() {
	global $typenow;
	if ( $typenow === 'shop_order' || $typenow === 'shop_order_placehold') {
		?>
        <select name="etcpf_selected" id="etcpf_custom_order_tags">
            <option value=""> <?php esc_html_e( 'Filter by Tags' ) ?></option>
            <option value="etcpf_etsy" <?php echo esc_attr( isset( $_GET['etcpf_selected'] ) ? selected( 'etcpf_etsy', wc_clean( $_GET['etcpf_selected'] ), false ) : '' ); ?>>
				<?php esc_html_e( 'Etsy' ) ?></option>
        </select>
		<?php
	}
}
function filter_etcpf_tags_hpos($order_type, $which) {
	if ( $order_type === 'shop_order' || $order_type === 'shop_order_placehold') {
		?>
        <select name="etcpf_selected" id="etcpf_custom_order_tags">
            <option value=""> <?php esc_html_e( 'Filter by Tags' ) ?></option>
            <option value="etcpf_etsy" <?php echo esc_attr( isset( $_GET['etcpf_selected'] ) ? selected( 'etcpf_etsy', wc_clean( $_GET['etcpf_selected'] ), false ) : '' ); ?>>
				<?php esc_html_e( 'Etsy' ) ?></option>
        </select>
		<?php
	}
}

// Filters and return only orders with etsy tags enabled
add_action( 'pre_get_posts', 'render_etcpf_orders_with_tag', 20 );
add_filter( 'woocommerce_order_query_args', function ( $args ) {
	if ( ! isset( $_GET['etcpf_selected'] ) ) {
		return $args;
	}
	if ( $_GET['etcpf_selected'] === 'etcpf_etsy' ) {

		$args['meta_query'] = array(
			array(
				'key'     => 'etcpf_etsy_receipt_id',
				'compare' => 'LIKE'
			)
		);
	}

    return $args;
} );

function render_etcpf_orders_with_tag( $query ) {
	global $typenow;
	if ( ! is_admin() ) {
		return $query;
	}
	if ( $typenow === 'shop_order' || $typenow === 'shop_order_placehold') {
		//  return query if our option was not selected
		if ( ! isset( $_GET['etcpf_selected'] ) ) {
			return $query;
		}
		if ( $_GET['etcpf_selected'] === 'etcpf_etsy' ) {
			$meta_query = array(
				array(
					'key'     => 'etcpf_etsy_receipt_id',
					'compare' => 'LIKE'
				)
			);

			$query->set( 'meta_query', $meta_query );
		}

		return $query;
	}

}