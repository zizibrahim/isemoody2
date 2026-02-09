<?php if ( ! empty( $caption ) ) { ?>
	<h6 class="qodef-m-caption" <?php qode_framework_inline_style( $caption_styles ); ?>>
        <?php echo wp_kses_post( $caption ); ?>
	</h6>
<?php } ?>