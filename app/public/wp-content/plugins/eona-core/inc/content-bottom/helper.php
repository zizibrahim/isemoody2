<?php

if ( ! function_exists( 'eona_core_get_content_bottom_area' ) ) {
    /**
     * Loads content bottom area HTML with all needed parameters
     */
    function eona_core_get_content_bottom_area() {
        $parameters = array();

        //Current page id
        $id = apply_filters( 'eona_core_filter_page_id', qode_framework_get_page_id() );

        //is content bottom area enabled for current page?
        $parameters['content_bottom_area'] = eona_core_get_post_value_through_levels( 'qodef_enable_content_bottom_area', $id );

        if ( $parameters['content_bottom_area'] === 'yes' ) {

            //Sidebar for content bottom area
            $parameters['content_bottom_area_sidebar'] = eona_core_get_post_value_through_levels( 'qodef_content_bottom_sidebar_custom_display', $id );

            //Content bottom area in grid
            $parameters['grid_class'] = ( eona_core_get_post_value_through_levels( 'qodef_content_bottom_in_grid', $id ) ) === 'yes' ? 'qodef-content-grid' : 'qodef-content-full-width';

            if ( is_active_sidebar( $parameters['content_bottom_area_sidebar'] ) ) {
                echo eona_core_get_template_part( 'content-bottom', 'templates/content-bottom', '', $parameters );
            }
        }
    }

    add_action( 'eona_action_before_footer_content', 'eona_core_get_content_bottom_area' );
}