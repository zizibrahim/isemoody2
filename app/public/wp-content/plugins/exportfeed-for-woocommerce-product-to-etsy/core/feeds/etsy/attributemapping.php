<?php
require_once dirname( __FILE__ ) . '/../../classes/product_uploadhook.php';

class AttributeMappingUpdate {
	public $etsy_attribute;
	public $mapping_attribute;

	public function __construct($key, $value)
	{
		$this->etsy_attribute = $key;
		$this->mapping_attribute = $value;
	}

	public function mapUserAttributeOnUpdate($product){
		switch($this->mapping_attribute){
			case 'color':
				return $product->get_attribute('pa_color');
				break;
			case 'size':
				return $product->get_attribute('pa_size');
				break;
			case 'custom-size':
				$custom_size = get_post_meta($product->get_id(), 'custom_size', true);
				return $custom_size;
				break;
			case 'tags':
				$get_tags_object = new ETCPF_Product_uploadhoook($product);
				$tags = $get_tags_object->getValidTags($product);
				return $tags;
				break;
			case 'material':
			case 'materials':
				$material = get_post_meta($product->get_id(), 'material', true);
				$material_attribute = $product->get_attribute('pa_material');
				$custom_material_attribute = $product->get_attribute('material');
				if(!empty($material_attribute)){
					$material_array = explode(',' , $material_attribute);
					return $material_array;
					break;
				} elseif(!empty($material)){
					$material_array = explode(',' , $material);
					return $material_array;
					break;
				} elseif(!empty($custom_material_attribute)){
					$material_array = explode('|', $custom_material_attribute);
					$material_array = array_map('trim', $material_array);
					return $material_array;
					break;
				} else {
					$empty_material = '';
					return $empty_material;
					break;
				}
				return $material;
				break;
			case 'brand':
				$brand_attribute = $product->get_attribute('pa_brand');
				$brand_custom_field = get_post_meta($product->get_id(), 'brand', true);
				if(!empty($brand_attribute)){
					return $brand_attribute;
					break;
				} elseif(!empty($brand_custom_field)){
					return $brand_custom_field;
					break;
				} else {
					$empty_brand = '';
					return $empty_brand;
					break;
				}
			case 'id':
				return $product->get_id();
				break;
			case 'title':
				return strip_tags($product->get_name());
				break;
			case 'sku':
				return $product->get_sku();
				break;
			case 'has_variation':
				$check_variation = $product->is_type('variable');
				return $check_variation;
				break;
			case 'is_variation':
				$is_variation = $product->is_type('variable');
				return $is_variation;
				break;
			case 'stock_quantity':
				$get_stock_of_the_product = new ETCPF_Product_uploadhoook($product);
				$stock = $get_stock_of_the_product->getstockofAproduct($product);
				return $stock;
				break;
			case 'regular_sku':
				return $product->get_sku();
				break;
			case 'description':
				return strip_tags($product->get_description());
				break;
			case 'description_short':
				return strip_tags($product->get_short_description());
				break;
			case 'regular_price':
				return strip_tags($product->get_regular_price());
				break;
			case 'sale_price':
				return strip_tags($product->get_sale_price());
				break;
			default:
				return null;
		}
	}
}