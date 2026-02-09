<?php

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

if ( ! class_exists( 'EonaCore_Qode_Wishlist_For_WooCommerce' ) ) {
	class EonaCore_Qode_Wishlist_For_WooCommerce {
		private static $instance;

		public function __construct() {
			add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
		}

		/**
		 * @return EonaCore_Qode_Wishlist_For_WooCommerce
		 */
		public static function get_instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		public function init() {
			if ( qode_framework_is_installed( 'qode-wishlist' ) ) {
				// Set default values for plugin options
				add_filter( 'qode_wishlist_for_woocommerce_filter_add_to_wishlist_behavior_default_value', array( $this, 'set_default_add_to_wishlist_behavior' ) );

				// Set default button loop options
				add_filter( 'qode_wishlist_for_woocommerce_filter_button_loop_position_default_value', array( $this, 'set_default_button_loop_position' ) );

				// Set default button single options
				add_filter( 'qode_wishlist_for_woocommerce_filter_add_to_wishlist_type_default_value', array( $this, 'set_default_button_single_type' ) );
				add_filter( 'qode_wishlist_for_woocommerce_filter_button_single_position_default_value', array( $this, 'set_default_button_single_position' ) );

				// Set svg icons
				add_filter( 'qode_wishlist_for_woocommerce_filter_svg_icon', array( $this, 'set_svg_icons' ), 10, 2 );

				// Set button loop position
				add_filter( 'qode_wishlist_for_woocommerce_filter_add_to_wishlist_button_loop_position', array( $this, 'set_button_loop_position' ), 10, 3 );

				// Set default wishlist table options
				add_filter( 'qode_wishlist_for_woocommerce_filter_show_table_title_default_value', array( $this, 'set_default_table_show_title' ) );
				add_filter( 'qode_wishlist_for_woocommerce_filter_available_table_items_default_values', array( $this, 'set_default_table_items' ) );

				add_filter( 'qode_wishlist_for_woocommerce_filter_add_to_wishlist_wrapper_classes', array( $this, 'set_add_to_wishlist_theme_class' ) );
				add_filter( 'qode_wishlist_for_woocommerce_filter_wishlist_table_holder_classes', array( $this, 'set_add_to_wishlist_theme_class' ) );

				add_filter( 'qode_wishlist_for_woocommerce_filter_enable_share_default_value', array( $this, 'set_default_wishlist_page_social_share' ) );
			}
		}

		public function set_default_add_to_wishlist_behavior() {
			return 'view';
		}

		public function set_default_button_loop_position() {
			return 'shortcode';
		}

		public function set_default_button_single_type() {
			return 'icon-with-text';
		}

		public function set_default_button_single_position() {
			return 'after-add-to-cart';
		}

		public function set_svg_icons( $html, $name ) {
			if ( 'close' === $name ) {
				$html = eona_core_get_svg_icon( 'close' );
			}
			return $html;
		}

		public function set_button_loop_position( $button_position_map, $button_position, $is_block_template ) {
			if ( 'shortcode' === $button_position && ! $is_block_template ) {
				$button_position_map[ $button_position ] = array(
					'hook'     => array(
						'eona_core_action_pli_info_below_additional_content',
						'eona_core_action_pli_info_on_image_additional_content',
						'woocommerce_after_shop_loop_item_title',
					),
					'priority' => array(
						10,
						10,
						15,
					),
				);

				$shop_layout = eona_core_get_post_value_through_levels( 'qodef_product_list_item_layout' );
				if ( 'info-on-image' === $shop_layout ) {
					$button_position_map[ $button_position ]['priority'][2] = 19;
					$button_position_map[ $button_position ]['hook'][2]     = 'woocommerce_before_shop_loop_item_title';
				}
			}

			return $button_position_map;
		}

		public function set_default_table_show_title() {
			return 'no';
		}

		public function set_default_table_items() {
			return array(
				'price',
				'stock-status',
				'add-to-cart',
				'remove',
			);
		}

		public function set_default_wishlist_page_social_share() {
			return 'no';
		}

		public function set_add_to_wishlist_theme_class( $classes ) {
			$classes[] = 'eona-theme';

			return $classes;
		}
	}

	EonaCore_Qode_Wishlist_For_WooCommerce::get_instance();
}
