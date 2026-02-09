<?php

if ( ! function_exists( 'eona_core_add_blog_list_variation_simple_advanced' ) ) {
    function eona_core_add_blog_list_variation_simple_advanced( $variations ) {
        $variations['simple-advanced'] = esc_html__( 'Simple Advanced', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_blog_list_layouts', 'eona_core_add_blog_list_variation_simple_advanced' );
}
