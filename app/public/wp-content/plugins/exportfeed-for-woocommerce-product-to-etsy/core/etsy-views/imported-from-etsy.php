<?php

if ( !current_user_can( 'administrator' ) && !current_user_can( 'author' ) ) {
    return;
}
// Create an instance of our package class...
$testListTable = new ETCPF_Imported_From_Etsy();
$test = __DIR__ . '/../js/classes/etsyclient.php';
if ( function_exists( 'efwpte_fs' ) ) {
    $fs = efwpte_fs();
} else {
    global $efwpte_fs;
    $fs = $efwpte_fs;
}
$product_import_count = get_option( 'etsy_linked_product_import_count' );
$imported_to_woocommerce_count = get_option( 'etcpf_imported_to_woocommerce' );
if ( !$imported_to_woocommerce_count ) {
    add_option( 'etcpf_imported_to_woocommerce', 0 );
    $woocommerce_product_import_count = 0;
}
if ( !$product_import_count ) {
    add_option( 'etsy_linked_product_import_count', 0 );
    $product_import_count = 0;
}
$product_import_limit = get_option( 'etsy_free_plan_product_import_limit' );
$product_import_limit = ( $product_import_limit ? $product_import_limit : 20 );
if ( 'unlimited' !== $product_import_limit && $product_import_count >= 20 && !$fs->is_paying__premium_only() && !$fs->is_trial() || 'unlimited' !== $product_import_limit && $product_import_count >= 50 && !$fs->is_paying__premium_only() && $fs->is_trial() ) {
    echo '<div class="wrap m-0">
		<div class="etcpf_page_heading">
			<div class="etcpf_card etcpf_card_sticky etcpf_card_sticky--header">
				<div class="banner-info-price">
						<div class="banner-content">
							<span>Etsy Sync: Your Linked Product Limit has been reached. Please <a href="admin.php?page=etsy-export-feed-configure-pricing">upgrade to Premium version </a>for unlimited syncing of your product between WooCommerce and Etsy!</span>
						</div>
					</div>
				</div>
		</div>
</div>';
}
// Add this before displaying the tabs
function etcpf_get_linked_sku_count() {
    global $wpdb;
    // Check if user is on premium plan
    if ( function_exists( 'efwpte_fs' ) ) {
        $fs = efwpte_fs();
    } else {
        global $efwpte_fs;
        $fs = $efwpte_fs;
    }
    $count_query = "\n\t\tSELECT COUNT(DISTINCT l.listing_id)\n\t\tFROM {$wpdb->prefix}etcpf_listings l\n\t\tINNER JOIN (\n\t\t\tSELECT p.ID as post_id, pm.meta_value\n\t\t\tFROM {$wpdb->postmeta} pm\n\t\t\tINNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id\n\t\t\t\tAND p.post_type IN ('product', 'product_variation')\n\t\t\t\tAND p.post_status != 'trash'\n\t\t\tWHERE pm.meta_key = '_sku'\n\t\t) pm ON (\n\t\t\tl.sku = pm.meta_value OR\n\t\t\tl.sku LIKE CONCAT('%\"', pm.meta_value, '\"%') OR\n\t\t\tl.sku = CONCAT('[\"', pm.meta_value, '\"]')\n\t\t)\n\t\tWHERE l.item_id = 0";
    $actual_count = $wpdb->get_var( $count_query );
    // If user is on free plan, limit count to 20
    if ( !$fs->is_paying__premium_only() && !$fs->is_trial() ) {
        $display_count = min( 20, $actual_count );
    } else {
        if ( !$fs->is_paying__premium_only() && $fs->is_trial() ) {
            $display_count = min( 50, $actual_count );
        } else {
            $display_count = $actual_count;
        }
    }
    // Store both actual and display counts
    update_option( 'linked_sku_value_count', $display_count );
    return $display_count;
}

