<?php eona_core_template_part( 'plugins/woocommerce/widgets/dropdown-cart', 'templates/parts/opener' ); ?>
<?php
if ( is_object( WC()->cart ) ) {
	$holder_classes = array( 'qodef-m-dropdown' );
	if ( WC()->cart->cart_contents_count == 0 ) {
		$holder_classes[] = 'qodef--empty-cart';
	}
	?>
	<div <?php qode_framework_class_attribute( $holder_classes ); ?>>
		<div class="qodef-m-dropdown-inner">
			<?php
			// Hook to include additional content before cart items.
			do_action( 'eona_core_action_woocommerce_before_side_area_cart_content' );

			if ( ! WC()->cart->is_empty() ) {
				eona_core_template_part( 'plugins/woocommerce/widgets/dropdown-cart', 'templates/parts/loop' );

				eona_core_template_part( 'plugins/woocommerce/widgets/dropdown-cart', 'templates/parts/order-details' );

				eona_core_template_part( 'plugins/woocommerce/widgets/dropdown-cart', 'templates/parts/button' );
			} else {
				// Include posts not found.
				eona_core_template_part( 'plugins/woocommerce/widgets/dropdown-cart', 'templates/parts/posts-not-found' );
			}
			?>
		</div>
	</div>
	<?php
}
