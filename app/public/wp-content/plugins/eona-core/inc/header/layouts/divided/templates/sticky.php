<div class="qodef-header-sticky">
    <div class="qodef-header-sticky-inner">
	    <div class="qodef-divided-header-left-wrapper">
		    <?php
		    // Include widget area two
            eona_core_get_header_widget_area( 'sticky', 'two' );
		
		    // Include divided left navigation
		    eona_core_template_part( 'header/layouts/divided', 'templates/parts/left-navigation' ); ?>
	    </div>
	    <?php
	    // Include logo
	    eona_core_get_header_logo_image();
	    ?>
	    <div class="qodef-divided-header-right-wrapper">
		    <?php
		    // Include divided right navigation
		    eona_core_template_part( 'header/layouts/divided', 'templates/parts/right-navigation' );
		
		    // Include widget area one
            eona_core_get_header_widget_area('sticky'); ?>
	    </div>
    </div>
</div>
<div class="qodef-sticky-search-holder">
    <?php do_action( 'eona_core_action_after_sticky_header' ); ?>
</div>