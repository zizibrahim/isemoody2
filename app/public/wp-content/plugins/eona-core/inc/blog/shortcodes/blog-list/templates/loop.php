<?php if ( $query_result->have_posts() ) {
    $page = $query_result->query['paged'];
    $i = 0;
	while ( $query_result->have_posts() ) : $query_result->the_post(); $i ++;
		$params['image_dimension'] = $this_shortcode->get_list_item_image_dimension( $params );
		$params['item_classes']    = $this_shortcode->get_item_classes( $params );

		if ( $layout == 'centered' ) {

		    if ( $page == 1 ) {
                $params['item_classes'] .= ' qodef-item--first-page ';

                if ( $i == 1 ) {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout . '-first', get_post_format(), $params );
                } else if ( $i % 3 == 0 || ($i - 1) % 3 == 0 ) {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout . '-half', get_post_format(), $params );
                } else {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout, get_post_format(), $params );
                }

            } else {

                if ( $i % 3 == 0 || ($i + 1) % 3 == 0 ) {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout . '-half', get_post_format(), $params );
                } else {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout, get_post_format(), $params );
                }

            }

        } else if ( $layout == 'standard-alternating' ) {

            if ( $page == 1 ) {
                $params['item_classes'] .= ' qodef-item--first-page ';

                if ( $i == 1 ) {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout . '-first', get_post_format(), $params );
                } else {
                    eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout, get_post_format(), $params );
                }

            } else {

                eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout, get_post_format(), $params );

            }

        } else {

            eona_core_list_sc_template_part( 'blog/shortcodes/blog-list', 'layouts/' . $layout, get_post_format(), $params );

        }

	endwhile; // End of the loop.
} else {
	eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/posts-not-found' );
}

wp_reset_postdata();