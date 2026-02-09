<?php
$login_url             = get_option( 'etcpf_login_url' );
$token_secret          = get_option( 'etcpf_oauth_token_secret' );
$stage                 = get_option( 'etcpf_stage' );
$url                   = '#';
$display               = 'display:block';
$token                 = false;
$etcpf_hide_setup_step = false;

if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
	if ( isset( $cpf_shop->shop_id ) ) {
		$etcpf_hide_setup_step = true;
	}
}

if ( $login_url ) {
	// $display = 'display:block';
	$url = $login_url;
}

if ( strlen( $token_secret ) > 0 ) {
	$token = true;
	// $display = 'display:block';
}
global $wpdb;
$table_count     = $wpdb->prefix . 'etcpf_etsy_product_count';
$check           = $wpdb->get_row(
	$wpdb->prepare( "SELECT * FROM $table_count WHERE id=%d", array( 1 ) )
);
$table_etsy_sync = $wpdb->prefix . 'etcpf_etsy_sync';
$active_count    = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_etsy_sync} where state=%s", 'active' ) );
$draft_count     = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_etsy_sync} where state=%s", 'draft' ) );
$inactive_count  = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_etsy_sync} where state=%s", 'edit' ) );

if ( $check ) {
	$active   = $check->active;
	$draft    = $check->draft;
	$inactive = $check->inactive;
} else {
	$active   = 0;
	$draft    = 0;
	$inactive = 0;
}
$total_active   = max( $active - $active_count, 0 );
$total_draft    = max( $draft - $draft_count, 0 );
$total_inactive = max( $inactive - $inactive_count, 0 );

?>

<div style="display: none;" id="ajax-loader-cat-import-onboard">
	<div id="gif-message-span-for-more-than-one-feed"></div>
	<span id="gif-message-span"></span>
