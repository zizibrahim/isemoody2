<?php

if ( ! function_exists( 'eona_core_add_blog_list_variation_standard_alternating' ) ) {
    function eona_core_add_blog_list_variation_standard_alternating( $variations ) {
        $variations['standard-alternating'] = esc_html__( 'Standard Alternating', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_blog_list_layouts', 'eona_core_add_blog_list_variation_standard_alternating' );
}