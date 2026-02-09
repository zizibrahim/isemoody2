<div id="etsyCategories">
	<?php
	function renderCategory( $category, $depth, $localcat, $local_cat_id ) {
		$padding       = 10 + $depth * 20;
		$taxonomy_path = $category->full_path_taxonomy_ids;
		$category_path = esc_attr( $category->category_path ) . ':' . esc_attr( $category->taxonomy_id );
		?>

		<div id="<?php echo esc_html( $category->category_name ); ?>" style='padding-left:<?php echo $padding; ?>px;  margin-top: 10px;'>
			<input type='radio' name='etsy_category' value="<?php echo $category_path; ?>"
			onclick='etcpf_etsy_custom_cat_tree("<?php echo esc_attr( $local_cat_id ); ?>",`<?php echo esc_attr( $localcat ); ?>`, this, <?php echo $depth; ?>, "<?php echo esc_html( $category->category_path ); ?>", "<?php echo esc_html( $taxonomy_path ); ?>")'/>
			<span><?php echo esc_html( $category->category_name ); ?></span>

			<?php if ( isset( $category->children ) && is_array( $category->children ) ) { ?>
				<div class='<?php echo esc_html( $category->category_name ); ?>' style='padding-left:<?php echo $padding + 10; ?>px; display:none;  margin-top: 10px;'>
					<?php
					foreach ( $category->children as $child ) {
						renderCategory( $child, $depth + 1, $localcat, $local_cat_id );
					}
					?>
				</div>
			<?php } ?>
		</div>

		<?php
	}

	if ( is_array( $cpf_categories ) && count( $cpf_categories ) > 0 ) {
		foreach ( $cpf_categories as $category ) {
			renderCategory( $category, 0, $cpf_localcat, $cpf_localCatId );
		}
	} else {
		echo "<div id='fetch-etsy-category' style='padding-left: 18px;'> The Etsy Category has been Updated. <a href='#' onclick=\"fetchEtsyCategories()\">Re-fetch categories</a></div>";
	}
	?>
</div>
<style>
	#etsyCategories {
		padding: 0px 0px 12px 20px;
	}
</style>
<script>
	function fetchEtsyCategories() {
		jQuery.ajax({
			url: ajaxurl,
			type: 'post',
			data: {
				action: 'exportfeed_etsy',
				feedpath: ETCPF.cmdRefetchEtsyCategories,
				security: ETCPF.ETCPF_nonce,
			},
			success: function(response) {
				alert('Etsy categories have been fetched Successfully');
				document.getElementById('etcpf_cboxClose').click();
			},
			error: function() {
				alert('Error in fetching Etsy categories!');
			}
		});
	}
</script>
