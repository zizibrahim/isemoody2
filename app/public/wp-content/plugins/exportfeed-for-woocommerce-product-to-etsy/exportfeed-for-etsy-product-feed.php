<?php

/***********************************************************
 * Plugin Name: Etsy Integration For WooCommerce
 * Plugin URI: https://dpl.company/woocommerce-etsy-integration/
 * Description: Etsy Marketplace Integration for WooCommerce: sync products, orders, and inventory in real-time
 * Author: Digital Product Labs Inc.
 * Version: 6.6.0.1
 * Author URI: https://dpl.company/woocommerce-etsy-integration/
 * License:  GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: etsy-exportfeed-strings
 * Authors: roshanbh
 * WC requires at least: 5.8.0
 * WC tested up to: 6.2.0
 * Note: The "core" folder is shared to the Joomla component.
 * Changes to the core, especially /core/data, should be considered carefully
 * license GNU General Public License version 3 or later; see GPLv3.txt
 ***********************************************************/
// Exit if accessed directly.
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( function_exists( 'efwpte_fs' ) ) {
    efwpte_fs()->set_basename( false, __FILE__ );
} else {
    // DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE `function_exists` CALL ABOVE TO PROPERLY WORK.
    if ( !function_exists( 'efwpte_fs' ) ) {
        // Create a helper function for easy SDK access.
        function efwpte_fs() {
            global $efwpte_fs;
            if ( !isset( $efwpte_fs ) ) {
                // Include Freemius SDK.
                require_once __DIR__ . '/freemius/start.php';
                $efwpte_fs = fs_dynamic_init( array(
                    'id'             => '11034',
                    'slug'           => 'exportfeed-for-woocommerce-product-to-etsy',
                    'type'           => 'plugin',
                    'public_key'     => 'pk_321d2278fc3c833e3266b9c0eb44e',
                    'is_premium'     => false,
                    'has_addons'     => false,
                    'has_paid_plans' => true,
                    'trial'          => array(
                        'days'               => 7,
                        'is_require_payment' => false,
                    ),
                    'menu'           => array(
                        'slug'       => 'etsy-export-feed-configure',
                        'first-path' => 'admin.php?page=etsy-export-feed-configure',
                        'support'    => false,
                    ),
                    'is_live'        => true,
                ) );
            }
            return $efwpte_fs;
        }

        // Init Freemius.
        efwpte_fs();
        // Signal that SDK was initiated.
        do_action( 'efwpte_fs_loaded' );
    }
    add_action( 'before_woocommerce_init', function () {
        if ( class_exists( Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
            Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    } );
    require_once ABSPATH . '/wp-admin/includes/plugin.php';
    require_once __DIR__ . '/etsy-export-feed-wpincludes.php';
    $plugin_version_data = get_plugin_data( __FILE__, false, false );
    // Sets latest database version.
    $GLOBALS['etcpf_db_version'] = '8.54';
    // Current version: used to show version throughout plugin pages.
    define( 'ETCPF_PLUGIN_VERSION', $plugin_version_data['Version'] );
    define( 'ETCPF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
    define( 'ETCPF_PATH', realpath( __DIR__ ) );
    define( 'ETCPF_URL', plugins_url() . '/' . basename( __DIR__ ) . '/' );
    // functions to display google_merchant_feeds version and checks for updates.
    require_once 'etcpf_functions.php';
    require_once 'etsy-export-feeds-information.php';
    require_once 'etsy-export-feed-setup.php';
    require_once 'core/helpers.php';
    require_once 'core/classes/etsy-upload.php';
    require_once __DIR__ . '/database/upgrade.php';
    require_once __DIR__ . '/notice/DbUpdateCompletedNotice.php';
    // action hook for plugin activation.
    register_activation_hook( __FILE__, 'etcpf_activate_plugin' );
    register_deactivation_hook( __FILE__, 'etcpf_deactivate_plugin' );
    add_action( 'etcpf_plugins_loaded', 'etcpf_activate_plugin' );
    // Checks for database upgrades.
    etcpf_db_upgrade();
    $check_if_db_is_updated = get_option( 'etcpf_db_upgrade_available' );
    function update_latest_migration() {
        etcpf_activate_plugin();
    }

    if ( $check_if_db_is_updated == 'true' ) {
        add_action( 'plugins_loaded', 'update_latest_migration' );
    }
    // Check if database is recently updated.
    if ( get_option( 'etcpf_db_upgraded' ) == 'true' ) {
        add_action( 'admin_notices', 'display_etcpf_db_update_completed_notice' );
        update_option( 'etcpf_db_upgraded', 'false' );
        update_option( 'etcpf_db_upgrade_available', 'false' );
    }
    if ( get_option( 'etsy_product_upload_count' ) >= 20 && !efwpte_fs()->is_paying__premium_only() && !efwpte_fs()->can_use_premium_code() && !efwpte_fs()->is_trial() ) {
        add_action( 'admin_notices', 'etcpf_display_product_limit_reached' );
    }
    if ( get_option( 'etsy_product_upload_count' ) >= 50 && !efwpte_fs()->is_paying__premium_only() && efwpte_fs()->is_trial() ) {
        add_action( 'admin_notices', 'etcpf_display_product_limit_reached' );
    }
    // Order limit freemius.
    if ( get_option( 'etcpf_order_limit' ) == '' ) {
        add_option( 'etcpf_order_limit', 0 );
    }
    global $cp_feed_order, $cp_feed_order_reverse;
    // need to know what this cron activity will do.
    require_once 'core/classes/cron.php';
    require_once 'core/data/feedfolders.php';
    if ( get_option( 'et_cpf_feed_order_reverse' ) == '' ) {
        add_option( 'et_cpf_feed_order_reverse', false );
    }
    if ( get_option( 'etcpf_shop_disconnected' ) === '' ) {
        add_option( 'etcpf_shop_disconnected', false );
        update_option( 'etcpf_shop_disconnected', 'false' );
    }
    if ( get_option( 'et_cp_feed_order' ) == '' ) {
        add_option( 'et_cp_feed_order', 'id' );
    }
    if ( get_option( 'et_cp_localkey' ) == '' ) {
        add_option( 'et_cp_localkey', 'none' );
    }
    if ( get_option( 'et_cp_feed_limit' ) == '' ) {
        add_option( 'et_cp_feed_limit', '0' );
    }
    // Setting setup stage phase.
    if ( get_option( 'etcpf_stage' ) == '' ) {
        add_option( 'etcpf_stage', -1 );
    }
    if ( get_option( 'et_cp_feed_count' ) == '' ) {
        add_option( 'et_cp_feed_count', '0' );
    }
    if ( get_option( 'listing_etsy_et' ) == '' ) {
        add_option( 'listing_etsy_et', 0 );
    }
    if ( get_option( 'etsy_order_offset' ) == '' ) {
        add_option( 'etsy_order_offset', 0 );
    }
    add_option( 'etcpf_license_message', 0 );
    // ***********************************************************
    // cron schedules for Feed Updates
    // ***********************************************************
    $cron = new ETCPF_Cron();
    $etcpf_db_upgrade_available = get_option( 'etcpf_db_upgrade_available' );
    require_once 'core/classes/ETCPF_Disable_during_db_upgrade.php';
    $db_upgrade = new ETCPF_Disable_during_db_upgrade();
    if ( 'true' == $etcpf_db_upgrade_available ) {
        $db_upgrade->etcpf_disable_existing_events();
    } else {
        if ( etcpf_get_etsy_settings( 'feed_submission_update_interval' ) === 'yes' ) {
            $cron->etsyFeedUpdateCron();
        } else {
            wp_clear_scheduled_hook( 'update_etsyfeeds_hook' );
        }
        if ( etcpf_get_etsy_settings( 'order_fetch_interval' ) ) {
            $cron->scheduleetsyOrder();
            $cron->scheduleFailedOrderEmail();
        }
        if ( etcpf_get_etsy_settings( 'feed_submission_update_interval' ) === 'yes' ) {
            $cron->scheduleetsyUpload();
        } else {
            wp_clear_scheduled_hook( 'auto_feed_submission_hook' );
        }
    }
    if ( get_option( 'etcpf_connected_to_shop' ) ) {
        $cron->scheduleOauthRefresh();
    }
    add_action( 'run_refresh_token_cron', 'etcpf_refresh_access_token' );
    add_filter( 'auto_feed_submission_hook', 'etcpf_auto_feed_submission' );
    add_filter( 'auto_etsy_order_hook', 'etcpf_auto_etsy_order' );
    add_filter( 'etcpf_auto_email_failed_orders', 'etcpf_send_failed_order_mail' );
    function etcpf_get_gif_loader(
        $class,
        $style = array(),
        $gif = false,
        $original = false,
        $ripple = 'ripple.gif',
        $id = ''
    ) {
        $css = '';
        if ( count( $style ) > 0 ) {
            foreach ( $style as $key => $value ) {
                $css .= $key . ':' . $value . ';';
            }
        }
        $dimension = ' height="25" wdth="30" ';
        if ( $original ) {
            $dimension = '';
        }
        if ( $gif ) {
            $ripple = 'ripple2.gif';
        }
        if ( !strlen( $class ) > 0 ) {
            return;
        }
        echo '<img class="' . esc_html( $class ) . '"  id="' . esc_html( $id ) . '" style="display:none;' . esc_html( $css ) . '" src="' . esc_url( ETCPF_URL ) . '/images/' . esc_html( $ripple ) . '"' . esc_html( $dimension ) . '/>';
    }

    function etcpf_get_biggif_loader(  $class, $css = array()  ) {
        $style = '';
        if ( count( $css ) > 0 ) {
            foreach ( $css as $key => $value ) {
                $style .= $key . ':' . $value . ';';
            }
        }
        if ( !strlen( $class ) > 0 ) {
            return;
        }
        echo '<img class="' . esc_html( $class ) . '" style="' . esc_html( $style ) . '" src="' . esc_url( ETCPF_URL ) . '/images/bigload.gif' . '"/>';
    }

    function etcpf_update_all_abstract() {
        etcpf_update_all( false, false );
    }

    function etcpf_display_product_limit_reached() {
        ?>
		<div class="notice notice-error is-dismissible" style="padding: 7px 0px 0px 27px; background-color: #e2002f0d; margin: 5px 2px 2px;">
			<p>Etsy Sync: Your Product Upload Limit has been reached. Please <a href="admin.php?page=etsy-export-feed-configure-pricing">upgrade to Premium version </a><p>
		</div>
		<?php 
    }

    /**
     * Check if WooCommerce is active
     */
    function etcpf_is_woocommerce_active() {
        if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
            return true;
        }
        // Check for multisite installations
        if ( is_multisite() ) {
            $plugins = get_site_option( 'active_sitewide_plugins' );
            if ( isset( $plugins['woocommerce/woocommerce.php'] ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Handle WooCommerce dependency and redirects
     */
    function etcpf_handle_wc_dependency() {
        if ( !etcpf_is_woocommerce_active() ) {
            add_action( 'admin_notices', 'etcpf_wc_dependency_notice' );
            // Redirect if not on the configure page
            if ( isset( $_GET['page'] ) && $_GET['page'] !== 'etsy-export-feed-configure' ) {
                wp_redirect( admin_url( 'admin.php?page=etsy-export-feed-configure' ) );
                exit;
            }
        }
    }

    /**
     * Display admin notice if WooCommerce is not active
     */
    function etcpf_wc_dependency_notice() {
        ?>
        <div class="error">
            <p><?php 
        echo 'Etsy Sync requires WooCommerce to be installed and active. You can download <a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ) . '" target="_blank">WooCommerce</a> here';
        ?></p>        </div>
        <?php 
    }

    add_action( 'admin_init', 'etcpf_handle_wc_dependency' );
    function etcpf_doImageThingy() {
        require_once 'etsy-export-feed-wpincludes.php';
        $etsy = new ETCPF_Etsy();
        // //$etsy->upload_additional_images();
    }

    function etcpf_update_all_step_2(  $feedIds  ) {
        global $wpdb;
        $feed_table = $wpdb->prefix . 'etcpf_feeds';
        $where = '';
        if ( $feedIds ) {
            $where = ' WHERE id =' . $feedIds;
            $limit = '';
        } else {
            $limit = ' ORDER BY updated_at ASC';
        }
        $sql = 'SELECT id, type, filename,product_count FROM ' . $feed_table . $where . $limit;
        $feed_ids = $wpdb->get_results( $sql );
        $savedProductList = null;
        // ***********************************************************
        // Build stack of aggregate providers
        // ***********************************************************
        $aggregateProviders = array();
        // ***********************************************************
        // Main
        // ***********************************************************
        foreach ( $feed_ids as $index => $this_feed_id ) {
            $saved_feed = new ETCPF_SavedFeed($this_feed_id->id);
            // Make sure someone exists in the core who can provide the feed.
            $providerFile = 'core/feeds/etsy/feed.php';
            if ( !file_exists( __DIR__ . '/' . $providerFile ) ) {
                continue;
            }
            require_once $providerFile;
            // Initialize provider data.
            $x = new ETCPF_EtsyFeed();
            $x->savedFeedID = $saved_feed->id;
            $catpath = $saved_feed->category_path;
            $taxonomy_path = $saved_feed->texonomy_path;
            $x->productList = $savedProductList;
            $feed_details = $wpdb->get_row( $wpdb->prepare( "SELECT SHIPPING_TEMPLATE_ID, variation_upload_profile, variation_upload_type FROM {$feed_table} WHERE id = %d", $this_feed_id->id ) );
            if ( $saved_feed->feed_type <= 0 ) {
                $x->getFeedData(
                    $saved_feed->category_id,
                    $saved_feed->remote_category,
                    $saved_feed->filename,
                    $feed_details->SHIPPING_TEMPLATE_ID,
                    $feed_details->variation_upload_profile,
                    $feed_details->variation_upload_type,
                    $saved_feed->{$production_partner_ids},
                    $saved_feed->{$processing_profile_id},
                    $saved_feed,
                    $catpath,
                    $taxonomy_path,
                    true
                );
                $savedProductList = $x->productList;
                $x->products = null;
            } else {
                include_once 'core/classes/ETCPF_Customfeed.php';
                $CustomObj = new ETCPF_Customfeed(1);
                $params = array(
                    'filename'   => $saved_feed->filename,
                    'categories' => $CustomObj->getMappedCategoryOfParticularFeed( $this_feed_id->id ),
                    'products'   => $CustomObj->getProductsOfParticularFeed( $this_feed_id->id ),
                    'feedtype'   => 1,
                );
                $x->updateCustomFeed( $this_feed_id->id, $params, $saved_feed );
            }
            $listingtable = $wpdb->prefix . 'etcpf_listings';
            $check = $wpdb->get_results( $wpdb->prepare( "SELECT count(id) as count FROM {$listingtable} WHERE uploaded=%d AND feed_id=%d", array(0, $this_feed_id->id) ) );
            if ( intval( $check[0]->count ) > 0 ) {
                continue;
            } else {
                include_once 'core/classes/etsy-upload.php';
                $prepareData = new ETCPF_EtsyUpload();
                $prepareData->set_shipping_template_id( $feed_details->SHIPPING_TEMPLATE_ID );
                $prepareData->prepare_the_list_from_feed( $this_feed_id->id, true );
                update_option( 'currently_uploading_feed_id', 0 );
            }
        }
    }

    // ***********************************************************
    // Links From the Install Plugins Page (WordPress)
    // ***********************************************************
    if ( is_admin() ) {
        require_once 'etsy-export-feed-admin.php';
        $plugin_ = plugin_basename( __FILE__ );
        if ( get_option( 'etcpf_connected_to_shop' ) == 0 ) {
            add_filter( 'plugin_action_links_' . $plugin_, 'etsy_export_feed_configure' );
        }
        if ( get_option( 'etcpf_connected_to_shop' ) == 1 ) {
            add_filter( 'plugin_action_links_' . $plugin_, 'etcpf_manage_feed' );
        }
    }
    // ***********************************************************
    // Function to create feed generation link  in installed plugin page
    // ***********************************************************
    function etcpf_manage_feed(  $links  ) {
        $settings_link = '<a href="admin.php?page=etsy-export-feed-manage">Manage Listings</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    function etsy_export_feed_configure(  $links  ) {
        $settings_link = '<a href="admin.php?page=etsy-export-feed-configure">Configure Etsy Shop</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    function etcpf_auto_feed_submission() {
        include_once 'core/classes/Etsy_auto_uploader.php';
        $updater = new ETCPF_Etsyupdater();
        $updater->uploadtoetsy();
    }

    function etcpf_refresh_access_token() {
        include_once 'core/classes/etsyclient.php';
        $updater = new ETCPF_Etsy();
        $updater->refresh_oauth_token();
    }

    function etcpf_auto_etsy_order() {
        include_once 'core/classes/ETCPF_Etsyorder.php';
        $offset = get_option( 'etsy_order_offset', $default = 0 );
        $updater = new ETCPF_Etsyorder();
        $test = etcpf_get_etsy_settings( 'order_fetching_time_interval' );
        $updater->fetch_etsy_orders( etcpf_get_etsy_settings( 'order_fetching_time_interval' ), $offset );
        do_action( 'etcpf_update_all_step_2' );
    }

    function etcpf_send_failed_order_mail() {
        include_once 'core/classes/etsyclient.php';
        $email_class = new ETCPF_Etsy();
        $check_and_send_emails = $email_class->check_and_send_failed_emails();
    }

    // add_action( 'woocommerce_variation_set_stock', 'test_function', 10, 1 );
    add_action(
        'save_post',
        'etcpf_schedule_product_update',
        40,
        3
    );
    add_action(
        'woocommerce_update_product_variation',
        'etcpf_schedule_product_update',
        30,
        2
    );
    add_action(
        'woocommerce_update_product_variation',
        'etcpf_sync_after_variation_inventory_update_in_etsy',
        10,
        2
    );
    add_action(
        'update_post_meta',
        'etcpf_tracking_update',
        40,
        4
    );
    add_action(
        'woocommerce_update_order',
        'etcpf_schedule_product_update',
        40,
        2
    );
    add_action(
        'woocommerce_order_status_changed',
        'etcpf_mp_sync_after_product_save',
        40,
        2
    );
    add_action(
        'woocommerce_product_set_stock',
        'etcpf_sync_after_single_inventory_update',
        40,
        1
    );
    add_action(
        'woocommerce_variation_set_stock',
        'etcpf_sync_after_variation_inventory_update',
        40,
        1
    );
    add_action( 'before_delete_post', 'handle_post_deletion' );
    add_action( 'wp_trash_post', 'handle_post_deletion' );
    add_action( 'wp_dashboard_setup', 'display_the_information_on_dashboard' );
    function handle_post_deletion(  $post_id  ) {
        include_once 'core/classes/etsy-upload.php';
        include_once 'core/classes/product_uploadhook.php';
        include_once 'core/classes/ETCPF_Import_to_WooCommerce.php';
        try {
            global $wpdb;
            $post_type = get_post_type( $post_id );
            if ( $post_type === 'product' ) {
                $table = $wpdb->prefix . 'etcpf_listings';
                $listings_detail = $wpdb->get_results( "SELECT listing_id from {$table} where item_id = {$post_id} " );
                if ( $listings_detail ) {
                    $listing_id = $listings_detail[0];
                    $listing_id = $listing_id->listing_id;
                    $product_updatehook = new ETCPF_Product_uploadhoook($post_id);
                    $product = wc_get_product( $post_id );
                    $check_state_in_etsy = $product_updatehook->getValidListingState( $product, $listings_detail );
                    if ( 'active' === $check_state_in_etsy ) {
                        $shop_id = get_option( 'etcpf_shop_id' );
                        $update_url = 'https://openapi.etsy.com/v3/application/shops/' . $shop_id . '/listings/' . $listings_detail;
                        $data = array(
                            'state' => 'inactive',
                        );
                        $etsy_upload = new ETCPF_EtsyUpload();
                        $result = $etsy_upload->updateListings( $update_url, $data );
                    }
                    $import_class = new ETCPF_Import_to_WooCommerce();
                    $update_data['item_id'] = 0;
                    $update_data['is_imported'] = 0;
                    $update_data['is_linked'] = 0;
                    $update_data['error_message'] = null;
                    $update_db = $import_class->updateDatabaseForProduct( $update_data, $listing_id );
                }
            }
        } catch ( \Exception $e ) {
            return false;
        }
    }

    function etcpf_tracking_update(
        $post_id,
        $post,
        $meta_key,
        $meta_value
    ) {
        include_once 'core/classes/etsy-upload.php';
        if ( $meta_key == '_wc_shipment_tracking_items' ) {
            $order_obj = ( $post instanceof WC_Order ? $post : wc_get_order( $post ) );
            if ( $order_obj ) {
                global $wpdb;
                $table = $wpdb->prefix . 'etcpf_orders';
                $etsy_receipt_id = $order_obj->get_meta( 'etcpf_etsy_receipt_id' );
                if ( isset( $etsy_receipt_id ) && !empty( $etsy_receipt_id ) ) {
                    $buyers_info = $wpdb->get_results( "SELECT buyers_info from {$table} where receipt_id = {$etsy_receipt_id} " );
                    $shipment_details_from_db = $buyers_info[0];
                    $current_shipment_details = json_decode( $shipment_details_from_db->buyers_info );
                    $order = wc_get_order( $post );
                    $order_status_in_woocommerce = $order->get_status();
                    if ( $order_status_in_woocommerce === 'completed' ) {
                        $tracking_update = new ETCPF_EtsyUpload();
                        $latest_tracking_details = $meta_value;
                        $shipment_details_in_db = $current_shipment_details->shipment_details;
                        $tracking_code_filter = array_filter( $shipment_details_in_db, function ( $shipment_detail ) {
                            if ( isset( $shipment_detail->receipt_shipping_id ) && property_exists( $shipment_detail, 'tracking_code' ) ) {
                                return property_exists( $shipment_detail, 'tracking_code' ) && $shipment_detail->tracking_code != '';
                            }
                        } );
                        $tracking_codes = array_map( function ( $code ) {
                            return $code->tracking_code;
                        }, $tracking_code_filter );
                        $tracking_code_meta = array_map( function ( $current_tracking_codes ) {
                            return $current_tracking_codes['tracking_number'];
                        }, $latest_tracking_details );
                        $diff_in_code = array_diff( $tracking_code_meta, $tracking_codes );
                        foreach ( $diff_in_code as $key => $woo_tracking_details ) {
                            $tracking_code_details = $latest_tracking_details[$key];
                            $send_bcc = false;
                            $tracking_details = array(
                                'carrier_name'  => $tracking_code_details['tracking_provider'],
                                'tracking_code' => $tracking_code_details['tracking_number'],
                                'send_bcc'      => $send_bcc,
                            );
                            if ( !empty( $etsy_receipt_id ) ) {
                                $result = $tracking_update->update_etsy_order_shipment( $etsy_receipt_id, $tracking_details );
                            }
                            if ( $result ) {
                                $data_to_be_inserted_json = wp_remote_retrieve_body( $result );
                                $data_to_be_inserted = json_decode( $data_to_be_inserted_json );
                                $prepared_data_to_be_saved = prepare_data_for_order( $data_to_be_inserted );
                                try {
                                    if ( isset( $prepared_data_to_be_saved ) && !empty( $prepared_data_to_be_saved ) && isset( $etsy_receipt_id ) && !empty( $etsy_receipt_id ) ) {
                                        $wpdb->update( $table, $prepared_data_to_be_saved, array(
                                            'receipt_id' => $etsy_receipt_id,
                                        ) );
                                    }
                                    $order->add_meta_data( 'etcpf_carrier_name', $tracking_code_details['tracking_provider'] );
                                    $order->add_meta_data( 'etcpf_tracking_number', $tracking_code_details['tracking_number'] );
                                    $order->save();
                                } catch ( Exception $e ) {
                                    error_log( "There's error in updating the data in database while updating tracking code " . $e->getMessage() );
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    function display_the_information_on_dashboard() {
        require_once 'core/ajax/wp/dashboard-data.php';
        wp_add_dashboard_widget( 'etcpf_dashboard_widget', __( 'Etsy Sync', 'etsy-exportfeed-strings' ), 'etcpf_dashboard_widget_display' );
    }

    add_action( 'wp_dashboard_setup', 'display_the_information_on_dashboard' );
    function etcpf_sync_after_single_inventory_update(  $post_id  ) {
        if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
            return;
        }
        $time = time();
        if ( isset( $post_id->id ) ) {
            $post_id = $post_id->get_id();
        }
        $check_if_sku_present_in_listings = check_listing_ids( $post_id );
        error_log( 'Post Id for Inventory Update: ' . $post_id );
        // Checks if all dimensions are present for a calculated shipping profile.
        $_POST['action_performed'] = true;
        if ( !empty( $post_id ) || $post_id !== null ) {
            wp_schedule_single_event( time() + 1, 'etcpf_product_update_event', array($post_id, $time) );
        }
    }

    function etcpf_sync_after_variation_inventory_update(  $post_id  ) {
        if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
            return;
        }
        if ( null !== $post_id->get_id() ) {
            $post_id = $post_id->get_id();
            $post_id = wp_get_post_parent_id( $post_id );
        }
        error_log( 'Post Id for Variation Inventory Update: ' . $post_id );
        $time = time();
        // Checks if all dimensions are present for a calculated shipping profile.
        $_POST['action_performed'] = true;
        if ( !empty( $post_id ) || $post_id !== null ) {
            wp_schedule_single_event( time() + 1, 'etcpf_product_update_event', array($post_id, $time) );
        }
    }

    function etcpf_sync_after_variation_inventory_update_in_etsy(  $post_id, $variation_id  ) {
        require_once 'core/classes/product_uploadhook.php';
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        $prepared_data = array();
        if ( null !== $post_id ) {
            $child_id = $post_id;
            $parent_id = wp_get_post_parent_id( $child_id );
        }
        $product_uploadhook = new ETCPF_Product_uploadhoook($parent_id);
        $child_product = wc_get_product( $child_id );
        $sku = $child_product->get_sku();
        $stock_quantity = $product_uploadhook->getstockofAproduct( $child_product );
        $prepared_data['sku'] = $sku;
        $prepared_data['quantity'] = $stock_quantity;
        $caller_info = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 3 );
        $found_etcpf_reverse_sync = false;
        // Iterate through the backtrace array to check for 'ETCPF_Reverse_Sync' class.
        foreach ( $caller_info as $call ) {
            if ( isset( $call['class'] ) && $call['class'] === 'ETCPF_Reverse_Sync' ) {
                $found_etcpf_reverse_sync = true;
                break;
            }
        }
        // Check if the file path contains ETCPF_Reverse_Sync.php.
        if ( !$found_etcpf_reverse_sync ) {
            $product_uploadhook->check_sku_and_update_inventory( $prepared_data, $parent_id );
        }
    }

    function etcpf_schedule_product_update(  $post_id, $variation_id  ) {
        if ( get_transient( 'etcpf_coming_from_product_import' ) ) {
            return;
        }
        $for_order = $post_id;
        if ( is_object( $variation_id ) && property_exists( $variation_id, 'ID' ) ) {
            $post_id = $variation_id->ID;
            error_log( 'Variation:' . $post_id );
        } elseif ( is_numeric( $variation_id ) && $variation_id > 0 ) {
            $post_id = wp_get_post_parent_id( $post_id );
            error_log( 'Variation_id:' . $post_id );
        } else {
            $post_id = wp_get_post_parent_id( $post_id );
            error_log( 'Post_id:' . $post_id );
        }
        if ( get_post_type( $for_order ) == 'shop_order' || get_post_type( $for_order ) == 'shop_order_placehold' ) {
            global $wpdb;
            $order_obj = ( $for_order instanceof WC_Order ? $for_order : wc_get_order( $for_order ) );
            if ( $order_obj ) {
                $table = $wpdb->prefix . 'etcpf_orders';
                $etsy_receipt_id = $order_obj->get_meta( 'etcpf_etsy_receipt_id' );
                if ( isset( $etsy_receipt_id ) && !empty( $etsy_receipt_id ) ) {
                    $buyers_info = $wpdb->get_results( "SELECT buyers_info from {$table} where receipt_id = {$etsy_receipt_id} " );
                    $shipment_details_from_db = $buyers_info[0];
                    $current_shipment_details = json_decode( $shipment_details_from_db->buyers_info );
                    $order = wc_get_order( $for_order );
                    $order_status_in_woocommerce = $order->get_status();
                    if ( $order_status_in_woocommerce === 'completed' || $order_status_in_woocommerce === 'processing' ) {
                        $tracking_update = new ETCPF_EtsyUpload();
                        $latest_tracking_details = $order->get_meta( '_wc_shipment_tracking_items' );
                        if ( !empty( $latest_tracking_details ) ) {
                            $shipment_details_in_db = $current_shipment_details->shipment_details;
                            $tracking_code_filter = array_filter( $shipment_details_in_db, function ( $shipment_detail ) {
                                if ( isset( $shipment_detail->receipt_shipping_id ) && property_exists( $shipment_detail, 'tracking_code' ) ) {
                                    return property_exists( $shipment_detail, 'tracking_code' ) && $shipment_detail->tracking_code != '';
                                }
                            } );
                            $tracking_codes = array_map( function ( $code ) {
                                return $code->tracking_code;
                            }, $tracking_code_filter );
                            $tracking_code_meta = array_map( function ( $current_tracking_codes ) {
                                return $current_tracking_codes['tracking_number'];
                            }, $latest_tracking_details );
                            $diff_in_code = array_diff( $tracking_code_meta, $tracking_codes );
                            if ( !empty( $diff_in_code ) ) {
                                foreach ( $diff_in_code as $key => $woo_tracking_details ) {
                                    $tracking_code_details = $latest_tracking_details[$key];
                                    $send_bcc = false;
                                    $tracking_details = array(
                                        'carrier_name'  => $tracking_code_details['tracking_provider'],
                                        'tracking_code' => $tracking_code_details['tracking_number'],
                                        'send_bcc'      => $send_bcc,
                                    );
                                    if ( !empty( $etsy_receipt_id ) ) {
                                        $result = $tracking_update->update_etsy_order_shipment( $etsy_receipt_id, $tracking_details );
                                    }
                                    if ( $result ) {
                                        $data_to_be_inserted_json = wp_remote_retrieve_body( $result );
                                        $data_to_be_inserted = json_decode( $data_to_be_inserted_json );
                                        $prepared_data_to_be_saved = prepare_data_for_order( $data_to_be_inserted );
                                        try {
                                            if ( isset( $prepared_data_to_be_saved ) && !empty( $prepared_data_to_be_saved ) && isset( $etsy_receipt_id ) && !empty( $etsy_receipt_id ) ) {
                                                foreach ( $prepared_data_to_be_saved as $prepared_data_for_db ) {
                                                    $wpdb->update( $table, $prepared_data_for_db, array(
                                                        'transaction_id' => $prepared_data_for_db['transaction_id'],
                                                    ) );
                                                }
                                            }
                                            $order->add_meta_data( 'etcpf_carrier_name', $tracking_code_details['tracking_provider'] );
                                            $order->add_meta_data( 'etcpf_tracking_number', $tracking_code_details['tracking_number'] );
                                            $order->save();
                                        } catch ( Exception $e ) {
                                            error_log( "There's error in updating the data in database while updating tracking code " . $e->getMessage() );
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    return;
                }
            }
        }
        if ( get_post_type( $post_id ) == 'product' || get_post_type( $post_id ) == 'product_variation' ) {
            error_log( 'Post id before: ' . $post_id );
            error_log( 'Get post id: ' . get_post_type( $post_id ) );
            if ( !$post_id ) {
                return false;
            }
            if ( isset( $_POST['action_performed'] ) && !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['action_performed'] ) ), 'exportfeed_etsy_cpf' ) ) {
                return false;
            }
            $time = time();
            // Checks if all dimensions are present for a calculated shipping profile.
            check_if_dimensions_are_present( $post_id );
            check_if_uploaded_to_etsy( $post_id );
            $_POST['action_performed'] = true;
            wp_schedule_single_event( time() + 1, 'etcpf_product_update_event', array($post_id, $time) );
        }
    }

    add_action( 'admin_notices', 'etcpf_display_error_message' );
    add_action( 'admin_notices', 'etcpf_display_notification_message' );
    function check_if_uploaded_to_etsy(  $post_id  ) {
        global $wpdb;
        $check_post_is_product = get_post( $post_id );
        if ( $check_post_is_product && $check_post_is_product->post_type == 'product' ) {
            $feed_id = $wpdb->prepare( "SELECT feed_id, listing_id FROM {$wpdb->prefix}etcpf_listings WHERE item_id = %d", $post_id );
            $results = $wpdb->get_row( $feed_id );
            if ( isset( $results->feed_id ) && null !== $results->feed_id ) {
                $shipping_template_id = $wpdb->get_var( $wpdb->prepare( "SELECT SHIPPING_TEMPLATE_ID FROM {$wpdb->prefix}etcpf_feeds WHERE id = %d", $results->feed_id ) );
                $shipping_profile_type = $wpdb->get_var( $wpdb->prepare( "SELECT profile_type FROM {$wpdb->prefix}etcpf_shipping_template WHERE shipping_template_id = %d", $shipping_template_id ) );
                if ( $shipping_profile_type == null ) {
                    return;
                }
            } else {
                $shipping_profile_type = null;
            }
            if ( isset( $results ) && $results->listing_id !== null && $shipping_profile_type !== null ) {
                set_transient( 'etcpf_notification_message', 'Etsy Feed: Product is being updated to Etsy', 5 );
            }
        }
    }

    function etcpf_display_notification_message() {
        $error_message = get_transient( 'etcpf_notification_message' );
        if ( $error_message ) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $error_message ) . '</p></div>';
            delete_transient( 'etcpf_notification_message' );
        }
    }

    function etcpf_display_error_message() {
        $error_message = get_transient( 'etcpf_error_message' );
        if ( $error_message ) {
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error_message ) . '</p></div>';
            delete_transient( 'etcpf_error_message' );
        }
    }

    add_action(
        'etcpf_product_update_event',
        'etcpf_mp_sync_after_product_save',
        40,
        2
    );
    function etcpf_mp_sync_after_product_save(  $post_id, $time  ) {
        require_once 'core/classes/product_uploadhook.php';
        $check_post_type = get_post_type( $post_id );
        if ( $check_post_type === 'shop_order' || $check_post_type === 'shop_order_placehold' ) {
            $order = wc_get_order( $post_id );
            if ( $order ) {
                $items = $order->get_items();
            }
            foreach ( $items as $item ) {
                $post_ids[] = $item->get_product_id();
            }
            foreach ( $post_ids as $post_id ) {
                $invoker = new ETCPF_Product_uploadhoook($post_id);
                $check_successful_update = $invoker->Invoker();
            }
        } else {
            $invoker = new ETCPF_Product_uploadhoook($post_id);
            $check_successful_update = $invoker->Invoker();
        }
    }

    function check_listing_ids(  $post_id  ) {
        require_once 'core/classes/product_uploadhook.php';
        $check_post_id = $post_id;
        $product_uploadhook = new ETCPF_Product_uploadhoook($check_post_id);
        $child_product = wc_get_product( $check_post_id );
        $sku = $child_product->get_sku();
        $stock_quantity = $product_uploadhook->getstockofAproduct( $child_product );
        $prepared_data['sku'] = $sku;
        $prepared_data['quantity'] = $stock_quantity;
        $caller_info = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 3 );
        $found_etcpf_reverse_sync = false;
        // Iterate through the backtrace array to check for 'ETCPF_Reverse_Sync' class.
        foreach ( $caller_info as $call ) {
            if ( isset( $call['class'] ) && $call['class'] === 'ETCPF_Reverse_Sync' ) {
                $found_etcpf_reverse_sync = true;
                break;
            }
        }
        // Check if the file path contains ETCPF_Reverse_Sync.php.
        if ( !$found_etcpf_reverse_sync ) {
            $product_uploadhook->check_sku_and_update_inventory( $prepared_data, $check_post_id );
        }
    }

    function check_if_dimensions_are_present(  $post_id  ) {
        global $wpdb;
        $check_post_is_product = get_post( $post_id );
        if ( $check_post_is_product && $check_post_is_product->post_type == 'product' ) {
            $product_details = wc_get_product( $post_id );
            $product_weight = $product_details->get_weight();
            $product_length = $product_details->get_length();
            $product_height = $product_details->get_height();
            $product_width = $product_details->get_width();
            $feed_id = $wpdb->prepare( "SELECT feed_id, listing_id, uploaded_from_woo FROM {$wpdb->prefix}etcpf_listings WHERE item_id = %d", $post_id );
            $results = $wpdb->get_row( $feed_id );
            if ( isset( $results->feed_id ) && null !== $results->feed_id ) {
                if ( $results->feed_id != '0' && $results->uploaded_from_woo == 1 ) {
                    $shipping_template_id = $wpdb->get_var( $wpdb->prepare( "SELECT SHIPPING_TEMPLATE_ID FROM {$wpdb->prefix}etcpf_feeds WHERE id = %d", $results->feed_id ) );
                    $shipping_profile_type = $wpdb->get_var( $wpdb->prepare( "SELECT profile_type FROM {$wpdb->prefix}etcpf_shipping_template WHERE shipping_template_id = %d", $shipping_template_id ) );
                    if ( $shipping_profile_type == null ) {
                        delete_transient( 'etcpf_notification_message' );
                        set_transient( 'etcpf_error_message', "Etsy Feed: This products' feed has been deleted. To update this product on Etsy, kindly create a new feed.", 5 );
                    } elseif ( $shipping_profile_type == 'calculated' && !($product_weight && $product_length && $product_width && $product_height) && $results->listing_id != false ) {
                        set_transient( 'etcpf_error_message', 'Etsy Feed: This product has been uploaded to Etsy using Calculated shipping profile. All the dimensions must be present for this product.', 5 );
                    }
                }
            }
        }
    }

    function prepare_data_for_order(  $data_from_shipment_tracking  ) {
        $transaction_data = $data_from_shipment_tracking->transactions;
        $buyersInfo = array(
            'name'                => $data_from_shipment_tracking->name,
            'first_line'          => $data_from_shipment_tracking->first_line,
            'second_line'         => $data_from_shipment_tracking->second_line,
            'city'                => $data_from_shipment_tracking->city,
            'state'               => $data_from_shipment_tracking->state,
            'zip'                 => $data_from_shipment_tracking->zip,
            'formatted_address'   => $data_from_shipment_tracking->formatted_address,
            'payment_method'      => $data_from_shipment_tracking->payment_method,
            'payment_email'       => $data_from_shipment_tracking->payment_email,
            'total_shipping_cost' => ( $data_from_shipment_tracking->total_shipping_cost->divisor != 0 ? $data_from_shipment_tracking->total_shipping_cost->amount / $data_from_shipment_tracking->total_shipping_cost->divisor : 0 ),
            'status'              => strtolower( $data_from_shipment_tracking->status ),
            'was_paid'            => $data_from_shipment_tracking->is_paid,
            'shipment_details'    => $data_from_shipment_tracking->shipments,
            'updated_timestamp'   => $data_from_shipment_tracking->updated_timestamp,
            'discount_details'    => $data_from_shipment_tracking->discount_amt,
            'vat_details'         => $data_from_shipment_tracking->total_vat_cost,
            'country_iso'         => $data_from_shipment_tracking->country_iso,
            'buyer_note'          => $data_from_shipment_tracking->message_from_buyer,
            'gift_message'        => $data_from_shipment_tracking->gift_message,
            'total_tax_cost'      => ( $data_from_shipment_tracking->total_tax_cost->divisor != 0 ? $data_from_shipment_tracking->total_tax_cost->amount / $data_from_shipment_tracking->total_tax_cost->divisor : 0 ),
        );
        foreach ( $transaction_data as $transaction ) {
            $data[] = array(
                'title'             => $transaction->title,
                'transaction_id'    => $transaction->transaction_id,
                'seller_user_id'    => $transaction->seller_user_id,
                'buyer_user_id'     => $transaction->buyer_user_id,
                'creation_tsz'      => date( 'y-m-d h:i:s', intval( $transaction->created_timestamp ) ),
                'paid_tsz'          => date( 'y-m-d h:i:s', intval( $transaction->paid_timestamp ) ),
                'updated_timestamp' => date( 'y-m-d h:i:s', intval( $data_from_shipment_tracking->updated_timestamp ) ),
                'shipped_tsz'       => date( 'y-m-d h:i:s', intval( $transaction->shipped_timestamp ) ),
                'price'             => $transaction->price->amount / $transaction->price->divisor,
                'currency_code'     => $transaction->price->currency_code,
                'quantity'          => $transaction->quantity,
                'image_listing_id'  => $transaction->listing_image_id,
                'receipt_id'        => $transaction->receipt_id,
                'shipping_cost'     => $data_from_shipment_tracking->total_shipping_cost,
                'listing_id'        => $transaction->listing_id,
                'transaction_type'  => $transaction->transaction_type,
                'url'               => 'https://www.etsy.com/transaction/' . $transaction->transaction_id,
                'variations'        => json_encode( $transaction->variations ),
                'product_data'      => json_encode( $transaction->product_data ),
                'product_id'        => $transaction->product_id,
                'parent_sku'        => $transaction->sku,
                'offerings'         => '',
                'payment_method'    => $data_from_shipment_tracking->payment_method,
                'buyers_info'       => json_encode( $buyersInfo ),
                'was_paid'          => $data_from_shipment_tracking->is_paid,
                'state'             => 'completed',
                'is_shipped'        => 1,
            );
        }
        return $data;
    }

    // Adds custom order tag in woocommerce order.
    require_once __DIR__ . '/etcpf_order_tags.php';
}