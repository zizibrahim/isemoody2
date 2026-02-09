<?php
$iconurl           = plugins_url( '/../../../images/exf-sm-logo.png', __FILE__ );
$etcpf_license_key = get_option( 'etcpf_licensekey' );
$active_tab        = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

?>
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
<div style="display: none;" id="ajax-loader-cat-import"></div>
<div class='etcpf_page_heading'>
	<h4 class="mb-3">
		Etsy Configuration Settings
	</h4>
</div>
<h2 class="nav-tab-wrapper">
	<a href="admin.php?page=etsy-export-feed-setting&tab=etsy_config" class="nav-tab nav-tab-active <?php echo $active_tab == 'etsy_config' ? 'nav-tab-active ' : ''; ?>">Etsy Configuration</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=order" class="nav-tab  <?php echo $active_tab == 'order' ? 'nav-tab-active ' : ''; ?>">Order Sync Configuration</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=shipping_settings" class="nav-tab  <?php echo $active_tab == 'shipping_settings' ? 'nav-tab-active ' : ''; ?>">Shipping Details</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=return_policy_settings" class="nav-tab  <?php echo $active_tab == 'return_policy_settings' ? 'nav-tab-active ' : ''; ?>">Return Policies</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=processing_profiles_settings" class="nav-tab  <?php echo $active_tab == 'processing_profiles_settings' ? 'nav-tab-active ' : ''; ?>">Processing Profiles</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=variation_profiling" class="nav-tab  <?php echo $active_tab == 'variation_profiling' ? 'nav-tab-active ' : ''; ?>">Variation Profiling</a>
</h2>


