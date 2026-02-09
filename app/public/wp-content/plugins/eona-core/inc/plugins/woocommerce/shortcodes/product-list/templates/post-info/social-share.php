<?php if ( class_exists( 'EonaCoreSocialShareShortcode' ) ) { ?>
	<div class="qodef-woo-product-social-share">
		<?php
		$params = array();
		$params['title'] = esc_html__( 'Share:', 'eona-core' );
		
		echo EonaCoreSocialShareShortcode::call_shortcode( $params ); ?>
	</div>
<?php } ?>