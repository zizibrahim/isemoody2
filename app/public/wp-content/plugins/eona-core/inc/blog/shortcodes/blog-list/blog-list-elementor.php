<?php

class EonaCoreElementorBlogListShortcode extends \Elementor\Widget_Base{
	
	public $object;
	
	function __construct(array $data = [], $args = null) {
		$this->set_object();
		parent::__construct($data, $args);
		
	}
	
	public function set_object(){
		$this->object = qode_framework_get_framework_root()->get_shortcodes()->get_shortcode('eona_core_blog_list');
	}
	
	public function get_name() {
		return $this->object->get_base();
	}
	
	public function get_title() {
		return $this->object->get_name();
	}
	
	public function get_script_depends() {
		return qode_framework_get_elementor_translator()->set_scripts( $this->object);
	}
	
	public function get_icon() {
		return 'qodef-custom-elementor-icon ' .  str_replace('_', '-', $this->get_name());
	}
	
	public function get_categories() {
		return [ 'qode' ];
	}
	
	protected function register_controls() {
		
		qode_framework_get_elementor_translator()->create_controls( $this, $this->object);
		
	}
	
	protected function render(){
		
		qode_framework_get_elementor_translator()->create_render( $this->object, $this->get_settings_for_display());
	}
	
}

eona_core_register_new_elementor_widget( new EonaCoreElementorBlogListShortcode() );