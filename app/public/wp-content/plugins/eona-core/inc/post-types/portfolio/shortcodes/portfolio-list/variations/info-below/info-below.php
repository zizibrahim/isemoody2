<?php

if ( ! function_exists( 'eona_core_add_portfolio_list_variation_info_below' ) ) {
    function eona_core_add_portfolio_list_variation_info_below( $variations ) {

        $variations['info-below'] = esc_html__( 'Info Below', 'eona-core' );

        return $variations;
    }

    add_filter( 'eona_core_filter_portfolio_list_layouts', 'eona_core_add_portfolio_list_variation_info_below' );
}