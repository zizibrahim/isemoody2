<style>
	.variation-upload-div {
		padding: 20px;
	}

	.variation-upload-div select {
		width: 222px;
	}
	#progress-text {
		display: flex;
		margin-top: 8px;
		padding-left: 7px;
	}

	#upload-success {
		margin-left: 5px;
		margin-top: 2px;
		width: 100%;
	}

	#upload-alert{
		height: 20px;
		margin-right: 10px;
		margin-left: 5px;
	}
	.disabled{
		pointer-events: none !important;
	}

</style>



<div style="display: none;" id="ajax-loader-cat-import">
	<div id="gif-message-span-for-more-than-one-feed"></div>
	<div id="gif-message-span"></div>
</div>

<?php
if ( strlen( $cpf_msg ) > 0 ) :?>
	<div class="update-nag" id="report_msg" style="display:block; "><p><?php echo esc_html( $cpf_msg ); ?></p></div>
	<?php
endif;

if ( ! defined( 'ETCPF_IMAGE_PATH' ) ) {
	define( 'ETCPF_IMAGE_PATH', plugins_url( '/', __FILE__ ) . '../../images/' );
}

/**
 * @INFO : This will be implemented later in accordance with the etsy api criteria
 *
 * $occassion_list = array(
 * 'anniversary',
 * 'anniversary',
 * 'baptism',
 * 'bar_or_bat_mitzvah',
 * 'birthday',
 * 'canada_day',
 * 'chinese_new_year',
 * 'cinco_de_mayo',
 * 'confirmation',
 * 'christmas',
 * 'day_of_the_dead',
 * 'easter',
 * 'eid',
 * 'engagement',
 * 'fathers_day',
 * 'get_well',
 * 'graduation',
 * 'halloween',
 * 'hanukkah',
 * 'housewarming',
 * 'kwanzaa',
 * 'prom',
 * 'july_4th',
 * 'mothers_day',
 * 'new_baby',
 * 'new_years',
 * 'quinceanera',
 * 'retirement',
 * 'st_patricks_day',
 * 'sweet_16',
 * 'sympathy',
 * 'thanksgiving',
 * 'valentines',
 * 'wedding');
 */

