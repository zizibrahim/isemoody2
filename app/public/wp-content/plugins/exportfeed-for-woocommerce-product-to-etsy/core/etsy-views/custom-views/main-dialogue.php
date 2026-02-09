<?php
// $file= dirname(__FILE__).'/../../classes/dialogbasefeed.php';
// if(file_exists($includes = realpath($file))){
// include_once $includes;
// $forattributes = new ETCPF_PBaseFeedDialog();
// }else{
// die('file doesnot exist!');
// }
?>
<style type="text/css">
	.dropdown {
		clear: both;
		margin-top: 10px;
		line-height: 25px;
		display: block;
	}

	.dropdown button {
		background-color: #e9ecef;
		color: #333;
		padding: 10px;
		width: 100%;
		font-size: 16px;
		border: none;
		display: block;
		/* background-clip: padding-box; */
		border-radius: 5px;
		cursor: pointer;
	}

	.dropdown-content {
		display: none;
		position: absolute;
		background-color: #f9f9f9;
		min-width: 160px;
		max-height: 200px;
		/* Adjust as needed */
		overflow-y: auto;
		padding: 10px;
		background-clip: padding-box;
		border: 1px solid #ddd;
		border-radius: 5px;
		width: 97%;
		z-index: 1;
	}

	.checkbox-item {
		display: block;
		padding: 10px;
	}

	/* .dropdown button:hover {
	background-color: #3e8e41;
} */

	.show {
		display: block;
	}

	.selected-items {
		display: inline-block;
		margin-left: 10px;
		/* Adjust as needed */
	}

	.selected-items div {
		display: inline-block;
		margin-right: 5px;
		/* Adjust as needed */
	}

	.progress {
		display: block;
		text-align: center;
		width: 0;
		height: 3px;
		background: red;
		transition: width .3s;
	}

	.progress.hide {
		opacity: 0;
		transition: opacity 1.3s;
	}

	h2.hndle {
		font-size: 18px;
	}

	.show {
		display: block !important;
	}

	.message {
		display: block !important;
	}

	.banner-info {
		background-color: #D5EBFF;
		/* Light blue background color */
		border-radius: 0.25rem;
		/* Rounded corners */
		padding: 1rem;
		/* Padding around content */
		margin-bottom: 1rem;
		/* Bottom margin */
		box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
		/* Shadow effect */
	}

	.banner-content {
		display: flex;
		justify-content: space-between;
		align-items: center;
	}

	.banner-content em {
		color: #000000;
		/* Dark blue text color */
		margin-right: 1rem;
		/* Right margin for spacing */
	}

	.banner-content a {
		color: #3182ce;
		/* Dark blue link color */
		text-decoration: none;
		/* Remove underline */
	}
	.searchrow{
		display: grid;
		width: 100%;
		align-items: center;
		justify-content: space-between;
		grid-template-columns: 3fr 1fr;
	}
	.filters-container {
		margin-bottom: 16px; /* Space between filters and action buttons */
	}

	.col-skukey, .col-catagory {
		margin-bottom: 12px; /* Space between individual filters */
	}

	.actions-container {
		display: flex;
		justify-content: end;
		margin-right: 16px;
		/* grid-template-columns: auto auto auto; */
		margin-top: 0;
	}

	.search-product-header {
		margin-top: 0; /* Space between search button and reset button */
	}

	.button-primary {
		margin-right: 12px; /* Space between search and reset buttons */
	}
		/* Space between the filters */
	.filters-container > div {
		margin-bottom: 16px; /* Adjust as needed for desired spacing */
	}

	/* Additional spacing for the last filter to avoid extra space at the bottom */
	.filters-container > div:last-child {
		margin-bottom: 0;
	}

	.filters-container{
		display: grid;
		grid-gap: 10px;
		padding: 12px 0 0 8px;
		margin-bottom: 0;
		grid-template-columns: auto auto auto;
	}

	/* Optional: Adjust the width and positioning if needed */
	.col-skukey, .col-catagory {
		width: 100%;
	}

	/* Optional: Add some padding or border for better visual separation */
	.col-skukey input,
	.col-catagory select {
		padding: 5px;
		border: 1px solid #ddd;
		border-radius: 4px;
	}

	.banner-content a:hover {
		color: #2c5282;
		/* Darker blue color on hover */
		text-decoration: underline;
		/* Underline on hover */
	}
