<div <?php qode_framework_class_attribute( $holder_classes ); ?>>
    <?php eona_core_list_sc_template_part( 'post-types/testimonials/shortcodes/testimonials-list', 'post-info/tagline', '', $params ); ?>
    <div class="qodef-swiper-container" <?php qode_framework_inline_attr( $slider_attr, 'data-options' ); ?>>
        <div class="swiper-wrapper">
            <?php
            // Include items
            eona_core_template_part( 'post-types/testimonials/shortcodes/testimonials-list', 'templates/loop', '', $params );
            ?>
        </div>
        <?php eona_core_template_part( 'content', 'templates/swiper-pag', '', $params ); ?>
    </div>
</div>
<?php if ( $slider_navigation !== 'no' ) { ?>
	<div class="swiper-button-next testimonials <?php echo esc_attr( $skin ); ?> swiper-button-inside swiper-button-next-<?php echo esc_attr( $unique ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21.7 40.9">
            <polyline points=" 0.4 40.5 21.3 20.5 0.4 0.5 "/>
        </svg>
    </div>
	<div class="swiper-button-prev testimonials <?php echo esc_attr( $skin ); ?> swiper-button-inside swiper-button-prev-<?php echo esc_attr( $unique ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21.9 41">
            <polyline points=" 21.5 0.6 0.6 20.6 21.5 40.6 "/>
        </svg>
    </div>
<?php } ?>