?>
<div class="etcpf-upload-block">

	<form id="regForm" action="javascript:void(0);">
		<header>
			<h1>Upload Product Listings</h1>
		</header>
		<section class="etcpf-upload-body">
			<div class="container-etsy-listing">
				<div class="etcpf-feed-details">
					<div>
						<p class="tab">Feed Name: <?php echo esc_html( $cpf_feedDetail->filename ); ?> </p>
						<p class="tab">Total product in feed: <?php echo esc_html( count( $cpf_data ) ); ?></p>
					</div>
					<div class="etcpf-footer-action" style="margin-left: auto; border: none; padding: 0; ">
						<button class="button-primary start-upload-button" type="button" id="showspin" style="font-size: 24px; padding: 0 20px;"
								onclick="return etcpf_getCurrentListing( <?php echo esc_html( $cpf_feedDetail->id ); ?> );" style="font-size: 24px;">Start Uploading
						</button>
						<div class="spinner"></div>
					</div>
				</div>
			</div>
		</section>
		<div class="progress-container" style=" display: none; justify-content: center;">
			<div class="progress" style=" width: 350px; background-color: lightgray;  height: 20px; border-radius:10px;">
				<div class="progress-bar" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0; height: 100%; background-color: green; border-radius:10px;"></div>
			</div>
			<div class="progress-text-container" style=" display: flex; justify-content: center; padding-bottom:15px; ">
			<div id="progress-text">
			<img id = "upload-tick" style="display: none;" src="<?php echo esc_url( ETCPF_IMAGE_PATH ); ?>tick.png"/>

			<img id = "upload-loader" style="display: none;" src="<?php echo esc_url( ETCPF_IMAGE_PATH ); ?>spinner.gif"/>

				<div id="upload-success"></div>
				<p id = "success-count"></p>	
			</div>
			<div id="progress-text" style=" margin-top: 10px; ">
			<img id = "upload-alert" style="display: none;" src="<?php echo esc_url( ETCPF_IMAGE_PATH ); ?>alert.png">

				<div id="upload-failure"> </div>
			</div>
			</div>
		</div>
		<input type="hidden" id="total-products" value="<?php echo count( $cpf_data ); ?>">
		<div class="etcpf-products-table etcpf-etsy-feed-table" style="padding: 20px;">
			<table class="striped widefat" id="uploaded-table">
				<thead>
					<tr>
						<th width="35%">Products</th>
						<th>SKU</th>
						<th>State</th>
						<th> Result</th>
						<th width="50">View at</th>
						<th width="130">Variations</th>
					</tr>
				</thead>
				<tbody>
					<?php
					if ( is_array( $cpf_data ) && count( $cpf_data ) > 0 ) {
						foreach ( $cpf_data as $key => $value ) {
							$variationUploadResult = null;
							if ( $value->variation_upload_result !== null ) {
								$variationUploadResult = json_decode( $value->variation_upload_result );
							}
							$imageID = isset( $value->listing_image_id ) ? ( 'Image Id: ' . $value->listing_image_id ) : 'Feature image was not found';
							if ( $variationUploadResult ) {
								if ( isset( $variationUploadResult->results ) && is_array( $variationUploadResult->results->products ) ) {
									$v_message = count( $variationUploadResult->results->products ) . ' variation uploaded.';
								} else {
									$v_message = 'No child product of this item';
								}
							} else {
								$v_message = 'No child product of this item';
							}
							$productData = maybe_unserialize( $value->data );

							$echo = isset( $value->listing_id ) ? $value->listing_id : 'Will be fetched';
							?>
						<tr id="table-tr-id-<?php echo esc_html( $value->item_id ); ?>">
							<td class="prod_name">
								<?php echo esc_html( $productData->title ); ?>
									<?php if ( '1' === $value->has_variation ) { ?>
									<div class="variations-row"  id="table-tr-variations-id-<?php echo esc_html( $value->item_id ); ?>">
										<div class="variations-container" id="variations-container-<?php echo esc_attr( $value->item_id ); ?>">
											<div class="variations-container-item">
											<!-- Variations' information will be displayed here -->
												<table>
													<thead>
														<tr>
															<th width="35%">Attributes</th>
															<th>SKU</th>
															<th>Quantity</th>
															<th>Price</th>
														</tr>
													</thead>
													<tbody>
														<?php
														foreach ( $cpf_data_for_variation as $key => $variations ) {
															?>
															<?php
															foreach ( $variations as $variation ) {
																$attributes = $variation->get_variation_attributes();
																?>
																	<tr>
																		<td>
																			<div class="attributes-list">
																			<?php
																				$attributeCount = count( $attributes );
																				$i              = 0;
																			foreach ( $attributes as $name => $attribute_value ) {
																				$parts    = explode( '_', $name );
																				$lastPart = end( $parts );
																				echo '<strong>' . esc_html( $lastPart ) . '</strong>: ' . esc_html( $attribute_value );
																				if ( $i < $attributeCount - 1 ) {
																					echo ' | ';
																				}
																				++$i;
																			}
																			?>
																			</div>
																		</td>
																		<td><?php echo esc_html( $variation->get_sku() ); ?></td>
																		<td>
																			<?php
																			$maxQty = $variation->get_max_purchase_quantity();

																			if ( $maxQty === null || $maxQty === '' || $maxQty === -1 ) {
																				// If max quantity is not defined, use the default stock quantity
																				$maxQty = etcpf_get_etsy_settings( 'default_stock_quantity' ) ?: 999;
																			}

																			echo esc_html(
																				$variation->is_in_stock() ?
																				$maxQty :
																				0
																			);
																			?>
																		</td>
																		<td><?php echo esc_html( $variation->get_price() ); ?></td>
																	</tr>
																	<?php
															}
															?>
																<?php
																	unset( $cpf_data_for_variation[ $key ] );
																	break;
																?>
															<?php
														}
														?>
													</tbody>
												</table>
											</div>
										</div>
									</div>
								<?php } ?>
							</td>
							<td class="prod_sku"><?php echo isset( $productData->sku ) ? esc_html( $productData->sku ) : ''; ?></td>
							<td><p id="product_item_id_<?php echo esc_html( $value->item_id ); ?>"
									class="
									<?php
									if ( empty( $value->listing_id ) ) {
										echo 'item_id';
									}
									?>
									">
									<?php
									if ( $value->etsy_state === 'edit' ) {
										echo 'inactive';
									} else {
										echo esc_html( $value->etsy_state );
									}
									?>
								</p>
							</td>
							<td>
								<?php
								if ( $value->etsy_status == 'removed' ) {
									echo wp_kses(
										"<span id='upload_status_message_" . $value->item_id . "' class='error-resolve-msg'>Item Deleted from Etsy<br><a class='relist-to-etsy' data-id='" . $value->id . "' href='javascript:void(0);'>Relist Item ?</a> <br>  <a class='delete-from-etsy' data-id='" . $value->id . "' onclick='etcpf_delete_listing(" . $value->id . ",this);' href='#_'>Delete</a></span>",
										etcpf_kses_criteria()
									);
								} elseif ( $value->listing_id !== null && empty( $_REQUEST['resubmit'] ) ) {
									?>
									<p><span id="upload_status_message_<?php echo esc_html( $value->item_id ); ?>"
											class="error-resolve-msg"><?php echo ( $value->listing_id !== null ? 'Uploaded' : 'Ready to upload' ); ?></span>
									</p>
									<?php
								} elseif ( $value->etsy_state == 'failed' ) {
									?>
									<p><span id="upload_status_message_<?php echo esc_html( $value->item_id ); ?>"
											class="error-resolve-msg message_span" style="color:red;"><?php echo ( $value->listing_id !== null ? 'Uploaded' : $value->upload_result ); ?></span>
									<?php
								} else {
									?>
									<p><span id="upload_status_message_<?php echo esc_html( $value->item_id ); ?>"
											class="error-resolve-msg message_span"><?php echo ( $value->listing_id !== null ? 'Uploaded' : 'Ready to upload' ); ?></span>
									<?php
								}
								?>
							</td>
							<td>
								<?php
								if ( ! empty( $value->listing_id ) && ! empty( $cpf_shop_name['shop_name'] ) ) {
									$etsyLink = 'https://www.etsy.com/your/shops/' . $cpf_shop_name['shop_name'] . '/tools/listings/' . $value->listing_id;
									echo '<span style="display:block;"><a href="' . esc_url( $etsyLink ) . '" target="_blank" class="view-on-etsy">View on Etsy</a></span>';
								}
								?>
							</td>
							<td>
							<?php if ( '1' === $value->has_variation ) { ?>
								<a class="variation-toggle" style="cursor: pointer;" <?php echo esc_attr( $value->item_id ); ?>">
									<span class="toggle-text show">Show Variations</span>
									<span class="toggle-text hide">Hide Variations</span>
								</a>
							<?php } ?>
							</td>
						</tr>
							<?php
						}
					}
					?>
				</tbody>
			</table>
		</div>
		<?php if ( isset( $_REQUEST['resubmit'] ) && $_REQUEST['resubmit'] == 1 ) { ?>
			<input type="hidden" id="etsy-feed-resubmit" name="resubmit-feed" value="1">
		<?php } else { ?>
			<input type="hidden" id="etsy-feed-resubmit" name="resubmit-feed" value="0">
		<?php } ?>

		<?php if ( isset( $_REQUEST['uploadfailed'] ) && $_REQUEST['uploadfailed'] == 1 ) { ?>
			<input type="hidden" id="etsy-feed-uploadfailed" name="uploadfailed-feed" value="1">
		<?php } else { ?>
			<input type="hidden" id="etsy-feed-uploadfailed" name="uploadfailed-feed" value="0">
		<?php } ?>
		<input type="hidden" id="currently-uploading-feed" name="feed_id" value="<?php echo isset( $_REQUEST['id'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['id'] ) ) ) : ''; ?>">
		<?php if ( is_array( $cpf_shop_name ) && !empty($cpf_shop_name)) : ?>
			<input type="hidden" id="shop_name" value="<?php echo $cpf_shop_name['shop_name']; ?>">
		<?php else : ?>
			<div class="notice notice-error is-dismissible" style="padding: 7px 38px 7px 10px; background-color: #e2002f0d;">
				<p style="font-size: 16px;">Your Etsy shop has been disconnected! <a href="admin.php?page=etsy-export-feed-configure">Please reconnect your shop.</a></p>
			</div>
		<?php endif; ?>
		<?php if ( ! $cpf_feedDataCheck ) : ?>
			<div class="notice notice-info is-dismissible" style="padding: 7px 38px 7px 10px; background-color: #e2002f0d;">
				<p> Feed is being generated in the background. Please refresh the page after few seconds. </p>
		</div>
		<?php else : ?>
			<input type="hidden" id="feedCheck" name="feedCreateCheck" value="<?php echo $cpf_feedDataCheck; ?>">
		<?php endif; ?>
	</form>
