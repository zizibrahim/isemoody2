<?php

if ( ! function_exists( 'eona_core_add_blog_list_variation_centered' ) ) {
    function eona_core_add_blog_list_variation_centered( $variations ) {
        $variations['centered'] = esc_html__( 'Centered', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_blog_list_layouts', 'eona_core_add_blog_list_variation_centered' );
}