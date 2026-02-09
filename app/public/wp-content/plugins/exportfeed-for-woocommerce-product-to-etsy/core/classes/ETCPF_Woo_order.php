<?php
if (!defined('ABSPATH')) {
	exit;
}

class ETCPF_Woo_order
{

	public function create_order_woo_order_page($transactions_data, $receipt_data)
	{
		try {
			global $wpdb;
			$order_data = array();
			$total_tax_amount = 0;

			$buyersInfo = array(
				'name' => $receipt_data->name,
				'first_line' => $receipt_data->first_line,
				'second_line' => $receipt_data->second_line,
				'city' => $receipt_data->city,
				'state' => $receipt_data->state,
				'zip' => $receipt_data->zip,
				'formatted_address' => $receipt_data->formatted_address,
				'payment_method' => $receipt_data->payment_method,
				'payment_email' => $receipt_data->payment_email,
				'status' => strtolower($receipt_data->status),
				'was_paid' => $receipt_data->is_paid,
				'updated_timestamp' => $receipt_data->updated_timestamp,
				'vat_details' => $receipt_data->total_vat_cost,
				'country_iso' => $receipt_data->country_iso,
				'total_tax_cost' => ($receipt_data->total_tax_cost->divisor != 0) ? $receipt_data->total_tax_cost->amount / $receipt_data->total_tax_cost->divisor : 0,
			);
			if (isset($buyersInfo['status']) && !empty($buyersInfo['status'])) {
				switch ($buyersInfo['status']) {
					case 'paid':
						$order_data['status'] = 'processing';
						break;
					case 'completed':
						$order_data['status'] = 'completed';
						break;
					case 'payment processing':
						$order_data['status'] = 'on-hold';
						break;
					case 'open':
						$order_data['status'] = 'pending';
						break;
					case 'canceled':
						$order_data['status'] = 'cancelled';
						break;
					case 'fully refunded':
						$order_data['status'] = 'refunded';
						break;
					case 'partially refunded':
						$order_data['status'] = 'refunded';
						break;
					default:
						$order_data['status'] = 'pending';
						break;
				}
			}
			$receipt_id = $receipt_data->receipt_id;
			$reciept_match_with_orders = wc_get_orders(
				array(
					'meta_key' => 'etcpf_etsy_receipt_id',
					'meta_value' => "$receipt_id",
				)
			);
			$is_shipped = $receipt_data->is_shipped;

			$tax = new WC_Tax();
			$tax_class_slugs = $tax->get_tax_class_slugs();
			if (!in_array('etcpf-etsy-tax', $tax_class_slugs)) {
				$tax->create_tax_class('ETCPF Etsy Tax', 'etcpf-etsy-tax');
			}

			if (($reciept_match_with_orders && !$is_shipped)) {
				foreach ($reciept_match_with_orders as $receipt_order) {
					$order = wc_get_order($receipt_order->get_id());
				}
				$order->set_status($order_data['status']);
				$order->save();
				$wpdb->update($wpdb->prefix . 'etcpf_orders', array('woo_error_message' => 'Order Synced successfully'), array('receipt_id' => $receipt_id));
				return array(
					'success' => true,
					'message' => 'Successfully synced orders',
				);
			} elseif ($reciept_match_with_orders && $is_shipped) {

				foreach ($reciept_match_with_orders as $receipt_order) {
					$order = wc_get_order($receipt_order->get_id());
				}
				if (isset($receipt_data->shipments) && !empty($receipt_data->shipments)) {
					$existing_carrier_tracking = $order->get_meta('etcpf_carrier_tracking', false);
					if (!empty($existing_carrier_tracking)) {
						foreach ($existing_carrier_tracking as $item) {
							$existing_carrier_names[] = $item->get_data();
						}

						$existing_meta_data = array();

						foreach ($existing_carrier_names as $index => $carrier_name) {
							$carrier_number = explode('-', $carrier_name['value']);
							$existing_meta_data[] = array(
								'etcpf_carrier_name' => $carrier_number[0],
								'etcpf_tracking_number' => $carrier_number[1],
							);
						}

						foreach ($receipt_data->shipments as $shipment_details) {
							if (
								isset($shipment_details->carrier_name) && !empty($shipment_details->carrier_name) &&
								isset($shipment_details->tracking_code) && !empty($shipment_details->tracking_code)
							) {
								$is_present = false;

								foreach ($existing_meta_data as $existing_data) {
									if (
										$shipment_details->carrier_name == $existing_data['etcpf_carrier_name'] &&
										$shipment_details->tracking_code == $existing_data['etcpf_tracking_number']
									) {
										$is_present = true;
										break;
									}
								}

								if (!$is_present) {
									$dateString = date('Y-m-d', $shipment_details->shipment_notification_timestamp);

									if (function_exists('wc_st_add_tracking_number')) {
										wc_st_add_tracking_number($order->get_id(), $shipment_details->tracking_code, $shipment_details->carrier_name, $dateString);
									}
									if (class_exists('WC_Advanced_Shipment_Tracking_Actions')) {
										if (function_exists('ast_insert_tracking_number')) {
											ast_insert_tracking_number($order->get_id(), $shipment_details->tracking_code, $shipment_details->carrier_name, $dateString, 0);
										}
									}
									$order->add_meta_data('etcpf_carrier_tracking', $shipment_details->carrier_name . '-' . $shipment_details->tracking_code);
								}
							}
						}
					}
				}
				if (isset($params['payment_method']) && 'no' === etcpf_get_etsy_settings('sync_payment_method')) {
					$order->set_payment_method('etsy');
					$order->set_payment_method_title('Etsy');
				} else {
					$order->set_payment_method($buyersInfo['payment_method']);
					$order->set_payment_method_title($buyersInfo['payment_method']);
				}
				$order->set_status($order_data['status']);
				$original_order_date = $order->get_date_created();
				$dt = new DateTime(gmdate($original_order_date));
				$unix_timestamp = $dt->getTimestamp();
				$order->set_date_created($unix_timestamp);
				$order->save();

				$wpdb->update($wpdb->prefix . 'etcpf_orders', array('woo_error_message' => 'Order Synced successfully'), array('receipt_id' => $receipt_id));
				return array(
					'success' => true,
					'message' => 'Successfully synced orders',
				);
			} else {
				$order = new WC_Order();
				$total_tax_amount = $buyersInfo['total_tax_cost'] !== 0 ? $buyersInfo['total_tax_cost'] : 0.00;

				// 1.0 billing and shipping information
				$address = array();
				$buyers_address = explode("\n", $buyersInfo['formatted_address']);
				$buyers_name = explode(' ', $buyersInfo['name']);
				$country = end($buyers_address);
				$address['country'] = $this->get_country_iso_by_name($country) ?? $buyersInfo['country_iso'];
				$address['first_name'] = $buyers_name[0];
				$address['last_name'] = end($buyers_name);
				$address['address_1'] = $buyersInfo['first_line'];
				$address['address_2'] = $buyersInfo['second_line'];
				$address['city'] = $buyersInfo['city'];
				$address['state'] = $buyersInfo['state'];
				$address['postcode'] = $buyersInfo['zip'];
				$country_iso = $buyersInfo['country_iso'];

				// check if any line items are out of stock.
				foreach ($transactions_data as $items) {
					$sku_of_current_line_item = $items->sku;
					if (!empty($sku_of_current_line_item)) {
						$product_id = wc_get_product_id_by_sku($sku_of_current_line_item);
						$product = wc_get_product($product_id);
						if ($product) {
							$product_id = $product->get_id();
							$inventory_status = $product->get_stock_status();
							if ($inventory_status == 'outofstock') {
								$message = array(
									'woo_error_message' => 'Product is out of stock.',
								);
								$update_flag = $wpdb->update($wpdb->prefix . 'etcpf_orders', $message, array('transaction_id' => $items->transaction_id));

								return array(
									'success' => false,
									'message' => 'Product is out of stock.',
								);
							}
						}
					} else {
						return array(
							'success' => false,
							'message' => 'Product not found.',
						);
					}
				}
				$valid_product_ids = [];
				foreach ($transactions_data as $items) {
					$sku_of_current_line_item = $items->sku;
					$product_id = wc_get_product_id_by_sku($sku_of_current_line_item);
					$quantity = $items->quantity;
					$price = $items->price->amount / $items->price->divisor;
					$product = wc_get_product($product_id);
					// Store both product_id and variation_id in the valid product IDs list
					$valid_product_ids[] = [
						'product_id' => $product_id,
					];
					if ($product && $product instanceof WC_Product_Variation) {
						// Get the variation ID and its attributes
						$variation_id = $product->get_id();
						$variation_attributes = wc_get_product_variation_attributes($variation_id);

						// Now, add the variation product to the order using add_product()
						$order->add_product(
							$product,  // This should be the variation product object
							$quantity,
							array(
								'total' => $quantity * $price,
								'tax_class' => 'etcpf-etsy-tax',
								'variation' => $variation_attributes,  // Pass the variation attributes explicitly
							)
						);
					} elseif ($product) {
						// Handle non-variation products (simple products)
						$order->add_product(
							$product,
							$quantity,
							array(
								'total' => $quantity * $price,
								'tax_class' => 'etcpf-etsy-tax',
							)
						);
					} else {
						return array(
							'success' => false,
							'message' => 'Product not found.',
						);
					}
					$currency_code = $items->price->currency_code;
					// Handle personalization variations, if applicable
					if (isset($items->variations) && !empty($items->variations)) {
						foreach ($items->variations as $key => $value) {
							if ($value->formatted_name === 'Personalization') {
								$text = $value->formatted_value;
								$message = sprintf("<strong>%s</strong>\n%s", 'Personalization Message', $text);
								$order->add_order_note($message, 0);
							}
						}
					}
				}
				$unique_variation_ids = [];
				foreach ($order->get_items() as $item_id => $order_item) {
					if ($order_item instanceof WC_Order_Item_Product) {
						// Get product and variation IDs from the order item
						$product_id = $order_item->get_product_id();
						$variation_id = $order_item->get_variation_id() ? $order_item->get_variation_id() : 0;  // Use 0 for simple products

						// Check if this product_id is valid
						$is_valid = false;
						foreach ($valid_product_ids as $valid_product) {
							if ($valid_product['product_id'] === $product_id || $valid_product['product_id'] === $variation_id) {
								$is_valid = true;  // Found a valid match
								break;
							}
						}

						// If the product and variation combination is not valid, remove the item
						if (!$is_valid) {
							$order->remove_item($item_id);
						}
						// If it's a variation product and the variation_id already exists, remove the item
						if ($variation_id) {
							if (in_array($variation_id, $unique_variation_ids)) {
								// Remove duplicate line item
								$order->remove_item($item_id);
							} else {
								// Add the variation ID to the list of unique IDs
								$unique_variation_ids[] = $variation_id;
							}
						}
					}
				}
				// Customer Creation Section
				$customer_name = sanitize_user($buyersInfo['name']);
				if (empty($customer_name)) {
					$customer_name = 'guest_' . wp_generate_password(12, false);
				}
				$customer_identifier = $customer_name;
				$existing_customer = get_user_by('login', $customer_identifier);

				if (!$existing_customer) {
					$customer_id = wp_create_user($customer_identifier, wp_generate_password(), ''); // Creating a user without an email.
					$customer_role = wp_update_user(
						array(
							'ID' => $customer_id,
							'role' => 'customer',
						)
					);
					$order->set_customer_id($customer_id);

					$user_data = array(
						'ID' => $customer_id,
						'first_name' => $address['first_name'] ?? '',
						'billing_city' => $address['city'] ?? '',
						'billing_state' => $address['state'] ?? '',
						'billing_postcode' => $address['postcode'] ?? '',
						'billing_country' => $country_iso ?? '',
						'shipping_city' => $address['city'] ?? '',
						'shipping_state' => $address['state'] ?? '',
						'shipping_postcode' => $address['postcode'] ?? '',
						'shipping_country' => $country_iso ?? '',
						'description' => 'Customer from Etsy',
					);

					foreach ($user_data as $key => $value) {
						$update_user_meta = update_user_meta($customer_id, $key, $value); // don't remove the variable here
					}
				} else {
					$customer_id = $existing_customer->ID;
					$order->set_customer_id($customer_id);
				}
				$order->set_address($address, 'billing');
				$order->set_address($address, 'shipping');

				if (isset($receipt_data->payment_method) && 'no' === etcpf_get_etsy_settings('sync_payment_method')) {
					$order->set_payment_method('etsy');
					$order->set_payment_method_title('Etsy');
				} else {
					$order->set_payment_method($receipt_data->payment_method);
					$order->set_payment_method_title($receipt_data->payment_method);
				}

				$order->set_status($order_data['status']);

				$this->addOrderTimestamp($receipt_data, $order);
				$order->set_currency($currency_code);
				$order->add_meta_data('etcpf_etsy_receipt_id', $receipt_data->receipt_id); // etsy's receipt id

				// 2.0 Calculate the totals

				// add discount and vat if applicable
				$discount_details = $receipt_data->discount_amt;
				$vat_details = $receipt_data->total_vat_cost;
				$vat_amount = ($vat_details->amount !== 0) ? $vat_details->amount / $vat_details->divisor : 0.00;
				$shipping_costs = $receipt_data->total_shipping_cost->amount / $receipt_data->total_shipping_cost->divisor;

				if ($discount_details->amount === 0) {
					$shipping_totals = new WC_Order_Item_Shipping();
					$shipping_totals->set_method_id('flat_rate:14'); // set an existing Shipping method rate ID
					$shipping_totals->set_total($shipping_costs);
					$order->add_item($shipping_totals);
					$order->calculate_totals(false);
					$this->calcTotals($order, $total_tax_amount, $vat_amount);
				} else {
					$discount_amount = $discount_details->amount / $discount_details->divisor;
					$this->wc_order_add_discount($order, __('Discount'), $discount_amount, $total_tax_amount, $vat_amount, $shipping_costs);
				}

				// Add buyer message if applicable
				$buyer_message = $receipt_data->message_from_buyer;
				if (!empty($buyer_message)) {
					$note = sprintf("<strong>%s</strong>\n%s", "Etsy Buyer's Note", $buyer_message);
					$order->add_order_note($note, 0);
				}

				// Add gift message at the end
				$gift_message = $receipt_data->gift_message;
				if (!empty($gift_message)) {
					$message = sprintf("<strong>%s</strong>\n%s", 'Etsy Gift Message', $gift_message);
					$order->add_order_note($message, 0);
				}

				$order->save();

				$order_id = $order->get_id();

				// 3.0 Add tracking details at the end
				if ($order_data['status'] == 'completed' && !$order->meta_exists('etcpf_carrier_name') && !$order->meta_exists('etcpf_tracking_number')) {
					if (isset($receipt_data->shipments) && !empty($receipt_data->shipments)) {
						foreach ($receipt_data->shipments as $shipment_details) {
							$dateString = date('Y-m-d', $shipment_details->shipment_notification_timestamp);
							if (isset($shipment_details) && !empty($shipment_details) && $shipment_details->carrier_name != null && $shipment_details->tracking_code != null) {
								if (function_exists('wc_st_add_tracking_number')) {
									wc_st_add_tracking_number($order_id, $shipment_details->tracking_code, $shipment_details->carrier_name, $dateString);
								}
								if (class_exists('WC_Advanced_Shipment_Tracking_Actions')) {
									if (function_exists('ast_insert_tracking_number')) {
										ast_insert_tracking_number($order_id, $shipment_details->tracking_code, $shipment_details->carrier_name, $dateString, 0);
									}
								}
								$order->add_meta_data('etcpf_carrier_tracking', $shipment_details->carrier_name . '-' . $shipment_details->tracking_code);
							}
						}
					}
				}
				$order->save();
				$wpdb->update($wpdb->prefix . 'etcpf_orders', array('woo_error_message' => 'Order Synced successfully'), array('transaction_id' => $items->transaction_id));

				return array(
					'success' => true,
					'message' => 'Successfully synced orders',
				);
			}
		} catch (\Exception $e) {
			return array(
				'success' => false,
				'message' => $e->getMessage(),
			);
		}
	}
	public function get_country_iso_by_name( $country_name ) {
		$countries = WC()->countries->get_countries();
		$result = array_map(
			function ( $name ) use ( $country_name, $countries ) {
				if ( stripos( $name, $country_name ) !== false ) {
					return array_search( $name, $countries ); // Return the key (ISO code)
				}
			},
			$countries
		);
		$filtered_result = array_filter( $result );

		return reset( $filtered_result ) ?: null;
	}
	public function send_order_failure_message($receipt_data, $error_message)
	{

		$message = 'Dear Customer,<br><br>';
		$message .= "We are emailing you to let you know that your recent order from Etsy couldn't be sent to WooCommerce";
		$message .= "<br><br>The Etsy Receipt ID which couldn't be synced to WooCommerce: $receipt_data->reciept_id <br><br>";
		$message .= "<br><br>Error Message: $error_message <br><br>";
		$message .= 'Best Regards, <br>Digital Product Labs, Inc.';

		$to = get_option('admin_email');
		$subject = 'Orders failed to post to WooCommerce.';
		$headers = array('Content-Type: text/html; charset=UTF-8');

		if (function_exists('wp_mail')) {
			$send_email = wp_mail($to, $subject, $message, $headers);
			if ($send_email) {
				update_option('etcpf_order_failed_limit_sent', 1);
			}
		}
	}
	public function calcTotals($order, $total_tax_amount = 0.0, $vat_details = 0.0)
	{
		if ($total_tax_amount != 0) {
			$this->addTax($order, $total_tax_amount);
		}
		if ($vat_details != 0) {
			$total_vat_amount = $this->addVat($order, $vat_details);
		} else {
			$total_vat_amount = 0;
		}
		$taxes = $order->get_tax_totals();
		if (is_array($taxes) && isset($taxes['Etsy Tax'])) {
			$etsy_tax = $taxes['Etsy Tax'];
			$total_tax_amount = (float) $etsy_tax->amount;

			$order->set_total((float) $order->get_total() + $total_tax_amount + $total_vat_amount);
			$order->save();
		}
	}
	public function addTax($order, $amount): void
	{
		$tax = new WC_Order_Item_Tax();
		$tax->set_rate_code('Etsy Tax');
		$tax_label = $this->getTaxName();
		$tax->set_label(__($tax_label));
		$tax->set_tax_total($amount);
		$order->add_item($tax);
		$tax->save();
	}

