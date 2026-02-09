<?php

if ( ! function_exists( 'eona_core_add_fonts_options' ) ) {
	/**
	 * Function that add options for this module
	 */
	function eona_core_add_fonts_options() {
		$qode_framework = qode_framework_get_framework_root();

		$page = $qode_framework->add_options_page(
			array(
				'scope'       => EONA_CORE_OPTIONS_NAME,
				'type'        => 'admin',
				'slug'        => 'fonts',
				'title'       => esc_html__( 'Fonts', 'eona-core' ),
				'description' => esc_html__( 'Global Fonts Options', 'eona-core' ),
				'icon'        => 'fa fa-cog'
			)
		);

		if ( $page ) {
			$page->add_field_element(
				array(
					'field_type'    => 'yesno',
					'name'          => 'qodef_enable_google_fonts',
					'title'         => esc_html__( 'Enable Google Fonts', 'eona-core' ),
					'default_value' => 'yes',
					'args'          => array(
						'custom_class' => 'qodef-enable-google-fonts'
					)
				)
			);

			$google_fonts_section = $page->add_section_element(
				array(
					'name'       => 'qodef_google_fonts_section',
					'title'      => esc_html__( 'Google Fonts Options', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'qodef_enable_google_fonts' => array(
								'values'        => 'yes',
								'default_value' => ''
							)
						)
					)
				)
			);

			$page_repeater = $google_fonts_section->add_repeater_element(
				array(
					'name'        => 'qodef_choose_google_fonts',
					'title'       => esc_html__( 'Google Fonts to Include', 'eona-core' ),
					'description' => esc_html__( 'Choose Google Fonts which you want to use on your website', 'eona-core' ),
					'button_text' => esc_html__( 'Add New Google Font', 'eona-core' )
				)
			);

			$page_repeater->add_field_element( array(
				'field_type'  => 'googlefont',
				'name'        => 'qodef_choose_google_font',
				'title'       => esc_html__( 'Google Font', 'eona-core' ),
				'description' => esc_html__( 'Choose Google Font', 'eona-core' ),
				'args'        => array(
					'include' => 'google-fonts'
				)
			) );

			$google_fonts_section->add_field_element(
				array(
					'field_type'  => 'checkbox',
					'name'        => 'qodef_google_fonts_weight',
					'title'       => esc_html__( 'Google Fonts Weight', 'eona-core' ),
					'description' => esc_html__( 'Choose a default Google Fonts weights for your website. Impact on page load time', 'eona-core' ),
					'options'     => array(
						'100'  => esc_html__( '100 Thin', 'eona-core' ),
						'100i' => esc_html__( '100 Thin Italic', 'eona-core' ),
						'200'  => esc_html__( '200 Extra-Light', 'eona-core' ),
						'200i' => esc_html__( '200 Extra-Light Italic', 'eona-core' ),
						'300'  => esc_html__( '300 Light', 'eona-core' ),
						'300i' => esc_html__( '300 Light Italic', 'eona-core' ),
						'400'  => esc_html__( '400 Regular', 'eona-core' ),
						'400i' => esc_html__( '400 Regular Italic', 'eona-core' ),
						'500'  => esc_html__( '500 Medium', 'eona-core' ),
						'500i' => esc_html__( '500 Medium Italic', 'eona-core' ),
						'600'  => esc_html__( '600 Semi-Bold', 'eona-core' ),
						'600i' => esc_html__( '600 Semi-Bold Italic', 'eona-core' ),
						'700'  => esc_html__( '700 Bold', 'eona-core' ),
						'700i' => esc_html__( '700 Bold Italic', 'eona-core' ),
						'800'  => esc_html__( '800 Extra-Bold', 'eona-core' ),
						'800i' => esc_html__( '800 Extra-Bold Italic', 'eona-core' ),
						'900'  => esc_html__( '900 Ultra-Bold', 'eona-core' ),
						'900i' => esc_html__( '900 Ultra-Bold Italic', 'eona-core' )
					)
				)
			);

			$google_fonts_section->add_field_element(
				array(
					'field_type'  => 'checkbox',
					'name'        => 'qodef_google_fonts_subset',
					'title'       => esc_html__( 'Google Fonts Style', 'eona-core' ),
					'description' => esc_html__( 'Choose a default Google Fonts style for your website. Impact on page load time', 'eona-core' ),
					'options'     => array(
						'latin'        => esc_html__( 'Latin', 'eona-core' ),
						'latin-ext'    => esc_html__( 'Latin Extended', 'eona-core' ),
						'cyrillic'     => esc_html__( 'Cyrillic', 'eona-core' ),
						'cyrillic-ext' => esc_html__( 'Cyrillic Extended', 'eona-core' ),
						'greek'        => esc_html__( 'Greek', 'eona-core' ),
						'greek-ext'    => esc_html__( 'Greek Extended', 'eona-core' ),
						'vietnamese'   => esc_html__( 'Vietnamese', 'eona-core' )
					)
				)
			);

			$page_repeater = $page->add_repeater_element(
				array(
					'name'        => 'qodef_custom_fonts',
					'title'       => esc_html__( 'Custom Fonts', 'eona-core' ),
					'description' => esc_html__( 'Add custom fonts', 'eona-core' ),
					'button_text' => esc_html__( 'Add New Custom Font', 'eona-core' )
				)
			);

			$page_repeater->add_field_element( array(
				'field_type' => 'file',
				'name'       => 'qodef_custom_font_ttf',
				'title'      => esc_html__( 'Custom Font TTF', 'eona-core' ),
				'args'       => array(
					'allowed_type' => 'application/octet-stream'
				)
			) );

			$page_repeater->add_field_element( array(
				'field_type' => 'file',
				'name'       => 'qodef_custom_font_otf',
				'title'      => esc_html__( 'Custom Font OTF', 'eona-core' ),
				'args'       => array(
					'allowed_type' => 'application/octet-stream'
				)
			) );

			$page_repeater->add_field_element( array(
				'field_type' => 'file',
				'name'       => 'qodef_custom_font_woff',
				'title'      => esc_html__( 'Custom Font WOFF', 'eona-core' ),
				'args'       => array(
					'allowed_type' => 'application/octet-stream'
				)
			) );

			$page_repeater->add_field_element( array(
				'field_type' => 'file',
				'name'       => 'qodef_custom_font_woff2',
				'title'      => esc_html__( 'Custom Font WOFF2', 'eona-core' ),
				'args'       => array(
					'allowed_type' => 'application/octet-stream'
				)
			) );

			$page_repeater->add_field_element( array(
				'field_type' => 'text',
				'name'       => 'qodef_custom_font_name',
				'title'      => esc_html__( 'Custom Font Name', 'eona-core' ),
			) );

			// Hook to include additional options after module options
			do_action( 'eona_core_action_after_page_fonts_options_map', $page );
		}
	}

	add_action( 'eona_core_action_default_options_init', 'eona_core_add_fonts_options', eona_core_get_admin_options_map_position( 'fonts' ) );
}