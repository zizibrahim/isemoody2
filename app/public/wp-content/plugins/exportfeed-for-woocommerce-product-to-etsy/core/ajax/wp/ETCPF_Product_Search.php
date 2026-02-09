<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( defined( 'ENV' ) && ENV == 'development' ) {
	ini_set( 'display_startup_errors', 1 );
	ini_set( 'display_errors', 1 );
	error_reporting( E_ALL );
}
$file = __DIR__ . '/../../data/ETCPF_Productsw.php';
if ( file_exists( realpath( $file ) ) ) {
	include_once $file;
} else {
	die( esc_html( $file ) . " doesn't exists" );
}

class ETCPF_Product_Search extends ETCPF_Products_Store {


	public function __construct() {
		parent::__construct();
	}

	public function searchProduct( $args = array() ) {
		$selectedProducts         = isset( $args['products'] ) ? $args['products'] : array();
		$selectedProductArray     = json_decode( stripslashes( $selectedProducts ), true );
		$page                     = $args['page'];
		$limit                    = 20;
		$offset                   = intval( $limit ) * intval( $page );
		$productsData             = parent::getProducts( $args, $limit, $offset );
		$html                     = $this->getRowHtml( $productsData['products'], $selectedProductArray );
		$productsData['products'] = $html;
		wp_send_json_success( $productsData );
		exit;
	}

