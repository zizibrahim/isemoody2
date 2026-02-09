<?php

if ( ! function_exists( 'eona_core_filter_clients_list_image_only_roll_over' ) ) {
    /**
     * Function that add variation layout for this module
     *
     * @param array $variations
     *
     * @return array
     */
    function eona_core_filter_clients_list_image_only_roll_over( $variations ) {
        $variations['roll-over'] = esc_html__( 'Roll Over', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_clients_list_image_only_animation_options', 'eona_core_filter_clients_list_image_only_roll_over' );
}