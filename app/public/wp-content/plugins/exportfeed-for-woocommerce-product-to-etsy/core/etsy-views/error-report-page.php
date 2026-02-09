<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Exit if accessed directly
require_once dirname( __FILE__ ) . '/../data/productcategories.php';
require_once dirname( __FILE__ ) . '/../data/attributesfound.php';
require_once dirname( __FILE__ ) . '/../data/feedfolders.php';
require_once dirname( __FILE__ ) . '/../classes/etsyclient.php';
require_once dirname( __FILE__ ) . '/../data/savedfeed.php';
require_once dirname( __FILE__ ) . '/../classes/dialogbasefeed.php';

class ETCPF_Errorreport {
	private $db;
	private $table;

	function __construct() {
		global $wpdb;
		$this->db    = $wpdb;
		$this->table = $this->db->prefix . 'etcpf_feedproducts';
	}

	public function index() {
		global $wpdb;
		$table                       = $this->db->prefix . 'etcpf_feedproducts';
		$link                        = isset( $_REQUEST['feed_id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['feed_id'] ) ) : '';
		$data['total_products']      = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT p_id) FROM {$table} WHERE feed_id = %s AND status=%s", array($link, 'active') ) );
		$data['success_products']    = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(p_id) FROM {$table} WHERE feed_id = %s AND status=%s AND (error_status = %s OR error_status = %s)", array($link, 'active', '2', '1') ) );
		$data['error_product_count'] = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(p_id) FROM {$table} WHERE feed_id = %s AND status=%s AND error_code <> %d AND (error_status =%s OR error_status =%s) ", array($link, 'active', 5000, '0', '-1') ) );
		$data['errortypes']          = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE feed_id = %s AND status=%s AND (error_status <> %s AND error_status <> %s) GROUP BY error_code", array($link, 'active', '2', '1') ) );
		$data['all_products']        = $this->getAllProducts( $link );
		$data['successproducts']     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE feed_id = %s AND status=%s AND (error_status = %s OR error_status = %s) GROUP BY p_id", array($link, 'active', '2', '1') ) );

		if ( $data['error_product_count'] > 0 ) {
			update_option( 'ETCPF_RESOLVED', 'no' );
		}

		foreach ( $data['errortypes'] as $key => $value ) {
			$data[ $value->error_code . '_pcount' ][] = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(p_id) FROM {$table} WHERE feed_id = %s AND status=%s AND error_code = %s AND error_status <> %s", array($link, 'active', $value->error_code, '2') ) );
		}
		return $this->views( $data );
	}

	public function getAllProducts( $feedID ) {
		$data   = array();
		$result = $this->db->get_results( "SELECT DISTINCT p_id FROM {$this->table} WHERE feed_id={$feedID} AND status='active' ORDER BY error_status" );
		if ( $result ) {
			foreach ( $result as $key => $value ) {
				$relatedData                             = $this->db->get_results( $this->db->prepare( "SELECT * FROM $this->table WHERE p_id=%d AND feed_id = {$feedID}", array( $value->p_id ) ) );
				$data[ $value->p_id ]['data']            = $relatedData;
				$data[ $value->p_id ]['contains_errors'] = false;
				foreach ( $relatedData as $k => $val ) {
					if ( $val->error_status == '-1' || $val->error_status == '0' ) {
						$data[ $value->p_id ]['contains_errors'] = true;
					}
				}
			}
			return $data;
		}
		return null;
	}

	public function getproductbyErrorCode( $feed_id, $errorcode ) {
		global $wpdb;
		$table       = $wpdb->prefix . 'etcpf_feedproducts';
		$productdata = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE feed_id = %s AND status=%s AND error_code=%s AND (error_status<>%s AND error_status <> )", array($feed_id, 'active', $errorcode, '2', '1') ) );
		return $productdata;
	}

	function views( $data = array() ) {
		include_once 'errorreport-view-page.php';
	}

	function getAttributes( $mapTocode ) {
		$mapTo            = $this->getAttributeNameByCode( $mapTocode );
		$found_attributes = new ETCPF_FoundAttribute();
		$object           = new ETCPF_PBaseFeedDialog();
		$attributes       = $object->createDropdownAttr( $found_attributes, $mapto = $mapTo, '' );
		return $attributes;
	}

	function regenerateFeed( $feedid ) {
		global $wpdb;
		$feed_table           = $wpdb->prefix . 'etcpf_feeds';
		$providerList         = new ETCPF_ProviderList();
		$categoryMappingTable = $wpdb->prefix . 'etcpf_category_mappings';
		$sql_feeds            = ( "SELECT f.*, GROUP_CONCAT(CM.local_category_slug) as mappedlocalcategory,GROUP_CONCAT(CM.showValue) as mappedremotecategory FROM $feed_table f LEFT JOIN $categoryMappingTable CM on f.id=CM.feed_id WHERE f.id={$feedid}  GROUP BY f.id" );
		$list_of_feeds        = $wpdb->get_row( $sql_feeds );
		if ( $list_of_feeds ) {
			return $list_of_feeds;
		}
		return null;
	}

	public function getProductAttributes( $pid, $type = null ) {
		global $woocommerce;
		$productData = wc_get_product( $pid );
		if ( $type == 'url' ) {
			if ( $productData->get_parent_id() ) {
				return admin_url() . 'post.php?post=' . $productData->get_parent_id() . '&action=edit';
			} else {
				return admin_url() . 'post.php?post=' . $pid . '&action=edit';
			}
		} else {
			return $productData;
		}
	}

	function getAttributeNameByCode( $code ) {
		switch ( $code ) {
			case 420:
				$attributename = 'length';
				break;
			case 421:
				$attributename = 'width';
				break;
			case 422:
				$attributename = 'height';
				break;
			case 423:
				$attributename = 'weight';
				break;
			case 5201:
				$attributename = 'sku';
				break;
			case 5202:
				$attributename = 'regular_price';
				break;
			case 5203:
				$attributename = 'price';
				break;
			case 5204:
				$attributename = 'stock_quantity';
				break;
			case 5205:
				$attributename = 'brand';
				break;
			case 5206:
				$attributename = 'category';
				break;
			case 5207:
				$attributename = 'default1';
				break;
			case 5208:
				$attributename = 'default2';
				break;
			default:
				$attributename = 'default1';
				break;
		}
		return $attributename;
	}
}
