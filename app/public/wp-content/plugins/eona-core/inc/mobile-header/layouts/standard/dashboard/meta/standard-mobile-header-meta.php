<?php

if ( ! function_exists( 'eona_core_add_standard_mobile_header_meta' ) ) {
    function eona_core_add_standard_mobile_header_meta( $page ) {
        $section = $page->add_section_element(
            array(
                'name'       => 'qodef_standard_mobile_header_section',
                'title'      => esc_html__( 'Standard Mobile Header', 'eona-core' ),
                'dependency' => array(
                    'show' => array(
                        'qodef_mobile_header_layout' => array(
                            'values' => 'standard',
                            'default_value' => ''
                        )
                    )
                )
            )
        );

        $section->add_field_element(
            array(
                'field_type'  => 'text',
                'name'        => 'qodef_standard_mobile_header_side_padding',
                'title'       => esc_html__( 'Header Side Padding', 'eona-core' ),
                'description' => esc_html__( 'Enter side padding for header area', 'eona-core' ),
                'args'        => array(
                    'suffix' => esc_html__( 'px or %', 'eona-core' )
                )
            )
        );
    }

    add_action( 'eona_core_action_after_page_mobile_header_meta_map', 'eona_core_add_standard_mobile_header_meta' );
}