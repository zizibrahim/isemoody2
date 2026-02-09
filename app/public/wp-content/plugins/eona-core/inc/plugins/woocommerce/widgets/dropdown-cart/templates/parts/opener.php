<a itemprop="url" class="qodef-m-opener" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
	<span class="qodef-m-opener-icon"><?php eona_core_render_svg_icon('cart'); ?></span>
	<span class="qodef-m-opener-count"><?php if ( is_object( WC()->cart ) ) { echo WC()->cart->cart_contents_count; } ?></span>
</a>