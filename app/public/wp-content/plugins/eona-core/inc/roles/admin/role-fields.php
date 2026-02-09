<?php

if ( ! function_exists( 'eona_core_add_admin_user_options' ) ) {
    /**
     * Function that add global user options
     */
    function eona_core_add_admin_user_options() {
        $qode_framework = qode_framework_get_framework_root();
        $roles_social_scope = apply_filters( 'eona_core_filter_role_social_array', array( 'administrator', 'author' ));

        $page = $qode_framework->add_options_page(
            array(
                'scope' => $roles_social_scope,
                'type'  => 'user',
                'title' => esc_html__( 'Social Networks', 'eona-core' ),
                'slug'  => 'admin-options',
            )
        );

        if ( $page ) {
            $page->add_field_element(
                array(
                    'field_type'  => 'text',
                    'name'        => 'qodef_user_facebook',
                    'title'       => esc_html__( 'Facebook', 'eona-core' ),
                    'description' => esc_html__( 'Enter user Facebook profile URL', 'eona-core' ),
                )
            );

            $page->add_field_element(
                array(
                    'field_type'  => 'text',
                    'name'        => 'qodef_user_instagram',
                    'title'       => esc_html__( 'Instagram', 'eona-core' ),
                    'description' => esc_html__( 'Enter user Instagram profile URL', 'eona-core' ),
                )
            );

            $page->add_field_element(
                array(
                    'field_type'  => 'text',
                    'name'        => 'qodef_user_twitter',
                    'title'       => esc_html__( 'Twitter', 'eona-core' ),
                    'description' => esc_html__( 'Enter user Twitter profile URL', 'eona-core' ),
                )
            );

            $page->add_field_element(
                array(
                    'field_type'  => 'text',
                    'name'        => 'qodef_user_linkedin',
                    'title'       => esc_html__( 'LinkedIn', 'eona-core' ),
                    'description' => esc_html__( 'Enter user LinkedIn profile URL', 'eona-core' ),
                )
            );

            $page->add_field_element(
                array(
                    'field_type'  => 'text',
                    'name'        => 'qodef_user_pinterest',
                    'title'       => esc_html__( 'Pinterest', 'eona-core' ),
                    'description' => esc_html__( 'Enter user Pinterest profile URL', 'eona-core' ),
                )
            );

            // Hook to include additional options after module options
            do_action( 'eona_core_action_after_admin_user_options_map', $page );
        }
    }

    add_action( 'eona_core_action_register_role_custom_fields', 'eona_core_add_admin_user_options' );
}