	public function getRowHtml( array $products, $selectedProductArray ) {
		if ( is_array( $products ) && count( $products ) > 0 ) {
			$sn          = 0;
			$productrows = '';
			foreach ( $products as $key => $values ) {
				if ( array_key_exists( $values->ID, $selectedProductArray ) ) {
					$selected     = 'checked';
					$checkedClass = 'checked-fcked-class-bg';
				} else {
					$selected     = '';
					$checkedClass = '';
				}
				$catString = '';
				$catSlug   = '';
				foreach ( get_the_terms( $values->ID, 'product_cat' ) as $key => $cat ) {
					if ( strlen( $catString ) > 3 ) {
						$catString .= ',' . $cat->name;
					} else {
						$catString .= $cat->name;
					}
				}
				try {
					foreach ( get_the_terms( $values->ID, 'product_cat' ) as $key => $cat ) {
						if ( strlen( $catSlug ) > 3 ) {
							$catSlug .= '-' . $cat->term_taxonomy_id;
						} else {
							$catSlug .= $cat->term_taxonomy_id;
						}
					}
				} catch ( ErrorException $e ) {
					$catSlug = 'N/A';
				}
				/*
				$productData = parent::getWooProductData($values->ID);
				echo "<pre>";
				print_r($productData);
				echo "</pre>";
				exit();*/
				$metavalues = $this->getMetavalueByProductID( $values->ID );
				$childrens  = $this->getProductChildren( $values->ID );
				++$sn;
				$childclass  = 'childof-' . $values->ID;
				$parentclass = 'parent-' . $values->ID;
				if ( $sn % 2 == 0 ) {
					$class = 'even-striped';
				} else {
					$class = 'odd-striped';
				}
				$metavalues        = $this->getMetavalueByProductID( $values->ID );
				$sprice            = $sprice = isset( $metavalues['_sale_price'] ) ? ( isset( $metavalues['_sale_price'][0] ) ? $metavalues['_sale_price'][0] : '--' ) : '--';
				$rprice            = isset( $metavalues['_regular_price'] ) ? ( $metavalues['_regular_price'][0] ? $metavalues['_regular_price'][0] : '--' ) : '';
				$quantity          = $metavalues['_stock'][0] ? $metavalues['_stock'][0] : '--';
				$title             = strlen( $values->post_title ) > 40 ? substr( $values->post_title, 0, 100 ) . '...' : $values->post_title;
				$product_id        = $values->ID;
				$product           = wc_get_product( $product_id );
				$product_image_id  = $product ? $product->get_image_id() : '';
				$price             = $product->get_price();
				$get_currency_code = get_woocommerce_currency();
				$get_currency      = get_woocommerce_currency_symbol( $get_currency_code );
				$product_image_url = $product_image_id ? wp_get_attachment_image_url( $product_image_id, 'thumbnail' ) : '';
				$edit_post_link    = admin_url( sprintf( 'post.php?post=%s&action=edit', $values->ID ) );
				global $wpdb;
				$edit_post_link = admin_url( sprintf( 'post.php?post=%s&action=edit', $values->ID ) );
				$option_val = get_option( 'etcpf_etsy_shops' );
				$option_val = get_option( 'etcpf_etsy_shops' );
				if ( empty( $option_val ) ) {
					$option_val              = array();
					$option_val['shop_name'] = get_option( 'etcpf_shop_name' );
				}
				if(is_array($option_val)){
					$shop_name= $option_val['shop_name'];
				} else {
					$shop_name = $option_val->shop_name;
				}
				$listing_table = $wpdb->prefix . 'etcpf_listings';

				$sql = $wpdb->prepare(
					"SELECT listing_id FROM $listing_table WHERE item_id = %d",
					$values->ID
				);

				// Execute the query and get the result
				$listing_id = $wpdb->get_var($sql);

				$escapedCatString = str_replace('"', '&quot;', $catString);

				$productrows .= '<tr class="' . $class . ' ' . $checkedClass . ' parent-' . $values->ID . ' parent-tr" data-parent-id="' . $values->ID . '" data-cat_slugs="' . $catSlug . '" data-cat_name="' . $escapedCatString . '">
				<td style="text-align:center;"><input data-child="' . $childclass . '" class="parent-product-checkbox" type="checkbox" ' . $selected . ' value="' . $values->ID . '"></td>';
				// 2nd TD: Conditional for variable products (toggle icon or empty)
				if ( $product && $product->is_type( 'variable' ) ) {
					$productrows .= '<td style="text-align:center;">
					<img src="' . esc_url( ETCPF_URL . 'images/down-1.png' ) . '"
						alt="Toggle"
						style="cursor: pointer;"
						class="dropdown-icon"
						data-parent-id="' . esc_attr( $product_id ) . '" />
				 </td>';
				} else {
					$productrows .= '<td>&nbsp;</td>';
				}

				// 3rd TD: Product image or default image
				$productrows .= '<td style="text-align:center;">';
				if ( $product_image_url ) {
					$productrows .= '<img src="' . esc_url( $product_image_url ) . '" alt="' . esc_attr( $product->get_name() ) . '" class="product-image" />';
				} else {
					$productrows .= '<img src="' . esc_url( 'https://marketplace.exportfeed.com/no-image.jpg' ) . '" alt="Default Image" class="product-image" />';
				}
				$productrows .= '</td>';

				// Other TDs (title, SKU, prices, category, etc.).
				$productrows .= '<td class="index">' . $title . '</td>
			 <td class="index">' . ( isset( $metavalues['_sku'] ) ? $metavalues['_sku'][0] : '–' ) . '</td>';

				// Stock quantity or stock status.
				if($values->ID == 7618 ){
					$here=1;
				}
				$product_details = wc_get_product( $values->ID );
				if ( $product_details->get_stock_quantity() > 0 ) {
					$quantity     = $product_details->get_stock_quantity();
					$productrows .= '<td><span style="color:green;">In Stock</span> (' . $quantity . ')</td>';
				} elseif ( $product_details->is_in_stock() ) {
					$productrows .= '<td><span style="color:green;">In Stock</span></td>';
				} else {
					$productrows .= '<td><span style="color:red;">Out of Stock</span></td>';
				}

				// Remaining TDs (price, category, etc.).
				$productrows .= '<td> ' . $get_currency . ' ' . $price . ' </td>
					<td class="index">' . $catString . '</td>';

						// Last TD: "View on Woo" link
						$productrows .= '<td>
						<div class="etsy-container" style="position:relative; z-index: 1;">';
					
					// Always include "View on WooCommerce"
					$productrows .= '<a href="' . esc_url( $edit_post_link ) . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on WooCommerce</a>';
					
					// Check if listing_id is present and include "View on Etsy" if true
					if ($listing_id) {
						$productrows .= '
							<span style="margin: 0 0.3em;"></span>
							<a href="https://www.etsy.com/your/shops/' . esc_attr( $shop_name ) . '/listing-editor/edit/' . esc_attr( $listing_id ) . '" target="_blank" class="view-on-etsy" style="z-index: 2;">View on Etsy</a>';
					}
					
					$productrows .= '
							<span style="margin: 0 0.3em;"></span>
							<a href="' . esc_url( $edit_post_link ) . '" target="_blank" style="color:#94660c; z-index: 2;"></a>
						</div>
					</td>';

				if ( is_array( $childrens ) && count( $childrens ) > 0 ) {
					foreach ( $childrens as $key => $child ) {
						if ( array_key_exists( $values->ID, $selectedProductArray ) && in_array( $child->ID, $selectedProductArray[ $values->ID ]['child']['ids'] ) ) {
							$childselected    = 'checked';
							$chilcheckedClass = 'checked-fcked-class-bg';
						} else {
							$childselected    = '';
							$chilcheckedClass = '';
						}
						$childmetavalues   = $this->getMetavalueByProductID( $child->ID );
						$product_id        = $child->ID;
						$product           = wc_get_product( $product_id );
						$product_image_id  = $product ? $product->get_image_id() : '';
						$price             = $product->get_price();
						$get_currency_code = get_woocommerce_currency();
						$get_currency      = get_woocommerce_currency_symbol( $get_currency_code );
						$product_image_url = $product_image_id ? wp_get_attachment_image_url( $product_image_id, 'thumbnail' ) : '';
						$edit_post_link    = admin_url( sprintf( 'post.php?post=%s&action=edit', $values->ID ) );
						if ( $product->get_stock_quantity() > 0 ) {
							$quantity_k = $product->get_stock_quantity();
							$quantity   = " <span style='color:green;'>In Stock</span> ($quantity_k)";
						} elseif ( $product->is_in_stock() ) {
							$quantity = "<span style='color:green;'>In Stock</span>";
						}
						$escapedCatString = str_replace('"', '&quot;', $catString);

						$productrows .= '<tr class="' . $class . ' ' . $childclass . ' ' . $chilcheckedClass . ' parent-' . $values->ID . ' child-tr" data-parent-id="' . $values->ID . '" data-cat_slugs="' . $catSlug . '" style="display:none;" data-cat_name="' . $escapedCatString . '">
						<td style="text-align:center;">
							<input style="display:none;" data-parent="' . $parentclass . '" data-child="' . $childclass . '" class="child-product-checkbox" type="checkbox" ' . $childselected . ' value="' . $child->ID . '">
						</td>';
						// 2nd TD: Conditional for variable products (toggle icon or empty).
						if ( $product && !$product->is_type( 'variation' ) ) {
							$productrows .= '<td style="text-align:center;">
							<img src="' . esc_url( ETCPF_URL . 'images/down-1.png' ) . '"
								alt="Toggle"
								style="cursor: pointer;"
								class="dropdown-icon"
								data-parent-id="' . esc_attr( $product_id ) . '" />
						 </td>';
						} elseif ( $product && $product->is_type( 'variable' ) ) {
							$productrows .= '<td>&nbsp;</td>';
						} else {
							$productrows .= '<td>&nbsp;</td>';
						}

						// 3rd TD: Product image or default image.
						$productrows .= '<td style="text-align:center;">';
						if ( $product_image_url ) {
							$productrows .= '<img src="' . esc_url( $product_image_url ) . '" alt="' . esc_attr( $product->get_name() ) . '" class="product-image" />';
						} else {
							$productrows .= '<img src="' . esc_url( 'https://marketplace.exportfeed.com/no-image.jpg' ) . '" alt="Default Image" class="product-image" />';
						}
						$productrows .= '</td>';
						$product_details = wc_get_product( $child->ID );

						// Other TDs (title, SKU, prices, category, etc.).
						$productrows .= '<td class="index">' . $child->post_excerpt . '</td>
					 <td class="index">' . ( $product_details->get_sku() ? $product_details->get_sku() : '–' ) . '</td>';
						// Stock quantity or stock status.
						if ( $product_details->get_stock_quantity() > 0 ) {
							$quantity     = $product_details->get_stock_quantity();
							$productrows .= '<td><span style="color:green;">In Stock</span> (' . $quantity . ')</td>';
						} elseif ( $product_details->is_in_stock() ) {
							$productrows .= '<td><span style="color:green;">In Stock</span></td>';
						} else {
							$productrows .= '<td><span style="color:red;">Out of Stock</span></td>';
						}

						// Remaining TDs (price, category, etc.).
						$productrows .= '<td> ' . $get_currency . ' ' . $price . ' </td>
					 <td class="index">' . $catString . '</td>';

						// Last TD: "View on Woo" link.
						$productrows .= '<td>
						<div class="etsy-container" style="position:relative; z-index: 1;">
							<a href="' . $edit_post_link . '" target="_blank" class="view-on-woo" style="z-index: 1;">View on Woo</a>
							<span style="margin: 0 0.3em;"></span>
							<a href="' . $edit_post_link . '" target="_blank" style="color:#94660c; z-index: 2;"></a>
						</div>
							</td>';

					}
				}
			}
			return $productrows;
		}
		return null;
	}

	public function _Initiate() {
		if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
			return;
		}

		if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
			return false;
		}
		$method = array_key_exists( 'perform', $_POST ) ? sanitize_text_field( wp_unslash( $_POST['perform'] ) ) : null;

		if ( array_key_exists( 'params', $_POST ) ) {
			if ( is_array( $_POST['params'] ) ) {
				$arguments = array_map( 'sanitize_text_field', wp_unslash( $_POST['params'] ) );
			} else {
				$arguments = sanitize_text_field( wp_unslash( $_POST['params'] ) );
			}
		} else {
			$arguments = array_map( 'sanitize_text_field', wp_unslash( $_POST ) );
		}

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

$OBJECT = new ETCPF_Product_Search();
$OBJECT->_Initiate();
