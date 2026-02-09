<div <?php qode_framework_class_attribute( $holder_classes ); ?> <?php qode_framework_inline_attrs( $data_attrs ); ?>>
	<div class="qodef-m-inner">
        <?php if ( $layout === 'line' ) { ?>
            <?php if ( ! empty( $title ) ) { ?>
                <<?php echo esc_attr( $title_tag ); ?> class="qodef-m-title" <?php qode_framework_inline_style( $title_styles ); ?>>
                    <?php echo esc_html( $title ); ?>
                </<?php echo esc_attr( $title_tag ); ?>>
            <?php } ?>
        <?php } ?>
		<div class="qodef-m-canvas" id="qodef-m-canvas-<?php echo esc_attr( $rand_number ); ?>">
            <span class="qodef-m-inner-border" <?php qode_framework_inline_style( $inner_border_styles ); ?>></span>
        </div>
		<?php if ( isset( $layout ) && $layout === 'custom' && ! empty( $custom_shape ) ) { ?>
			<div id="qodef-m-custom-canvas">
				<?php echo qode_framework_wp_kses_html( 'svg', $custom_shape ); ?>
			</div>
		<?php } ?>
        <?php if ( $layout !== 'line' ) { ?>
            <?php if ( ! empty( $title ) ) { ?>
                <<?php echo esc_attr( $title_tag ); ?> class="qodef-m-title" <?php qode_framework_inline_style( $title_styles ); ?>>
                    <?php echo esc_html( $title ); ?>
                </<?php echo esc_attr( $title_tag ); ?>>
            <?php } ?>
        <?php } ?>
        <?php if ( ! empty( $text ) ) { ?>
            <p class="qodef-m-text" <?php qode_framework_inline_style( $text_styles ); ?>><?php echo esc_html( $text ); ?></p>
        <?php } ?>
	</div>
</div>