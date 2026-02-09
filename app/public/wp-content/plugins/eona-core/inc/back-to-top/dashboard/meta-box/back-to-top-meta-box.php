<?php

if ( ! function_exists( 'eona_core_add_back_to_top_meta_box' ) ) {
    /**
     * Function that add general options for this module
     */
    function eona_core_add_back_to_top_meta_box( $page ) {

        if ( $page ) {
            $page->add_field_element(
                array(
                    'field_type' => 'select',
                    'name'       => 'qodef_back_to_top',
                    'title'      => esc_html__( 'Enable Back to Top', 'eona-core' ),
                    'options'    => eona_core_get_select_type_options_pool( 'yes_no' )
                )
            );
        }
    }

    add_action( 'eona_core_action_after_general_page_meta_box_map', 'eona_core_add_back_to_top_meta_box', 9 );
}