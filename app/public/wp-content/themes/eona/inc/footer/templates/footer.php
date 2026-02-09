<footer id="qodef-page-footer">
	<?php
	// Hook to include additional content before page footer content
	do_action( 'eona_action_before_page_footer_content' );
	
	// Include module content template
	echo apply_filters( 'eona_filter_footer_content_template', eona_get_template_part( 'footer', 'templates/footer-content' ) );
	
	// Hook to include additional content after page footer content
	do_action( 'eona_action_after_page_footer_content' );
	?>
</footer>