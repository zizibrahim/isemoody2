<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! is_admin() ) {
	die( 'Permission Denied' );
}
define( 'XMLRPC_REQUEST', true );
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return;
}
ob_start( null );
require_once dirname( __FILE__ ) . '/../../../etsy-export-feed-wpincludes.php';
require_once dirname( __FILE__ ) . '/../../classes/etsyclient.php';
if ( defined( 'ENV' ) ) {
	ini_set( 'display_startup_errors', 1 );
	ini_set( 'display_errors', 1 );
	error_reporting( E_ALL );
}

class ETCPF_Customfeed {

	public function __construct( $method ) {
		global $etcore;
		$this->etcore = $etcore;
		$this->etcore->trigger( 'etcpf_init_feeds' );
		add_action( 'etcpf_custom_main_feed_hook_' . $method, array( $this, $method ) );
		do_action( 'etcpf_custom_main_feed_hook_' . $method );
	}

	public function index() {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
			return;
		}

		if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
			return;
		}
		if ( ! $_POST ) {
			$this->set_output(
				array(
					'status' => 'error',
					'msg'    => 'No post parameters supplied',
				)
			);
		} else {
			$requestCode          = 'Etsy';
			$filename             = sanitize_text_field( $this->post( 'filename' ) );
			$feedIdentifier       = sanitize_text_field( $this->post( 'feed_identifier' ) );
			$saved_feed_id        = intval( $this->post( 'feed_id' ) );
			$feed_list            = sanitize_text_field( $this->post( 'feed_ids' ) ); // For Aggregate Feed Provider
			$feedLimit            = sanitize_text_field( $this->post( 'feedLimit' ) );
			$feed_type            = intval( $this->post( 'feed_type' ) );
			$feed_id              = intval( $this->post( 'id' ) );
			$data                 = $this->post( 'products' );
			$selectedProductArray = json_decode( stripslashes( $data ), true );
			$shippingTemplateId   = sanitize_text_field( $this->post( 'shipping_template_id' ) );
			$variation_upload_profile = sanitize_text_field( $this->post('variationUploadType') );
			$variation_upload_type = sanitize_text_field( $this->post( 'variationProfileName' ) );
			$production_partner_ids = sanitize_text_field( $this->post( 'productionPartners' ) );
			$processing_profile_id  = sanitize_text_field( $this->post( 'processingProfileId' ) );

			if ( empty( $selectedProductArray ) ) {
				$this->set_output(
					array(
						'status'        => 'error',
						'type'          => 'info',
						'msg'           => 'Items not selected. Please select at least an item to create feed.',
						'response code' => 200,
					)
				);
				exit();
			}

			global $wpdb;
			$feed_table = $wpdb->prefix . 'etcpf_feeds';
			$categories             = json_decode( stripslashes( $this->post( 'categories' ) ), true );
			error_log("Categories1: " . print_r($categories,true));
			if(null == $categories) {
				error_log('here');
				$categories             = (array) json_decode( $this->post( 'categories' ),true );
			}
			error_log("Categories2: " . print_r($categories,true));

			$this->etcore->feedType = 1;
			if ( empty( $filename ) ) {
				$this->set_output(
					array(
						'status' => 'error',
						'type'   => 'info',
						'msg'    => 'Error: Please mention file name for the feed',
					)
				);
			}
			/* Check if directory is writable */
			$dir = ETCPF_FeedFolder::uploadRoot();
			if ( ! is_writable( $dir ) ) {
				$this->set_output(
					array(
						'status' => 'error',
						'msg'    => "Error: Folder {$dir} must be writable",
					)
				);
			}
			$dir = ETCPF_FeedFolder::uploadFolder();

			if ( ! is_dir( $dir ) ) {
				mkdir( $dir );
				mkdir( $dir . 'Etsy/' );
			}
			if ( ! is_writable( $dir ) ) {
				$this->set_output(
					array(
						'status' => 'error',
						'msg'    => "Error: Folder {$dir} must be writable ",
					)
				);
			}
			$providerFile = 'feeds/etsy/feed.php';

			if ( ! file_exists( dirname( __FILE__ ) . '/../../' . $providerFile ) ) {
				if ( ! class_exists( 'ETCPF_EtsyFeed' ) ) {
					$this->set_output(
						array(
							'status' => 'error',
							'msg'    => 'Error: Provider file not found.',
						)
					);
				}
			}

			$providerFileFull = dirname( __FILE__ ) . '/../../' . $providerFile;
			if ( file_exists( $providerFileFull ) ) {
				include_once realpath( $providerFileFull );
			}

			if ( $filename == '' ) {
				$filename = 'feed' . rand( 10, 1000 );
			}
			$params        = array(
				'filename'   => $filename,
				'categories' => $categories,
				'products'   => $selectedProductArray,
				'feedtype'   => 1,
				'shipping_template_id' => $shippingTemplateId,
				'variation_upload_profile' => $variation_upload_profile,
				'variation_upload_type' => $variation_upload_type,
				'production_partner_ids' => $production_partner_ids,
				'processing_profile_id' => $processing_profile_id
			);
			$customFeedObj = new ETCPF_EtsyFeed();
			$check         = $customFeedObj->checkIfFeedFileAlreadyExists( $filename );
			if ( isset( $check ) && $check != false ) {
				$query = $wpdb->prepare("SELECT filename FROM $feed_table WHERE filename = %s", $filename);
				$existing_feed_name = $wpdb->get_var($query);

				//Check if feed name already exists
				if ( $existing_feed_name == $filename && $feed_id === -1) {
					$this->set_output(
						array(
							'status' => 'error',
							'type'   => 'info',
							'msg'    => 'Error: Feed name already exists. Please select other feed name',
						)
					);
				}
				$result = $customFeedObj->updateCustomFeed( $check->id, $params, $check );
				/*
				$this->set_output(array(
				'status' => 'failed',
				'msg' => 'Feed File with the name' . $filename . ' already exists',
				'data' => json_encode($check)
				));*/
			} else {
				$result = $customFeedObj->createCustomFeed( $params );
			}
			if ( $result && isset( $result['status'] ) ) {
				/* @Todo: Handle success here */
				$errorOutput = $customFeedObj->getErrorReportList( $filename, $result['id'] );
				/*
				wp_redirect(admin_url() . 'admin.php?page=etsy-export-feed-manage&option=errorreportpage&feed_id=' . $result['id']);
				exit;*/
				$outputdata = array(
					'status'        => 'success',
					'response code' => 200,
					'file_url'      => $result['file_url'],
					'pagelink'      => admin_url() . 'admin.php?page=etsy-export-feed-manage&task=upload&cmd=upload&id=' . $result['id'],
				);
				$this->set_output( $outputdata );
			} else {
				/* Handle error case here */
				$this->set_output(
					array(
						'status'        => 'failed',
						'response code' => 502,
					)
				);
			}
		}
	}

	public function edit_feed() {
		$id = $this->post( 'feed_id' );
	}

	public function set_output( $args ) {
		if ( $args ) {
			wp_send_json_success( $args );
			exit();
		}
		wp_send_json_error(
			array(
				'status' => 'error',
				'msg'    => 'No return arguments supplied',
			)
		);
		exit;
	}

	private function post( $index ) {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
			return;
		}

		if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
			return;
		}
		if($index == 'categories'){
			error_log("Inside Post " . print_r($_POST[ $index ],true));
		}
		if ( isset( $_POST[ $index ] ) ) {
			return wp_unslash( $_POST[ $index ] );
		}
		return null;
	}

	public function getEtsyCategories() {
		$localcategory = $this->post( 'localcat' );
		$local_category_id = $this->post('localCatId');
		$etsy          = new ETCPF_Etsy();
		$data          = $etsy->getEtsyCategoriesForCustom( $local_category_id, $localcategory );
		exit;
	}

	public function _Initiate() {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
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

if ( isset( $_POST['perform'] ) ) {
	$OBJECT = new ETCPF_Customfeed( sanitize_text_field( wp_unslash( $_POST['perform'] ) ) );
} else {
	wp_send_json_error(
		array(
			'status' => 'error',
			'msg'    => 'Method Cannot be empty.',
		)
	);
}
// $OBJECT->_Initiate();