</style>
<?php
$etsy_feedDetails = new ETCPF_Etsy();
$feedDetailsFirst = $etsy_feedDetails->getFeedDetail();
global $wpdb;
$table    = $wpdb->prefix . 'etcpf_profiles';
$profiles = $wpdb->get_results( "SELECT * FROM $table" );
if ( isset( $feedDetailsFirst->variation_upload_profile ) && $feedDetailsFirst !== null ) {
	if ( $feedDetailsFirst->variation_upload_profile && intval( $feedDetailsFirst->variation_upload_profile ) > 0 ) {
		$currentProfile = $wpdb->get_row( "SELECT * FROM $table WHERE  id={intval($feedDetailsFirst->variation_upload_profile)}" );
		$preptable      = $wpdb->prefix . 'etcpf_variationupload_preparation';
		$variationData  = $wpdb->get_results( "SELECT * FROM $preptable WHERE profile_id={$feedDetailsFirst->variation_upload_profile}", 'ARRAY_A' );
		if ( $variationData && count( $variationData ) === 0 ) {
			$variationDeleted = true;
		} else {
			$variationDeleted = false;
		}
		$onlyVariationAttributes = array_column( $variationData, 'variation_attribute' );
		$prefix                  = array_column( $variationData, 'prefix' );
		$suffix                  = array_column( $variationData, 'suffix' );
	} else {
		$variationData = false;
	}
}
// Check for production partner as per the settings.
$who_made_it              = etcpf_get_etsy_settings( 'who_made_it' );
$when_made                = etcpf_get_etsy_settings( 'when_made' );
$if_finished              = etcpf_get_etsy_settings( 'is_supply' );
$when_made_array          = array( 'made_to_order', '2020_2025', '2010_2019', '2005_2009' );
$check_when_made          = in_array( $when_made, $when_made_array );
$production_partner_table = $wpdb->prefix . 'etcpf_production_partner';
$sql_production_partner   = "SELECT * FROM $production_partner_table";
$results                  = $wpdb->get_results( $sql_production_partner );
if ( $results ) {
	$data_present = true;
} else {
	$data_present = false;
}
if ( $check_when_made && $if_finished == 0 && $who_made_it === 'someone_else' ) {
	$show_production_partner = true;
} else {
	$show_production_partner = false;
}
?>
<div class="wrap">

	<?php etcpf_info(); ?>

	<?php
	$url         = admin_url( 'admin.php?page=etsy-export-feed-manage&task=upload' );
	$manage_url  = admin_url( 'admin.php?page=etsy-export-feed-manage' );
	$contact_url = admin_url( 'admin.php?page=etsy-export-feed-admin-contact' );

	// Main flex container
	echo "<div class='etcpf_page_heading etcpf_page_heading_withButton' style='display: flex; justify-content: space-between; align-items: center;'>";

	// Left section: Heading and Upload Button
	echo '<div style="display: flex; align-items: center;">';
	echo '<h3 style="margin-right: 15px;">Create New Etsy Listings</h3>';
	echo '<div class="btn-wrapper">';
	echo '<input type="button" class="btn btn-primary btn-sm" onclick="document.location=\'' .
		esc_url( $url ) .
		'\';" value="' .
		esc_html__( 'Upload Products in Bulk', 'etsy-exportfeed-strings' ) .
		'" />';
	echo '</div>';
	echo '</div>'; // End of left section

	// Right section: Manage Product Listings link
	echo '<div class="btn-wrapper">';
	echo '<a href="' . esc_url( $manage_url ) . '">Manage Product Listings</a>';
	echo '</div>';

	echo '</div>'; // End of main flex container
	?>
	<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2" style="margin-top: 5px;">
			<div id="postbox-container-3">
				<div class="postbox">
					<div style="margin-bottom: 10px;">
						<!-- <div class="select-merchant" style="margin: 8px;
							clear: both;">
							<h5>Select Feed Type</h5>
							<select id="selectFeedType" class="form-control" onchange="etcpf_doGoogleFeed(this.value);">
								<option value="Etsy">Etsy Sync</option>
								<option value="Productlistraw">Product List Plain Text Export</option>
							</select>
						</div> -->
						<?php
						define( 'ETCPF_IMAGE_PATH', plugins_url( '/', __FILE__ ) . '../../../images/' );
						if ( ! isset( $data['registrationData']->valid ) && $data['registrationData']->valid != true ) {
							$style = 'style="display: flex; vertical-align: middle; flex:auto"';
							?>

						<div class="etcpf_alert etcpf_alert_info etcpf_alert_bordered">
							<div <?php echo esc_html( $style ); ?> class="row gx-3 gy-2">
								<label for="edtLicenseKey" class="col-sm-auto col-form-label">License:</label>
								<div class="col-md-4 col-sm-8">
									<input class="form-control" type="text" name="license_key" id="edtLicenseKey"
										value="" placeholder="Enter full license key" />
									<p class="description">Click here to get the license key <a
											href="http://shop.exportfeed.com/cart.php?gid=8" target="_blank"> License
											key</a>.</p>
								</div>
								<div class="col-sm-auto">
									<input class="btn btn-primary btn-sm-block" type="submit" value="Save Key"
										title="Enter license key.License key field will disappear if it is valid one after you reload the page."
										id="submit" name="submit"
										onclick="etetcpf_submitLicenseKey('etetcpf_licensekey');">
								</div>
							</div>
						</div>
					</div>

					<?php } ?>
                    

				<div class="clear"></div>
				<div class="banner-info">
					<div class="banner-content">
						<span>Your WooCommerce products must be active to be available in our plugin for upload.<a href='https://exportfeed.helpscoutdocs.com/category/545-product-upload' target="_blank">How to upload product to Etsy?</a></span>
					</div>
				</div>
				<div class="postbox" id="jstincse">
						<div class="inside export-target">
							<div id="custom-feed-div-kmpxr" style="">
								<div class="etcpf-custom_feed_generation" id="etcpf-custom_feed_generation"
									style="display: block;">
									<!-- Filters Container -->
									<div class="filters-container">
										<div class="col-skukey forminp" style="position:relative;">
											<input type="search" id="etcpf_sku_filter" name="etcpf_sku_filter"
												placeholder="Search feed by SKU, Title"
												style="width:100%; height: 30px;">
												<div style="display: none;" id="search-loader"><span id="gif-message-span"></span></div>
											<div class="etcpf-suggestion-box" style="display: none;"></div>
										</div>
										<div class="col-catagory" id="etcpf_localcategory_list">
											<select name="etcpf_localcategories_filter" id="etcpf_locacategories_filter" style="width: 100%">
												<option value="" selected="selected">Select a category</option>
												<?php foreach ( $data['product_cat_data'] as $key => $main_cat ) { ?>
												<option value="<?php echo esc_attr( $main_cat->term_id ); ?>"><?php echo esc_html( $main_cat->name ) . ' (' . esc_html( $main_cat->count ) . ')'; ?>
												</option>
													<?php
													if ( isset( $main_cat->children ) ) {
														foreach ( $main_cat->children as $child ) {
															?>
												<option value="<?php echo esc_attr( $child->term_id ); ?>">
													&nbsp;&nbsp; <?php echo esc_html( $child->name ) . ' (' . esc_html( $child->count ) . ')'; ?></option>
															<?php
															if ( isset( $child->children ) ) {
																foreach ( $child->children as $secondchild ) {
																	?>
												<option value="<?php echo esc_attr( $secondchild->term_id ); ?>">
													&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <?php echo esc_html( $secondchild->name ) . ' (' . esc_html( $secondchild->count ) . ')'; ?></option>
																	<?php
																}
															}
														}
													}
												}
												?>
											</select>
										</div>
										<div class="actions-container">
											<table>
												<tr>
													<th id="show-more" colspan="4" style="text-align:right">
														<div class="etsynav-pages">
															<span class="pagination-links">
																<a id="prev-cbx-angle-custom-feed"
																	class="next-page etcpf_load_more_pagination"
																	disabled href="javascript:void(0);"
																	class="etsynav-pages-navspan" id=""
																	onclick="etcpf_searchProduct('prev',true)"><span
																		class="next-page button"
																		aria-hidden="true">‹</span></a>
																<span class="paging-input"><label
																		for="current-page-selector"
																		class="screen-reader-text">Current
																		Page</label><input class="current-page"
																		id="current-page-selector" type="text"
																		name="paged" value="1" size="1"
																		aria-describedby="table-paging" style="width:32px;" disabled><span
																		class="tablenav-paging-text"> of <span
																			class="total-pages"><?php echo esc_html( $data['products_data']['pages'] ); ?></span></span></span>
																<a class="next-page etcpf_load_more_pagination"
																	href="javascript:void(0);"
																	class="etsynav-pages-navspan"
																	id="next-cbx-angle-custom-feed"
																	onclick="etcpf_searchProduct('next',true)"><span
																		class="screen-reader-text">Next
																		page</span><span aria-hidden="true"
																		class="next-page button">›</span></a>
															</span>
															<input type="hidden" id="etcpf_page_hidden_page_item"
																value="0">
														</div>
													</th>
												</tr>
											</table>
										</div>
									</div>
									<form name="etcpf-custom_feed" id="etcpf-custom-feed-form" method="POST">
											<div class="form-search" style="margin-bottom:16px; width: 100%;">
											<div class="searchrow">
											</div>
										</div>
										<table class="form-table" style="table-layout:fixed;">
											<thead>
												<tr style="background-color: #f6f6f6;" valign="top">
													<th id="cb" class="manage-column column-cb check-column"
														style="width:2%;"><input type="checkbox"
															id="etcpf_select_all_checkbox"
															onclick="etcpf_selectAllProducts(this);"></th>
													<th style="width:40px;">&nbsp;</th>
													<th style="width:5%;">Image</th>
													<th style="width:30%;">Title</th>
													<th style="width:10%;">SKU</th>
													<th style="width:7%;">Stock</th>
													<th style="width:7%;">Price</th>
													<th style="width:25%;">Categories</th>
													<th style="width:10%;">View On</th>
												</tr>
											</thead>

											<tbody id="etcpf-the-list" class="etcpf-table-sortable">
												<?php
												$sn = 0;
												if ( is_array( $data['products_data']['products'] ) && count( $data['products_data']['products'] ) ) {
													foreach ( $data['products_data']['products'] as $products_datum ) {
														$metavalues = $this->getMetavalueByProductID( $products_datum->ID );
														$childrens  = $this->getProductChildren( $products_datum->ID );
														$catString  = '';
														$catSlug    = '';

														try {
															foreach ( get_the_terms( $products_datum->ID, 'product_cat' ) as $key => $cat ) {
																if ( strlen( $catString ) > 3 ) {
																	$catString .= ',' . $cat->name;
																} else {
																	$catString .= $cat->name;
																}
															}
														} catch ( ErrorException $e ) {
															$catString = 'N/A';
														}
														try {
															foreach ( get_the_terms( $products_datum->ID, 'product_cat' ) as $key => $cat ) {
																if ( strlen( $catSlug ) > 3 ) {
																	$catSlug .= '-' . $cat->term_taxonomy_id;
																} else {
																	$catSlug .= $cat->term_taxonomy_id;
																}
															}
														} catch ( ErrorException $e ) {
															$catSlug = 'N/A';
														}

														++$sn;
														$childclass  = 'childof-' . $products_datum->ID;
														$parentclass = 'parent-' . $products_datum->ID;
														if ( $data['previousData'] != null ) {
															if ( array_key_exists( $products_datum->ID, $data['previousData'] ) ) {
																$selected     = 'checked';
																$checkedClass = 'checked-fcked-class-bg';
															} else {
																$selected     = '';
																$checkedClass = '';
															}
														} else {
															$selected     = '';
															$checkedClass = '';
														}

														if ( $sn % 2 == 0 ) {
															$class = 'even-striped';
														} else {
															$class = 'odd-striped';
														}
														?>
												<tr class="column-cb check-column <?php echo esc_html( $class ) . ' ' . esc_html( $parentclass ) . ' ' . esc_html( $checkedClass ); ?> parent-tr "
													data-cat_slugs="<?php echo esc_html( $catSlug ); ?>"
													data-cat_name="<?php echo esc_html( $catString ); ?>"
													data-parent-id="<?php echo esc_attr( $products_datum->ID ); ?>"
													style="border-top: 1px solid #ede4e4;">
													<td scope="row" class="check-column"
														style="text-align:center;"><input
															data-child="<?php echo esc_html( $childclass ); ?>"
															class="parent-product-checkbox" type="checkbox"
															<?php echo esc_html( $selected ); ?> value="<?php echo esc_html( $products_datum->ID ); ?>">
													</td>
															<?php
																// Assuming $products_datum->ID contains the product ID
																$product_id = $products_datum->ID;

																// Get the product object
																$product = wc_get_product( $product_id );

																// Check if the product is a variation
															if ( $product && $product->is_type( 'variable' ) ) {
																// Display the image if it is a variation
																?>
													<td>
														<img src="<?php echo esc_url( ETCPF_URL . 'images/down-1.png' ); ?>"
															alt="Toggle"
															style="cursor: pointer;"
															class="dropdown-icon"
															data-parent-id="<?php echo esc_attr( $product_id ); ?>" />
													</td>
																	<?php
															} else {
																// Display a non-breaking space if it's not a variation
																?>
																	<td> &nbsp;</td>
																<?php
															}
															?>
														<?php
														// Assuming $products_datum->ID contains the product ID
														$products_id = $products_datum->ID;

														// Get the product object
														$product = wc_get_product( $products_id );

														// Get the product image URL
														$product_image_id  = $product ? $product->get_image_id() : '';
														$product_image_url = $product_image_id ? wp_get_attachment_image_url( $product_image_id, 'thumbnail' ) : '';

														// Display the product image
														?>
													<td>
														<?php if ( $product_image_url ) : ?>
															<img src="<?php echo esc_url( $product_image_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" class="product-image" />
														<?php else : ?>
															<img src="<?php echo esc_url( 'https://marketplace.exportfeed.com/no-image.jpg' ); ?>" alt="Default Image" class="product-image" />
														<?php endif; ?>
													</td>
													<td class="index">
														<?php
														$title = strlen( $products_datum->post_title ) > 40 ? substr( $products_datum->post_title, 0, 100 ) . '...' : $products_datum->post_title;
														echo wp_kses( $title, etcpf_kses_criteria() );
														?>
													</td>
													<td class="index">
														<?php
														// echo $metavalues['_sku'][0];
														$sku = isset( $metavalues['_sku'] ) ? ( isset( $metavalues['_sku'][0] ) ? $metavalues['_sku'][0] : '–' ) : '–';
														echo esc_html( $sku );
														?>
													</td>
													<td>
														<?php
														$product_details = wc_get_product( $products_datum->ID );
														if ( $product_details->get_stock_quantity() > 0 ) {
															$quantity = $product_details->get_stock_quantity();
															echo ( " <span style='color:green;'>In Stock</span> ($quantity)" );
														} elseif ( $product_details->is_in_stock() ) {
															echo "<span style='color:green;'>In Stock</span>";
														}
														?>
													</td>
													<td>
														<?php
															$product_details = wc_get_product( $products_datum->ID );
															$price           = $product_details->get_price();
															$get_currency_code = get_woocommerce_currency();
															$get_currency      = get_woocommerce_currency_symbol( $get_currency_code );
														$sprice = isset( $metavalues['_sale_price'] ) ? ( isset( $metavalues['_sale_price'][0] ) ? $metavalues['_sale_price'][0] : '–' ) : '–';
														echo esc_html( $get_currency . $price );
														?>
													</td>
													<td class="index"><?php echo wp_kses( $catString, etcpf_kses_criteria() ); ?></td>
													<td>
														<?php
															global $wpdb;
															$edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $products_datum->ID ) );
															$option_val = get_option( 'etcpf_etsy_shops' );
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
															$listing_table = $wpdb->prefix . 'etcpf_listings';

															$sql = $wpdb->prepare(
																"SELECT listing_id FROM $listing_table WHERE item_id = %d",
																$products_datum->ID
															);

															// Execute the query and get the result
															$listing_id = $wpdb->get_var($sql);

															echo '<div class="etsy-container" style="position:relative; z-index: 1;">';

															// Always include "View on WooCommerce"
															echo '<a href="' . esc_url( $edit_post_link ) . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on WooCommerce</a>';

															// Display "View on Etsy" if listing_id is present
															if ($listing_id) {
																echo '<span style="margin: 0 0.3em;"></span>';
																echo '<a href="https://www.etsy.com/your/shops/' . esc_attr( $shop_name ) . '/listing-editor/edit/' . esc_attr( $listing_id ) . '" target="_blank" class="view-on-etsy" style="z-index: 2;">View on Etsy</a>';
															}
															echo '<span style="margin: 0 0.3em;"></span>';
															echo '</div>';
														?>
													</td>
												</tr>
												<?php
												// Render child rows if available
												if ( is_array( $childrens ) && count( $childrens ) > 0 ) {
													foreach ( $childrens as $value ) {
														$childselected = ( $data['previousData'] != null && array_key_exists( $products_datum->ID, $data['previousData'] ) && in_array( $value->ID, $data['previousData'][ $products_datum->ID ]['child']['ids'] ) ) ? 'checked' : '';
														$chilcheckedClass = ( $data['previousData'] != null && array_key_exists( $products_datum->ID, $data['previousData'] ) && in_array( $value->ID, $data['previousData'][ $products_datum->ID ]['child']['ids'] ) ) ? 'checked-fcked-class-bg' : '';

														// Get child product metadata
														$childmetavalues = $this->getMetavalueByProductID( $value->ID );
														$product = wc_get_product( $value->ID );
														$product_image_id  = $product ? $product->get_image_id() : '';
														$product_image_url = $product_image_id ? wp_get_attachment_image_url( $product_image_id, 'thumbnail' ) : '';
														$child_class = 'child-tr ' . esc_html( $class ) . ' ' . esc_html( $childclass ) . ' ' . esc_html( $chilcheckedClass );
														?>

														<tr class="<?php echo esc_html( $child_class ); ?>" data-parent-id="<?php echo esc_attr( $products_datum->ID ); ?>" style="display: none;">
															<td></td>
															<td scope="row" class="check-column" style="text-align:center; width:40px;">
																<input style="display: none;" data-parent="<?php echo esc_html( $parentclass ); ?>" class="child-product-checkbox" type="checkbox" <?php echo esc_html( $childselected ); ?> value="<?php echo esc_html( $value->ID ); ?>">
															</td>
																<td style="display:flex; justify-content: space-between;">
																	<?php if ( $product_image_url ) : ?>
																		<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
																		<img src="<?php echo esc_url( $product_image_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" class="product-image" style="max-width:48px;" />
																	<?php else : ?>
																		<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
																		<img src="<?php echo esc_url( 'https://marketplace.exportfeed.com/no-image.jpg' ); ?>" alt="Default Image" class="product-image" />
																	<?php endif; ?>
																</td>
																<td class="index"><?php echo wp_kses( $value->post_excerpt, etcpf_kses_criteria() ); ?>
																<td class="index">
																	<?php 
																		$sku = $product->get_sku(); // Get the SKU value first
																		echo esc_html( $sku ? $sku : '–' ); 
																	?>
																</td>

															<td>
																<?php
																$child_stock_quantity = $product ? $product->get_stock_quantity() : 0;
																if ( $child_stock_quantity > 0 ) {
																	echo '<span style="color:green;">In Stock</span> (' . esc_html( $child_stock_quantity ) . ')';
																} elseif ( $product && $product->is_in_stock() ) {
																	echo "<span style='color:green;'>In Stock</span>";
																}
																?>
															</td>
															<td>
																<?php
																$child_price = $product ? $product->get_price() : '';
																$get_currency_code = get_woocommerce_currency();
																$get_currency = get_woocommerce_currency_symbol( $get_currency_code );
																echo esc_html( $get_currency . $child_price );
																?>
															</td>
															<td class="index"><?php echo wp_kses( $catString, etcpf_kses_criteria() ); ?></td>
															<td>
																<div class="etsy-container" style="position:relative; z-index: 1;">
																	<a href="<?php echo esc_url( $edit_post_link ); ?>" target="_blank" class="view-on-woo" style="z-index: 1;">View on WooCommerce</a>
																	<span style="margin: 0 0.3em;"></span>
																</div>
															</td>
														</tr>
														<?php
													}
												}
											}
										}
										?>
									</tbody>

											<tfoot>
												<tr style="background-color: #ededed;">
													<th colspan="5" id="bulk-action" style="">

														<span style="display:none;"> <input type="button"
																id="doaction2" class="button-primary action apply_btn"
																value="Apply" onclick="etcpf_apply_action(this)">
														</span>
														<p style="color:grey;float:left;">Note: Only the product that
															you want
															on your
															feed should be selected.</p>
													</th>

													<th id="show-more" colspan="4" style="text-align:right">
														<div class="etsynav-pages">
															<span class="pagination-links">
																<a id="prev-cbx-angle-custom-feed-1"
																	class="next-page etcpf_load_more_pagination"
																	disabled href="javascript:void(0);"
																	class="etsynav-pages-navspan" id=""
																	onclick="etcpf_searchProduct('prev',true)"><span
																		class="next-page button"
																		aria-hidden="true">‹</span></a>
																<span class="paging-input"><label
																		for="current-page-selector-1"
																		class="screen-reader-text">Current
																		Page</label><input class="current-page"
																		id="current-page-selector-1" type="text"
																		name="paged" value="1" size="1"
																		aria-describedby="table-paging" style="width:32px;" disabled><span
																		class="tablenav-paging-text"> of <span
																			class="total-pages"><?php echo esc_html( $data['products_data']['pages'] ); ?></span></span></span>
																<a class="next-page etcpf_load_more_pagination"
																	href="javascript:void(0);"
																	class="etsynav-pages-navspan"
																	id="next-cbx-angle-custom-feed-1"
																	onclick="etcpf_searchProduct('next',true)"><span
																		class="screen-reader-text">Next
																		page</span><span aria-hidden="true"
																		class="next-page button">›</span></a>
															</span>
															<input type="hidden" id="etcpf_page_hidden_page_item"
																value="0">
														</div>
													</th>
												</tr>
											</tfoot>
										</table>
									</form>


									<div class="feed-here">
										<div class="etcpf-custom-category-mapping">
											<div class="etcpf-custom-category-mapping-loader"></div>
											<table id="etcpf-custom-category-mapping-lists" width="65%"
												cellspacing="0" cellpadding="2">
											</table>
										</div>
										<div class="mb-3" id="etcpf-custom-feed-shipping-template">
											<label for="custom-feed-shipping-template-id" class="form-label">Select
												Shipping Template: </label><br>
											<select id="custom-feed-shipping-template-id">
												<?php
												$etsy               = new ETCPF_Etsy();
												$shipping_templates = $etsy->get_shipping_templates();
												if ( isset( $_GET['id'] ) ) {
													$saved_feed_id = $etsy->get_saved_feed_shipping_template_id( $_GET['id'] );
												}
												foreach ( $shipping_templates as $shipping_template ) {
													?>
												<option value="<?php echo $shipping_template->shipping_template_id; ?>" 
																			<?php
																			if ( isset( $_GET['id'] ) && $saved_feed_id == $shipping_template->shipping_template_id ) {
																				echo 'selected';
																			} elseif ( ! isset( $_GET['id'] ) && $shipping_template->shipping_template_id == get_option( 'etcpf_shipping_template_id' ) ) {
																				echo 'selected';
																			}
																			?>
												>
													<?php echo $shipping_template->title . ' ' . '(' . $shipping_template->profile_type . ')' . ' - ' . $shipping_template->country; ?>
												</option>
												<?php } ?>
											</select>
										</div>
                                        
										<?php
                                            // Check for required token scope
                                            $etsy = new ETCPF_Etsy();
                                            $token_scopes = json_decode($etsy->get_token_scopes(), true);
                                            $has_write_scope = false;
                                            if (isset($token_scopes['scopes']) && is_array($token_scopes['scopes'])) {
                                                $has_write_scope = in_array('shops_w', $token_scopes['scopes']);
                                            }
                                            if (!$has_write_scope) {
                                                echo '<div id="reconnect-shop-warning" class="banner-warning">
                                                        <div class="banner-content">
                                                            <span>Warning: The selected shipping profile needs updated permissions. Please reconnect your Etsy shop first and re-upload your listings.</span>
                                                        </div>
                                                        <button onclick="etcpf_reconnect_shop()" class="button button-primary" style="margin-top: 16px;">
                                                            Reconnect Shop
                                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
                                                        </button>
                                                    </div>';
                                            }
										?>
										<?php if ( $show_production_partner && $data_present ) { ?>
										<div class="mb-3">
											<label for="etsy-category" class="form-label">Select Production Partners : </label>
												<br><span class="field-name">Please select Production Partner you want to assign this product list</span><br>
												<select class="production-basic-multiple" multiple="multiple">
													<?php
													$etsy                 = new ETCPF_Etsy();
													$saved_production_ids = array();
													$production_partners  = $etsy->get_production_partners();
													$saved_production_ids = array();
													if ( isset( $_GET['id'] ) ) {
														$saved_feed_ids = $etsy->get_saved_feed_production_partner( $_GET['id'] );
														$parts          = explode( ',', $saved_feed_ids ); // Split the string by comma
														$integers       = array_map( 'intval', $parts );
														// Converting $saved_feed_ids to an array for easier comparison
														$saved_production_ids = is_array( $integers ) ? $integers : array( $integers );
													}
													foreach ( $production_partners as $production_partner ) {
														?>
													<option value="<?php echo esc_attr( $production_partner->production_partner_id ); ?>" <?php echo in_array( $production_partner->production_partner_id, $saved_production_ids ) ? 'selected' : ''; ?>>
														<?php echo esc_html( $production_partner->partner_name . ' (' . $production_partner->location . ')' ); ?>
													</option>
													<?php } ?>
												</select>
											<div>
												<a href='#'
													onclick='etcpf_updateProductionPartner("fromFeed");'>Fetch
													production partners from Etsy</a>
												<!-- <a href='https://www.etsy.com/your/shops/me/partners' target="_blank">Create production partners in Etsy</a> -->
											</div>
										</div>
										<?php } ?>

										<?php if ( $show_production_partner && ! $data_present ) { ?>
										<div class="mb-3">
											<label for="etsy-category" class="form-label">Select Production Partners :
											</label>
											<div>
												<a href="https://www.etsy.com/your/shops/me/partners" target="_blank"
													id="production-partner-btn" onclick="changeText()">Create
													production partners in Etsy</a>
												<!-- <a href="#" onclick="etcpf_updateProductionPartner('fromFeed');">Fetch production partners from Etsy</a> -->
											</div>
										</div>
										<?php } ?>
                                        <?php
                                            // Separate section for Processing Profiles below Production Partners
                                            $processing_profiles = $etsy->get_processing_profiles_list();
                                            $saved_processing_profile_id = null;
                                            if ( isset( $_GET['id'] ) ) {
                                                $saved_processing_profile_id = $etsy->get_saved_feed_processing_profiles( $_GET['id'] );
                                            }
                                        ?>
                                        <div class="mb-3">
                                            <label for="processing-profile-id" class="form-label">Select Processing Profiles : </label>
                                            <br><span class="field-name">Please select Processing Profile you want to assign this product list</span><br>
                                            <?php if ( is_array( $processing_profiles ) && count( $processing_profiles ) ) { ?>
                                                <select id="processing-profile-id" class="form-control" style="width: 28%;">
                                                    <?php $first = true; foreach ( $processing_profiles as $processing_profile ) { 
                                                        $selected_attr = '';
                                                        if ( ! empty( $saved_processing_profile_id ) && intval( $saved_processing_profile_id ) === intval( $processing_profile->readiness_state_id ) ) {
                                                            $selected_attr = 'selected';
                                                        } elseif ( empty( $saved_processing_profile_id ) && $first ) {
                                                            $selected_attr = 'selected';
                                                        }
                                                        $first = false; ?>
                                                        <option value="<?php echo esc_attr( $processing_profile->readiness_state_id ); ?>" <?php echo $selected_attr; ?>>
                                                            <?php echo esc_html( $processing_profile->readiness_state . ' ('. $processing_profile->processing_days_display_label . ') ' ); ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                            <?php } else { ?>
                                                <div>
                                                    <a href="#" onclick="etcpf_updateProcessingProfiles('fromFeed');">Fetch processing profiles from Etsy</a>
                                                </div>
                                            <?php } ?>
                                        </div>
										<div class="mb-3">
											<label for="variation-profile-id-custom" class="form-label"> Select
												Variation Upload Type:</label><br>
											<select id="variation-profile-id-custom">
												<option 
												<?php
												if ( isset( $feedDetail->variation_upload_type ) && $feedDetail->variation_upload_type === 'multiple' ) {
													echo 'selected';
												}
												?>
												style="margin-top: 0" name="choose"
													value="multiple" id="multipleRadioCustom"> Upload product
													variation as it is in WooCommerce
												</option>
												<option 
												<?php
												$etsy_feedDetails = new ETCPF_Etsy();
												$feedDetail       = $etsy_feedDetails->getFeedDetail();
												if ( isset( $feedDetail->variation_upload_type ) && $feedDetail->variation_upload_type === 'single' ) {
													echo 'selected';
												}
												?>
												style="margin-top: 0" name="choose"
													value="single" id="singleRadioCustom"> Combine product variation
												</option>
											</select>
										</div>
										<div class="banner-info">
											<div class="banner-content">
												<em>Note: Select "Combine product variation" above if you have more than
													2 variations for a product to upload on Etsy.</em>
												<a href="https://exportfeed.helpscoutdocs.com/article/520-variation-profilling-process"
													target="_blank">Learn More</a>
											</div>
										</div>
										<?php
										if ( isset( $profiles ) && is_array( $profiles ) && count( $profiles ) > 0 ) {
											?>
										<div class="draggable_section variation-upload-div col-md-12"
											id="feed-level-variation-profiling-custom" style="display: none;">
											<label for="variation_upload_type">Select the Profile for variation
												upload</label>
											<select name="variation_upload_profile" id="variation-upload-type">
												<option readonly value="0">Select Variation Profile</option>
												<?php foreach ( $profiles as $key => $value ) { ?>
												<option	
													<?php
													if ( isset( $feedDetail->variation_upload_profile ) && intval( $feedDetail->variation_upload_profile ) == $value->id ) {
														echo 'selected';}
													?>
														value="<?php echo esc_attr( $value->id ); ?>"><?php echo esc_html( $value->profile_name ); ?></option>	<?php } ?>
											</select>
												<?php if ( isset( $feedDetail->variation_upload_profile ) && intval( $feedDetail->variation_upload_profile ) > 0 ) { ?>
											<p class="profile-variartion-notice notice is-dismissible notice-info"
												style="display: inline-block; font-weight: 600; padding: 10px 38px 10px 10px;">
													<?php if ( $variationDeleted === true ) { ?>
												It seems the variation you selected earlier has been deleted, please
												either create new or slect another one.
												<button type="button" class="notice-dismiss"><span
														class="screen-reader-text">Dismiss this notice.</span>
												</button>
												<?php } else { ?>
												This variation profile contains following variation attributes.
												<br> <b>Variation order: [<?php echo esc_html( implode( ',', $onlyVariationAttributes ) ); ?>] </b><br>
												Value format:
														<?php
														$values = '<br>';
														foreach ( $onlyVariationAttributes as $k => $val ) {
															$values .= $prefix[ $k ] . $val . $suffix[ $k ];
															if ( count( $onlyVariationAttributes ) - 1 > $k ) {
																$values .= $currentProfile->attribute_seperator;
															}
														}
														echo wp_kses( '<b>' . $values . '</b>', etcpf_kses_criteria() );
														?>
												<br>Attributes that are not included in this variation profile will be
												discarded while uploading to etsy
												<a target='_blank' href='<?php echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-profiling&action=edit&id=' . $feedDetail->variation_upload_profile ) ); ?>'>View
													Detail</a>
												<?php } ?>
											</p>
											<?php } else { ?>
											<p class="profile-variartion-notice notice is-dismissible notice-info"
												style="display: inline-block; font-weight: 600; padding: 10px 38px 10px 10px;">
												Please Select
												variation profile.</p>
											<?php } ?>
										</div>
											<?php
										} else {
											echo wp_kses( '<p id="no-profile-message-custom" style="padding:20px; display:none;">You have not created any variation profiles for etsy, please click <a href="' . admin_url( 'admin.php?page=etsy-export-feed-profiling&action=add_new' ) . '">add new</a> to create one. Thanks.</p>', etcpf_kses_criteria() );
										}
										?>

										<div class="adv-section">
											<label class="attr-desc label">
												<span class="label">If you need to modify your product feed,
													<a onclick="etcpf_show_advanced_attr(this)">click here to go to
														product feed customization options
														<span class="dashicons dashicons-arrow-down"></span>
													</a>
												</span>
											</label>
											<div class="inside" style="display:none;">
												<p>Product attributes of your Woocommerce are mapped automatically as
													per
													Etsy's requirements. You can manually make changes.
												<p style="color:red"><strong>Note: </strong>Use this section only if
													you are
													pro.
													<a href="http://www.exportfeed.com/documentation/advanced-commands/"
														target="_blank">Learn more</a>.
												</p>
												</p>
												<?php echo wp_kses( $this->attributeMappings(), etcpf_kses_criteria() ); ?>
											</div>
										</div>
										<div id="display-advanced-command-message" style="color:green;">&nbsp;</div>

										<div id="adv-sec-block" style="display: none;">
											<div class="inside advance-sec-block" style="display: none;">
												<div id="cpf_advance_command_default">
													<span id="cpf_advance_command_settings">
														<a href="#cpf_advance_command_desc">
															<input class="button button-primary"
																title="This will open Feed Customization information."
																type="button" id="cpf_feed_config_link_default"
																value=" Show Feed Customization Option"
																onclick="etcpf_toggleGAdvanceCommandSectionDefault(this);">
														</a>
													</span>
													<div id="cpf_advance_section_default" style="display: none;">
														<div class="advanced-section-description"
															id="advanced_section_description_default"
															style="padding-left: 17px;">
															<p>Feed Customization Option grant you more control over
																your
																feeds.
																They
																provide a way to create
																your own attribute, map from non-standard ones or modify
																and
																delete
																feed
																data.</p>
															<ul style="list-style: inherit;">
																<li>
																	<a
																		href="http://www.exportfeed.com/documentation/creating-attributes/#3_Creating_Defaults_using_Advanced_Commands">Creating
																		Default Attributes with Feed Customization
																		Option</a>
																</li>
																<li>
																	<a
																		href="http://www.exportfeed.com/documentation/mapping-attributes/#3_Mapping_from_8216setAttributeDefault8217_Advanced_Commands">Mapping/Remapping
																		with Feed Customization Option</a>
																</li>
																<li>Comprehensive Feed Customization Option can be found
																	here: <a
																		title="mapping attributes - advanced commands"
																		href="http://docs.shoppingcartproductfeed.com/AttributeMappingv3.1.pdf"
																		target="_blank">More Advanced Commands</a> –
																	*PDF
																</li>
															</ul>
														</div>
														<div>
															<label class="un_collapse_label"
																title="Click to open advance command field to customize your feed"><input
																	class="button button-primary" type="button"
																	id="toggleAdvancedSettingsButtonDefault"
																	onclick="etcpf_toggleGAdvancedDialogDeafult();"
																	value="Open Advance Command Option"></label>
															<label class="un_collapse_label"><input
																	title="This will erase your attribute mappings from the feed."
																	id="erase_mappings_default"
																	onclick="etcpf_googleDoEraseMappings('Etsy')"
																	class="button button-primary" type="button"
																	value="Reset Attribute Mappings"></label>
														</div>
													</div>
													<div class="feed-advanced" id="feed-advanced-default"
														style="display: none;">
														<textarea class="feed-advanced-text" id="feed-advanced-text-default">
													<?php
													if ( get_option( 'Etsy-etsy-merchant-settings' ) ) {
														echo wp_kses( maybe_unserialize( get_option( 'Etsy-etsy-merchant-settings' ) ), etcpf_kses_criteria() );
													}
													?>
														</textarea>
														<input class="button button-primary" type="button"
															id="bUpdateSettingDefault" name="bUpdateSettingDefault"
															title="Update Setting will update your feed data according to the Feed Customization enterd in Customization section."
															value="Update Settings"
															onclick="etcpf_googleDoUpdateSetting('feed-advanced-text-default', 'cp_advancedFeedSetting-Etsy_custom', <?php echo isset( $feedDetailsFirst ) ? esc_attr( $feedDetailsFirst->id ) : 'null'; ?>); return false;">
														<div id="updateSettingMsg">&nbsp;</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>

							<div class="feed-bottom-row cs-options">
								<span class="label field-name">Name of your product list </span>
								<span class="field-name">Please provide a unique yet identifiable filename for your feed.</span>
								<div class="input-boxes">
									<input type="text" name="feed_filename" id="feed_filename_custom"
											class="text_big"
											value="<?php echo esc_html( $data['filename'] ); ?>"/>
									<label><span
												style="color:red">*</span><span> Use alpha-numeric value for filename.</span></br>
										<span style="color:red">*</span><span> If you use an existing file name, the file will be overwritten.</span></label>
								</div>
								<div class="feed-right-row button-section">
									<?php $update = __get_option('etcpf_db_upgrade_available') == 'true' ? true : false; ?>
									<input
									<?php if ($update) { echo 'disabled'; } ?>
									class="button button-primary button-hero"
									type="button"
									id="upload-to-etsy-button-custom"
									data-provider="Etsy"
									onclick="etcpf_GetcustomFeed(this)"
									value="Next: Upload to Etsy"
									style="line-height:0;height: 35px;padding: 0 20px; margin: 10px auto"/>
									<div id="feed-error-display" style="color:red;margin: 10px;height: 35px;">
										&nbsp;
									</div>
								</div>
								<?php
								if ( $update ) {
									echo "<label><span
											style='color:red'>*</span><span> There's a new database update available for the Etsy plugin. Please upgrade it to enable the feed creation button. Also refresh shipping template to avoid potential issues. </span></br></label>";

									echo '<div>';
									echo "<button class='button' id='etcpf_update_plugin_database' style='margin-top: 10px'>Update Database</button>";
									echo '</div>';
								}
								?>
								<div id="feed-message-display" style="padding-top: 6px;">&nbsp;</div>

							</div>
						</div>

						<div class="clear"></div>
						<div class="clear"></div>
						<div class="clear"></div>

					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php
