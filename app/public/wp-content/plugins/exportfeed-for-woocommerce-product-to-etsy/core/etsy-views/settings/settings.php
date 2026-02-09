<?php
$iconurl           = plugins_url( '/../../../images/exf-sm-logo.png', __FILE__ );
$etcpf_license_key = get_option( 'etcpf_licensekey' );
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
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
	<a href="admin.php?page=etsy-export-feed-setting&tab=etsy_config" class="nav-tab <?php echo $active_tab == 'etsy_config' ? 'nav-tab-active ' : ''; ?>">Etsy Configuration</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=order" class="nav-tab  <?php echo $active_tab == 'order' ? 'nav-tab-active ' : ''; ?>">Order Sync Configuration</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=shipping_settings" class="nav-tab  <?php echo $active_tab == 'shipping_settings' ? 'nav-tab-active ' : ''; ?>">Shipping Details</a>
	<a href="admin.php?page=etsy-export-feed-setting&tab=return_policy_settings" class="nav-tab  <?php echo $active_tab == 'return_policy_settings' ? 'nav-tab-active ' : ''; ?>">Return Policies</a>
</h2>

<div id="poststuff">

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
							Etsy Sync Settings (This settings allow which product attributes should be updated when
							inventory sync is performed)
						</h4>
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

		<div id="post-body" class="metabox-holder columns-2">

			<div id="postbox-container-3" class="postbox-container" style="width: 100%;">

				<div class="meta-box-sortables ui-sortable">

					<div class="postbox" id="Product-management-box">
						<h4 class="hndle">
							<span>Order Management</span>
						</h4>
						<div class="inside">
							<div class="row">
								<label class="col-sm-4 col-form-label">
									Sync Etsy's Order with WooCommerce's Order
								</label>
								<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8">
									<input type="hidden" name="woo_order_page_sync" value="no">
									<div class="form-check">
										<input type="checkbox" name="woo_order_page_sync"
											   id="woo_order_page_sync"
											   class="form-check-input"
											<?php
											if ( etcpf_get_etsy_settings( 'woo_order_page_sync' ) == 'yes' ) {
												echo 'checked';
											}
											?>
											   value="yes">
										<label class="form-check-label" for="etcpf_woo_order_page_sync">Order and Inventory Sync</label>
									</div>
								</div>
							</div>

							<div class="row">
								<label class="col-sm-4 col-form-label">
									Enable Inventory Sync Only
								</label>
								<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8">
									<input type="hidden" name="sync_inventory" value="no">
									<div class="form-check">
										<input type="checkbox" name="sync_inventory"
											   id="etcpf_sync_inventory"
											   class="form-check-input"
											<?php
											if ( etcpf_get_etsy_settings( 'sync_inventory' ) == 'yes' ) {
												echo 'checked';
											}
											?>
											   value="yes">
										<label class="form-check-label" for="etcpf_sync_inventory">Enable Inventory Sync Only</label>
									</div>
								</div>
							</div>
							<div class="row">
								<label class="col-sm-4 col-form-label" id="reduce-parent-inventory-label">
									Reduce Parent Inventory
								</label>
								<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8">
									<input type="hidden" name="reduce_parent_inventory" value="no">
									<div class="form-check">
										<input type="checkbox" name="reduce_parent_inventory"
											   id="etcpf_sync_inventory_from_parent"
											   class="form-check-input"
											<?php
											if ( etcpf_get_etsy_settings( 'reduce_parent_inventory' ) == 'yes' ) {
												echo 'checked';
											}
											?>
											   value="yes">
										<label class="form-check-label" for="etcpf_sync_inventory_from_parent" id= "settings-inventory-sync-only">Reduce
											parent inventory if stock management not set in variations. ( Only available with Sync Inventory Only )</label>
									</div>
								</div>
							</div>
							<div class="row">
								<label class="col-sm-4 col-form-label">
									Payment method
								</label>
								<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8">
									<input type="hidden" name="sync_payment_method" value="no">
									<div class="form-check">
										<input type="checkbox" name="sync_payment_method"
											   id="etcpf_sync_payment_method"
											   class="form-check-input"
											<?php
											if ( etcpf_get_etsy_settings( 'sync_payment_method' ) == 'yes' ) {
												echo 'checked';
											}
											?>
											   value="yes">
										<label class="form-check-label" for="etcpf_sync_payment_method">Set payment method from Etsy order(cc,paypal,check etc.).
											<b>(If not checked, 'Etsy' is set as payment method)</b>
										</label>
									</div>
								</div>
							</div>
							<div class="row">
								<?php
								$val = etcpf_get_etsy_settings( 'etcpf_selected_tax_name' );
								?>
								<label class="col-sm-4 col-form-label" for="etcpf_tax_name">Select Tax
									Label In WooCommerce's Order</label>
								<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8 g-3">
									<select class="form-control" name="etcpf_selected_tax_name"
											id="etcpf_selected_tax_name">
										<option value="">Choose One</option>
										<option 
										<?php
										if ( $val === 'Tax' ) {
											echo 'selected'; }
										?>
											 > <?php echo __( 'Tax' ); ?></option>
										<option 
										<?php
										if ( $val === 'GST' ) {
											echo 'selected'; }
										?>
											 > <?php echo __( 'GST' ); ?></option>
									</select>
								</div>
							</div>
							<?php
							foreach ( $cron_settings as $key => $value ) {
								if ( 'order_fetch_interval' !== $key ) {
									continue;
								}
								?>
								<div class="row">
									<label class="col-sm-4 col-form-label">
										<?php echo esc_html( ucfirst( str_replace( '_', ' ', $key ) ) ); ?>
									</label>

									<div class="col-md-8 col-lg-6 col-xl-6 col-sm-8 g-3">

										<select class="form-control" name="<?php echo esc_attr( $key ); ?>"
												id="etcpf_<?php echo esc_attr( $key ); ?>">
											<?php
											foreach ( $value as $k => $item ) {
												if ( 'monthly' === $k ) {
													continue;
												}
												?>
												<option
													<?php
													if ( etcpf_get_etsy_settings( $key ) == $k ) {
														echo 'selected';
													}
													?>
														value="<?php echo esc_attr( $k ); ?>"><?php echo esc_attr( $item ); ?></option>
											<?php } ?>
										</select>

									</div>

								</div>
							<?php } ?>


						</div>
					</div>

				</div>

			</div>

		</div>

		<div id="post-body" class="metabox-holder columns-2">

			<div id="postbox-container-3" class="postbox-container" style="width: 100%;">

				<div class="meta-box-sortables ui-sortable">

					<div class="postbox" id="Product-management-box">
						<h4 class="hndle"><span>Product Management</span></h4>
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
			<input class="btn btn-primary mt-3" type="button" name="submit" value="Save Settings">
		</div>
	</form>

</div>
<script>
	jQuery('[name="submit"]').click(function (e) {
		e.preventDefault();
		let formData = jQuery('#settings-form').serializeArray();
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
