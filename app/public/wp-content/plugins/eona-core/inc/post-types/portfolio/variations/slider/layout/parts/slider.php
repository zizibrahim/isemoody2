<?php $unique =  wp_rand( 1000, 9999 ); ?>
<div class="qodef-media qodef-portfolio-single-slider qodef-swiper-container" data-options='{"slidesPerView":"1", "centeredSlides":"false", "unique":<?php echo esc_attr( $unique ); ?>, "slidesPerView1440":"auto", "slidesPerView1366":"auto", "slidesPerView1024":"auto", "slidesPerView768":"auto", "slidesPerView680":"auto", "slidesPerView480":"auto"}'>
    <div class="swiper-wrapper">
		<?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/media', 'slider'); ?>
    </div>
    <div class="swiper-button-next swiper-button-inside swiper-button-next-<?php echo esc_attr( $unique ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21.7 40.9">
            <polyline points=" 0.4 40.5 21.3 20.5 0.4 0.5 "/>
        </svg>
    </div>
    <div class="swiper-button-prev swiper-button-inside swiper-button-prev-<?php echo esc_attr( $unique ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21.9 41">
            <polyline points=" 21.5 0.6 0.6 20.6 21.5 40.6 "/>
        </svg>
    </div>
</div>