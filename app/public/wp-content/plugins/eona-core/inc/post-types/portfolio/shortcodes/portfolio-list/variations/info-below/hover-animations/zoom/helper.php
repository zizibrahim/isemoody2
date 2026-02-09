<?php

if ( ! function_exists( 'eona_core_filter_portfolio_list_info_below_zoom' ) ) {
    function eona_core_filter_portfolio_list_info_below_zoom( $variations ) {
        $variations['zoom'] = esc_html__( 'Zoom', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_portfolio_list_info_below_animation_options', 'eona_core_filter_portfolio_list_info_below_zoom' );
}