</div>


<?php
	wp_register_script( 'etsy-export-feed-listing-progress', plugins_url( '../../js/listing_progress/listing_progress.js', __FILE__ ), array( 'jquery' ), ETCPF_PLUGIN_VERSION );
	wp_enqueue_script( 'etsy-export-feed-listing-progress' );
?>

<style>
#etcpf-upgrade-account-popup-modal .close {
	margin-left: auto;
}
#etcpf-upgrade-account-popup-modal .modal-content {
	width: 50%;
}
#etcpf-upgrade-account-popup-modal .modal-content div span {
	padding: 10px 10px 5px 10px;
}
#etcpf-upgrade-account-popup-modal .modal-content div {
	display: flex;
	flex-direction: column;
}
#etcpf-upgrade-account-popup-modal .etcpf-upgrade-button {
	align-items: center;
	margin: 20px;
}
</style>

<script>
var dataTable = jQuery('#uploaded-table').DataTable({
	searching: true,
});
jQuery(document).ready(function() {
	function handleVariationToggleClick(event) {
		event.preventDefault();
		const row = jQuery(this).closest('tr');
		const prod_id = row.attr("id");
		const parts = prod_id.split('-');
		const prod_id_row = parts[parts.length - 1];

		// Check if the variations bar for this product exists
		let variationsDisplayBar = jQuery(`#variations-display-bar-${prod_id_row}`);

		// If it doesn't exist, create it
		if (variationsDisplayBar.length === 0) {
			const newRow = jQuery(`<tr id="variations-display-bar-${prod_id_row}"><td colspan="6"></td></tr>`);
			row.after(newRow);
			const firstTdContent = jQuery(`#table-tr-variations-id-${prod_id_row}`).clone();
			newRow.find('td').append(firstTdContent);
			variationsDisplayBar = newRow;
		}

		// Toggle the "show" class for the variations bar
		variationsDisplayBar.find('.variations-row:first').toggleClass('show');

		// Toggle the "show" class for the clicked button
		jQuery(this).toggleClass('show');
	}

	jQuery(document).on('click', '.variation-toggle', handleVariationToggleClick);
});

