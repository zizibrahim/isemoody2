<?php

if ( ! function_exists( 'eona_core_add_portfolio_single_navigation_options' ) ) {

	function eona_core_add_portfolio_single_navigation_options( $page ) {

		if ( $page ) {

			$page->add_field_element(
				array(
					'field_type'    => 'yesno',
					'name'          => 'qodef_portfolio_enable_navigation',
					'title'         => esc_html__( 'Navigation', 'eona-core' ),
					'description'   => esc_html__( 'Enabling this option will turn on portfolio navigation functionality', 'eona-core' ),
					'default_value' => 'yes'
				)
			);

			$page->add_field_element(
				array(
					'field_type'    => 'yesno',
					'name'          => 'qodef_portfolio_navigation_through_same_category',
					'title'         => esc_html__( 'Navigation Through Same Category', 'eona-core' ),
					'description'   => esc_html__( 'Enabling this option will make portfolio navigation sort through current category', 'eona-core' ),
					'default_value' => 'no',
					'dependency'    => array(
						'show' => array(
							'qodef_portfolio_enable_navigation' => array(
								'values'        => 'yes',
								'default_value' => 'yes'
							)
						)
					)
				)
			);

            $page->add_field_element(
                array(
                    'field_type'    => 'text',
                    'name'          => 'qodef_portfolio_overview_link',
                    'title'         => esc_html__( 'Project Overview Link', 'eona-core' ),
                    'description'   => esc_html__( 'Enter link to a "project overview" page', 'eona-core' ),
                    'dependency'    => array(
                        'show' => array(
                            'qodef_portfolio_enable_navigation' => array(
                                'values'        => 'yes',
                                'default_value' => 'yes'
                            )
                        )
                    )
                )
            );
		}
	}

	add_action( 'eona_core_action_after_portfolio_options_single', 'eona_core_add_portfolio_single_navigation_options' );
}