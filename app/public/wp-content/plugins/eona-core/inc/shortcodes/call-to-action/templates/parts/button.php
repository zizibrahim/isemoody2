<?php
if( ! empty( $button_params ) ) { ?>
	<div class="qodef-m-button">
		<?php echo EonaCoreButtonShortcode::call_shortcode( $button_params ); ?>
	</div>
<?php }