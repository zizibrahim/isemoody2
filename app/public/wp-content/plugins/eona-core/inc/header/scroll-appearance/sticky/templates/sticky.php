<div class="qodef-header-sticky qodef-custom-header-layout <?php echo implode( ' ', apply_filters( 'eona_core_filter_sticky_header_class', array() ) ); ?>">
    <div class="qodef-header-sticky-inner <?php echo implode( ' ', apply_filters( 'eona_filter_header_inner_class', array(), 'sticky' ) ); ?>">
		<?php
		// Include logo
		eona_core_get_header_logo_image( array( 'sticky_logo' => true ) );
		
		// Include main navigation
		eona_core_template_part( 'header', 'templates/parts/navigation', '', array( 'menu_id' => 'qodef-sticky-navigation-menu' ) );
		
		// Include widget area one
		if ( is_active_sidebar( 'qodef-sticky-header-widget-area-one' ) ) { ?>
            <?php eona_core_get_header_widget_area('sticky'); ?>
	    <?php } ?>
    </div>
</div>
<div class="qodef-sticky-search-holder">
    <?php do_action( 'eona_core_action_after_sticky_header' ); ?>
</div>
