<?php

if ( ! function_exists( 'eona_core_add_blog_list_variation_standard_overlay' ) ) {
    function eona_core_add_blog_list_variation_standard_overlay( $variations ) {
        $variations['standard-overlay'] = esc_html__( 'Standard Overlay', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_blog_list_layouts', 'eona_core_add_blog_list_variation_standard_overlay' );
}
