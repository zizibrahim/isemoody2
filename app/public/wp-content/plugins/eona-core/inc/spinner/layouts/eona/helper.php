<?php

if ( ! function_exists( 'eona_core_add_eona_spinner_layout_option' ) ) {
    /**
     * Function that set new value into page spinner layout options map
     *
     * @param array $layouts  - module layouts
     *
     * @return array
     */
    function eona_core_add_eona_spinner_layout_option( $layouts ) {
        $layouts['eona'] = esc_html__( 'Eona', 'eona-core' );

        return $layouts;
    }

    add_filter( 'eona_core_filter_page_spinner_layout_options', 'eona_core_add_eona_spinner_layout_option' );
}