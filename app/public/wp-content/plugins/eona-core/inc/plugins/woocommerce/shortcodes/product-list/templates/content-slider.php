<div <?php qode_framework_class_attribute( $holder_classes ); ?>>
    <div class="qodef-swiper-container" <?php qode_framework_inline_attr( $slider_attr, 'data-options' ); ?>>
        <div class="swiper-wrapper">
            <?php
            // Include items
            eona_core_template_part( 'plugins/woocommerce/shortcodes/product-list', 'templates/loop', '', $params );
            ?>
        </div>
    </div>
    <?php eona_core_template_part( 'content', 'templates/swiper-nav', '', $params ); ?>
    <?php eona_core_template_part( 'content', 'templates/swiper-pag', '', $params ); ?>
</div>