	public function addVat($order, $vat_details)
	{
		$is_vat_amount_0 = $vat_details === 0; // false if vat is 0.
		if (wc_tax_enabled()) {
			if (!$is_vat_amount_0) {
				$order->add_tax('Etsy Vat', $vat_details);

				return $vat_details;
			}
		}

		return 0;
	}
	public function wc_order_add_discount($order, $title, $amount, $tax_amount, $vat_details, $shipping_costs): void
	{
		$item = new WC_Order_Item_Fee();
		$discount = -$amount;
		$item->set_name($title);
		$item->set_amount($discount);
		$item->set_total($discount);
		$order->add_item($item);
		$order->calculate_totals(false);

		$shipping_totals = new WC_Order_Item_Shipping();
		$shipping_totals->set_method_id('flat_rate:14'); // set an existing Shipping method rate ID.
		$shipping_totals->set_total($shipping_costs);
		$order->add_item($shipping_totals);
		$order->calculate_totals(false);

		// Calculate tax and vats.
		$this->calcTotals($order, $tax_amount, $vat_details);
	}

	public function getTaxName()
	{
		global $wpdb;
		$setting_table = $wpdb->prefix . 'etcpf_settings';

		$result = $wpdb->get_var("SELECT _settings_mvalue FROM $setting_table WHERE _settings_mkey = 'etcpf_selected_tax_name'");

		if (is_null($result)) {
			return 'Tax';
		}

		return $result;
	}

	public function addOrderTimestamp($params, $order)
	{
		if ($params->is_paid == 1) {
			$receipt_data_in_datetime = date('y-m-d h:i:s', intval($params->updated_timestamp));
			$order->set_date_paid($receipt_data_in_datetime);
		}
	}
}