<div id="poststuff">
	<div class="mb-3 mt-3">
		<h3>Mandatory product information for Etsy marketplace</h3>
		<p>These are the mandatory information about your products required for successful listing on Etsy Marketplace.</p>
	</div>

	<form id="settings-form">

		<div id="post-body" class="metabox-holder columns-2">

			<div id="postbox-container-3" class="postbox-container" style="width: 100%;">

				<div class="meta-box-sortables ui-sortable">
					<div class="postbox" id="Product-management-box">
						<div class="inside">

							<?php
							if ( $etsy_configuration ) {

								foreach ( $etsy_configuration as $key => $value ) {
									?>

									<?php if ( is_array( $value ) && count( $value ) > 0 ) { ?>
										<div class="row mb-3">

											<label for="edtLicenseKey" class="col-sm-4 col-form-label">
												<?php
												if ( $key == 'is_supply' ) {
													echo 'Is a Supply or Finished Product ?';
												} elseif ( $key == 'who_made_it' ) {
													echo esc_html( ucfirst( str_replace( '_', ' ', $key ) ) ) . ' ?';
												} elseif ( $key == 'when_made' ) {
													echo 'When was it made ?';
												} else {
													echo esc_html( ucfirst( str_replace( '_', ' ', $key ) ) );
												}
												?>
											</label>

											<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8">
												<div class="d-flex flex-wrap flex-lg-nowrap row g-3">
													<div class=" col-10">
														<select class="form-control"
																name="<?php echo esc_html( $key ); ?>"
																id="etcpf_<?php echo esc_html( $key ); ?>">
															<?php foreach ( $value as $k => $item ) { ?>
																<option
																	<?php
																	if ( etcpf_get_etsy_settings( $key ) == $item ) {
																		echo 'selected';
																	}
																	?>
																		value="<?php echo esc_attr( $item ); ?>"><?php echo esc_attr( $k ); ?></option>
															<?php } ?>
														</select>
													</div>
												</div>

											</div>

										</div>

									<?php } ?>

										<?php
								}
							}
							?>


						</div>
					</div>

				</div>

			</div>

		</div>


		<div id="post-body" class="metabox-holder columns-2">

			<div id="postbox-container-3" class="postbox-container" style="width: 100%;">

				<div class="meta-box-sortables ui-sortable">

					<div class="postbox" id="Product-management-box">
						<h4 class="mb-4">
						Etsy products update settings</h4>
						<p>
							All the attributes you have selected below will overwrite the Etsy products once you update the products in WooCommerce. You can uncheck the options if you have SEO-optimized attributes like title, tags on Etsy. It will prevent the update and help you maintain the difference between the two sites.
						</p>
						<div class="inside">
							<?php
							foreach ( $exception_setting as $key => $value ) {
								?>
									<div class="row">
										<label for="edtLicenseKey" class="col-sm-4 col-form-label">
											<?php echo esc_html( ucfirst( $value ) ); ?>
										</label>

										<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8">
											<input type="hidden" name="<?php echo esc_html( $value ) . '_sync'; ?>"
													value="no">
											<div class="form-check">
												<input type="checkbox"
														name="<?php echo esc_html( $value ); ?>_sync"
													<?php
													if ( etcpf_get_etsy_settings( $value . '_sync' ) == 'yes' ) {
														echo 'checked';
													}
													?>
														id="etcpf-sync-<?php echo esc_attr( $value ); ?>"
														class="form-check-input" value="yes">
												<label class="form-check-label" for="<?php echo esc_attr( $value ); ?>">
													Check if you want to overwrite Etsy product
													<b><?php echo esc_attr( $value ); ?></b> with WooCommerce Product
													<b><?php echo esc_attr( $value ); ?></b>
												</label>
											</div>
										</div>

									</div>
							<?php } ?>
						</div>
					</div>

				</div>

			</div>

		</div>
		<?php
		$etsy_currency        = get_option( 'etcpf_currency_code_etsy' );
		$woocommerce_currency = get_woocommerce_currency();
		if ( $etsy_currency !== $woocommerce_currency ) {
			$conversion_rate = etcpf_get_etsy_settings( 'default_conversion_rate' );
			if ( empty( $conversion_rate ) ) {
				$conversion_rate = '1';
			}
			?>
		<div id="post-body" class="metabox-holder columns-2">
			<div id="postbox-container-3" class="postbox-container" style="width:100%;">
				<div class="meta-box-sortables ui-sortable">
					<div class="postbox" id="Product-management-box">
					<h4 class="hndle"><span>Currency</span></h4>
						<div class="banner-info">
							<div class="banner-content">
								We noticed a difference in the default currency of your WooCommerce and Etsy stores. Please set a conversion rate for your default currency to upload products to Etsy according to these rates.
							</div>
						</div>
						<div class="inside">
							<div class="row">
								<div class="col-sm-4">
									<label class="col-sm-12 col-form-label">
										WooCommerce Unit Price
									</label>
									<div class="col-sm-12 g-3" style="display:flex; align-items: center;">
									<div class="input-group mb-3">
											<div class="input-group-prepend">
												<span class="input-group-text mt-2" id="basic-addon1"><?php echo $woocommerce_currency; ?></span>
											</div>
											<input type="number" name="default_conversion_rate_woo"
													id="etcpf_default_conversion_rate_woo" class="form-control"
													value="1"
													readonly
													placeholder="We will use this value to convert prices on Etsy" min="1">
											</div>
									</div>
								</div>

								<div class="col-sm-4">
									<label class="col-sm-12 col-form-label">
										Conversion rate for Etsy Currency
									</label>
									<div class="col-sm-12 g-3" style="display:flex; align-items: center;">
									<div class="input-group mb-3">
										<div class="input-group-prepend">
											<span class="input-group-text mt-2" id="basic-addon1"><?php echo $etsy_currency; ?></span>
										</div>
										<input type="number" name="default_conversion_rate"
												id="etcpf_default_conversion_rate" class="form-control"
												value="<?php echo esc_html( $conversion_rate ); ?>"
												placeholder="We will use this value to convert prices on Etsy" min="1" 
												required>
										</div>
									</div>

								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php } ?>

		<div id="post-body" class="metabox-holder columns-2">

			<div id="postbox-container-3" class="postbox-container" style="width: 100%;">

				<div class="meta-box-sortables ui-sortable">

					<div class="postbox" id="Product-management-box">
						<h4 class="hndle"><span>Product Management</span></h4>
						<p>If your product inventory is set as "in-stock" in WooCommerce and you want to send the default quantity to Etsy then you can enter the quantity below. Remember, inventory is set as 999 if you have set inventory to "in-stock" in WooCommerce and below field is empty. </p>
						<div class="inside">
							<div class="row">
								<label class="col-sm-4 col-form-label">
									Default stock quantity
									<p style="font-size: 10px;">Note: For Unmanaged Stock products.</p>
								</label>
								<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8 g-3">
									<input type="number" name="default_stock_quantity"
											id="etcpf_default_stock_quantity" class="form-control"
											value="<?php echo esc_html( etcpf_get_etsy_settings( 'default_stock_quantity' ) ); ?>"
											placeholder="more than 0 & less than 999" min="1">
								</div>
							</div>
						</div>
					</div>

				</div>

			</div>

		</div>

		<div>
			<input class="btn btn-primary mt-3" type="button" name="submit" id="etcpf_settings_submit" value="Save Settings">
		</div>
	</form>

