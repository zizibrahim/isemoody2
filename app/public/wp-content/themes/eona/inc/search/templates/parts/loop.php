<?php

if ( have_posts() ) {
	while ( have_posts() ) : the_post();
	
		// Hook to include additional content before search item
		do_action( 'eona_action_before_search_item' );
		
		// Include post item
		echo apply_filters( 'eona_filter_search_item_template', eona_get_template_part( 'search', 'templates/parts/post' ), get_the_ID() );
		
		// Hook to include additional content after search item
		do_action( 'eona_action_after_search_item' );
		
	endwhile; // End of the loop.
} else {
	// Include posts not found
	eona_template_part( 'search', 'templates/parts/posts-not-found' );
}

wp_reset_postdata();