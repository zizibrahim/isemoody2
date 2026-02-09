<?php

abstract class EonaCoreHeader {
	private $overriding_whole_header = false;
    private $layout;
    private $layout_slug = '';
    private $search_layout;
	protected $default_header_height;
	protected $header_height;

	public function __construct() {
		$this->set_header_height();
		
		add_filter( 'eona_core_action_before_main_css', array( $this, 'enqueue_assets' ) );
		add_filter( 'eona_core_action_before_main_css', array( $this, 'enqueue_additional_assets' ) );
		add_filter( 'eona_filter_localize_main_js', array( $this, 'set_global_javascript_variables' ) );
		add_filter( 'eona_core_filter_content_margin', array( $this, 'get_content_margin' ) );
		add_filter( 'eona_core_filter_title_padding', array( $this, 'get_title_padding' ) );
		add_filter( 'eona_filter_add_inline_style', array( $this, 'set_inline_header_styles' ) );
		add_filter( 'eona_filter_header_inner_class', array( $this, 'set_header_inner_classes' ), 10, 2 );
        add_filter( 'eona_filter_mobile_header_inner_class', array( $this, 'set_header_inner_classes' ), 10, 2 );
		add_filter( 'eona_core_filter_nav_menu_wrapper_class', array( $this, 'set_nav_menu_wrapper_class') );
        add_filter( 'eona_core_filter_nav_menu_header_selector', array( $this, 'set_nav_menu_header_selector' ) );
        add_filter( 'eona_core_filter_nav_menu_narrow_header_selector', array( $this, 'set_nav_menu_narrow_header_selector' ) );
	}

    public function get_layout() {
        return $this->layout;
    }

    public function set_layout( $layout ) {
        $this->layout = $layout;
    }

    public function get_layout_slug() {
        return $this->layout_slug;
    }

    public function set_layout_slug( $layout_slug ) {
        $this->layout_slug = $layout_slug;
    }

    public function get_search_layout() {
        return $this->search_layout;
    }

    public function set_search_layout( $search_layout ) {
        $this->search_layout = $search_layout;
    }

    public function is_whole_header_override() {
        return $this->overriding_whole_header;
    }

    public function set_overriding_whole_header( $overriding_whole_header ) {
        $this->overriding_whole_header = $overriding_whole_header;
    }

    /**
     * swap dash with underscore
     *
     * header slug must be same as folder name, we're using dash as delimiter
     * options and metaboxes, we're using underscore as delimiter
     *
     * @return mixed
     */
    public function get_formatted_layout() {
        return str_replace( '-', '_', $this->get_layout() );
    }
	
	public function load_template( $parameters = array() ) {
		$parameters = apply_filters( 'eona_core_filter_header_template', $parameters );

        return eona_core_get_template_part( 'header/layouts/' . $this->get_layout(), 'templates/' . $this->get_layout(), $this->get_layout_slug(), $parameters );
	}
	
	public function enqueue_assets() {
		wp_enqueue_script( 'hoverIntent' );
	}
	
	public function enqueue_additional_assets() {
		return false;
	}
	
	public function set_global_javascript_variables( $global_vars ) {
		$global_vars['headerHeight'] = $this->header_height;
		
		return $global_vars;
	}
	
	public function get_header_transparency() {
        $background_color = eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_background_color' );
		
		if ( ! empty( $background_color ) ) {
			return ! preg_match( '/^#[a-f0-9]{6}$/i', $background_color ); // hex color is valid
		}
		
		return false;
	}

	public function content_behind_header() {
		$content_behind_header = eona_core_get_post_value_through_levels( 'qodef_content_behind_header' );

		return $content_behind_header == 'yes' ? true : false;
	}

	public function get_content_margin( $margin ) {
		
		if ( $this->get_header_transparency() || $this->content_behind_header() || is_404() ) {
			$margin += $this->header_height;
		}

		return $margin;
	}
	
	public function get_title_padding( $padding ) {
		
		if ( $this->get_header_transparency() || $this->content_behind_header() ) {
			$padding += $this->header_height;
		}
		
		return $padding;
	}
	
	function set_header_height() {
        $header_height = eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_height' );
		$header_height = ! empty( $header_height ) ? intval( $header_height ) : $this->default_header_height;
		
		$this->header_height = apply_filters( 'eona_core_filter_set_header_height', $header_height );
	}

    function set_header_inner_classes( $class, $layout ) {
        // Check is content in grid
        $class[] = eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_in_grid' ) == 'yes' ? 'qodef-content-grid' : '';

        // Check header skin
        $header_skin = eona_core_get_post_value_through_levels( 'qodef_header_skin' );
        if ( ! empty( $header_skin ) && $header_skin !== 'none' && $layout === 'default' ) {
            $class[] = 'qodef-skin--' . $header_skin;
        }

        return $class;
    }

	function set_nav_menu_wrapper_class( $class ) {
        $class .= eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_disable_top_border' ) == 'yes' ? 'qodef-border-top-disabled' : '';

        return $class;
    }
	
	public function set_inline_header_styles( $style ) {
		$styles = array();
		
		$height = eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_height' );

		if ( ! empty ( $height ) ) {
			$styles['height'] = intval( $height ) . 'px';
		}
		
		if ( ! empty( $styles ) ) {
			$style .= qode_framework_dynamic_style( '.qodef-header--' . $this->get_layout() . ' #qodef-page-header', $styles );
		}
		
		$inner_styles = array();
		
		$side_padding     = eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_side_padding' );
        $background_color = eona_core_get_post_value_through_levels( 'qodef_' . $this->get_formatted_layout() . '_header_background_color' );
		
		if ( ! empty( $side_padding ) ) {
			if ( qode_framework_string_ends_with_space_units( $side_padding ) ) {
				$inner_styles['padding-left']  = $side_padding;
				$inner_styles['padding-right'] = $side_padding;
			} else {
				$inner_styles['padding-left']  = intval( $side_padding ) . 'px';
				$inner_styles['padding-right'] = intval( $side_padding ) . 'px';
			}
		}

        if ( ! empty( $background_color ) ) {
            $inner_styles['background-color'] = $background_color;
        }
		
		if ( ! empty( $inner_styles ) ) {
			$style .= qode_framework_dynamic_style( '.qodef-header--' . $this->get_layout() . ' #qodef-page-header-inner', $inner_styles );
		}

		return $style;
	}

    public function set_nav_menu_header_selector( $selector ) {
        return $selector;
    }

    public function set_nav_menu_narrow_header_selector( $selector ) {
        return $selector;
    }
}