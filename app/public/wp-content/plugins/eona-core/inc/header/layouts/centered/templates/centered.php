<?php

// Include logo
eona_core_get_header_logo_image(); ?>
<div class="qodef-centered-header-wrapper <?php echo apply_filters( 'eona_core_filter_nav_menu_wrapper_class', '' ); ?>">
	<?php
	// Include widget area two
    eona_core_get_header_widget_area( '', 'two' );
	
	// Include main navigation
	eona_core_template_part( 'header', 'templates/parts/navigation' );
	
	// Include widget area one
    eona_core_get_header_widget_area(); ?>
</div>