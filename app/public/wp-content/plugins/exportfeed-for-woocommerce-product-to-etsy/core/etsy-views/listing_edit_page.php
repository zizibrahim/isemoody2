
<style type="text/css">
	th {
		text-align: left;
	}
</style>
<?php
	$data  = unserialize( $cpf_item->data );
	$datas = json_decode( $cpf_item->prepared_data );
?>
<div class="wrap">
	<h1>
		Edit Item : <?php echo esc_html( $data->title ); ?>
		<?php etcpf_get_gif_loader( 'etcpf_gif_loader', array( 'max-height' => '15px; margin-left: 4px' ) ); ?>
	</h1>
	<div id="edit_etsy_msg_box" class="updated settings-error">
		<p>Edit your product and submit to etsy store. </p>
	</div>
	<div id="poststuff">
		<div id="post-body" class="metabox-holder columns-2">
			<div id="postbox-container-3" class="postbox-container">
				<input type="hidden" name="listing_id" value="<?php echo esc_attr( $cpf_item->listing_id ); ?>"/>
				<input type="hidden" name="item_id" value="<?php echo esc_attr( $cpf_item->id ); ?>"/>
				<table id="edit_listing_etsy">
					<tr>
						<th>Title</th>
						<td>
							<input type="text" name="item_title" readonly value="<?php echo esc_attr( $data->title ); ?>"/>
						</td>
						<td id="title_msg_box">

						</td>
					</tr>
					<tr>
						<th>Quantity</th>
						<td><input type="text" name="item_quantity" readonly value="<?php echo esc_attr( $data->quantity ); ?>"/></td>
						<td>

						</td>
					</tr>
					<tr>
						<th>Price</th>
						<td><input type="text" name="item_price" readonly value="<?php echo esc_attr( $data->price ); ?>"/></td>
						<td></td>
					</tr>
					<tr>
						<th>Who Made It?</th>
						<td>
							<?php
							// echo '<pre>';
							// print_r('abc');
							// echo '</pre>';die;
							$who_made = $this->get_config( 'who_made' );
							$this->parseSettingOptions( $who_made );
							?>
						</td>
						<td></td>
					</tr>
					<tr>
						<th>When It Was Made?</th>
						<td>
							<input type="text" value="<?php echo esc_attr( $data->when_made ); ?>" name="when_made">
						</td>
						<td></td>
					</tr>
					<tr>
						<th>State</th>
						<td>
							<?php
							$state = $this->get_config( 'state' );
							$this->parseSettingOptions( $state );
							?>
						</td>
						<td id="state_msg_box"></td>
					</tr>
					<tr>
						<th>Shipping Template</th>
						<td>
							<?php echo wp_kses( $this->get_shipping_listing( $data->shipping_template_id ), etcpf_kses_criteria() ); ?>
						</td>
					</tr>
					<tr>
						<th></th>
						<td>
							<button class="button button-primary" id="update_btn" onclick="etcpf_updateListing()">Update in
								Etsy
							</button>
						</td>
					</tr>
				</table>
			</div>
		</div>
	</div>
</div>
<script type="text/javascript">
	jQuery(document).ready(function () {
		var html = '<p style="">';
		html += '<strong>Notice:</strong> Product is active. Etsy charges standard fees for active listings. <a href="https://www.etsy.com/legal/fees/" target="_blank">Learn more</a>';
		html += '</p>';

		var state = jQuery('#state').val();
		if (state == 'active')
			jQuery('#edit_etsy_msg_box').html(html);
		jQuery('#state').change(function () {
			var state = jQuery(this).val();
			if (state == 'active')
				jQuery('#state_msg_box').html(html);
		});
	});
</script>
<?php exit(); ?>