window.onload = function() {
	var customDivHTML = `
	<div class="etsy-filter" style="margin-right: 15px;">
		<label for="etsy-state-filter-label">Filter By Etsy State:</label>
		<select id="etsy-state-filter">
		<option value="">all</option>
		<option value="active">active</option>
		<option value="draft">draft</option>
		<option value="inactive">inactive</option>
		<option value="failed">failed</option>
		</select>
	</div>
	`;
	
	var parentDiv = document.getElementById("uploaded-table_filter");
	console.log(parentDiv, "in js 3");
	parentDiv.insertAdjacentHTML("afterbegin", customDivHTML);

	jQuery('#etsy-state-filter').on('change', function() {
			var selectedState = jQuery(this).val();
		dataTable.column(2).search("^"+selectedState, true, false);
		dataTable.draw();
	});
};

</script>

<div id="etcpf-upgrade-account-popup-modal" class="modal postbox">
	<div class="modal-content">
		<span class="close">&times;</span>
		<h3>Product Upload Limit Reached</h3>
		<div>
			<span>You have reached the product upload limit. Please upgrade your account to continue.</span>
		</div>
		<div class="etcpf-upgrade-button">
			<a href="<?php echo efwpte_fs()->get_upgrade_url(); ?>" target="_blank" class="button-primary">Upgrade Account</a>
		</div>
	</div>
</div>
