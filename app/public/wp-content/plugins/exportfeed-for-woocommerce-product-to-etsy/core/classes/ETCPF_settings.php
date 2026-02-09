<?php

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Piece of shit, not allowed' );
}
require_once ETCPF_PATH . '/EB_Controller.php';

class ETCPF_settings extends ETCPF_EB_Controller {


	public $db;

	private $table;

	function __construct() {
		parent::__construct();
		global $wpdb;
		$this->db    = $wpdb;
		$this->table = $this->db->prefix . 'etcpf_settings';
	}

	public function index() {
		$this->data['etsy_configuration'] = $this->settingValues();
		$this->data['exception_setting']  = $this->exceptionSettings();
		$this->data['cron_settings']      = $this->cronSettings();
		$this->etcpf_view( 'settings/settings', $this->data );
	}
	public function index_listings() {
		$this->data['etsy_configuration'] = $this->settingValues();
		$this->data['exception_setting']  = $this->exceptionSettings();
		$this->data['cron_settings']      = $this->cronSettings();
		$this->etcpf_view( 'settings/etsy_config', $this->data );
	}
	public function index_orders() {
		$this->data['etsy_configuration'] = $this->settingValues();
		$this->data['exception_setting']  = $this->exceptionSettings();
		$this->data['cron_settings']      = $this->cronSettings();
		$this->etcpf_view( 'settings/order_config', $this->data );
	}
	public function index_shippings() {
		require_once 'core/classes/etsyclient.php';
		$etsy = new ETCPF_Etsy();
		$etsy->listShippingTemplate();
	}

	public function settingValues() {
		$values = new stdClass();


		$values->variation_seperation = array(
			'pipe'  => '|',
			'hypon' => '-',
			'colon' => ':',
			'comma' => ',',
		);

		$values->who_made_it = array(
			'I did'                => 'i_did',
			'Collectively'         => 'collective',
			'Someone else made it' => 'someone_else',
		);

		$values->is_supply = array(
			'It is supply'            => '1',
			'Its is Finished product' => '0',
		);

		$values->when_made = array(
            "Made to Order" => "made_to_order",
            "Created between 2020 to 2025" => "2020_2025",
            "Created between 2010 to 2019" => "2010_2019",
            "Created between 2005 to 2009" => "2005_2009",
            "Created before 2005" => "before_2005",
            "Created between 2000 to 2004" => "2000_2004",
            'Created between 1990 to 1999' => "1990s",
            'Created between 1980 to 1989' => '1980s',
            'Created between 1970 to 1979' => '1970s',
            'Created between 1960 to 1969' => '1960s',
            'Created between 1950 to 1959' => '1950s',
            'Created between 1940 to 1949' => '1940s',
            'Created between 1930 to 1939' => '1930s',
            'Created between 1920 to 1929' => '1920s',
            'Created between 1910 to 1919' => '1910s',
            'Created between 1900 to 1909' => '1900s',
            'Created between 1800 to 1899' => '1800s',
            'Created between 1700 to 1799' => '1700s',
            'Created before 1700' => 'before_1700'
		);

		$values->state = array(
			'Draft'    => 'draft',
		);

		//setting values for weight and dimension_unit and sending to the view of the setting
		$values->etsy_weight_unit = array(
			'oz'	=> 'oz',
			'g'		=> 'g',
		);

		$values->etsy_dimensions_unit = array(
			'in'	=> 'in',
			'yd' => 'yd',
			'mm'    => 'mm',
			'cm'		=> 'cm',
			'm'	=> 'm'
		);

		$values->recipient = array();

		$values->occassion = array();

		/**
		 * This was used to set how old orders to fetch.
		 * Wow, since we are fetching order on the basis on last order fetch time, we wont need it.
		 * But we will keep it as comment for future reference.
		 */
		// $values->order_fetching_time_interval = array(
		// 'Daily'        => '1',
		// 'Two Days'     => '2',
		// 'Three Days'   => '3',
		// 'Five Days'    => '5',
		// 'Ten Days'     => '10',
		// '15 Days'      => '15',
		// 'Twenty Days'  => '20',
		// 'Monthly'      => '30',
		// 'Three Months' => '90',
		// 'Six Months'   => '180',
		// );

		return $values;
	}

	public function exceptionSettings() {
		return array(
			'title',
			'description',
			'price',
			'tags',
			'materials',
			'images',
		);
	}

	public function cronSettings() {
		$values                           = new stdClass();
		$values->order_fetch_interval     = $this->cronTime();
		$values->feed_submission_update_interval = $this->cronTimeForFeed();

		return $values;
	}

	public function cronTime() {
		return array(
			'fifteen_min'  => 'Fifteen Minutes',
			'thirty_min'   => 'Thirty Minutes',
			'three_hours'  => 'Three Hours',
			'six_hours'    => 'Six Hours',
			'twelve_hours' => 'Twelve Hours',
			'daily'        => 'Daily',
			// 'weekly' => 'Weekly', /doesn't exists in wp-cron
			'monthly'      => 'Monthly',
		);
	}
	public function cronTimeForFeed() {
		return array(
			'daily'        => 'Daily',
		);
	}



}
