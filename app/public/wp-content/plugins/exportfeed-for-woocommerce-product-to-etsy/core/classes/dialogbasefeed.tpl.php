<?php
global $etcore;
$etsy = new ETCPF_Etsy();
?>
<div style="display: none;" id="ajax-loader-cat-import"><span id="gif-message-span"></span></div>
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
		padding-left: 15px;
		text-align: -webkit-left;
		width: 100%;
		font-size: 14px;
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
		max-height: 200px; /* Adjust as needed */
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
		margin-left: 10px; /* Adjust as needed */
	}

	.selected-items div {
		display: inline-block;
		margin-right: 5px; /* Adjust as needed */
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
	.message{
		display: block !important;
	}
	.banner-info {
		background-color: #D5EBFF; /* Light blue background color */
		border-radius: 0.25rem; /* Rounded corners */
		padding: 1rem; /* Padding around content */
		margin-bottom: 1rem; /* Bottom margin */
		box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* Shadow effect */
}

	.banner-content {
		display: flex;
		justify-content: space-between;
		align-items: center;
	}

	.banner-content em {
		color: #000000; /* Dark blue text color */
		margin-right: 1rem; /* Right margin for spacing */
	}

	.banner-content a {
		color: #3182ce; /* Dark blue link color */
		text-decoration: none; /* Remove underline */
	}

	.banner-content a:hover {
		color: #2c5282; /* Darker blue color on hover */
		text-decoration: underline; /* Underline on hover */
	}
</style>
<?php
require_once plugin_dir_path( __FILE__ ) . '/../../etsy-export-feed-wpincludes.php';
?>
<?php
	$etsy_feedDetails = new ETCPF_Etsy();
	$feedDetailsFirst = $etsy_feedDetails->getFeedDetail();
	global $wpdb;
	$table    = $wpdb->prefix . 'etcpf_profiles';
	$profiles = $wpdb->get_results( ( "SELECT * FROM $table" ) );
if ( isset( $feedDetailsFirst->variation_upload_profile ) && $feedDetailsFirst->variation_upload_profile && intval( $feedDetailsFirst->variation_upload_profile ) > 0 ) {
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

<?php
if ( ! defined( 'ETCPF_IMAGE_PATH' ) ) {
	define( 'ETCPF_IMAGE_PATH', plugins_url( '/', __FILE__ ) . '../../images/' );
}
?>
<div class="wrap m-0">
	<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2">
			<div id="postbox-container-3">
				<!-- <div class="postbox">
					<div class="etcpf_card">
						<div class="etcpf_card_body">
							<div class="select-merchant">
								<div class="row ai-c">
									<label for="selectFeedType" class="col-sm-auto col-form-label">Select Feed Type :</label>
									<div class="col-sm-10">
										<select id="selectFeedType" class="form-control" onchange="etcpf_doGoogleFeed(this.value);">
											<option value="Etsy">Etsy</option>
											<option value="Productlistraw">Product List Plain Text Export</option>
										</select>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div> -->
				<div class="clear"></div>
				<div class="postbox" id="jstincse">
					<div class="inside export-target">
						<div class="feed-here">
							<div class="mb-3">
								<?php echo wp_kses( $this->localCategoryList, etcpf_kses_criteria() ); ?>
							</div>
							<div class="mb-3">
								<label for="etsy-category" class="form-label">Etsy Category : </label>
								<br><span class="field-name">Choose a single Etsy category you have that falls in the same category as of chosen WooCommerce category above.</span><br>
								<div class="input-boxes">
									<?php
									if ( is_array( $_REQUEST ) && array_key_exists( 'id', $_REQUEST ) ) {
										$catpath = $this->source_feed->category_path;
										$tax     = $this->source_feed->texonomy_path;
									} else {
										$catpath = '';
										$tax     = '';
									}
									?>
									<input type="hidden" name="remote_category" id="remote_category" value="<?php echo esc_attr( $initial_remote_category ); ?>" />
									<input type="hidden" id="etsy-category-path" name="category_path"
											value="<?php echo esc_attr( $catpath ); ?>">
									<input type="hidden" id="etsy-taxonomy-path" name="taxonomy_path"
											value="<?php echo esc_attr( $tax ); ?>">
								</div>
								<select class="etsy-category" id="etsy-category-select">
									<?php
										// Check if $catpath is set
										if (!empty($catpath)) {
											echo '<option value="' . esc_attr($catpath) . '" selected>' . esc_html($catpath) . '</option>';
										} else {
											echo '<option value="">Select Etsy Category</option>'; // Default placeholder
										}
									?>
								</select>
							</div>
							<?php if ( $show_production_partner && $data_present ) { ?>
								<div class="mb-3">
									<label for="etsy-category" class="form-label">Select Production Partners : </label>
									<br><span class="field-name">Please select Production Partner you want to assign this product list</span><br>
									<select class="production-basic-multiple" multiple="multiple">
										<?php
										$etsy                 = new ETCPF_Etsy();
										$saved_production_ids = array();
										$production_partners  = $etsy->get_production_partners();
										if ( isset( $_GET['id'] ) ) {
											$saved_feed_ids = $etsy->get_saved_feed_production_partner( $_GET['id'] );
											$parts          = explode( ',', $saved_feed_ids ); // Split the string by comma
											$integers       = array_map( 'intval', $parts );
											// Converting $saved_feed_ids to an array for easier comparison
											$saved_production_ids = is_array( $integers ) ? $integers : array( $integers );
										}
										foreach ( $production_partners as $production_partner ) {
											?>
											<option value="<?php echo esc_attr( $production_partner->production_partner_id ); ?>" <?php echo ( in_array( $production_partner->production_partner_id, $saved_production_ids ) ) ? 'selected' : ''; ?>>
												<?php echo esc_html( $production_partner->partner_name . ' (' . $production_partner->location . ')' ); ?>
											</option>
										<?php } ?>

									</select>
									<div>
										<a href='#' onclick='etcpf_updateProductionPartner("fromFeed");'>Fetch production partners from Etsy</a>
										<!-- <a href='https://www.etsy.com/your/shops/me/partners' target="_blank">Create production partners in Etsy</a> -->
									</div>
								</div>
							<?php } ?>

							<?php if ( $show_production_partner && ! $data_present ) { ?>
								<div class="mb-3">
									<label for="etsy-category" class="form-label">Select Production Partners : </label>
									<div>
										<a href="https://www.etsy.com/your/shops/me/partners" target="_blank" id="production-partner-btn" onclick="changeText()">Create production partners in Etsy</a>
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
                                        <?php $first = true; 
                                        foreach ( $processing_profiles as $processing_profile ) { 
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
                                <label for="shipping-template-id" class="form-label">Etsy Shipping Profile</label>
                                <br><span class="field-name">Please select Etsy Shipping Profile you want to assign to this product list.</span>
                                <select id="shipping-template-id" class="form-control">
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
                                $token_scopes = json_decode($etsy->get_token_scopes(), true);
                                $has_write_scope = false;
                                if (isset($token_scopes['scopes']) && is_array($token_scopes['scopes'])) {
                                    $has_write_scope = in_array('shops_w', $token_scopes['scopes']);
                                }
                                if (!$has_write_scope) {
                                    echo '<div id="reconnect-shop-warning-custom2" class="banner-warning">
                                        <div class="banner-content">
											<span>Warning: Warning: The selected shipping profile needs updated permissions. Please reconnect your Etsy shop first and re-upload your listings.</span>
                                        </div>
                                        <button onclick="etcpf_reconnect_shop()" class="button button-primary" style="margin-top: 16px;">
                                            Reconnect Shop
                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
                                        </button>
                                        </div>';
                                }
                            ?>
							<div class="mb-3">
								<label for="variation-profile-id" class="form-label"> Select Variation Upload Type: </label>&nbsp;&nbsp;&nbsp;
								<select id="variation-profile-id" class="form-control">
									<option
											<?php
											if ( isset( $feedDetail->variation_upload_type ) && $feedDetail->variation_upload_type === 'multiple' ) {
												echo 'selected';}
											?>
												style="margin-top: 0" name="choose" value="multiple" id="multipleRadio"> Upload product variation as it is in WooCommerce
									</option>
									<option
										<?php
											$etsy_feedDetails = new ETCPF_Etsy();
											$feedDetail       = $etsy_feedDetails->getFeedDetail();
										if ( isset( $feedDetail->variation_upload_type ) && $feedDetail->variation_upload_type === 'single' ) {
											echo 'selected';}
										?>
												style="margin-top: 0" name="choose" value="single" id="singleRadio"> Combine product variation
									</option>
								</select>
							</div>
							<div class="banner-info">
								<div class="banner-content">
									<em>Note: Select "Combine product variation" above if you have more than 2 variations for a product to upload on Etsy.</em>
									<a href="https://exportfeed.helpscoutdocs.com/article/563-how-to-upload-product-as-combine-product-variation-in-woocommerce" target="_blank">Learn More</a>
								</div>
							</div>
							<?php
							if ( isset( $profiles ) && is_array( $profiles ) && count( $profiles ) > 0 ) {
								?>
									<div class="draggable_section variation-upload-div col-md-12"
									id="feed-level-variation-profiling">
									<label for="variation_upload_type">Select the Profile for variation upload</label>
									<select name="variation_upload_profile" id="variation-upload-type">
										<option readonly value="0">Select Variation Profile</option>
										<?php foreach ( $profiles as $key => $value ) { ?>
											<option
											<?php
											if ( isset( $feedDetail->variation_upload_profile ) && intval( $feedDetail->variation_upload_profile ) == $value->id ) {
												echo 'selected';}
											?>
													value="<?php echo esc_attr( $value->id ); ?>"><?php echo esc_html( $value->profile_name ); ?></option>
										<?php } ?>
									</select>
									<?php if ( isset( $feedDetail->variation_upload_profile ) && intval( $feedDetail->variation_upload_profile ) > 0 ) { ?>
										<p class="profile-variartion-notice notice is-dismissible notice-info"
										style="display: inline-block; font-weight: 600; padding: 10px 38px 10px 10px;">
											<?php if ( $variationDeleted === true ) { ?>
												It seems the variation you selected earlier has been deleted, please either create new or slect another one.
												<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span>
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
												<br>Attributes that are not included in this variation profile will be discarded while uploading to etsy
												<a target='_blank' href='<?php echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-setting&task=profiling&action=edit&id=' . $feedDetail->variation_upload_profile ) ); ?>'>View
													Detail</a>
											<?php } ?>
										</p>
									<?php } else { ?>
											<p class="profile-variartion-notice notice is-dismissible notice-info"
											style="display: inline-block; font-weight: 600; padding: 10px 38px 10px 10px;">Please Select
												variation profile.</p>
										<?php } ?>
									</div>
									<?php
							} else {
								echo wp_kses( '<p class="no_profile" id="no-profile-message" style="padding:20px; display:none;">You have not created any variation profiles for etsy, please click <a href="' . admin_url( 'admin.php?page=etsy-export-feed-profiling&action=add_new' ) . '">add new</a> to create one. Thanks.</p>', etcpf_kses_criteria() );
							}
							?>
							<div class="adv-section">
								<label class="attr-desc label"><span class="label">If you need to modify your product feed,
								<a onclick="etcpf_show_advanced_attr(this)">click here to go to product feed customization options<span
											class="dashicons dashicons-arrow-down"></span></a>
								</span>
								</label>
								<div class="inside" style="display: none;">
									<p>Product attributes of your Woocommerce are mapped automatically as per Etsy's
										requirements. You can manually make changes. <p style="color:red"><strong>Note: </strong>Use this section only if you are
												pro.
												<a href="http://www.exportfeed.com/documentation/advanced-commands/"
													target="_blank">Learn more</a>.</p>
									</p>
									<?php echo wp_kses( $this->attributeMappings(), etcpf_kses_criteria() ); ?>
								</div>
							</div>
							<div id="display-advanced-command-message" style="color:green;">&nbsp;</div>
							<div id="adv-sec-block" style="display: none;">
								<div class="inside advance-sec-block" style="display: none;">
									<div id="cpf_advance_command_default">
							<span id="cpf_advance_command_settings">
								<a href="#cpf_advance_command_desc"><input class="button button-primary"
																			title="This will open Feed Customization information."
																			type="button"
																			id="cpf_feed_config_link_default"
																			value=" Show Feed Customization Option"
																			onclick="etcpf_toggleGAdvanceCommandSectionDefault(this);"></a>
							</span>
										<div id="cpf_advance_section_default" style="display: none;">
											<div class="advanced-section-description"
												id="advanced_section_description_default"
												style="padding-left: 17px;">
												<p>Feed Customization Option grant you more control over your feeds.
													They
													provide a way to create
													your own attribute, map from non-standard ones or modify and delete
													feed
													data.</p>
												<ul style="list-style: inherit;">
													<li>
														<a href="http://www.exportfeed.com/documentation/creating-attributes/#3_Creating_Defaults_using_Advanced_Commands">Creating
															Default Attributes with Feed Customization Option</a></li>
													<li>
														<a href="http://www.exportfeed.com/documentation/mapping-attributes/#3_Mapping_from_8216setAttributeDefault8217_Advanced_Commands">Mapping/Remapping
															with Feed Customization Option</a></li>
													<li>Comprehensive Feed Customization Option can be found here: <a
																title="mapping attributes - advanced commands"
																href="http://docs.shoppingcartproductfeed.com/AttributeMappingv3.1.pdf"
																target="_blank">More Advanced Commands</a> – *PDF
													</li>
												</ul>
											</div>
											<div>
												<label class="un_collapse_label"
														title="Click to open advance command field to customize your feed"><input
															class="button button-primary" type="button"
															id="toggleAdvancedSettingsButtonDefault"
															onclick="etcpf_toggleGAdvancedDialogDeafult();"
															value="Open Advance Command Option"/></label>
												<label class="un_collapse_label"><input
															title="This will erase your attribute mappings from the feed."
															id="erase_mappings_default"
															onclick="etcpf_googleDoEraseMappings('Etsy')"
															class="button button-primary" type="button"
															value="Reset Attribute Mappings"/></label>
											</div>
										</div>
										<div class="feed-advanced" id="feed-advanced-default" style="display: none;">
											<textarea class="feed-advanced-text"
									id="feed-advanced-text-default"><?php echo esc_html( $this->advancedSettings, etcpf_kses_criteria() ); ?></textarea>
											<?php echo wp_kses( $this->cbUnique, etcpf_kses_criteria() ); ?>
											<input class="button button-primary" type="button"
													id="bUpdateSettingDefault"
													name="bUpdateSettingDefault"
													title="Update Setting will update your feed data according to the Feed Customization enterd in Customization section."
													value="Update Settings"
													onclick="etcpf_googleDoUpdateSetting('feed-advanced-text-default', 'cp_advancedFeedSetting-<?php echo esc_html( $this->service_name ); ?>', <?php echo isset( $feedDetailsFirst ) ? esc_attr( $feedDetailsFirst->id ) : 'null'; ?>); return false;">
											<div id="updateSettingMsg">&nbsp;</div>
										</div>
									</div>
								</div>
							</div>

							<div class="feed-bottom-row cs-options">
								<span class="label field-name">Name of your product list </span>
								<span class="field-name">Please provide a unique yet identifiable filename for your List.</span>
								<div class="input-boxes">
									<input type="text" name="feed_filename" id="feed_filename_default" class="text_big"
											value="<?php echo esc_attr( $this->initial_filename ); ?>"/>
									<label><span
												style="color:red">*</span><span> Use alpha-numeric value for filename.</span></br>
										<span style="color:red">*</span><span> If you use an existing file name, the file will be overwritten.</span></label>
								</div>
							</div>
							<?php $update = get_option( 'etcpf_db_upgrade_available' ) == 'true' ? true : false; ?>
							<div class="feed-right-row button-section">
								<input
								<?php if ($update) { echo 'disabled'; } ?>
								class="button button-primary button-hero"
								type="button"
								id="upload-to-etsy-button"
								onclick="etcpf_googledoGetFeed('Etsy' , this)"
								value="Next: Upload to Etsy"
								style="line-height:0;height: 35px;padding: 0 20px; margin: 10px auto"/>
								<div id="feed-error-display" style="color:red;margin: 10px;height: 35px;">
									&nbsp;
								</div>
							</div>
							<?php
							if ( $update ) {
								echo "<label><span
                                        style='color:red'>*</span><span> There's a new database update available for the Etsy plugin. Please upgrade it to enable the feed creation button. Also refresh shipping template to avoid potential issues.</span></br></label>";
								echo '<div>';
								echo '<div>';
								echo "<button id='etcpf_update_plugin_database' class='button' style='margin-top: 10px'>Update Database</button>";
								echo '</div>';
								echo '</div>';
							}
							?>
							<div id="feed-message-display" style="padding-top: 6px;">&nbsp;</div>
							<div id="cpf_feed_view"></div>
							<div id="feed-error-display"></div>
							<div id="feed-error-report"></div>
							<div id="feed-status-display">&nbsp;</div>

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
<script>
	const singleRadio = document.getElementById('singleRadio');
	const variationProfileSelect = document.getElementById('variation-profile-id');
	const multipleRadio = document.getElementById('multipleRadio');
	const variationDiv = document.getElementById('feed-level-variation-profiling');
	const noVariationProfile = document.getElementById('no-profile-message');
	const checkValidMessage = document.getElementById('feed-error-display');
	const checkIfAdvancedCommandIsPresent = document.getElementById('feed-advanced-text-default');

    

	if(variationDiv){
		if( variationProfileSelect.value === "single") {
			if(noVariationProfile){
				noVariationProfile.classList.add('message');
			} else {
				variationDiv.style.display = 'block';
			}
		} else {
			if(noVariationProfile){
				noVariationProfile.classList.remove('message');
			} else {
				variationDiv.style.display = 'none';
			}
		}
	} else {
		if(variationProfileSelect.value === "single"){
			if(noVariationProfile){
				noVariationProfile.classList.add('message');
			}
		}
	}
	if(checkIfAdvancedCommandIsPresent.value){
		jQuery("#display-advanced-command-message").html("You've used advanced command for this feed! Please update the command and create feed.");
	}

    

	let variationProfileName;
	variationProfileSelect.addEventListener('change', function() {
		if(variationProfileSelect.value === "single") {
			if( noVariationProfile ){
				noVariationProfile.classList.add('message');
			} else {
				variationDiv.style.display = 'block';
			}
		} else {
			if(checkValidMessage){
				checkValidMessage.style.display = "none";
			}
			if(noVariationProfile){
				noVariationProfile.classList.remove('message');
			} else {
				variationDiv.style.display = 'none';
			}
		}
	});

	jQuery('#variation-upload-type').on('change', function() {
		variationProfileName = jQuery(this).find('option:selected').text();
	});

	function changeText() {
		var linkText = document.getElementById("production-partner-btn");
		var newText = document.createElement("span");
		newText.id = "new-production-partner-text"; // Assigning the id
		newText.innerHTML = "If you have added production partner in Etsy, <a href='#' onclick='etcpf_updateProductionPartner(\"fromFeed\");'>Fetch production partners from Etsy</a>";
		linkText.parentNode.replaceChild(newText, linkText);
	}

	jQuery(document).on('change', '#variation-upload-type', function (event) {
		event.preventDefault();
		if (jQuery(this).val() === '0') {
			jQuery('.profile-variartion-notice').html("Please Select Appropriate variation Profile");
			return false;
		}
			etcpf_submit_this_form();
		});

	jQuery(document).ready(function() {
		jQuery('.production-basic-multiple').select2({
			width: '100%',
			placeholder: 'Select Production Partners',
			allowClear: true,
		});
		jQuery('#etsy-category-select').select2({
			width: '100%',
			placeholder: 'Select Etsy category',
			allowClear: true,
			ajax: {
				url: ajaxurl,
				type: 'POST',
				dataType: 'json',
				delay: 250,
				data: function (params) {
					return {
						action: 'exportfeed_etsy',
						feedpath: ETCPF.cmdFetchEtsyCategoriesList,
						search: params.term,
						security: ETCPF.ETCPF_nonce
					};
				},
				processResults: function (data) {
					if (data.success) {
						return {
							results: data.data.map(item => ({
								id: `${item.name}:${item.taxonomy_id}`,
								text: item.formatted_title,
								name: item.name,
								taxonomy_id: item.taxonomy_id,
								paths: item.paths,
								taxonomy_path: item.full_path_taxonomy_ids
							}))
						};
					} else {
						console.error('Error fetching categories:', data.message);
						return { results: [] };
					}
				},
				cache: true
			}
		}).on('select2:select', function (e) {
			let selectedData = e.params.data;
			let selectElement = jQuery('#etsy-category-select');
			selectElement.find('option').not(':selected').remove();

			let remoteCategoryValue = `${selectedData.paths}:${selectedData.taxonomy_id}`;

			if (jQuery('#remote_category').length) {
				jQuery('#remote_category').val(remoteCategoryValue);
			} else {
				jQuery('<input>', {
					type: 'hidden',
					id: 'remote_category',
					name: 'remote_category',
					value: remoteCategoryValue
				}).appendTo('.input-boxes');
			}

			// Set the values of other hidden fields
			jQuery('#etsy-category-path').val(selectedData.paths || '');
			jQuery('#etsy-taxonomy-path').val(selectedData.taxonomy_path || '');

			console.log('Category Path:', selectedData.paths);
			console.log('Taxonomy Path:', selectedData.taxonomy_path);
			console.log('Remote Category:', remoteCategoryValue);
		}).on('select2:clear', function () {
			// Clear the value when the select is cleared
			jQuery('#remote_category').val(''); // Clear the hidden input as well
			jQuery('#etsy-category-path').val('');
			jQuery('#etsy-taxonomy-path').val('');
		});

	});

	let etcpf_submit_this_form = function () {
		let data = {};
		if(singleRadio.selected){
			data['variation_upload_type'] = "single";
			data['variation_upload_profile'] = variationProfileName;
		} else if(multipleRadio.selected){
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
	etcpf_globalAjax(this, payload, function (error, data) {
		if (error) {
			console.log(error);
		} else {
			console.log(data)
			if (data.variation_type === 'single') {
				if(jQuery("#feed-error-display").text() == "Please select variation profile to proceed"){
					jQuery("#feed-error-display").html("");
					}
			jQuery(".profile-variartion-notice").css({'display': 'inline-block'});
			jQuery(".profile-variartion-notice").html(
				"This variation profile contains following variation attributes.<br> Variation Order: [" + data.variation_data + "] <br>" +
				"Value Format:<br>" + "<b>" + data.variation_result + "</b><br>" +
				" Variation attributes of products that are not included in variation profiles will also be uploaded to etsy <a target='_blank' href='" + window.origin + "/wp-admin/admin.php?page=etsy-export-feed-setting&task=profiling&action=edit&id=" + data.id + "'>View Detail</a>"
			);
			}
		}
	});
	}

 
</script>
