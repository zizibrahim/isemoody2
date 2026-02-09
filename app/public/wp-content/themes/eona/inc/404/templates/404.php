<?php

// Hook to include additional content before 404 page content
do_action( 'eona_action_before_404_page_content' );

// Include module content template
echo apply_filters( 'eona_filter_404_page_content_template', eona_get_template_part( '404', 'templates/404-content', '', eona_get_404_page_parameters() ) );

// Hook to include additional content after 404 page content
do_action( 'eona_action_after_404_page_content' );