<div class="wrap cpf-page m-0">

	<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2 mt-2">
			<div id="postbox-container-2" class="etcpf_card etcpf_table_card">
				<div class="etcpf_card_header">
					<h1>Etsy Processing Profiles</h1>
					<button onclick="etcpf_updateProcessingProfiles('fromFeed')" class="btn btn-primary btn-sm">
						Fetch Processing Profiles
					</button>
					<div style="display: none;" id="ajax-loader-cat-import"></div>
					<div class="msg_box_ship"></div>
					<div id="update-button">
						<p style="margin: 0; padding: 0;"><br>Below you’ll find the list of processing profiles fetched from Etsy. Select one as default.</p>
					</div>
				</div>
				<div class="etcpf_card_body">
					<div class="meta-box-sortables ui-sortable">
						<div><?php echo esc_html( $cpf_msg ); ?></div>
						<input type="hidden" name="page" value="eBay_settings_tabs">
						<table class="cp-list-table widefat etcpf_table table accounts" id="etcpf_processing_profiles_table">
							<thead>
							<tr>
								<th scope="col" class="manage-column">Default</th>
								<th scope="col" class="manage-column">ID</th>
								<th scope="col" class="manage-column">Readiness State</th>
								<th scope="col" class="manage-column">Range (days)</th>
								<th scope="col" class="manage-column">Label</th>
							</tr>
							</thead>
							<tbody>
							<?php
							$current_default = get_option( 'etcpf_processing_profile_id' );
							$cpf_profiles = isset( $cpf_profiles ) ? $cpf_profiles : ( isset( $cpf_profiles ) ? $cpf_profiles : ( isset( $cpf_profiles ) ? $cpf_profiles : $cpf_profiles ) );
							if ( isset( $cpf_profiles ) && is_array( $cpf_profiles ) && count( $cpf_profiles ) > 0 ) {
								foreach ( $cpf_profiles as $profile ) {
									$checked = ( $current_default && intval( $current_default ) === intval( $profile->readiness_state_id ) ) ? "checked='checked'" : '';
									echo wp_kses(
										"<tr>
											<td><input type='radio' name='default_processing_profile' $checked value='{$profile->readiness_state_id}' onclick='etcpf_makeDefaultProcessingProfile(this)' /></td>
											<td>{$profile->readiness_state_id}</td>
											<td>{$profile->readiness_state}</td>
											<td>{$profile->min_processing_days}-{$profile->max_processing_days}</td>
											<td>{$profile->processing_days_display_label}</td>
										</tr>",
										etcpf_kses_criteria()
									);
								}
							} else {
								echo "<tr><td colspan='5'>No processing profiles found. Please fetch from Etsy.</td></tr>";
							}
							?>
							</tbody>
						</table>
					</div>
				</div>
			</div>

		</div>
	</div>
</div>


