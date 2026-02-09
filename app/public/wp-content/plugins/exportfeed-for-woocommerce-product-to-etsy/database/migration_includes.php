<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

require_once dirname(__FILE__) . '/migrations/Etcpf_db_upgrade_3.8.6.php';

global $wpdb;
$charset_collate = $wpdb->get_charset_collate();
$table_name = $wpdb->prefix . 'etcpf_return_policies';
$sql = "CREATE TABLE `$table_name` (
	`id` int(11) AUTO_INCREMENT,
	`return_policy_id` varchar(100) DEFAULT NULL,
	`accepts_returns` varchar(100) DEFAULT NULL,
	`accepts_exchanges` varchar(255) DEFAULT NULL,
	`return_deadline` text,
	PRIMARY KEY (id)
) $charset_collate";
dbDelta( $sql );

$table_name = $wpdb->prefix . 'etcpf_orders';
	$sql        = "CREATE TABLE `$table_name` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar (300) NOT NULL,
    `transaction_id` varchar(100) NOT NULL,
    `seller_user_id` varchar(100) NOT NULL,
    `buyer_user_id` varchar(100) NOT NULL,
    `creation_tsz` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `paid_tsz` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
	`updated_timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `shipped_tsz` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ordered_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `price` FLOAT NOT NULL,
    `currency_code` varchar(10),
    `quantity` int (11),
    `tags` varchar (300),
    `materials` varchar (300),
    `image_listing_id` varchar (100),
    `receipt_id` varchar (30),
    `shipping_cost` FLOAT NOT NULL,
    `listing_id` varchar(50) NOT NULL,
    `transaction_type` varchar(20) NOT NULL,
    `url` varchar(100) NOT NULL,
    `variations` TEXT NOT NULL,
    `product_data` TEXT NOT NULL,
    `product_id` bigint(20) NOT NULL,
    `parent_sku` varchar (50) NOT NULL,
    `offerings` TEXT NOT NULL,
	`payment_method` TEXT,
    `buyers_info` TEXT NOT NULL,
    `state` enum('paid','completed','payment processing','fully refunded', 'partially refunded') NOT NULL,
	`was_paid` BOOLEAN NULL DEFAULT NULL,
    `inventory_status` enum('not_deducted','deducted','replenished_back', 'error') DEFAULT NULL,
    `inventory_error_message` TEXT DEFAULT NULL,
	`woo_error_message` TEXT DEFAULT NULL,
	`is_shipped` tinyint(1) NOT NULL DEFAULT '0',
	`receipt_response` TEXT NOT NULL
     PRIMARY KEY (id),
     INDEX receipt_id (receipt_id)
  ) $charset_collate";
dbDelta( $sql );