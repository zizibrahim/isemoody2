<?php

if ( ! function_exists( 'eona_core_add_nav_menu_options' ) ) {
	function eona_core_add_nav_menu_options() {
		$qode_framework = qode_framework_get_framework_root();
		
		$page = $qode_framework->add_options_page(
			array(
				'scope' => array( 'nav_menu_item' ),
				'type'  => 'nav-menu'
			)
		);
		
		if ( $page ) {
			$page->add_field_element(
				array(
					'field_type' => 'checkbox',
					'name'       => 'qodef-enable-mega-menu',
					'title'      => esc_html__( 'Enable Mega Menu', 'eona-core' ),
					'options'    => array(
						'enable' => esc_html__( 'Enable', 'eona-core' )
					),
					'args'       => array(
						'depth' => 0
					)
				)
			);

            $page->add_field_element(
                array(
                    'field_type' => 'checkbox',
                    'name'       => 'qodef-enable-anchor-link',
                    'title'      => esc_html__( 'Enable Anchor Link', 'eona-core' ),
                    'options'    => array(
                        'enable' => esc_html__( 'Enable', 'eona-core' )
                    )
                )
            );
			
			$page->add_field_element(
				array(
					'field_type' => 'select',
					'name'       => 'qodef-menu-item-appearance',
					'title'      => esc_html__( 'Menu Item Appearance', 'eona-core' ),
					'options'    => array(
						'none'      => esc_html__( 'None', 'eona-core' ),
						'hide-item' => esc_html__( 'Hide Item', 'eona-core' ),
						'hide-link' => esc_html__( 'Hide Link', 'eona-core' ),
						'hide-label' => esc_html__( 'Hide Label', 'eona-core' )
					)
				)
			);
			
			$page->add_field_element(
				array(
					'field_type' => 'iconpack',
					'name'       => 'qodef-menu-item-icon-pack',
					'title'      => esc_html__( 'Icon Pack', 'eona-core' ),
					'args'       => array(
						'width' => 'thin'
					)
				)
			);
			
			$custom_sidebars = eona_core_get_custom_sidebars();
			if ( ! empty( $custom_sidebars ) && count( $custom_sidebars ) > 1 ) {
				$page->add_field_element(
					array(
						'field_type'  => 'select',
						'name'        => 'qodef-enable-mega-menu-widget',
						'title'       => esc_html__( 'Custom Sidebar', 'eona-core' ),
						'description' => esc_html__( 'Choose a custom sidebar to display on wide menu', 'eona-core' ),
						'options'     => $custom_sidebars,
						'args'        => array(
							'depth' => 1
						)
					)
				);
			}
		}
	}
	
	add_action( 'qode_framework_action_custom_nav_menu_fields', 'eona_core_add_nav_menu_options' );
}