// Replace the existing linked_sku_count line with:
$linked_sku = etcpf_get_linked_sku_count();
if ( 'unlimited' !== $product_import_limit && $linked_sku >= 20 && !$fs->is_paying__premium_only() && !$fs->is_trial() || 'unlimited' !== $product_import_limit && $linked_sku >= 50 && !$fs->is_paying__premium_only() && $fs->is_trial() ) {
    echo '<div class="wrap m-0">
	<div class="etcpf_page_heading">
	<div class="etcpf_card etcpf_card_sticky etcpf_card_sticky--header">
	<div class="banner-info-price">
	<div class="banner-content">
		<span>Etsy Sync: Your Linked SKU Limit has been reached. Please <a href="admin.php?page=etsy-export-feed-configure-pricing">upgrade to Premium version </a>for unlimited syncing of your inventory between WooCommerce and Etsy!
		</span>
	</div>
	</div>
	</div>
	</div>
</div>';
}
$product_imported_to_woocommerce_count = get_option( 'etcpf_imported_to_woocommerce' );
if ( 'unlimited' !== $product_import_limit && $product_imported_to_woocommerce_count >= 20 && !$fs->is_paying__premium_only() && !$fs->is_trial() || 'unlimited' !== $product_import_limit && $product_imported_to_woocommerce_count >= 50 && !$fs->is_paying__premium_only() && $fs->is_trial() ) {
    echo '<div class="wrap m-0">
	<div class="etcpf_page_heading">
	<div class="etcpf_card etcpf_card_sticky etcpf_card_sticky--header">
	<div class="banner-info-price">
	<div class="banner-content">
		<span>Etsy Sync: Your WooCommerce Product Import Limit have been reached. Please <a href="admin.php?page=etsy-export-feed-configure-pricing">upgrade to Premium version </a>for unlimited import of your Etsy product to WooCommerce!</span>
	</div>
	</div>
	</div>
	</div>
</div>';
}
// Fetch, prepare, sort, and filter our data...
$testListTable->etcpf_prepare_items();
$iconurl = plugins_url( '../../images/exf-sm-logo.png', __FILE__ );
$msg = 'Your uploaded listings are shown below';
if ( isset( $_REQUEST['msg'] ) ) {
    $msg = sanitize_text_field( wp_unslash( $_REQUEST['msg'] ) );
    switch ( $_REQUEST['msg'] ) {
        case 'a':
            $msg = 'Products are uploaded. Please check you shop in Etsy.';
            break;
        case 'b':
            $msg = 'Products failed to upload. Please check the listing below to see the errors.';
            break;
        case 'd':
            $msg = 'Product are deleted successfully but not from Etsy Store.';
            break;
        case 'de':
            $msg = 'Product are deleted successfully as well from Etsy Store.';
            break;
        case 'e':
            $msg = ( isset( $_REQUEST['title'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['title'] ) ) : '' . ' is now active in your Etsy shop' );
            break;
        case 'f':
            $msg = ( isset( $_REQUEST['title'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['title'] ) ) : '' . ' is now inactive in your Etsy shop' );
            break;
        case 'g':
            $msg = 'Listings are now active in Etsy shop.';
            break;
        case 'u':
            $msg = 'Selected Variation uploaded successfully.';
            break;
        case 'l':
            $msg = 'Product Upload limit Exceeded. Please update you license.';
        case 'np':
            $msg = 'No Product Selected, for update.';
            break;
        default:
            $msg = $msg;
    }
}
?>

<div class="wrap m-0">
	<div class='etcpf_page_heading'>
	<div class="etcpf_card etcpf_card_sticky etcpf_card_sticky--header">
		<div class="etcpf_card_body" id="faq-header">
				<div class="etcpf_logo_wrapper">
					<a target="_blank" href="https://dpl.company/woocommerce-etsy-integration/">
						<img class="exf-logo-style" src='<?php 
echo esc_url( $iconurl );
?>' alt="shopping cart logo">
					</a>
				</div>
				<div class="etcpf_links_wrapper">
					<button type="button" class="btn btn-outline-primary btn-sm" onclick="window.open('<?php 
echo esc_url( 'https://exportfeed.helpscoutdocs.com/collection/536-woocommerce-etsy-integration/' );
?>', '_blank');">
						<?php 
echo esc_html__( 'FAQ', 'etsy-exportfeed-strings' );
?>
					</button>
					<button type="button" class="btn btn-outline-primary btn-sm" onclick="window.open('<?php 
echo esc_url( 'https://www.exportfeed.com/contact/' );
?>', '_blank');">
						<?php 
