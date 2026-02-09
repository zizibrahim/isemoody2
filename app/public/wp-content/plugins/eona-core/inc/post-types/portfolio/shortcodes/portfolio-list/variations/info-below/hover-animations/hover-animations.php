<?php

if ( ! function_exists( 'eona_core_filter_portfolio_list_info_below_animation_options' ) ) {
    function eona_core_filter_portfolio_list_info_below_animation_options( $options ) {
        $hover_option  = array();
        $option_filter = apply_filters( 'eona_core_filter_portfolio_list_info_below_animation_options', array() );
        $options_map   = eona_core_get_variations_options_map( $option_filter );

        $option = array(
            'field_type'    => 'select',
            'name'          => 'hover_animation_info-below',
            'title'         => esc_html__( 'Hover Animation', 'eona-core' ),
            'options'       => $option_filter,
            'default_value' => $options_map['default_value'],
            'dependency'    => array(
                'show' => array(
                    'layout' => array(
                        'values'        => 'info-below',
                        'default_value' => ''
                    )
                )
            ),
            'group'         => esc_html__( 'Layout', 'eona-core' ),
            'visibility'    => array( 'map_for_page_builder' => $options_map['visibility'] )
        );

        $hover_option[] = $option;

        return array_merge( $options, $hover_option );
    }

    add_filter( 'eona_core_filter_portfolio_list_hover_animation_options', 'eona_core_filter_portfolio_list_info_below_animation_options' );
}