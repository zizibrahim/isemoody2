<?php if ( $slider_navigation !== 'no' ) {
	$nav_next_classes = '';
	$nav_prev_classes = '';
	
	if ( isset( $unique ) && ! empty( $unique ) ) {
		$nav_next_classes = 'swiper-button-outside swiper-button-next-' . esc_attr( $unique );
		$nav_prev_classes = 'swiper-button-outside swiper-button-prev-' . esc_attr( $unique );
	}
	?>
	<div class="swiper-button-prev <?php echo esc_attr( $nav_prev_classes ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 31.4 59.1">
            <polyline points=" 30.8 0.6 0.6 29.6 30.8 58.6 " />
        </svg>
    </div>
	<div class="swiper-button-next <?php echo esc_attr( $nav_next_classes ); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 31.4 59.1">
            <polyline points=" 0.6 58.6 30.8 29.6 0.6 0.6 " />
        </svg>
    </div>
<?php } ?>