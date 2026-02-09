<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( defined( 'ENV' ) && ENV == 'development' ) {
	ini_set( 'display_startup_errors', 1 );
	ini_set( 'display_errors', 1 );
	error_reporting( E_ALL );
}
class ETCPF_SingleVariationPreparator {

	protected $variationupload_preparation;
	private $db;
	private $table;
	public 	$attributes;
	private $feedTable;
	private $preparationTable;
	private $profileTable;

	public function __construct() {
		// parent::__construct();
		global $wpdb;
		$this->db               = $wpdb;
		$this->table            = $this->db->prefix . 'etcpf_variationupload_preparation';
		$this->feedTable        = $this->db->prefix . 'etcpf_feeds';
		$this->preparationTable = $this->db->prefix . 'etcpf_variationupload_preparation';
		$this->profileTable     = $this->db->prefix . 'etcpf_profiles';
	}

	public function set() {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
			return;
		}
		
		if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
			return;
		}
		if ( isset( $_POST['data'] ) ) {
			parse_str( sanitize_text_field( wp_unslash( $_POST['data'] ) ), $this->attributes );
			exit;
		}
	}

	public function save() {

	}

	public function updateProfile() {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
			return;
		}
		
		if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
			return;
		}
		$data = array();
		$data = $_POST['data'];
		if ( isset( $data['variation_upload_profile'] ) && isset( $data['variation_upload_type'] ) ) {
			$tobeUpdated = array(
				'variation_upload_profile' => $data['variation_upload_profile'],
				'variation_upload_type'    => $data['variation_upload_type'],
			);
			$this->db->update( $this->feedTable, $tobeUpdated, array( 'id' => $data['feed_id'] ) );

			$profileData = $this->db->get_row("SELECT * FROM $this->profileTable WHERE profile_name = '{$data['variation_upload_profile']}'");
			$variationData = $this->db->get_results( "SELECT * FROM $this->preparationTable WHERE profile_id = {$profileData->id}", 'ARRAY_A' );
			$resulthtml    = '';
			$variations    = '';
			foreach ( $variationData as $key => $variationDatum ) {
				$resulthtml .= $variationDatum['prefix'] . $variationDatum['variation_attribute'] . $variationDatum['suffix'];
				$variations .= $variationDatum['variation_attribute'];
				if ( count( $variationData ) - 1 > $key ) {
					$resulthtml .= $profileData->attribute_seperator;
					$variations .= $profileData->attribute_seperator;
				}
			}


			wp_send_json(
				array(
					'success' => true,
					'data'    => array(
						'variation_data'   => $variations,
						'variation_result' => $resulthtml,
						'variation_type'   => $data['variation_upload_type'],
						'id'               => $profileData->id,
					),
				)
			);
			exit();
		}
	}

	public function _Initiate() {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
			return;
		}
		
		if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
			return;
		}
		$method    = array_key_exists( 'perform', $_POST ) ? sanitize_text_field( wp_unslash( $_POST['perform'] ) ) : null;
		$arguments = array_key_exists( 'params', $_POST ) ? is_array( $_POST['params'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['params'] ) ) : sanitize_text_field( wp_unslash( $_POST['params'] ) ) : array_map( 'sanitize_text_field', wp_unslash( $_POST ) );
		if ( ! is_array( $arguments ) ) {
			$arguments = array( $arguments );
		}
		if ( is_null( $method ) ) {
			echo json_encode(
				array(
					'success' => false,
					'msg'     => 'Methods was null',
				)
			);
		} elseif ( ! method_exists( $this, $method ) ) {
			echo json_encode(
				array(
					'success' => false,
					'msg'     => "Methods {$method} does not exists.",
				)
			);
		} else {
			call_user_func_array( array( $this, $method ), array( $arguments ) );
		}
	}

}

$OBJECT = new ETCPF_SingleVariationPreparator();
$OBJECT->_Initiate();
