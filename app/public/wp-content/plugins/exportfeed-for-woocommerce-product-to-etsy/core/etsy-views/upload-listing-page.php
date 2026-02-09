<?php
if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return;
}
// Create an instance of our package class...
$test_list_table = new ETCPF_Product_Uploaded();
$etsy_client     = new ETCPF_Etsy();
// Fetch, prepare, sort, and filter our data...
$test_list_table->etcpf_prepare_items();
$iconurl         = plugins_url( '../../images/exf-sm-logo.png', __FILE__ );
$msg             = 'Your uploaded listings are shown below';
// $is_disconnected = get_option( 'etcpf_shop_disconnected' );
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
			$msg = isset( $_REQUEST['title'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['title'] ) ) : '' . ' is now active in your Etsy shop';
			break;
		case 'f':
			$msg = isset( $_REQUEST['title'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['title'] ) ) : '' . ' is now inactive in your Etsy shop';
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
						<img class="exf-logo-style" src='<?php echo esc_url( $iconurl ); ?>' alt="shopping cart logo">
					</a>
				</div>
				<div class="etcpf_links_wrapper">
					<button type="button" class="btn btn-outline-primary btn-sm" onclick="window.open('<?php echo esc_url( 'https://exportfeed.helpscoutdocs.com/collection/536-woocommerce-etsy-integration/' ); ?>', '_blank');">
						<?php echo esc_html__( 'FAQ', 'etsy-exportfeed-strings' ); ?>
					</button>
					<button type="button" class="btn btn-outline-primary btn-sm" onclick="window.open('<?php echo esc_url( 'https://www.exportfeed.com/contact/' ); ?>', '_blank');">
						<?php echo esc_html__( 'Contact Support', 'etsy-exportfeed-strings' ); ?>
					</button>
				</div>
			</div>
		</div>
		<div class='etcpf_page_heading etcpf_page_heading_withButton'>
			<h3 style="margin: 0 20px 0 0;" >
				<?php
					esc_html_e( 'Etsy Listings Detail', 'etsy-exportfeed-strings' );
					$url = admin_url( 'admin.php?page=etsy-export-feed-manage&task=upload' );
				?>
			</h3>
			<div class="btn-wrapper">
				 <input type="button" onclick="etcpf_doReverseSync('false', 'manual')" value="Sync Etsy Products" id="showspin" class="btn btn-primary btn-sm" />
				</div>
			</div>
			<div style="display: none;" id="ajax-loader-cat-import">
				<div class="loader-animation">Product Sync In Progress...</div>
				<div id="loader-text"></div>
			</div>
		</div>
		<div class="banner-info">
			<div class="banner-content">
				<span>These are your Etsy Products.</span>
			</div>
		</div>
		<?php $test_list_table->etcpf_add_tabs(); // Add tabs here. ?>

		<form id="etcpf-uploaded-product-filter" method="get">
			<input type="hidden" name="page" value="<?php echo isset( $_REQUEST['page'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) : ''; ?>" />
			<input type="hidden" name="tab" value="<?php echo isset( $_REQUEST['tab'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['tab'] ) ) ) : ''; ?>" />

			<?php
			// Determine the active tab.
			$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'uploaded_listings';

			// Display the current table based on the active tab.
			$test_list_table->etcpf_render_table( $current_tab );
			?>

		</form>

</div>

<script type="text/javascript">
	jQuery(document).ready(function () {
		jQuery('a.activate_in_etsy').click(function (e) {
			var activation = confirm('Do you want this item to be active in you Etsy Shop?');
			if (!activation) {
				e.preventDefault();
				return;
			}

		});
	});
</script>
