<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
require_once 'core/classes/cron.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
function etcpf_activate_plugin() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    // creates a current database version immediately after fresh installation
    update_option( 'etcpf_current_db_version', $GLOBALS['etcpf_db_version'] );
    // feed table
    $table_name = $wpdb->prefix . 'etcpf_feeds';
    $sql = "CREATE TABLE `{$table_name}` (\n          `id` bigint(20) AUTO_INCREMENT,\n          `category` varchar(250) NOT NULL,\n          `remote_category` varchar(1000) NOT NULL,\n          `filename` varchar(250) NOT NULL,\n          `url` varchar(500) NOT NULL,\n          `type` varchar(50) NOT NULL DEFAULT 'etsy',\n          `own_overrides` int(10) DEFAULT NULL,\n          `feed_overrides` text,\n          `product_count` int(11) DEFAULT NULL,\n          `feed_errors` text,\n          `feed_title` varchar(250) DEFAULT NULL,\n          `feed_type` int(10) DEFAULT NULL,\n          `category_path` varchar(250) NOT NULL,\n          `texonomy_path` varchar(250) NOT NULL,\n          `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n          `product_details` blob,\n          `variation_upload_profile` int (11),\n          `variation_upload_type` varchar (50),\n\t\t  `SHIPPING_TEMPLATE_ID` varchar(50) NOT NULL,\n\t\t  `production_partner_ids` varchar(250) DEFAULT NULL,\n          `processing_profile_id` varchar(50) DEFAULT NULL,\n          PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_variationupload_preparation';
    $sql = "CREATE TABLE `{$table_name}` (\n           `id` int(11) NOT NULL AUTO_INCREMENT,\n            `profile_id` int(11) NOT NULL,\n            `variation_attribute` varchar(255) NOT NULL,\n            `prefix` varchar(255),\n            `suffix` varchar(255),\n            `position` int(11),\n            PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_profiles';
    $sql = "CREATE TABLE `{$table_name}` (\n           `id` int(11) NOT NULL AUTO_INCREMENT,\n            `profile_name` varchar(255) NOT NULL,\n            `profile_description` varchar(255),\n            `attribute_seperator` varchar(255),\n            PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_settings';
    $sql = "CREATE TABLE `{$table_name}` (\n          `id` bigint(20) AUTO_INCREMENT,\n          `_settings_mkey` text NOT NULL,\n          `_settings_mvalue` text NOT NULL,\n          `updated_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,\n          PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_image_links';
    $sql = "CREATE TABLE `{$table_name}` (\n          `id` bigint(20) AUTO_INCREMENT,\n          `parent_product_id` bigint(20),\n          `remote_image_id` varchar(255) NOT NULL,\n          `image_name` varchar(255) NOT NULL,\n          `updated_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,\n          PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    // default values to be stored in wp_etcpf_setting table.
    $data = array(
        array(
            '_settings_mkey'   => 'etsy_api_limit',
            '_settings_mvalue' => '100000',
        ),
        array(
            '_settings_mkey'   => 'state',
            '_settings_mvalue' => 'draft',
        ),
        array(
            '_settings_mkey'   => 'when_made',
            '_settings_mvalue' => '2020_2025',
        ),
        array(
            '_settings_mkey'   => 'is_supply',
            '_settings_mvalue' => '0',
        ),
        array(
            '_settings_mkey'   => 'who_made_it',
            '_settings_mvalue' => 'collective',
        ),
        array(
            '_settings_mkey'   => 'shop_language',
            '_settings_mvalue' => 'en-US',
        ),
        array(
            '_settings_mkey'   => 'title_sync',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'description_sync',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'tags_sync',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'materials_sync',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'images_sync',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'price_sync',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'etcpf_selected_tax_name',
            '_settings_mvalue' => 'Tax',
        ),
        array(
            '_settings_mkey'   => 'etsy_weight_unit',
            '_settings_mvalue' => 'oz',
        ),
        array(
            '_settings_mkey'   => 'etsy_dimensions_unit',
            '_settings_mvalue' => 'in',
        ),
        array(
            '_settings_mkey'   => 'variation_seperation',
            '_settings_mvalue' => '-',
        ),
        array(
            '_settings_mkey'   => 'sync_payment_method',
            '_settings_mvalue' => 'yes',
        ),
        array(
            '_settings_mkey'   => 'feed_submission_update_interval',
            '_settings_mvalue' => 'no',
        ),
        array(
            '_settings_mkey'   => 'default_conversion_rate',
            '_settings_mvalue' => 1,
        )
    );
    do_action( 'etcpf_insert_into_db', array(
        'table' => $wpdb->prefix . 'etcpf_settings',
        'data'  => $data,
    ) );
    $table_name = $wpdb->prefix . 'etcpf_etsy_product_count';
    $sql = "CREATE TABLE `{$table_name}` (\n            `id` int(11) NOT NULL AUTO_INCREMENT,\n            `active` int(11) NOT NULL,\n            `draft` int(11) NOT NULL,\n            `inactive` int(11) NOT NULL,\n            PRIMARY KEY (id)\n            ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_etsy_sync';
    $sql = "CREATE TABLE `{$table_name}` (\n           `id` int(11) NOT NULL AUTO_INCREMENT,\n            `product_id` int(11) NOT NULL,\n            `title` varchar(255) NOT NULL,\n            `listing_id` varchar(255) NOT NULL,\n            `quantity` int(11) NOT NULL,\n            `sku` text NOT NULL,\n            `state` varchar(255) NOT NULL,\n            `prepare_data` text NOT NULL,\n            `message` text NOT NULL,\n            `error_status` int(11) NOT NULL,\n            `mapped_status` int(11) NOT NULL DEFAULT '0',\n            PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    // Etsy uploaded products.
    $table_name = $wpdb->prefix . 'etcpf_listings';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` int(11) NOT NULL AUTO_INCREMENT,\n    `item_id` bigint(20) NOT NULL,\n    `title` varchar(300) NOT NULL,\n    `has_variation` enum('1','0') NOT NULL DEFAULT '0',\n    `feed_id` int(11) NOT NULL,\n    `uploaded` bigint(20) DEFAULT '0',\n    `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `last_updated` datetime DEFAULT NULL,\n    `upload_result` longtext DEFAULT NULL,\n    `variation_upload_result` longtext DEFAULT NULL,\n\t`error_message` longtext DEFAULT NULL,\n    `data` longtext,\n    `listing_id` varchar(255) DEFAULT NULL,\n    `listing_image_id` longtext DEFAULT NULL,\n    `additional_image_id` text DEFAULT NULL,\n    `item_group_id` int(11) DEFAULT NULL,\n    `etsy_status` enum('removed','existing') NOT NULL DEFAULT 'existing',\n    `prepared_data` longtext NOT NULL,\n    `needs_to_reupload` enum('true','false') NOT NULL DEFAULT 'false',\n    `is_reverse_synced` TINYINT(1) NOT NULL DEFAULT 0,\n\t`synced_from_etsy` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_linked` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_sku_linked` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_imported` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_deleted` TINYINT(1) NOT NULL DEFAULT 0,\n    `error` varchar(255) NOT NULL,\n    `etsy_state` enum('active','draft','inactive','edit','removed', 'failed','not uploaded') NOT NULL DEFAULT 'draft',\n    `sku` longtext NOT NULL,\n\t`uploaded_from_woo` TINYINT(1) NOT NULL DEFAULT 1,\n     PRIMARY KEY (id)\n  ) {$charset_collate}";
    dbDelta( $sql );
    // Backup Table.
    $table_name = $wpdb->prefix . 'etcpf_backup_listings';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` int(11) NOT NULL AUTO_INCREMENT,\n    `item_id` bigint(20) NOT NULL,\n    `title` varchar(300) NOT NULL,\n    `has_variation` enum('1','0') NOT NULL DEFAULT '0',\n    `feed_id` int(11) NOT NULL,\n    `uploaded` bigint(20) DEFAULT '0',\n    `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `last_updated` datetime DEFAULT NULL,\n    `upload_result` longtext DEFAULT NULL,\n    `variation_upload_result` longtext DEFAULT NULL,\n\t`error_message` longtext DEFAULT NULL,\n    `data` longtext,\n    `listing_id` varchar(255) DEFAULT NULL,\n    `listing_image_id` longtext DEFAULT NULL,\n    `additional_image_id` text DEFAULT NULL,\n    `item_group_id` int(11) DEFAULT NULL,\n    `etsy_status` enum('removed','existing') NOT NULL DEFAULT 'existing',\n    `prepared_data` longtext NOT NULL,\n    `needs_to_reupload` enum('true','false') NOT NULL DEFAULT 'false',\n    `is_reverse_synced` TINYINT(1) NOT NULL DEFAULT 0,\n\t`synced_from_etsy` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_linked` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_sku_linked` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_imported` TINYINT(1) NOT NULL DEFAULT 0,\n\t`is_deleted` TINYINT(1) NOT NULL DEFAULT 0,\n    `error` varchar(255) NOT NULL,\n    `etsy_state` enum('active','draft','inactive','edit','removed', 'failed','not uploaded') NOT NULL DEFAULT 'draft',\n    `sku` longtext NOT NULL,\n\t`uploaded_from_woo` TINYINT(1) NOT NULL DEFAULT 1,\n     PRIMARY KEY (id)\n  ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_orders';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` int(11) NOT NULL AUTO_INCREMENT,\n    `title` varchar (300) NOT NULL,\n    `transaction_id` varchar(100) NOT NULL,\n    `seller_user_id` varchar(100) NOT NULL,\n    `buyer_user_id` varchar(100) NOT NULL,\n    `creation_tsz` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `paid_tsz` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n\t`updated_timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `shipped_tsz` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `ordered_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `price` FLOAT NOT NULL,\n    `currency_code` varchar(10),\n    `quantity` int (11),\n    `tags` varchar (300),\n    `materials` varchar (300),\n    `image_listing_id` varchar (100),\n    `receipt_id` varchar (30),\n    `shipping_cost` FLOAT NOT NULL,\n    `listing_id` varchar(50) NOT NULL,\n    `transaction_type` varchar(20) NOT NULL,\n    `url` varchar(100) NOT NULL,\n    `variations` TEXT NOT NULL,\n    `product_data` TEXT NOT NULL,\n    `product_id` bigint(20) NOT NULL,\n    `parent_sku` varchar (50) NOT NULL,\n    `offerings` TEXT NOT NULL,\n\t`payment_method` TEXT,\n    `buyers_info` TEXT NOT NULL,\n    `state` enum('paid','completed','payment processing','fully refunded', 'partially refunded', 'open') NOT NULL,\n\t`was_paid` BOOLEAN NULL DEFAULT NULL,\n    `inventory_status` enum('not_deducted','deducted','replenished_back', 'error') DEFAULT NULL,\n    `inventory_error_message` TEXT DEFAULT NULL,\n\t`woo_error_message` TEXT DEFAULT NULL,\n\t`is_shipped` tinyint(1) NOT NULL DEFAULT '0',\n\t`receipt_response` TEXT NOT NULL,\n     PRIMARY KEY (id),\n     INDEX receipt_id (receipt_id)\n  ) {$charset_collate}";
    dbDelta( $sql );
    // etsy variation listing products
    $table_name = $wpdb->prefix . 'etcpf_listing_variations';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` bigint(20) NOT NULL AUTO_INCREMENT,\n    `item_id` int(11) NOT NULL,\n    `parent_id` int(11) NOT NULL,\n    `product_id` varchar(13) NOT NULL,\n    `data` text NOT NULL,\n    `upload` int(11) NOT NULL,\n    `listing_id` varchar(50) NOT NULL,\n    `submitted` datetime NOT NULL,\n    `updated` datetime NOT NULL,\n     PRIMARY KEY (id)\n  ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_custom_feed_products';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` int(11) NOT NULL AUTO_INCREMENT,\n    `feed_id` int(11) NOT NULL,\n    `product_id` int(11) NOT NULL,\n    `children` varchar (1000) NOT NULL,\n    `added_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    `updated_date` datetime NULL,\n     PRIMARY KEY (id)\n  ) {$charset_collate}";
    dbDelta( $sql );
    $table_name = $wpdb->prefix . 'etcpf_category_mappings';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` int(11) NOT NULL AUTO_INCREMENT,\n    `feed_id` int(11) NOT NULL,\n    `child_count` int(11) NOT NULL,\n    `parent_count` int(11) NOT NULL,\n    `local_category_slug` VARCHAR (255) NULL,\n    `remote_category` varchar(255) NULL,\n    `texonomy_path` varchar(255) NULL,\n    `showValue` varchar(255) NULL,\n    `updated_at` datetime NULL,\n     PRIMARY KEY (id)\n  ) {$charset_collate}";
    dbDelta( $sql );
    /*Etsy error product table */
    $table_name = $wpdb->prefix . 'etcpf_resolved_product_data';
    $sql = "CREATE TABLE `{$table_name}` (\n         `id` int(11) AUTO_INCREMENT NOT NULL,\n          `feed_id` int(11) NOT NULL,\n          `product_id` int(11) NOT NULL,\n          `attribute` varchar(255) NOT NULL,\n          `value` text NOT NULL,\n          `error_code` int(11) NOT NULL,\n          PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    /* Etsy error feeds data */
    $table_name = $wpdb->prefix . 'etcpf_feedproducts';
    $sql = "CREATE TABLE `{$table_name}` (\n         `id` int(11) AUTO_INCREMENT NOT NULL,\n          `p_id` int(11) NOT NULL,\n          `parent_id` int(11) DEFAULT NULL,\n          `sku` varchar(255) DEFAULT NULL,\n          `p_name` varchar(255) DEFAULT NULL,\n          `error_status` enum('1','0','-1','2') NOT NULL DEFAULT '1' COMMENT '1=successful, -1=fatalerror, 0=warning,2=Resolved',\n          `error_code` int(11) NOT NULL,\n          `prod_categories` varchar(300) NOT NULL,\n          `feed_id` varchar (255) NOT NULL,\n          `message` varchar(255) NOT NULL,\n          `status` varchar (30) DEFAULT 'inactive',\n          PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    // Add etsy categories
    global $wpdb;
    $table_name = 'wp_etcpf_categories';
    $wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
    $sql = file_get_contents( __DIR__ . '/database/wp_etcpf_categories.sql' );
    dbDelta( $sql );
    // etsy_configuration table
    $table_name = $wpdb->prefix . 'etcpf_etsy_configuration';
    $sql = "CREATE TABLE `{$table_name}` (\n          `id` int(11) AUTO_INCREMENT,\n          `configuration_title` varchar(45) DEFAULT NULL,\n          `configuration_value` varchar(45) DEFAULT NULL,\n          `configuration_description` text,\n          `options` varchar(30) DEFAULT '0',\n          PRIMARY KEY (id)\n        ) {$charset_collate}";
    dbDelta( $sql );
    // insert data for configuration table
    $data = array(array(
        'configuration_title'       => 'who_made',
        'configuration_value'       => 'collective',
        'configuration_description' => 'Examples: I did.<a href="https://www.etsy.com/developers/documentation/reference/listing#method_createlisting" target="_blank">see documentation</a>',
        'options'                   => 'i_did,collective,someone_else',
    ), array(
        'configuration_title'       => 'when_made',
        'configuration_value'       => '2020_2025',
        'configuration_description' => '1980_2000,2000_2010,2010_2017/16 <a href="https://www.etsy.com/developers/documentation/reference/listing#method_createlisting" target="_blank">see documentation</a>',
        'options'                   => '0',
    ), array(
        'configuration_title'       => 'state',
        'configuration_value'       => 'draft',
        'configuration_description' => 'Examples: active,draft,inactive <a href="https://www.etsy.com/developers/documentation/reference/listing#method_createlisting" target="_blank">see documentation</a>',
        'options'                   => 'active,draft,inactive',
    ));
    foreach ( $data as $key => $datum ) {
        $knownID = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table_name} WHERE configuration_title = %s", $datum['configuration_title'] ) );
        if ( !$knownID ) {
            $wpdb->insert( $table_name, $datum );
        }
    }
    // shipping template from etsy
    $table_name = $wpdb->prefix . 'etcpf_shipping_template';
    $sql = "CREATE TABLE `{$table_name}` (\n        `id` int(11) AUTO_INCREMENT,\n        `shipping_template_id` varchar(100) DEFAULT NULL,\n        `title` varchar(255) DEFAULT NULL,\n        `processing_days_display_label` text,\n        `country` varchar(255) DEFAULT NULL,\n        `profile_type` varchar(255) DEFAULT NULL,\n        `postal_code` varchar(100) DEFAULT NULL,\n        PRIMARY KEY (id)\n      \t) {$charset_collate}";
    dbDelta( $sql );
    // Return Policy from Etsy
    $table_name = $wpdb->prefix . 'etcpf_return_policies';
    $sql = "CREATE TABLE `{$table_name}` (\n        `id` int(11) AUTO_INCREMENT,\n\t\t`return_policy_id` varchar(100) DEFAULT NULL,\n        `accepts_returns` varchar(100) DEFAULT NULL,\n        `accepts_exchanges` varchar(255) DEFAULT NULL,\n        `return_deadline` text,\n        PRIMARY KEY (id)\n      \t) {$charset_collate}";
    dbDelta( $sql );
    //Set Production Partner table
    $table_name = $wpdb->prefix . 'etcpf_production_partner';
    $sql = "CREATE TABLE `{$table_name}` (\n    `id` int(11) AUTO_INCREMENT,\n\t`production_partner_id` BIGINT(20) UNSIGNED NOT NULL,\n\t`partner_name` varchar(255) NOT NULL,\n\t`location` varchar(255) NOT NULL,\n\tPRIMARY KEY (id)\n\t) {$charset_collate}";
    dbDelta( $sql );
    // Processing Profiles table
    $table_name = $wpdb->prefix . 'etcpf_processing_profiles';
    $sql = "CREATE TABLE `{$table_name}` (\n\t   `id` int(11) NOT NULL AUTO_INCREMENT,\n\t   `readiness_state_id` BIGINT(20) UNSIGNED NOT NULL,\n\t   `readiness_state` varchar(255) NOT NULL,\n\t   `min_processing_days` int(11) NOT NULL,\n\t   `max_processing_days` int(11) NOT NULL,\n\t   `processing_days_display_label` varchar(255) DEFAULT NULL,\n\t   PRIMARY KEY (id)\n\t) {$charset_collate}";
    dbDelta( $sql );
    // set default order sync interval, if already not set.
    if ( etcpf_get_etsy_settings( 'order_fetch_interval' ) === null ) {
        etcpf_update_etsy_settings( 'order_fetch_interval', 'fifteen_min' );
    }
    // set reduce_parent_inventory default setting.
    if ( etcpf_get_etsy_settings( 'reduce_parent_inventory' ) === null ) {
        etcpf_update_etsy_settings( 'reduce_parent_inventory', 'no' );
    }
    // set sync_inventory default setting.
    if ( etcpf_get_etsy_settings( 'sync_inventory' ) === null ) {
        etcpf_update_etsy_settings( 'sync_inventory', 'no' );
    }
    if ( etcpf_get_etsy_settings( 'woo_order_page_sync' ) === null ) {
        etcpf_update_etsy_settings( 'woo_order_page_sync', 'yes' );
    }
    // set etcpf_woo_etsy_connector_url option.
    if ( !get_option( 'etcpf_woo_etsy_connector_url' ) ) {
        add_option( 'etcpf_woo_etsy_connector_url', 'https://api-etsy.exportfeed.com' );
    }
    etcpf_check_and_exchange_oauth_token();
    if ( !get_option( 'etsy_free_plan_product_upload_limit' ) ) {
        add_option( 'etsy_free_plan_product_upload_limit', 20 );
    }
    if ( !get_option( 'etsy_free_plan_product_import_limit' ) ) {
        add_option( 'etsy_free_plan_product_import_limit', 20 );
    }
}

/**
 * Check for OAUTH 1.0 token and exchange with OAUTH 2.0
 *
 * @return void
 */
function etcpf_check_and_exchange_oauth_token() {
    require_once ETCPF_PATH . '/core/classes/etsyclient.php';
    $etsy = new ETCPF_Etsy();
    $etsy->check_and_exchange_oauth_token();
}

function etcpf_deactivate_plugin() {
    $next_refresh = wp_next_scheduled( 'update_etsyfeeds_hook' );
    if ( $next_refresh ) {
        wp_unschedule_event( $next_refresh, 'update_etsyfeeds_hook' );
    }
}

add_action( 'etcpf_insert_into_db', 'etcpf_insertintoTable' );
function etcpf_insertintoTable(  $params  ) {
    global $wpdb;
    foreach ( $params['data'] as $key => $value ) {
        if ( !etcpf_check_etsy_settings_key_exist( $value['_settings_mkey'] ) ) {
            $wpdb->insert( $params['table'], $value );
        }
    }
}
