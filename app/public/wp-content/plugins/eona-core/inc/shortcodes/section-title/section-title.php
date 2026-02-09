<?php

if ( ! function_exists( 'eona_core_add_section_title_shortcode' ) ) {
	/**
	 * Function that add shortcode into shortcodes list for registration
	 *
	 * @param $shortcodes array
	 *
	 * @return array
	 */
	function eona_core_add_section_title_shortcode( $shortcodes ) {
		$shortcodes[] = 'EonaCoreSectionTitleShortcode';

		return $shortcodes;
	}

	add_filter( 'eona_core_filter_register_shortcodes', 'eona_core_add_section_title_shortcode' );
}

if ( class_exists( 'EonaCoreShortcode' ) ) {
	class EonaCoreSectionTitleShortcode extends EonaCoreShortcode {

		public function map_shortcode() {
			$this->set_shortcode_path( EONA_CORE_SHORTCODES_URL_PATH . '/section-title' );
			$this->set_base( 'eona_core_section_title' );
			$this->set_name( esc_html__( 'Section Title', 'eona-core' ) );
			$this->set_description( esc_html__( 'Shortcode that adds section title element', 'eona-core' ) );
			$this->set_category( esc_html__( 'Eona Core', 'eona-core' ) );
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'custom_class',
					'title'      => esc_html__( 'Custom Class', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'caption',
					'title'      => esc_html__( 'Caption', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'title',
					'title'      => esc_html__( 'Title', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'subtitle',
					'title'      => esc_html__( 'Subtitle', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'separator',
					'title'         => esc_html__( 'Separator', 'eona-core' ),
					'options'       => array_reverse( eona_core_get_select_type_options_pool( 'no_yes', false ) ),
					'default_value' => 'yes',
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'caption_color',
					'title'      => esc_html__( 'Caption Color', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'caption' => array(
								'values' => '',
							),
						),
					),
					'group'      => esc_html__( 'Caption Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'  => 'text',
					'name'        => 'line_break_positions',
					'title'       => esc_html__( 'Positions of Line Break', 'eona-core' ),
					'description' => esc_html__( 'Enter the positions of the words after which you would like to create a line break. Separate the positions with commas (e.g. if you would like the first, third, and fourth word to have a line break, you would enter "1,3,4")', 'eona-core' ),
					'dependency'  => array(
						'hide' => array(
							'title' => array(
								'values' => '',
							),
						),
					),
					'group'       => esc_html__( 'Title Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'disable_title_break_words',
					'title'         => esc_html__( 'Disable Title Line Break', 'eona-core' ),
					'description'   => esc_html__( 'Enabling this option will disable title line breaks for screen size 1024 and lower', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'no_yes', false ),
					'default_value' => 'no',
					'dependency'    => array(
						'hide' => array(
							'line_break_positions' => array(
								'values' => '',
							),
						),
					),
					'group'         => esc_html__( 'Title Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'title_tag',
					'title'         => esc_html__( 'Title Tag', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'title_tag' ),
					'default_value' => 'h1',
					'dependency'    => array(
						'hide' => array(
							'title' => array(
								'values' => '',
							),
						),
					),
					'group'         => esc_html__( 'Title Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'title_color',
					'title'      => esc_html__( 'Title Color', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'title' => array(
								'values' => '',
							),
						),
					),
					'group'      => esc_html__( 'Title Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'link',
					'title'      => esc_html__( 'Title Custom Link', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'title' => array(
								'values' => '',
							),
						),
					),
					'group'      => esc_html__( 'Title Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'target',
					'title'         => esc_html__( 'Custom Link Target', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'link_target' ),
					'default_value' => '_self',
					'dependency'    => array(
						'hide' => array(
							'link' => array(
								'values' => '',
							),
						),
					),
					'group'         => esc_html__( 'Title Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'offset',
					'title'      => esc_html__( 'Offset Title Horizontally (px)', 'eona-core' ),
					'group'      => esc_html__( 'Title Style', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'title' => array(
								'values' => '',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type'  => 'text',
					'name'        => 'different_color_chars_pos',
					'title'       => esc_html__( 'Different Color Characters Position', 'playroom-core' ),
					'description' => esc_html__( 'Enter the position of the character from which you would like to have different color.', 'eona-core' ),
					'group'       => esc_html__( 'Title Style', 'playroom-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'different_chars_color',
					'title'      => esc_html__( 'Different Character Color', 'eona-core' ),
					'group'      => esc_html__( 'Title Style', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'different_color_chars_pos' => array(
								'values' => '',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'subtitle_color',
					'title'      => esc_html__( 'Subtitle Color', 'eona-core' ),
					'group'      => esc_html__( 'Subtitle Style', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'subtitle' => array(
								'values' => '',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'indentation',
					'title'      => esc_html__( 'Subtitle Indentation (px)', 'eona-core' ),
					'group'      => esc_html__( 'Subtitle Style', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'subtitle' => array(
								'values' => '',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'textarea',
					'name'       => 'text',
					'title'      => esc_html__( 'Text', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'text_color',
					'title'      => esc_html__( 'Text Color', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'text' => array(
								'values' => '',
							),
						),
					),
					'group'      => esc_html__( 'Text Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'text_margin_top',
					'title'      => esc_html__( 'Text Margin Top', 'eona-core' ),
					'dependency' => array(
						'hide' => array(
							'text' => array(
								'values' => '',
							),
						),
					),
					'group'      => esc_html__( 'Text Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'separator_width',
					'title'      => esc_html__( 'Separator Width (px or %)', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'separator' => array(
								'values' => 'yes',
							),
						),
					),
					'group'      => esc_html__( 'Separator Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'separator_color',
					'title'      => esc_html__( 'Separator Color', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'separator' => array(
								'values' => 'yes',
							),
						),
					),
					'group'      => esc_html__( 'Separator Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'  => 'text',
					'name'        => 'separator_margin',
					'title'       => esc_html__( 'Separator Margin', 'eona-core' ),
					'description' => esc_html__( 'Enter margin in format: top right bottom left (e.g. 10px 5px 10px 5px)', 'eona-core' ),
					'dependency'  => array(
						'show' => array(
							'separator' => array(
								'values' => 'yes',
							),
						),
					),
					'group'       => esc_html__( 'Separator Style', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'select',
					'name'       => 'content_alignment',
					'title'      => esc_html__( 'Content Alignment', 'eona-core' ),
					'options'    => array(
						''       => esc_html__( 'Default', 'eona-core' ),
						'left'   => esc_html__( 'Left', 'eona-core' ),
						'center' => esc_html__( 'Center', 'eona-core' ),
						'right'  => esc_html__( 'Right', 'eona-core' ),
					),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'button',
					'title'         => esc_html__( 'Show Button', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'no_yes' ),
					'default_value' => 'no',
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'appear_animation',
					'title'         => esc_html__( 'Enable Appear Animation', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'yes_no', false ),
					'default_value' => 'no',
					'group'         => esc_html__( 'Animation Options', 'eona-core' ),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'separator_animation',
					'title'         => esc_html__( 'Enable Separator Animation', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'yes_no', false ),
					'default_value' => 'no',
					'group'         => esc_html__( 'Animation Options', 'eona-core' ),
					'dependency'    => array(
						'show' => array(
							'appear_animation' => array(
								'values'        => 'no',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'button_text',
					'title'      => esc_html__( 'Button Text', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'button_link',
					'title'      => esc_html__( 'Button Link', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'button_link_target',
					'title'         => esc_html__( 'Link Target', 'eona-core' ),
					'group'         => esc_html__( 'Button Style', 'eona-core' ),
					'options'       => eona_core_get_select_type_options_pool( 'link_target' ),
					'default_value' => '_self',
					'dependency'    => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'button_style',
					'title'         => esc_html__( 'Button Style', 'eona-core' ),
					'group'         => esc_html__( 'Button Style', 'eona-core' ),
					'options'       => array(
						'filled'   => esc_html__( 'Filled', 'eona-core' ),
						'outlined' => esc_html__( 'Outlined', 'eona-core' ),
						'textual'  => esc_html__( 'Textual', 'eona-core' ),
					),
					'default_value' => 'filled',
					'dependency'    => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type'    => 'select',
					'name'          => 'button_size',
					'title'         => esc_html__( 'Size', 'eona-core' ),
					'group'         => esc_html__( 'Button Style', 'eona-core' ),
					'options'       => array(
						''      => esc_html__( 'Normal', 'eona-core' ),
						'small' => esc_html__( 'Small', 'eona-core' ),
						'large' => esc_html__( 'Large', 'eona-core' ),
					),
					'default_value' => 'large',
					'dependency'    => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'text',
					'name'       => 'button_margin',
					'title'      => esc_html__( 'Button Margin', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'button_color',
					'title'      => esc_html__( 'Text Color', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'name'       => 'button_hover_color',
					'field_type' => 'color',
					'title'      => esc_html__( 'Text Hover Color', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'button_background_color',
					'title'      => esc_html__( 'Background Color', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'button_hover_background_color',
					'title'      => esc_html__( 'Background Hover Color', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'button_border_color',
					'title'      => esc_html__( 'Border Color', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
			$this->set_option(
				array(
					'field_type' => 'color',
					'name'       => 'button_hover_border_color',
					'title'      => esc_html__( 'Border Hover Color', 'eona-core' ),
					'group'      => esc_html__( 'Button Style', 'eona-core' ),
					'dependency' => array(
						'show' => array(
							'button' => array(
								'values'        => 'yes',
								'default_value' => 'no',
							),
						),
					),
				)
			);
		}

		public function render( $options, $content = null ) {
			parent::render( $options );
			$atts = $this->get_atts();

			$atts['holder_classes']   = $this->get_holder_classes( $atts );
			$atts['caption_styles']   = $this->get_caption_styles( $atts );
			$atts['title']            = $this->get_modified_title( $atts );
			$atts['title_styles']     = $this->get_title_styles( $atts );
			$atts['characters_data']  = $this->get_characters_data( $atts );
			$atts['subtitle_styles']  = $this->get_subtitle_styles( $atts );
			$atts['text_styles']      = $this->get_text_styles( $atts );
			$atts['separator_styles'] = $this->get_separator_styles( $atts );

			return eona_core_get_template_part( 'shortcodes/section-title', 'templates/section-title', '', $atts );
		}

		private function get_holder_classes( $atts ) {
			$holder_classes = $this->init_holder_classes();

			$holder_classes[] = 'qodef-section-title';
			$holder_classes[] = ! empty( $atts['content_alignment'] ) ? 'qodef-alignment--' . $atts['content_alignment'] : 'qodef-alignment--left';
			$holder_classes[] = $atts['disable_title_break_words'] === 'yes' ? 'qodef-title-break--disabled' : '';
			$holder_classes[] = ! empty( $atts['different_color_chars_pos'] ) ? 'qodef-different-color-chars' : '';
			$holder_classes[] = $atts['appear_animation'] === 'yes' ? 'qodef-appear-animation' : '';
			$holder_classes[] = $atts['separator_animation'] === 'yes' ? 'qodef-separator-animation' : '';

			return implode( ' ', $holder_classes );
		}

		private function get_caption_styles( $atts ) {
			$styles = array();

			if ( ! empty( $atts['caption_color'] ) ) {
				$styles[] = 'color: ' . $atts['caption_color'];
			}

			return $styles;
		}

		private function get_modified_title( $atts ) {
			$title = $atts['title'];

			if ( ! empty( $title ) && ! empty( $atts['line_break_positions'] ) ) {
				$split_title          = explode( ' ', $title );
				$line_break_positions = explode( ',', str_replace( ' ', '', $atts['line_break_positions'] ) );

				foreach ( $line_break_positions as $position ) {
					$position = intval( $position );
					if ( isset( $split_title[ $position - 1 ] ) && ! empty( $split_title[ $position - 1 ] ) ) {
						$split_title[ $position - 1 ] = $split_title[ $position - 1 ] . '<br />';
					}
				}

				$title = implode( ' ', $split_title );
			}

			return $title;
		}

		private function get_title_styles( $atts ) {
			$styles = array();

			if ( ! empty( $atts['title_color'] ) ) {
				$styles[] = 'color: ' . $atts['title_color'];
			}

			if ( $atts['offset'] !== '' && ! empty( $atts['offset'] ) ) {
				if ( qode_framework_string_ends_with_space_units( $atts['offset'] ) ) {
					$styles[] = 'margin-right: ' . $atts['offset'];
				} else {
					$styles[] = 'margin-right: ' . intval( $atts['offset'] ) . 'px';
				}
			}

			return $styles;
		}

		private function get_characters_data( $atts ) {
			$data = array();

			if ( ! empty( $atts['different_color_chars_pos'] ) ) {
				$data['data-char-pos'] = $atts['different_color_chars_pos'];
			}

			if ( ! empty( $atts['different_chars_color'] ) ) {
				$data['data-char-color'] = $atts['different_chars_color'];
			}

			return $data;
		}

		private function get_subtitle_styles( $atts ) {
			$styles = array();

			if ( $atts['indentation'] !== '' && ! empty( $atts['indentation'] ) ) {
				if ( $atts['content_alignment'] === 'right' ) {
					if ( qode_framework_string_ends_with_space_units( $atts['indentation'] ) ) {
						$styles[] = 'padding-right: ' . $atts['indentation'];
					} else {
						$styles[] = 'padding-right: ' . intval( $atts['indentation'] ) . 'px';
					}
				} else {
					if ( qode_framework_string_ends_with_space_units( $atts['indentation'] ) ) {
						$styles[] = 'padding-left: ' . $atts['indentation'];
					} else {
						$styles[] = 'padding-left: ' . intval( $atts['indentation'] ) . 'px';
					}
				}
			}

			if ( ! empty( $atts['subtitle_color'] ) ) {
				$styles[] = 'color: ' . $atts['subtitle_color'];
			}

			return $styles;
		}

		private function get_text_styles( $atts ) {
			$styles = array();

			if ( $atts['text_margin_top'] !== '' && ! empty( $atts['text_margin_top'] ) ) {
				if ( qode_framework_string_ends_with_space_units( $atts['text_margin_top'] ) ) {
					$styles[] = 'margin-top: ' . $atts['text_margin_top'];
				} else {
					$styles[] = 'margin-top: ' . intval( $atts['text_margin_top'] ) . 'px';
				}
			}

			if ( ! empty( $atts['text_color'] ) ) {
				$styles[] = 'color: ' . $atts['text_color'];
			}

			return $styles;
		}

		private function get_separator_styles( $atts ) {
			$styles = array();

			if ( $atts['separator_width'] != '' && ! empty( $atts['separator_width'] ) ) {
				if ( qode_framework_string_ends_with_space_units( $atts['separator_width'] ) ) {
					$styles[] = 'width: ' . $atts['separator_width'];
				} else {
					$styles[] = 'width: ' . intval( $atts['separator_width'] ) . 'px';
				}
			}

			if ( $atts['separator_color'] != '' ) {
				$styles[] = 'background-color: ' . $atts['separator_color'];
			}

			if ( $atts['separator_margin'] != '' ) {
				$styles[] = 'margin: ' . $atts['separator_margin'];
			}

			return $styles;
		}
	}
}
