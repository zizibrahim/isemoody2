<?php

class CenteredHeader extends EonaCoreHeader {
	private static $instance;

	public function __construct() {
        $this->set_layout( 'centered' );
        $this->set_search_layout('under-header');
		$this->default_header_height = 192;

		parent::__construct();
	}

	public static function get_instance() {
        if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}
}