<?php

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

if ( ! class_exists( 'EonaCore_Qode_Quick_View_For_WooCommerce' ) ) {
	class EonaCore_Qode_Quick_View_For_WooCommerce {
		private static $instance;

		public function __construct() {
			add_action( 'init', array( $this, 'init' ), 20 );
		}

		/**
		 * @return EonaCore_Qode_Quick_View_For_WooCommerce
		 */
		public static function get_instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		public function init() {
			if ( qode_framework_is_installed( 'qode-quick-view' ) ) {
				// Set default button loop options.
				add_filter( 'qode_quick_view_for_woocommerce_filter_button_loop_position_default_value', array( $this, 'set_default_button_loop_position' ) );

				// Set svg icons.
				add_filter( 'qode_quick_view_for_woocommerce_filter_svg_icon', array( $this, 'set_svg_icons' ), 10, 2 );

				// Set button loop position.
				add_filter( 'qode_quick_view_for_woocommerce_filter_quick_view_button_loop_position', array( $this, 'set_button_loop_position' ), 10, 3 );

				add_filter( 'qode_quick_view_for_woocommerce_filter_is_product_lightbox_enabled', array( $this, 'disable_photo_swipe' ) );

				add_filter( 'qode_quick_view_for_woocommerce_filter_quick_view_button_wrapper_classes', array( $this, 'set_quick_view_theme_class' ) );
				add_filter( 'qode_quick_view_for_woocommerce_filter_set_quick_view_pop_up_classes', array( $this, 'set_quick_view_theme_class' ) );

				// Modify popup templates.
				$this->modify_popup_templates();
			}
		}

		public function set_default_button_loop_position() {
			return 'shortcode';
		}

		public function set_svg_icons( $html, $name ) {

			if ( 'close' === $name ) {
				$html = eona_core_get_svg_icon( 'close' );
			}

			return $html;
		}

		public function disable_photo_swipe( $supports ) {

			return eona_core_get_post_value_through_levels( 'qodef_woo_single_enable_image_lightbox' ) === 'photo-swipe';
		}

		public function set_button_loop_position( $button_position_map, $button_position, $is_block_template ) {
			if ( 'shortcode' === $button_position && ! $is_block_template ) {
				$button_position_map[ $button_position ] = array(
					'hook'     => array(
						'eona_core_action_pli_info_below_additional_image_content',
						'eona_core_action_pli_info_on_image_additional_content',
						'woocommerce_before_shop_loop_item_title',
					),
					'priority' => array(
						10,
						11,
						19,
					),
				);
			}

			return $button_position_map;
		}

		public function set_quick_view_theme_class( $classes ) {
			$classes[] = 'eona-theme';

			return $classes;
		}

		public function modify_popup_templates() {
			// Override on sale template.
			add_filter( 'qode_quick_view_for_woocommerce_filter_is_product_sale_flash_enabled', '__return_false' );
			add_action( 'qode_quick_view_for_woocommerce_action_product_image', 'eona_add_sale_flash_on_product' );

			// Add out of stock mark for product list item.
			add_action( 'qode_quick_view_for_woocommerce_action_product_image', 'eona_add_out_of_stock_mark_on_product' );

			// Add new mark for product list item.
			add_action( 'qode_quick_view_for_woocommerce_action_product_image', 'eona_add_new_mark_on_product' );

			// Add new mark for product list item.
			add_action( 'qode_quick_view_for_woocommerce_action_product_image', 'eona_add_new_mark_on_product', 11 );

			// Override product title.
			add_filter( 'qode_quick_view_for_woocommerce_filter_is_product_title_enabled', '__return_false' );
			add_action( 'qode_quick_view_for_woocommerce_action_product_summary', 'eona_core_woo_set_qode_quick_view_single_title', 5 );

			// Change star rating position.
			add_filter( 'qode_quick_view_for_woocommerce_filter_is_product_rating_enabled', '__return_false' );
			add_action( 'qode_quick_view_for_woocommerce_action_product_summary', 'woocommerce_template_single_rating', 9 );

			// Remove meta fields.
			add_filter( 'qode_quick_view_for_woocommerce_filter_is_product_meta_enabled', '__return_false' );

			if ( ! array( $this, 'disable_photo_swipe' ) ) {
				add_action(
					'qode_quick_view_for_woocommerce_action_before_quick_view_templates_load',
					function () {
						remove_action( 'woocommerce_product_thumbnails', 'woocommerce_show_product_thumbnails', 20 );
					}
				);
			}
		}
	}

	EonaCore_Qode_Quick_View_For_WooCommerce::get_instance();
}