</div>
<div class="wrap" style="margin:0;display: flex;flex-direction: column;">
	<?php
	if ( ! function_exists( 'str_contains' ) ) {
		function str_contains( $haystack, $needle ) {
			return $needle !== '' && mb_strpos( $haystack, $needle ) !== false;
		}
	}
	$cpf_shop = (object) $cpf_shop;
	if ( isset( $cpf_shop->error ) && ! str_contains( $cpf_shop->error, 'Connect with your Etsy shop first' ) ) :
		?>
		<div id="etcpf_etsy_shop" class="updated settings-errors">
			<p><?php echo esc_html( $cpf_shop->error ); ?></p>
		</div>
	<?php endif; ?>

	<div id="poststuff" style="padding: 20px 0">
		<div id="post-body" class="metabox-holder">
			<div id="postbox-container-1" class="postbox-container instruction-step">
				<div class="etcpf_setup_card etcpf_setup_card--center d-none" id="etcpf">
					<h4 class="etcpf_setup_card--title">Installing a Shop?</h4>
					<p class="etcpf_setup_card--subtitle">Please follow these steps to connect to you Etsy shop.</p>
					<div class="etcpf_setup_card_content">
						<ul>
							<li id="fetch_login_token">
								<?php if ( $stage < 2 ) { ?>
									<button href="#_" class="btn btn-primary btn-lg etsy-connector"
											onclick="etcpf_fetch_etsy_login_url()">
										Fetch Etsy Login URL
										<?php etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '15px; margin-left: 4px' ) ); ?>
									</button>
								<?php } else { ?>
									<span>Login URL fetched</span>
									<span class="dashicons dashicons-yes"></span>
								<?php } ?>
							</li>

							<?php
							if ( $stage < 2 ) {
								$display = 'display:none';
							}
							?>
							<li id="redirect_to_login" style="<?php echo esc_html( $display ); ?>">
								<span class="dashicons dashicons-arrow-right"></span>
								<?php if ( $stage > 2 ) { ?>
									<span>Login Authenticated</span>
									<span class="dashicons dashicons-yes"></span>
								<?php } else { ?>
									<a href="<?php echo esc_url( $url ); ?>" class="btn btn-primary">Connect To
										Authenticate</a>
								<?php } ?>
							</li>

							<?php
							if ( $stage < 3 ) {
								$display = 'display:none';
							}
							?>
							<li id="authorize_token" style="<?php echo esc_html( $display ); ?>">
								<span class="dashicons dashicons-arrow-right"></span>
								<?php if ( $stage > 3 ) { ?>
									<span>Token Authorized</span>
									<span class="dashicons dashicons-yes"></span>
								<?php } else { ?>
									<button class="btn btn-primary etcpf_authorize_etsy_token_button"
											onclick="etcpf_authorize('from-onboard')">
										Authorize
										<?php etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '15px; margin-left: 4px' ) ); ?>
									</button>
								<?php } ?>
							</li>
							<li id="show_myshop" style="display:none">
								<span class="dashicons dashicons-arrow-right"></span>
								<a href="?page=etsy-export-feed-configure" class="btn btn-primary">Show My
									Shop</a>
							</li>
							<?php
							if ( $stage < 4 ) {
								$display = 'display:none';
							}
							?>
							<li style="<?php echo esc_html( $display ); ?>">
								<span class="dashicons dashicons-arrow-right"></span>
								<?php if ( $stage > 4 ) { ?>
									<span>Shipping Address Added</span>
									<span class="dashicons dashicons-yes"></span>
								<?php } else { ?>
									<a class="btn btn-primary"
										href="?page=etsy-export-feed-configure&tab=settings&fetch_shipping=true">Add
										Shipping Details</a>
								<?php } ?>
							</li>
						</ul>
					</div>
				</div>
				<div class="etcpf_setup_card etcpf_setup_card--center"
					id="etcpf_setup_card_loader" style="display:none"
				>
				</div>
			</div>
			<div style="display: none;" id="ajax-loader-cat-import-onboard"></div>

			<?php if ( $stage < 5 ) { ?>
				<div class="etcpf_stepper_wrapper etcpf_stepper_white" id="etcpf_setup_step_1">
					<nav class="etcpf_stepper">
						<ol class="etcpf_stepper__nav">
							<li class="current etcpf_stepper__nav--item etcpf_item_first">
								<a href="#" onclick="etcpf_configure_etsy_shop_first()"
									class="etcpf_stepper__nav--button">
								<span class="etcpf_stepper__nav--name">
									Etsy Shop Connection
								</span>
								</a>
							</li>
							<li class="etcpf_stepper__nav--item etcpf_item_second disabled">
								<a class="authorize_etsy_token etcpf_stepper__nav--button" href="#"
									onclick="etcpf_configure_etsy_shop_next_config()" >
								<span class="etcpf_stepper__nav--name">
									Etsy Sync Setting
								</span>
								</a>
							</li>
							<li class="etcpf_stepper__nav--item etcpf_item_third disabled">
								<a class="etcpf_shipping etcpf_stepper__nav--button" href="#"
									onclick="etcpf_configure_etsy_shop_final()">
								<span class="etcpf_stepper__nav--name">
									Order Setting
								</span>
								</a>
							</li>
							
							<?php
							if ( isset( $cpf_shop->currency_code ) ) {
								$etsy_currency = $cpf_shop->currency_code;
								$woo_currency  = get_woocommerce_currency();
								if ( $etsy_currency === $woo_currency ) {
									?>
								<li class="etcpf_stepper__nav--item etcpf_item_fourth disabled">
									<a class="etcpf_shipping etcpf_stepper__nav--button" href="#"
										onclick="etcpf_import_product()">
									<span class="etcpf_stepper__nav--name">
										Importing Products
									</span>
									</a>
								</li>
									<?php
								} else {
									if ( $cpf_conversion_rate ) {
										$def_conversion_rate = $cpf_conversion_rate->conversion_rate;
									} else {
										$def_conversion_rate = 0;
									}
									?>
								<li class="etcpf_stepper__nav--item etcpf_item_fourth disabled">
									<a class="etcpf_shipping etcpf_stepper__nav--button" href="#"
										onclick="etcpf_configure_etsy_shop_next()">
									<span class="etcpf_stepper__nav--name">
										Currency Setting
									</span>
									</a>
								</li>
								<li class="etcpf_stepper__nav--item etcpf_item_fifth disabled">
									<a class="etcpf_shipping etcpf_stepper__nav--button" href="#"
										onclick="etcpf_import_product()">
									<span class="etcpf_stepper__nav--name">
										Importing Products
									</span>
									</a>
								</li>
								<?php } ?>
							<?php } else { ?>
								<li class="etcpf_stepper__nav--item etcpf_item_fourth disabled">
									<a class="etcpf_shipping etcpf_stepper__nav--button" href="#"
										onclick="etcpf_import_product()">
									<span class="etcpf_stepper__nav--name">
										Importing Products
									</span>
									</a>
								</li>
							<?php } ?>
						</ol>
					</nav>
				</div>
				<div class="etcpf_setup_card" id="etcpf_setup_step_2">
					<div id="etcpf_etsy-connect-shop-section">
						<h4 class="etcpf_setup_card--title fw-medium">Connect Etsy Shop!</h4>
						<p class="etcpf_setup_card--subtitle">
						Connect to your Etsy Shop and update the settings as per your business needs.</p>
						<div class="etcpf_setup_card_footer">
						<?php
						if ( $etcpf_hide_setup_step ) {
							$shop_name = esc_html( $cpf_shop->shop_name );
							$shop_url  = esc_url( $cpf_shop->url );
						}
						?>
						<?php
						if ( $etcpf_hide_setup_step ) {
							?>
							<button href="#_" id="etcpf_configure_etsy_shop_connect_button" class="btn btn-primary btn-lg etsy-connector"
								onclick="etcpf_configure_etsy_shop_connect()">
								Change Etsy Shop
								<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
							</button>
						<?php } else { ?>
							<button href="#_" id="etcpf_configure_etsy_shop_connect_button" class="btn btn-primary btn-lg etsy-connector"
								onclick="etcpf_configure_etsy_shop_connect()">
								Connect your Etsy Shop
								<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
							</button>
							<?php } ?>
							<?php
							if ( $etcpf_hide_setup_step ) {
								?>
							<div class="etcpf_setup_card_footer" id="connected-shop">
								<?php echo "<strong> Currently Connected: <a href='$shop_url' target='_blank'>$shop_name</a></strong>"; ?>
								</div>
								<div class="etcpf_setup_card_footer"  style="display:none;">

								<a href="#_" id="etcpf_proceed_next_step_button" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
									onclick="etcpf_configure_etsy_shop_next_config()">
									Proceed to next step
								</a>
								<?php } ?>
							</div>
						</div>
					</div>
					<div id="etcpf_etsy-config-order-section" style="display:none;">
						<a href="#_" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
							onclick="etcpf_configure_etsy_shop_next_config()" >
							<span class="etcpf_arrow-left">&#8592;</span> &nbsp; Previous step
						</a>
						<h4 class="etcpf_setup_card--title fw-medium">Order & Inventory Sync Selection !</h4>
						<p class="etcpf_setup_card--subtitle">
							Please select the suitable Setting for Order & Inventory sync and Attributes which will overwrite the Etsy product attributes by Woocommerce Product attributes.
							<br/>
							You can go to Settings tab later to ensure and customize the Settings.
						</p>
						<p class="etcpf_setup_card--subtitle">Please select the suitable Setting for Order and Inventory sync.
						</p>
						<div class="etcpf_setup_card_content">
							<div class="etcpf_setup_card_checklist">
								<form class="row gy-3 etcpf_setup_card_detail">
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" id="etcpf_woo_order_page_sync" checked="checked">
											<label class="form-check-label" for="etcpf_woo_order_page_sync">
												Order and Inventory Sync
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" id="etcpf_sync_inventory">
											<label class="form-check-label" for="etcpf_sync_inventory">
												Enable Inventory Sync Only
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" id="etcpf_sync_inventory_from_parent">
											<label class="form-check-label" for="etcpf_sync_inventory_from_parent" id="hide-parent-inventory-text">
												Deduct product level inventory (if stock management not enabled for variations)
											</label>
										</div>
									</div>
									<div class="col-11 mt-3">
										<label class="form-label" for="etcpf_order_fetch_interval">
											Set Order Fetch Interval :
										</label>
										<select id="etcpf_order_fetch_interval" class="form-select">
											<option value="fifteen_min">Fifteen Minutes</option>
											<option selected="selected" value="thirty_min">Thirty Minutes</option>
											<option value="three_hours">Three Hours</option>
											<option value="six_hours">Six Hours</option>
											<option value="twelve_hours">Twelve Hours</option>
											<option value="daily">Daily</option>
										</select>
									</div>
								</form>
							</div>
						</div>
						<?php
						if ( isset( $cpf_shop->currency_code ) ) {
							$etsy_currency = $cpf_shop->currency_code;
							$woo_currency  = get_woocommerce_currency();
							if ( $etsy_currency === $woo_currency ) {
								?>
							<div class="etcpf_setup_card_footer">
								<button href="#_" class="btn btn-primary btn-lg etsy-connector"
									onclick="etcpf_import_product()" >
									Proceed to next step
								</button>
							</div>
							<?php } else { ?>
								<div class="etcpf_setup_card_footer">
								<button href="#_" class="btn btn-primary btn-lg etsy-connector"
									onclick="etcpf_configure_etsy_shop_next()" >
									Proceed to next step
								</button>
							</div>
								<?php
							}
						}
						?>
					</div>

					<div id="etcpf_etsy-config-sync-section" style="display: none;">
						<a href="#_" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
							onclick="etcpf_configure_etsy_shop_first()" >
							<span class="etcpf_arrow-left">&#8592;</span> &nbsp; Previous step
						</a>
						<h4 class="etcpf_setup_card--title fw-medium">Etsy products update by WooCommerce products</h4>
						<p class="etcpf_setup_card--subtitle">
							All the attributes you have selected below will overwrite the Etsy products once you update the products in WooCommerce.</br>
							If you uncheck the options it will prevent the update and help you maintain the difference in the two sites.
						</p>
						<div class="etcpf_setup_card_content">
							<div class="etcpf_setup_card_checklist">
								<form class="row gy-3 etcpf_setup_card_detail">
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="title_sync" id="etcpf_sync_title">
											<label class="form-check-label" for="etcpf_sync_title">
												Overwrite Etsy Product title by WooCommerce Product title
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="description_sync" id="etcpf_sync_description">
											<label class="form-check-label" for="etcpf_sync_description">
												Overwrite Etsy Product description by WooCommerce Product description
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="price_sync" id="etcpf_sync_price">
											<label class="form-check-label" for="etcpf_sync_price">
												Overwrite Etsy Product price by WooCommerce Product price
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="tags_sync" id="etcpf_sync_tags">
											<label class="form-check-label" for="etcpf_sync_tags">
												Update Etsy Product tags by WooCommerce Product tags
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="materials_sync" id="etcpf_sync_materials">
											<label class="form-check-label" for="etcpf_sync_materials">
												Overwrite Etsy Product materials by WooCommerce Product materials
											</label>
										</div>
									</div>
									<div class="col-12">
										<div class="form-check">
											<input class="form-check-input" type="checkbox" name="images_sync" id="etcpf_sync_images">
											<label class="form-check-label" for="etcpf_sync_images">
												Overwrite Etsy Product images by WooCommerce Product images
											</label>
										</div>
									</div>
								</form>
							</div>
						</div>
						<div class="etcpf_setup_card_footer">
							<button href="#_" class="btn btn-primary btn-lg etsy-connector"
								onclick="etcpf_configure_etsy_shop_final()" >
								Proceed to next step
							</button>
						</div>
					</div>
					<div id="etcpf_etsy-config-price-sync-section" style="display: none;">
						<a href="#_" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
							onclick="etcpf_configure_etsy_shop_final()" >
							<span class="etcpf_arrow-left">&#8592;</span> &nbsp; Previous step
						</a>
						<p class="etcpf_setup_card--subtitle">
						<h4 class="etcpf_setup_card--title fw-medium">Currency Setting</h4>
						<div class="banner-info">
							<div class="banner-content">
							We noticed a difference in the default currency of your WooCommerce and Etsy stores. <br><br>Please set a conversion rate for your default currency to upload products to Etsy according to these rates. You can also modify this rate later in the settings.
							</div>
						</div>
						</p>
						<div class="etcpf_setup_card_content">
							<div class="etcpf_setup_card_checklist">
								<form class="row gy-3 etcpf_setup_card_detail">
								<div class="col-sm-4">
									<label class="col-sm-12 col-form-label">
										WooCommerce Unit Price
									</label>
									<div class="col-sm-12 g-3" style="display:flex; align-items: center;">
									<div class="input-group mb-3">
											<div class="input-group-prepend">
												<span class="input-group-text mt-2" id="basic-addon1"><?php echo $woo_currency; ?></span>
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
												id="etcpf_default_conversion_rate_etsy" class="form-control" 
												value="<?php echo esc_html( $def_conversion_rate ); ?>"
												min="1">
										</div>
									</div>
								</div>
								</form>
							</div>
						</div>
						<div class="etcpf_setup_card_footer">
							<button href="#_" class="btn btn-primary btn-lg etsy-connector"
								onclick="etcpf_import_product()" >
								Save Settings and proceed to Import
							</button>
						</div>
					</div>
					<div id="etcpf_etsy-import-section" style="display: none;">
						<?php
						if ( isset( $cpf_shop->currency_code ) ) {
							$etsy_currency = $cpf_shop->currency_code;
							$woo_currency  = get_woocommerce_currency();
							if ( $etsy_currency === $woo_currency ) {
								?>
														<a href="#_" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
								onclick="etcpf_configure_etsy_shop_final()" >
								<span class="etcpf_arrow-left">&#8592;</span> &nbsp; Previous step
							</a>
								<?php } else { ?>
									<a href="#_" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
								onclick="etcpf_configure_etsy_shop_next()" >
								<span class="etcpf_arrow-left">&#8592;</span> &nbsp; Previous step
							</a>
									<?php
								}
						}
						?>
						<div class="banner-info">
							<div class="banner-content">
							We need to import your products from WooCommerce and Etsy to use the Plugin. WooCommerce product should be active to be available in the plugin. Once imported you will be redirected to Plugin.
							</div>
						</div>
						<div class="etcpf_setup_card_footer" style="display:none;">
							<button href="#_" class="btn btn-primary btn-lg etsy-connector"
								onclick="etcpf_import_product()" >
								Import From Etsy
							</button>
						</div>
					</div>
				</div>
				<?php
			} elseif ( $stage >= 5 ) {
				?>
				<?php
				if ( ! empty( $cpf_shop ) ) {
					$shop = $cpf_shop;
					?>
			<div id="postbox-container-3" class="postbox-container" style="width:100%;">
					<?php
					$currency_code_in_etsy = $shop->currency_code;
					update_option( 'etcpf_currency_code_etsy', $currency_code_in_etsy );
					$currency_code_in_woocommerce = get_woocommerce_currency();
					?>
					<?php
					if ( $currency_code_in_etsy !== $currency_code_in_woocommerce ) {
						?>
				<div id="conversion-rate-notice" class="notice notice-info is-dismissible" style="background-color: #D5EBFF;">
					<div class="etcpf_card_header">
							<div class="etcpf_card_body">
								<div class="table-responsive">
									We noticed a difference in the default currency of your WooCommerce and Etsy stores. Please set a conversion rate for your default currency to upload products to Etsy according to these rates in our
									<a href="admin.php?page=etsy-export-feed-setting"> Settings page </a> under Currency Section.
								</div>
							</div>
								<?php } ?>
				</div>
			</div>
				<div id="overview-info-banner" class="banner-info" style="display:none;">
					<div class="banner-content">
						<div> As Etsy now requires processing profiles for all products, please fetch the available processing profiles from your Etsy shop.</div>
						<div style="margin-top:6px;">
							<button class="btn btn-primary btn-sm" id="overview-fetch-processing-profiles" onclick="etcpf_fetchProcessingProfilesFromBanner()">Fetch Processing Profiles</button>
						</div>
					</div>
				</div>
				<div class="etcpf_card etcpf_table_card">
						<div class="etcpf_card_header">
							<h4>Your Etsy shop overview</h4>
						</div>
						<div class="etcpf_card_body">
							<div class="table-responsive">
								<table class="table etcpf_table">
									<tr>
										<th>Connected Shop name</th>
										<th>Etsy Shop URL</th>
										<th>Actions</th>
									</tr>
									<tr>
										<td><?php echo esc_html( $shop->shop_name ); ?></td>
										<td><a href= "<?php echo esc_html( $shop->url ); ?>" target="_blank"><?php echo esc_html( $shop->url ); ?></a></td>
										<td>
											<div class="etcpf_table_action">
												<a href="#" class="etcpf_text_danger" onclick="etcpf_call_out_for_purge_data()">Purge Data</a>&nbsp; | &nbsp;
												<a href="#" onclick="etcpf_deleteEtsyShop()">Remove Shop</a>
											</div>
										</td>
									</tr>
								</table>
							</div>
						</div>
				<?php } ?>
				<?php
				if ( function_exists( 'efwpte_fs' ) ) {
					$fs = efwpte_fs();
				} else {
					global $efwpte_fs;
					$fs = $efwpte_fs;
				}
				$slug            = $fs->get_slug();
				$site            = $fs->get_site();
				$expires_in_text = fs_text_inline( 'You are currently in trial of PREMIUM plan. Your trial Expires in %s', 'expires-in', $slug );
				if ( $fs->is_trial() ) {
					echo '<div class="etcpf_card_header">';

					echo esc_html( sprintf( $expires_in_text, human_time_diff( time(), strtotime( $site->trial_ends ) ) ) );
				}
				echo '</div>';
				?>
			</div>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
</div>
<script>
	sessionStorage.setItem('etcpf_authorized', 'false');
	jQuery("#etcpf_sync_inventory_from_parent").hide().prop("disabled", true);
	jQuery("#hide-parent-inventory-text").hide();
	if (localStorage.getItem('triggerClickAfterRedirect') === 'true') {
		let loader = jQuery('#ajax-loader-cat-import-onboard');
		loader.show()
		console.log('Redirect complete, triggering click.');
		jQuery('#etcpf_proceed_next_step_button').trigger('click');
		loader.hide()
		// Remove the flag after triggering click
		localStorage.removeItem('triggerClickAfterRedirect');
	}
	if(	localStorage.getItem('etcpf_conversion_rate_saved') === 'true'){
		jQuery('#conversion-rate-notice').hide();
	}

	// Overview info banner show/dismiss logic
	try {
		var bannerDismissed = localStorage.getItem('etcpf_overview_banner_dismissed');
		if (!bannerDismissed) {
			jQuery('#overview-info-banner').show();
		}
		jQuery(document).on('click', '#overview-info-banner-dismiss', function(e){
			e.preventDefault();
			localStorage.setItem('etcpf_overview_banner_dismissed', 'true');
			jQuery('#overview-info-banner').hide();
		});
	} catch (err) { /* ignore storage errors */ }

	let connectionClicked = localStorage.getItem('etcpf_connect_clicked');
	let connectedShopText = jQuery('#connected-shop').text().trim();

	// Check if it contains "Currently Connected:"
	if (connectedShopText.includes('Currently Connected:')) {
		jQuery('.etcpf_stepper__nav--item.disabled').removeClass('disabled');
		jQuery('.etcpf_stepper__nav--item a').removeAttr('disabled');
	} else {
		// Otherwise, disable it
		jQuery('.etcpf_stepper__nav--item a').attr('disabled', 'disabled');
	}
	if (connectionClicked) {
		// If connection was clicked, remove the disabled class from all steps.
		jQuery('.etcpf_stepper__nav--item.disabled').removeClass('disabled');
		jQuery('.etcpf_stepper__nav--item a').removeAttr('disabled');
	}

	jQuery("#etcpf_sync_inventory").click(function () {
		if (jQuery("#etcpf_sync_inventory").is(":checked")) {
			jQuery("#etcpf_sync_inventory_from_parent").show().prop("disabled", false);
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", true);
			jQuery("#hide-parent-inventory-text").show();
			jQuery("#etcpf_woo_order_page_sync").prop("checked", false);
		} else {
			jQuery("#hide-parent-inventory-text").hide();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", false);
			jQuery("#etcpf_sync_inventory_from_parent").hide().prop("disabled", true);
		}
	});

	jQuery("#etcpf_woo_order_page_sync").click(function () {
		if (jQuery("#etcpf_woo_order_page_sync").is(":checked")) {
			jQuery("#etcpf_sync_inventory").prop("checked", false);
			jQuery("#hide-parent-inventory-text").hide();
			jQuery("#etcpf_sync_inventory_from_parent").hide().prop("checked", false);
			jQuery("#etcpf_sync_inventory_from_parent").hide().prop("disabled", true);
		}
	});

	jQuery("#etcpf_sync_inventory, #etcpf_woo_order_page_sync").click(function () {
		if (jQuery("#etcpf_sync_inventory").is(":checked")) {
			jQuery("#hide-parent-inventory-text").show();
			jQuery("#etcpf_sync_inventory_from_parent").prop("checked", true);
			jQuery("#etcpf_woo_order_page_sync").prop("checked", false);
		} else if (jQuery("#etcpf_woo_order_page_sync").is(":checked")) {
			jQuery("#etcpf_sync_inventory").prop("checked", false);
			jQuery("#hide-parent-inventory-text").hide();
			jQuery("#etcpf_sync_inventory_from_parent").hide().prop("checked", false);
			jQuery("#etcpf_sync_inventory_from_parent").hide().prop("disabled", true);
		}
	});

	// When fetching from banner, also persist dismissal and hide
	window.etcpf_fetchProcessingProfilesFromBanner = function(){
		try{ localStorage.setItem('etcpf_overview_banner_dismissed', 'true'); }catch(e){}
		jQuery('#overview-info-banner').hide();
		etcpf_updateProcessingProfiles('fromFeed');
	}
</script>
