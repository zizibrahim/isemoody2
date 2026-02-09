<div class="wrap cpf-page m-0">

	<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2 mt-2">
			<div id="postbox-container-2" class="etcpf_card etcpf_table_card">
				<div class="etcpf_card_header">
					<div id="update-button">
					<p style="margin: 0; padding: 0;">This section allows you to manage your shipping templates. You can <b>fetch new shipping templates, set a default template.</b> Below you’ll find the list of shipping templates you’ve created in Etsy.</p>
					</div>
				</div>
				<div class="etcpf_card_body">
					<div class="meta-box-sortables ui-sortable">
						<div><?php echo esc_html( $cpf_msg ); ?></div>
						<input type="hidden" name="page" value="eBay_settings_tabs">
						<table class="cp-list-table widefat etcpf_table table accounts" id="etcpf_shipping_template_table">
							<thead>
							<tr>
								<th scope="col" id="site" class="manage-column column-site">Default</th>
								<th scope="col" id="details" class="manage-column column-details column-primary">Template
									ID
								</th>
								<th scope="col" id="user_name" class="manage-column column-user_name">Title</th>
								<th scope="col" id="site" class="manage-column column-site">Origin Country ID</th>
								<th scope="col" id="site" class="manage-column column-site">Postal Code</th>
								<th scope="col" id="site" class="manage-column column-site">Processing Time</th>

							</tr>
							</thead>
							<tbody data-cpf-lists="list:etsy_account">

							<?php
							if ( isset( $_GET['selected_shipping'] )
								&& 'none' === sanitize_text_field( wp_unslash( $_GET['selected_shipping'] ) ) ) {
								$check_default_shipping = true;
							} else {
								$check_default_shipping = false;
							}

							if ( $this->mate->count > 0 ) {
								if ( count( $cpf_shippings ) > 0 ) {

									foreach ( $cpf_shippings as $shipping ) {
										$badge_bg_color = '';
										if ( isset( $shipping->profile_type ) ) {
											if ( $shipping->profile_type == 'manual' ) {
												$badge_bg_color = 'background-color: #AEAEAE;';
											}
										}
										if ( isset( $shipping->profile_type ) ) {
											if ( $shipping->profile_type == 'calculated' ) {
												$badge_bg_color = 'background-color: #3858E9;';
											}
										}
										$default_shipping_template = ( $this->mate->fields->shipping_template_id == $shipping->shipping_template_id && ! $check_default_shipping ) ? "checked='checked'" : '';
										echo wp_kses(
											"	<tr>
									<td>
										<input type='radio' id='default_etsy_shipping' name='default_etsy_shipping' " . $default_shipping_template . " title='Default' value='" . $shipping->shipping_template_id . "' onclick='etcpf_makeDefaultEtsyShipping(this)' />
											<div class='spinner1'></div>
									</td>
									<td>{$shipping->shipping_template_id}</td>
									<td>{$shipping->title}<span class='badge badge-secondary' style='{$badge_bg_color} color: white; padding: 4px 8px; margin-left: 10px; border-radius: 20px;'>{$shipping->profile_type}</span></td>
									<td>{$shipping->country}</td>
									<td>{$shipping->postal_code}</td>
									<td>{$shipping->processing_days_display_label}</td>

									</tr>",
											etcpf_kses_criteria()
										);
									}
								} else {
									echo wp_kses(
										"<tr>
											<td colspan='5'>
												<p>No fixed shipping templates found. Please refresh shipping templates </p>
											</td>
										</tr>",
										etcpf_kses_criteria()
									);
								}
							} else {
								echo "<tr><td colspan='5'>Please <a href='admin.php?page=etsy-export-feed-configure'> connect your Etsy shop </a> first!</td></tr>";
							}
							?>

							</tbody>
							<tfoot>
								<tr>
									<th scope="col" id="site" class="manage-column column-site">Default</th>
									<th scope="col" id="details" class="manage-column column-details column-primary">Template ID</th>
									<th scope="col" id="user_name" class="manage-column column-user_name">Title</th>
									<th scope="col" id="site" class="manage-column column-site">Origin Country ID</th>
									<th scope="col" id="site" class="manage-column column-site">Postal Code</th>
									<th scope="col" id="site" class="manage-column column-site">Processing Time</th>

								</tr>
							<tr>
								<td colspan="5">
									<button onclick="etcpf_updateShippingTemplate()" class="btn btn-primary btn-sm etcpf_refresh_shipping_button">
										Fetch Shipping Templates from Etsy
									</button>
									<div style="display: none;" id="ajax-loader-cat-import"></div>
									<div style="display: none;" id="ajax-loader-cat-import"></div>
									<?php if ( is_array( $cpf_shop ) && isset( $cpf_shop['shop_name'] ) ) { ?>
										<?php $shop = $cpf_shop['shop_name']; ?>
									<button class="btn btn-primary btn-sm" 
										onclick="etcpf_addShippingTemplate('<?php echo ( esc_html( sanitize_text_field( wp_unslash( $shop ) ) ) ); ?>')"
									>
										Create Shipping for Etsy
									</button>
									<?php } ?>
									<div class="msg_box_ship">
									</div>
								</td>
							</tr>
							</tfoot>
						</table>
					</div>
				</div>
			</div>

		</div>
	</div>
</div>