</div>
<script>
	jQuery('[name="submit"]').click(function (e) {
		e.preventDefault();
		let conversionRateField = jQuery('#etcpf_default_conversion_rate');
		if(conversionRateField.length){
			let value = conversionRateField.val().trim();
			let rate = parseFloat(value);
			console.log(rate)

			// Check if the conversion rate is empty
			if (isNaN(rate) || rate == 0) {
				// Show an alert or error message to the user
				alert('Please enter valid conversion rate.');

				// Optionally, focus on the empty input field
				conversionRateField.focus();
				return; // Prevent the form from being submitted
			}
		}
		let formData = jQuery('#settings-form').serializeArray();
		console.log(formData)
		let payload = {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdsettingsUpdate,
			security: ETCPF.ETCPF_nonce,
			perform: 'etcpf_update_etsy_settings',
			etcpfFormData: formData,
		};
		jQuery('#ajax-loader-cat-import').show();
		etcpf_globalAjax(this, payload, function (error, data) {
			if (error) {
				console.log(error);
			} else {
				console.log(data)
				localStorage.setItem('etcpf_conversion_rate_saved', 'true');
			}
			jQuery('#ajax-loader-cat-import').hide();
			location.reload();
		});
	});

	jQuery('[name="etsy-language-sync-button"]').on('click', function (event) {
		let payload = {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdlanguageUpdate,
			security: ETCPF.ETCPF_nonce,
			perform: 'update_etsy_language',
		};
		jQuery('#ajax-loader-cat-import').show();
		etcpf_globalAjax(this, payload, function (error, data) {
			if (error) {
				console.log(error);
			} else {
				location.reload();
			}
			jQuery('#ajax-loader-cat-import').hide();
		});
	});

	window.addEventListener('load', function () {
		if (jQuery("#etcpf_sync_inventory").is(":not(:checked)")) {
			jQuery("#etcpf_sync_inventory_from_parent").hide();
			jQuery("#settings-inventory-sync-only").hide();
			jQuery("#reduce-parent-inventory-label").hide();
			jQuery("#etcpf_sync_inventory_from_parent").attr("disabled", true);
		}
	});

	jQuery("#etcpf-sync-images").click(function () {
		if (jQuery("#etcpf-sync-images").is(":checked")) {
			jQuery("#etcpf-sync-wooImage").attr("disabled", false);
		} else {
			jQuery("#etcpf-sync-wooImage").attr("checked", false);
			jQuery("#etcpf-sync-wooImage").attr("disabled", true);
		}
	});

	jQuery("#etcpf_sync_inventory").click(function () {
		if (jQuery("#etcpf_sync_inventory").is(":checked")) {
			jQuery("#etcpf_sync_inventory_from_parent").prop("disabled", false);
			jQuery("#reduce-parent-inventory-label").show();
			jQuery("#settings-inventory-sync-only").show();
			jQuery("#etcpf_sync_inventory_from_parent").show();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", true);
			jQuery("#woo_order_page_sync").prop("checked", false);
		} else {
			jQuery("#reduce-parent-inventory-label").hide();
			jQuery("#etcpf_sync_inventory_from_parent").hide();
			jQuery("#settings-inventory-sync-only").hide();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", false);
			jQuery("#etcpf_sync_inventory_from_parent").prop("disabled", true);
		}
	});

	jQuery("#woo_order_page_sync").click(function () {
		if (jQuery("#woo_order_page_sync").is(":checked")) {
			jQuery("#etcpf_sync_inventory").prop("checked", false);
			jQuery("#reduce-parent-inventory-label").hide();
			jQuery("#etcpf_sync_inventory_from_parent").hide();
			jQuery("#settings-inventory-sync-only").hide();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", true);
			jQuery("#etcpf_sync_inventory_from_parent").prop("disabled", true);
		}
	});

	jQuery("#etcpf_sync_inventory, #woo_order_page_sync").click(function () {
		if (jQuery("#etcpf_sync_inventory").is(":checked")) {
			jQuery("#reduce-parent-inventory-label").show();
			jQuery("#etcpf_sync_inventory_from_parent").show();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", true);
			jQuery("#settings-inventory-sync-only").show();
			jQuery("#woo_order_page_sync").prop("checked", false);
		} else if (jQuery("#woo_order_page_sync").is(":checked")) {
			jQuery("#etcpf_sync_inventory").prop("checked", false);
			jQuery("#reduce-parent-inventory-label").hide();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", false);
			jQuery("#etcpf_sync_inventory_from_parent").hide();
			jQuery("#settings-inventory-sync-only").hide();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", false);
			jQuery("#etcpf_sync_inventory_from_parent").prop("disabled", true);
		}
	});
</script>
