<?php if ( $tagline !== '' ) { ?>
    <span class="qodef-m-tagline" <?php qode_framework_inline_style( $this_shortcode->get_content_styles( $params ) ); ?>><?php echo esc_html( $tagline ); ?></span>
<?php } ?>