<?php
$n = 1;
foreach ( $cpf_products as $prod ) {
	$product = wc_get_product( $prod->id );
	$valid   = true;
	if ( $prod->stock <= 0 || $product->get_price() <= 0 ) {
		$valid = false;
	}
	?>
	<tr class="no-items">
		<th scope="row" class="check-column">
			<label class="screen-reader-text" for="cb-select-"<?php echo esc_attr( $prod->ID ); ?>>Check the product for bulk
				actions</label>
			<input id="cb-select-<?php echo esc_attr( $prod->id ); ?>" type="checkbox" name="post[]" value="<?php echo esc_attr( $prod->id ); ?>"
				   data-remote="<?php echo esc_attr( $prod->remote_category ); ?>">
			<input id="valid" type="hidden" name="check_data" value="<?php echo esc_attr( $valid ); ?>">
			<div class="locked-indicator"></div>
		</th>
		<td class="colspanchange"><?php echo esc_html( $n++ ); ?></td>
		<td class="colspanchange"><?php echo esc_html( $prod->title ); ?></td>
		<td class="colspanchange"><?php echo esc_html( $prod->stock ); ?></td>
		<td class="colspanchange"><?php echo esc_html( $product->get_price() ); ?></td>
		<td class="colspanchange remote_category"><?php echo esc_html( $prod->remote_category ); ?></td>
		<?php
		$view_more = '';
		$flag      = false;
		if ( ! isset( $prod->upload_details->error ) ) {
			$flag      = true;
			$view_more = ' | <a href="#" onclick="etcpf_view_etsy_uploaded_listing(' . $prod->id . ',this)">Details</a>';
		}
		?>
		<?php $word = ( true == $flag ) ? 'Update' : 'Upload'; ?>
		<td class="colspanchange">
			<a href="#" data-
			   onclick="etcpf_upload_listing(<?php echo esc_html( $prod->id . ",'" . $prod->remote_category . "'" ); ?>)"><?php echo esc_html( $word ); ?></a><?php echo esc_html( $view_more ); ?>
			<?php if ( $flag == true ) { ?>
				<input type="hidden" class="details_id" value="<?php echo esc_attr( $prod->upload_details->details_id ); ?>">
				<input type="hidden" class="shop_id" value="<?php echo esc_attr( $prod->upload_details->shop_id ); ?>">
				<input type="hidden" class="shipping_template_id"
					   value="<?php echo esc_attr( $prod->upload_details->shipping_template_id ); ?>">
				<input type="hidden" class="listing_id" value="<?php echo esc_attr( $prod->upload_details->shipping_template_id ); ?>">
				<input type="hidden" class="who_made" value="<?php echo esc_attr( $prod->upload_details->who_made ); ?>">
				<input type="hidden" class="when_made" value="<?php echo esc_attr( $prod->upload_details->when_made ); ?>">
				<input type="hidden" class="state" value="<?php echo esc_attr( $prod->upload_details->state ); ?>">
				<input type="hidden" class="is_supply" value="<?php echo esc_attr( $prod->upload_details->is_supply ); ?>">
			<?php } ?>
		</td>
	</tr>
<?php } ?>
