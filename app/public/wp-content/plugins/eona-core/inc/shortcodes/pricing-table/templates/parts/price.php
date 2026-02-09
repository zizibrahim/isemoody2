<?php if ( ! empty( $price ) ) { ?>
	<div class="qodef-m-price" >
		<div class="qodef-m-price-wrapper" <?php qode_framework_inline_style( $price_styles ); ?>>
            <?php if ( ! empty( $currency ) ) { ?>
                <span class="qodef-m-price-currency" <?php qode_framework_inline_style( $currency_styles ); ?>><?php echo esc_html( $currency ); ?></span>
            <?php } ?>
			<span class="qodef-m-price-value"><?php echo esc_html( $price ); ?></span>
            <?php if ( ! empty( $label ) ) { ?>
                <h6 class="qodef-m-price-label" <?php qode_framework_inline_style( $label_styles ); ?>>/<?php echo esc_html( $label ); ?></h6>
            <?php } ?>
		</div>
	</div>
<?php } ?>