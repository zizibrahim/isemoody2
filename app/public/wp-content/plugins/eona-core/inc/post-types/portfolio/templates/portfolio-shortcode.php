<div class="qodef-grid-item <?php echo esc_attr( eona_core_get_page_content_sidebar_classes() ); ?>">
	<?php
		$queried_tax = get_queried_object();
		$tax         = $queried_tax->taxonomy;
		$tax_slug    = $queried_tax->slug;
		
		eona_core_generate_portfolio_archive_with_shortcode( $tax, $tax_slug );
	?>
</div>