if ( isset( $_REQUEST['action'] ) && $_REQUEST['action'] == 'edit' ) {
	// Escape double quotes in the selected category keys
	$escapedCategories = array();
	foreach ($data['selectedCategory'] as $key => $value) {
		$escapedKey = str_replace('"', '\"', $key); // Escape double quotes in the key
		$escapedValue = str_replace('"', '\"', $value); // Escape double quotes in the value
		$escapedCategories[$escapedKey] = $escapedValue; // Keep the original value
	}

	$formedData     = array( 'products' => $data['previousData'] );
	$mappedCategory = array( 'categories' => $escapedCategories ); // Use escaped keys
}
?>

<?php if ( $data['previousData'] !== null ) { ?>
	<script type="text/javascript">
		jQuery(document).ready(function() {
			let SelectedProducts = JSON.parse(sessionStorage.getItem('Customfeedselectedproducts'));
			let previousData = '<?php echo json_encode( $formedData ); ?>';
			let previousCategories = '<?php echo json_encode( $mappedCategory ); ?>';
			sessionStorage.setItem('Customfeedselectedproducts', previousData);
			sessionStorage.setItem('Customfeedcategorymap', previousCategories);
			let MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
			let selectedCategories = JSON.parse(sessionStorage.getItem('selectedCategories')) || {}; // Load from sessionStorage
			etcpf_manageHtmlForSelectedCategories(MappedCategories);
			console.log(MappedCategories)
			jQuery('.production-basic-multiple1').each(function () {
				const categoryId = jQuery(this).attr('id');
				if (MappedCategories.categories[categoryId]) {
					jQuery(this).val(MappedCategories.categories[categoryId]).trigger('change');
				}
			});
		})
	</script>
<?php } ?>
<script type="text/javascript">
	jQuery(document).ready(function() {
		jQuery('#prev-cbx-angle-custom-feed').css({
			'pointer-events': 'none',      // Disable clicking
			'cursor': 'not-allowed',       // Show disabled cursor
			'opacity': '0.6',              // Make it appear faded
			'color': '#999',               // Change text color
			'text-decoration': 'none'      // Optionally remove underline
		});
		jQuery('#prev-cbx-angle-custom-feed-1').css({
			'pointer-events': 'none',      // Disable clicking
			'cursor': 'not-allowed',       // Show disabled cursor
			'opacity': '0.6',              // Make it appear faded
			'color': '#999',               // Change text color
			'text-decoration': 'none'      // Optionally remove underline
		});
		/*jQuery(document).on('click',function(){
			jQuery('#prev-cbx-angle-custom-feed').removeAttr('style');
		});*/
	});
