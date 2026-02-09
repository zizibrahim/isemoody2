<div class="wrap cpf-page m-0">

	<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2 mt-2">
			<div id="postbox-container-2" class="etcpf_card etcpf_table_card">
				<div class="etcpf_card_header">
					<div id="update-button">
					<p style="margin: 0; padding: 0;">This section allows you to select your Return Policies. You can <b>fetch your return policies from Etsy, set a default return policy.</p>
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
								<th scope="col" id="details" class="manage-column column-details column-primary"> ID </th>
								<th scope="col" id="user_name" class="manage-column column-user_name">Accept Returns</th>
								<th scope="col" id="site" class="manage-column column-site">Accepts Exchanges</th>
								<th scope="col" id="site" class="manage-column column-site">Return Deadline</th>
							</tr>
							</thead>
							<tbody data-cpf-lists="list:etsy_account">

							<?php
							if ( null != ( get_option( 'etcpf_return_policies' ) ) && !empty( get_option( 'etcpf_return_policies' ) ) ) {
								$check_default_shipping = true;
							} else {
								$check_default_shipping = false;
							}

							if ( $this->mate->count > 0 ) {
								if ( count( $cpf_return_policies ) > 0 ) {

									foreach ( $cpf_return_policies as $return_policy ) {
										$return_tick = $return_policy->accepts_returns ? '<span style="color:#00e500;">&#10004;</span>' : '<span style="color:red;">&#10008;</span>';
										$exchange_tick = $return_policy->accepts_exchanges ? '<span style="color:#00e500;">&#10004;</span>' : '<span style="color:red;">&#10008;</span>';
										$current_etsy_policy = get_option( 'etcpf_return_policies' );
										$default_return_policy = ( $current_etsy_policy == $return_policy->return_policy_id && $check_default_shipping ) ? "checked='checked'" : '';
										echo wp_kses(
											"	<tr>
									<td>
										<input type='radio' id='default_etsy_return_policy' name='default_etsy_return_policy' " . $default_return_policy . " title='Default' value='" . $return_policy->return_policy_id . "' onclick='etcpf_makeDefaultEtsyReturnPolicy(this)' />
											<div class='spinner1'></div>
									</td>
									<td>{$return_policy->return_policy_id}</td>
									<td>{$return_tick}</td>
									<td>{$exchange_tick}</td>
									<td>{$return_policy->return_deadline} days</td>						
									</tr>",
											etcpf_kses_criteria()
										);
									}
								} else {
									echo wp_kses(
										"<tr>
											<td colspan='5'>
												<p>No Return Policies found. Make sure you do have return policies in Etsy. </p>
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
									<th scope="col" id="details" class="manage-column column-details column-primary">ID</th>
									<th scope="col" id="user_name" class="manage-column column-user_name">Accept Returns</th>
									<th scope="col" id="site" class="manage-column column-site">Accepts Exchanges</th>
									<th scope="col" id="site" class="manage-column column-site">Return Deadline</th>
								</tr>
							<tr>
								<td colspan="5">
									<button onclick="etcpf_fetchReturnPoliciesFromEtsy()" class="btn btn-primary btn-sm etcpf_fetch_return_policy">
										Fetch Return Policies
									</button>
									<div style="display: none;" id="ajax-loader-cat-import"></div>
									<div style="display: none;" id="ajax-loader-cat-import"></div>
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
