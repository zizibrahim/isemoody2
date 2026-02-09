<?php
/*
Plugin Name: Eona Core
Plugin URI: https://qodeinteractive.com
Description: Plugin that adds portfolio post type, shortcodes and other modules
Author: Qode Themes
Author URI: https://qodeinteractive.com
Version: 1.2
Text Domain: eona-core
*/
if ( ! class_exists( 'EonaCore' ) ) {
	class EonaCore {
		private static $instance;

		function __construct() {
			$this->require_core();

			add_filter( 'qode_framework_filter_register_admin_options', array( $this, 'create_core_options' ) );

			add_action( 'qode_framework_action_before_options_init_' . EONA_CORE_OPTIONS_NAME, array( $this, 'init_core_options' ) );

			add_action( 'qode_framework_action_populate_meta_box', array( $this, 'init_core_meta_boxes' ) );

			// Include plugin assets
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

			// Make plugin available for translation
			add_action( 'plugins_loaded', array( $this, 'load_plugin_textdomain' ), 15 );
			// permission 15 is set in order to be after the qode-framework initialization

			// Add plugin's body classes
			add_filter( 'body_class', array( $this, 'add_body_classes' ) );

			// Hook to include additional modules when plugin loaded
			do_action( 'eona_core_action_plugin_loaded' );
		}

		public static function get_instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		function require_core() {
			require_once 'constants.php';
			require_once EONA_CORE_ABS_PATH . '/helpers/helper.php';

			// Hook to include additional files before modules inclusion
			do_action( 'eona_core_action_before_include_modules' );

			foreach ( glob( EONA_CORE_INC_PATH . '/*/include.php' ) as $module ) {
				include_once $module;
			}

			// Hook to include additional files after modules inclusion
			do_action( 'eona_core_action_after_include_modules' );
		}

		function create_core_options( $options ) {
			$eona_core_options_admin = new QodeFrameworkOptionsAdmin(
				EONA_CORE_MENU_NAME,
				EONA_CORE_OPTIONS_NAME,
				array(
					'label' => esc_html__( 'Eona Core Options', 'eona-core' ),
					'code'  => EonaCoreDashboard::get_instance()->get_code(),
				)
			);
			$options[]               = $eona_core_options_admin;

			return $options;
		}

		function init_core_options() {
			$qode_framework = qode_framework_get_framework_root();

			if ( ! empty( $qode_framework ) ) {
				$page = $qode_framework->add_options_page(
					array(
						'scope'       => EONA_CORE_OPTIONS_NAME,
						'type'        => 'admin',
						'slug'        => 'general',
						'title'       => esc_html__( 'General', 'eona-core' ),
						'description' => esc_html__( 'Global Theme Options', 'eona-core' ),
						'icon'        => 'fa fa-cog',
					)
				);

				// Hook to include additional options after default options
				do_action( 'eona_core_action_default_options_init', $page );
			}
		}

		function init_core_meta_boxes() {
			do_action( 'eona_core_action_default_meta_boxes_init' );
		}

		function enqueue_assets() {
			// CSS and JS dependency variables
			$style_dependency_array  = apply_filters( 'eona_core_filter_style_dependencies', array( 'eona-main' ) );
			$script_dependency_array = apply_filters( 'eona_core_filter_script_dependencies', array( 'eona-main-js' ) );

			// Hook to include additional scripts before plugin's main style
			do_action( 'eona_core_action_before_main_css' );

			// Enqueue plugin's main style
			wp_enqueue_style( 'eona-core-style', EONA_CORE_URL_PATH . 'assets/css/eona-core.min.css', $style_dependency_array );

			// Enqueue plugin's 3rd party scripts
			wp_enqueue_script( 'jquery-ui-core' );
			wp_enqueue_script( 'jquery-easing-1.3', EONA_CORE_URL_PATH . 'assets/plugins/jquery/jquery.easing.1.3.js', array( 'jquery' ), false, true );
			wp_enqueue_script( 'modernizr', EONA_CORE_URL_PATH . 'assets/plugins/modernizr/modernizr.js', array( 'jquery' ), false, true );

			// Hook to include additional scripts before plugin's main script
			do_action( 'eona_core_action_before_main_js' );

			// Enqueue plugin's main script
			wp_enqueue_script( 'eona-core-script', EONA_CORE_URL_PATH . 'assets/js/eona-core.min.js', $script_dependency_array, false, true );
		}

		function load_plugin_textdomain() {
			load_plugin_textdomain( 'eona-core', false, EONA_CORE_REL_PATH . '/languages' );
		}

		function add_body_classes( $classes ) {
			$classes[] = 'eona-core-' . EONA_CORE_VERSION;

			return $classes;
		}
	}
}

if ( ! function_exists( 'eona_core_instantiate_plugin' ) ) {
	function eona_core_instantiate_plugin() {
		EonaCore::get_instance();
	}

	add_action( 'qode_framework_action_load_dependent_plugins', 'eona_core_instantiate_plugin' );
}

if ( ! function_exists( 'eona_core_activation_trigger' ) ) {
	function eona_core_activation_trigger() {
		// Hook to add additional code on plugin activation
		do_action( 'eona_core_action_on_activation' );
	}

	register_activation_hook( __FILE__, 'eona_core_activation_trigger' );
}
if ( ! function_exists( 'eona_core_deactivation_trigger' ) ) {
	function eona_core_deactivation_trigger() {
		// Hook to add additional code on plugin deactivation
		do_action( 'eona_core_action_on_deactivation' );
	}

	register_deactivation_hook( __FILE__, 'eona_core_deactivation_trigger' );
}

if ( ! function_exists( 'eona_core_check_requirements' ) ) {
	function eona_core_check_requirements() {
		if ( ! defined( 'QODE_FRAMEWORK_VERSION' ) ) {
			add_action( 'admin_notices', 'eona_core_admin_notice_content' );
		}
	}

	add_action( 'plugins_loaded', 'eona_core_check_requirements' );
}

if ( ! function_exists( 'eona_core_admin_notice_content' ) ) {
	function eona_core_admin_notice_content() {
		echo sprintf( '<div class="notice notice-error"><p>%s</p></div>', esc_html__( 'Qode Framework plugin is required for Eona Core plugin to work properly. Please install/activate it first.', 'eona-core' ) );

		if ( function_exists( 'deactivate_plugins' ) ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
		}
	}
}