echo esc_html__( 'Contact Support', 'etsy-exportfeed-strings' );
?>
					</button>
				</div>
			</div>
		</div>
		<div class='etcpf_page_heading etcpf_page_heading_withButton'>
			<!-- Main flex container for Upload Etsy button and Sync button -->
			<div class="header-flex" style="display: flex; justify-content: space-between; align-items: center;">

				<!-- Left side: All Etsy Products heading and Upload button -->
				<div class="upload-etsy-button" style="display: flex; align-items: center;">
					<h3 style="margin-bottom: 0; margin-right: 15px;">All Etsy Products</h3> <!-- Adjusted margin-right for space -->
					<div class="btn-wrapper">
						<a class="btn btn-primary btn-sm" href="admin.php?page=etsy-export-feed-manage&task=custom&feedType=1">Upload Products to Etsy</a>
					</div>
				</div>

				<!-- Right side: Sync Etsy Products button -->
				<div class="test2">
					<input type="button" onclick="etcpf_doReverseSync('false', 'manual')" value="Sync Etsy Products" id="showspin" class="btn btn-outline-primary btn-sm">
				</div>

			</div> <!-- End of flex container -->
		</div>

		<div style="display: none;" id="ajax-loader-cat-import">
			<div class="loader-animation">Product Sync In Progress...</div>
			<div id="loader-text"></div>
			<div id="results"></div>
		</div>
		<div style="display: none;" id="ajax-loader-cat-import-woocommerce-import">
			<div class="loader-animation">Product Import In Progress...</div>
			<div id="success-import"></div>
			<div id="results-import"></div>
			<div id="import-close-button"></div>

		</div>
		<div id="banner-container" style="display: none;">
			<button id="import-link" type="button" class="button button-secondary" style="border-radius: 8px;" onclick="importSelectedToWooCommerce(); return false;">
				<span class="dashicons dashicons-upload"></span> Import to WooCommerce (<span id="import-count">0</span>)
			</button>

			<button id="delete-link" type="button" class="button button-secondary" onclick='
				if (confirm("Are you sure you want to delete this item from Etsy?")) {
					deleteSelectedFromEtsy();
				}
				return false;
			' style="display: none;">
				<span class="dashicons dashicons-trash"></span>Delete from Etsy (<span id="delete-count">0</span>)
			</button>
		</div>

		<div style="display: none;" id="ajax-loader-cat-woo"></div>
		<div style="display: none;" id="ajax-loader-cat-variation">
			<div class="loader-animation">Displaying Variations...</div>
			<div id="loader-text"></div>
		</div>
		<div id="import-progress-bar" style="display:none;">
			<div id="import-progress" style="width: 0%; height: 30px; background-color: #4caf50;"></div>
		</div>
		<div style="display: none;" id="ajax-loader-cat-import-woocommerce">
			<div class="loader-animation">Importing to WooCommerce...</div>
			<div id="loader-text"></div>
		</div>
		<div style="display: none;" id="ajax-loader-cat-delete-woocommerce">
			<div class="loader-animation">Deleting From Etsy...</div>
			<div id="loader-text"></div>
		</div>
		<div style="display: none;" id="ajax-loader-cat-import-woocommerce-delete">
			<div class="loader-animation">Deleting from WooCommerce...</div>
			<div id="loader-text"></div>
		</div>
		<div class="banner-info">
			<div class="banner-content">
				<span>These are your products from Etsy.</span>
			</div>
		</div>
		<?php 
$testListTable->etcpf_add_tabs();
// Add tabs here
?>

		<form id="etcpf-uploaded-product-filter-imported_etsy" method="get">
			<input type="hidden" name="page" value="<?php 
echo ( isset( $_REQUEST['page'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) : '' );
?>" />
			<input type="hidden" name="tab" value="<?php 
echo ( isset( $_REQUEST['tab'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['tab'] ) ) ) : 'imported_etsy' );
?>" />

			<?php 
// Determine the active tab.
$current_tab = ( isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'imported_etsy' );
// Display the current table based on the active tab.
$testListTable->etcpf_render_table( $current_tab );
?>

		</form>
</div>

<script type="text/javascript">
	jQuery(document).ready(function () {
		sessionStorage.setItem('etcpf_authorized', 'false');
		jQuery('a.activate_in_etsy').click(function (e) {
			var activation = confirm('Do you want this item to be active in you Etsy Shop?');
			if (!activation) {
				e.preventDefault();
				return;
			}

		});
	});
</script>