</script>
<script>
	const singleRadio = document.getElementById('singleRadioCustom');
	const variationProfileSelectCustom = document.getElementById('variation-profile-id-custom');
	const multipleRadio = document.getElementById('multipleRadioCustom');
	const variationDiv = document.getElementById('feed-level-variation-profiling-custom');
	const noVariationProfileCustom = document.getElementById('no-profile-message-custom');
	const checkValidMessageCustom = document.getElementById('feed-error-display');
	const checkIfAdvancedCommandIsPresentCustomFeed = document.getElementById('feed-advanced-text-default');

	let variationProfileName;
	if (variationDiv) {
		if (variationProfileSelectCustom.value === "single") {
			variationDiv.classList.add('show');
		} else {
			variationDiv.classList.remove('show');
		}
	} else {
		if (variationProfileSelectCustom.value === "single") {
			if (noVariationProfileCustom) {
				noVariationProfileCustom.classList.add('message');
			}
		}
	}
	if (checkIfAdvancedCommandIsPresentCustomFeed.value.trim() !== '') {
		jQuery("#display-advanced-command-message").html("You've used advanced command for this feed! Please update the command and create feed.");
	}
	jQuery(document).ready(function() {
		jQuery('.production-basic-multiple').select2({
			width: '28%',
			placeholder: 'Select Production Partners',
			allowClear: true,
		});
	});
	jQuery(document).ready(function() {
		// Use event delegation for dynamically loaded content.
		jQuery('body').on('click', '.dropdown-icon', function(e) {
			// Prevent the default behavior (page reload).
			e.preventDefault();

			// Get the parent ID from the data attribute.
			var parentID = jQuery(this).data('parent-id');

			// Toggle the visibility of the child rows with the same parent ID.
			jQuery('tr.child-tr[data-parent-id="' + parentID + '"]').toggle();

			// Toggle the dropdown icon image.
			var icon = jQuery(this);
			var currentSrc = icon.attr('src');
			if (currentSrc.includes('down1.png')) {
				icon.attr('src', '<?php echo esc_url( ETCPF_URL . 'images/up1.png' ); ?>');
			} else {
				icon.attr('src', '<?php echo esc_url( ETCPF_URL . 'images/down-1.png' ); ?>');
			}
		});
	});


	variationProfileSelectCustom.addEventListener('change', function() {
		if (variationProfileSelectCustom.value === "single") {
			if (noVariationProfileCustom) {
				noVariationProfileCustom.classList.add('message');
			} else {
				variationDiv.classList.add('show');
			}
		} else {
			if (checkValidMessageCustom) {
				checkValidMessageCustom.style.display = "none";
			}
			if (noVariationProfileCustom) {
				noVariationProfileCustom.classList.remove('message');
			} else {
				variationDiv.classList.remove('show');
			}
		}
	});
	jQuery('#variation-upload-type').on('change', function() {
		variationProfileName = jQuery(this).find('option:selected').text();
		variationProfileName = variationProfileName.trim();
		console.log(variationProfileName)
	});
	jQuery(document).on('change', '#variation-upload-type', function(event) {
		event.preventDefault();
		if (jQuery(this).val() === '0') {
			jQuery('.profile-variartion-notice').html("Please Select Appropriate variation Profile");
			return false;
		}
		etcpf_submit_this_form();
	});
	function changeText() {
		var linkText = document.getElementById("production-partner-btn");
		var newText = document.createElement("span");
		newText.id = "new-production-partner-text"; // Assigning the id
		newText.innerHTML = "If you have added production partner in Etsy, <a href='#' onclick='etcpf_updateProductionPartner(\"fromFeed\");'>Fetch production partners from Etsy</a>";
		linkText.parentNode.replaceChild(newText, linkText);
	}

	let etcpf_submit_this_form = function() {
		let data = {};
		if (singleRadio.selected) {
			data['variation_upload_type'] = "single";
			data['variation_upload_profile'] = variationProfileName;
		} else if (multipleRadio.selected) {
			data['variation_upload_type'] = "multiple";
			data['variation_upload_profile'] = variationProfileName;
		} else {
			data['variation_upload_type'] = "multiple";
			data['variation_upload_profile'] = variationProfileName;
		}
		console.log(data);
		let payload = {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdsinglevariationpreparation,
			security: ETCPF.ETCPF_nonce,
			data: data,
			perform: 'updateProfile',
		};
		etcpf_globalAjax(this, payload, function(error, data) {
			if (error) {
				console.log(error);
			} else {
				console.log(data)
				if (data.variation_type === 'single') {
					if (jQuery("#feed-error-display").text() ==
						"Please select variation profile to proceed") {
						jQuery("#feed-error-display").html("");
					}
					jQuery(".profile-variartion-notice").css({
						'display': 'inline-block'
					});
					jQuery(".profile-variartion-notice").html(
						"This variation profile contains following variation attributes.<br> Variation Order: [" +
						data.variation_data + "] <br>" +
						"Value Format:<br>" + "<b>" + data.variation_result + "</b><br>" +
						" Variation attributes of products that are not included in variation profiles will also be uploaded to etsy <a target='_blank' href='" +
						window.origin +
						"/wp-admin/admin.php?page=etsy-export-feed-setting&task=profiling&action=edit&id=" + data
						.id +
						"'>View Detail</a>"
					);
				}
			}
		});
	}
</script>
 
