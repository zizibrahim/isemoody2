<?php

if ( ! function_exists( 'eona_core_dependency_for_scroll_appearance_options' ) ) {
    /**
     * Function which return dependency values for global module options
     *
     * @return array
     */
    function eona_core_dependency_for_scroll_appearance_options() {
        return apply_filters( 'eona_core_filter_header_scroll_appearance_hide_option', $hide_dep_options = array() );
    }
}