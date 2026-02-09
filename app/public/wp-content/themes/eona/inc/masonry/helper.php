<?php

if ( ! function_exists( 'eona_register_masonry_scripts' ) ) {
    /**
     * Function that include modules 3rd party scripts
     */
    function eona_register_masonry_scripts() {
        wp_register_script( 'isotope', EONA_INC_ROOT . '/masonry/assets/js/plugins/isotope.pkgd.min.js', array( 'jquery' ), false, true );
        wp_register_script( 'packery', EONA_INC_ROOT . '/masonry/assets/js/plugins/packery-mode.pkgd.min.js', array( 'jquery' ), false, true );
    }
    add_action( 'eona_action_before_main_js', 'eona_register_masonry_scripts' );
}

if ( ! function_exists( 'eona_include_masonry_scripts' ) ) {
	/**
	 * Function that include modules 3rd party scripts
	 */
	function eona_include_masonry_scripts() {
        wp_enqueue_script( 'isotope' );
        wp_enqueue_script( 'packery' );
	}
}

if ( ! function_exists( 'eona_enqueue_masonry_scripts_for_templates' ) ) {
	/**
	 * Function that enqueue modules 3rd party scripts for templates
	 */
	function eona_enqueue_masonry_scripts_for_templates() {
		$post_type = apply_filters( 'eona_filter_allowed_post_type_to_enqueue_masonry_scripts', '' );
		
		if ( ! empty( $post_type ) && is_singular( $post_type ) ) {
			eona_include_masonry_scripts();
		}
	}
	
	add_action( 'eona_action_before_main_js', 'eona_enqueue_masonry_scripts_for_templates' );
}

if ( ! function_exists( 'eona_enqueue_masonry_scripts_for_shortcodes' ) ) {
	/**
	 * Function that enqueue modules 3rd party scripts for shortcodes
	 *
	 * @param $atts array
	 */
	function eona_enqueue_masonry_scripts_for_shortcodes( $atts ) {
		
		if ( isset( $atts['behavior'] ) && $atts['behavior'] == 'masonry' ) {
			eona_include_masonry_scripts();
		}
	}
	
	add_action( 'eona_core_action_list_shortcodes_load_assets', 'eona_enqueue_masonry_scripts_for_shortcodes' );
}

if ( ! function_exists( 'eona_register_masonry_scripts_for_list_shortcodes' ) ) {
    /**
     * Function that set module 3rd party scripts for list shortcodes
     *
     * @param array $scripts
     *
     * @return array
     */
    function eona_register_masonry_scripts_for_list_shortcodes( $scripts ) {

        $scripts['isotope'] = array(
            'registered' => true
        );
        $scripts['packery'] = array(
            'registered' => true
        );

        return $scripts;
    }

    add_filter( 'eona_core_filter_register_list_shortcode_scripts', 'eona_register_masonry_scripts_for_list_shortcodes' );
}