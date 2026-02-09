<?php

if ( ! function_exists( 'eona_core_add_logo_options' ) ) {
	function eona_core_add_logo_options() {
		$qode_framework = qode_framework_get_framework_root();

		$page = $qode_framework->add_options_page(
			array(
				'scope'       => EONA_CORE_OPTIONS_NAME,
				'type'        => 'admin',
				'slug'        => 'logo',
				'icon'        => 'fa fa-cog',
				'title'       => esc_html__( 'Logo', 'eona-core' ),
				'description' => esc_html__( 'Global Logo Options', 'eona-core' ),
				'layout'      => 'tabbed'
			)
		);

		if ( $page ) {

			$header_tab = $page->add_tab_element(
				array(
					'name'        => 'tab-header',
					'icon'        => 'fa fa-cog',
					'title'       => esc_html__( 'Header Logo Options', 'eona-core' ),
					'description' => esc_html__( 'Set options for initial headers', 'eona-core' )
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'  => 'text',
					'name'        => 'qodef_logo_height',
					'title'       => esc_html__( 'Logo Height', 'eona-core' ),
					'description' => esc_html__( 'Enter logo height', 'eona-core' ),
					'args'        => array(
						'suffix' => esc_html__( 'px', 'eona-core' )
					)
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'    => 'image',
					'name'          => 'qodef_logo_main',
					'title'         => esc_html__( 'Logo - Main', 'eona-core' ),
					'description'   => esc_html__( 'Choose main logo image', 'eona-core' ),
					'default_value' => defined( 'EONA_ASSETS_ROOT' ) ? EONA_ASSETS_ROOT . '/img/logo.png' : '',
					'multiple'      => 'no'
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_logo_dark',
					'title'       => esc_html__( 'Logo - Dark', 'eona-core' ),
					'description' => esc_html__( 'Choose dark logo image', 'eona-core' ),
					'multiple'    => 'no'
				)
			);

			$header_tab->add_field_element(
				array(
					'field_type'  => 'image',
					'name'        => 'qodef_logo_light',
					'title'       => esc_html__( 'Logo - Light', 'eona-core' ),
					'description' => esc_html__( 'Choose light logo image', 'eona-core' ),
					'multiple'    => 'no'
				)
			);

			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_header_logo_options_map', $page, $header_tab );
		}
	}

	add_action( 'eona_core_action_default_options_init', 'eona_core_add_logo_options', eona_core_get_admin_options_map_position( 'logo' ) );
}