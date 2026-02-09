<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Exit if accessed directly
require_once 'etsy-export-feed.php';
require_once 'OAuth.php';
if ( ! class_exists( 'ETCPF_Etsy' ) ) {
	class ETCPF_Etsy {

		const CONNECT_URL       = 'https://www.etsy.com/oauth/connect';
		const TOKEN_URL         = 'https://openapi.etsy.com/v3/public/oauth/token';
		const API_URL           = 'https://openapi.etsy.com/v3';
		const KEYSTRING         = '6ere9udcwym8ejh85zavtc60';
		const PASSWORD          = 'pguv8mjnh7';
		const CONNECTOR_URL     = 'http://phpstack-649724-3016918.cloudwaysapps.com';
		const HTTPS_CONNECTOR_URL     = 'https://phpstack-649724-3016918.cloudwaysapps.com';
		const NEW_CONNECTOR_URL = 'https://api-etsy.exportfeed.com';

		const CONVERSION_API = 'bb2507cc6900cc5317774393';
		const CONVERSION_URL = 'https://v6.exchangerate-api.com/v6';

		public $hmac_method; // Signature Method.
		public $consumer; // User with API key and SECRET key.
		public $token; // User with authorized token key and secret token key.
		public $mate;
		public $config;
		public $shop_id;
		public $state;
		public $message;
		public $api_key = null;
		public $secret_key = null;
		public $connected = false;
		public $product_ids = 0;

		function __construct( $id = null ) {
			$data = $this->_old_client( $id );
			$this->_configurations();
			$this->mate       = $data;
			$this->api_key    = get_option( 'etcpf_api_key' );
			$this->secret_key = get_option( 'etcpf_secret_key' );
			$this->connected  = get_option( 'etcpf_connected_to_shop' );
			$this->shop_id    = get_option( 'etcpf_shop_id' );

		}

		function get_credentials() {
			$api    = get_option( 'etcpf_api_key' );
			$secret = get_option( 'etcpf_secret_key' );

			$this->view(
				'credentials_view',
				array(
					'api'    => $api,
					'secret' => $secret,
				)
			);
		}

		function saveCredential() {
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				return;
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				return;
			}
			update_option( 'etcpf_api_key', self::KEYSTRING );
			update_option( 'etcpf_secret_key', self::PASSWORD );
			update_option( 'etcpf_woo_etsy_connector_url', self::NEW_CONNECTOR_URL );
			update_option( 'etcpf_conversion_api_key', self::CONVERSION_API );
			echo json_encode(array('success' => true));
			wp_die();
		}

		function _configurations() {
			global $wpdb;
			$table   = $wpdb->prefix . 'etcpf_etsy_configuration';
			$sql     = ( "SELECT id,configuration_title,configuration_value,configuration_description,options FROM $table" );
			$results = $wpdb->get_results( $sql, 'OBJECT' );

			foreach ( $results as $key => $config ) {
				if ( $config->configuration_title == 'state' ) {
					$this->state = $config->configuration_value;
					continue;
				}
			}
			$this->config = $results;
		}

		function getConfig( $title ) {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_etsy_configuration';

			$sql = $wpdb->prepare( "SELECT configuration_value FROM $table WHERE configuration_title = %s", $title );

			$configuration_value = $wpdb->get_row( $sql, 'OBJECT' );

			return $configuration_value;
		}

		function shipping_info( $shipping_id = false ) {
			global $wpdb;

			if ( ! $shipping_id ) {
				$id = $this->mate->fields->shipping_template_id;
			} else {
				$id = $shipping_id;
			}

			$table = $wpdb->prefix . 'etcpf_shipping_template';
			$sql   = $wpdb->prepare( "SELECT * FROM {$table} WHERE shipping_template_id = %d", array( $id ) );

			return $wpdb->get_row( $sql );
		}

		/**
		 * Set oauth token
		 *
		 * @params string $token
		 *
		 */
		public function set_oauth_token( $token ) {
			$this->mate->fields->oauth_token = $token;
		}

		/**
		 * Generate oauth token using refresh token, if expired
		 */
		public function refresh_oauth_token() {

			$res = $this->do_authorizing_thingy_v3();

			if ( $res ) {
				update_option( 'etcpf_oauth_token', $res->access_token );
				update_option( 'etcpf_oauth_refresh_token', $res->refresh_token );

				$this->mate = $this->_old_client();
			}
		}

        public function display() {
            try {
                // First check if WooCommerce is active before proceeding
                if (!function_exists('get_woocommerce_currency')) {
                    throw new \Exception('WooCommerce is not active. This plugin requires WooCommerce to be installed and activated.');
                }
                $shop = $this->get_shop_v3();
                if ( isset( $shop['connection_exists'] ) && $shop['connection_exists'] && isset( $shop['error'] ) ) {
                    ?>
                    <div class="etcpf_alert etcpf_alert_info etcpf_alert_bordered">
                        <p style="font-size: medium;">There seems to be an issue with your Etsy store connection. Please
                            click on the button below and reconnect it.</p>
                    </div>
                    <div style="display: none;" id="ajax-loader-cat-import-onboard">
                        <div id="gif-message-span-for-more-than-one-feed"></div>
                        <div id="gif-message-span"></div>
                        </span>
                    </div>
                    <div class="etcpf_setup_card_footer"  style="display:none;">
                        <a href="#_" id="etcpf_proceed_next_step_button" class="link-text link-text--arrow etsy-connector mb-3 d-inline-block"
                            onclick="etcpf_configure_etsy_shop_next_config()">
                            Proceed to next step
                        </a>
                    </div>
                    <button href="#_" id="etcpf_configure_etsy_shop_connect_button"
                            class="btn btn-primary btn-lg etsy-connector"
                            onclick="etcpf_redeleteEtsyShop()" style="margin-top: 10px;">
                        Reconnect your Etsy Shop
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"
                                style="display: none;"></span>
                    </button>

                    <?php
                } else {
                    $get_conversion_rate = false;
                    if(isset($shop['currency_code'])){
                        $etsy_currency = $shop['currency_code'];
                        update_option( 'etcpf_currency_code_etsy', $etsy_currency );

                        // WooCommerce function is safe to call now since we checked above
                        $woo_currency = get_woocommerce_currency();
                        $get_current_state = get_option('etcpf_stage');
                        if ( $etsy_currency !== $woo_currency && $get_current_state == 4 ) {
                            $get_conversion_rate = $this->get_conversion_rate( $woo_currency, $etsy_currency );
                        }
                    }
                    if ( ! $get_conversion_rate ) {
                        $this->view( 'shop-main-page', array( 'shop' => (object) $shop ) );
                    } else {
                        $this->view( 'shop-main-page', array(
                            'shop' => (object) $shop,
                            'conversion_rate' => (object) $get_conversion_rate,
                        ) );
                    }
                }
            } catch(\Exception $e) {
                // Display a user-friendly error message
                ?>
                <?php
                // Check if this was a WooCommerce missing error
                if (strpos($e->getMessage(), 'WooCommerce is not active') !== false) {
                    ?>
                    <div class="etcpf_alert etcpf_alert_info etcpf_alert_bordered">
                        <p style="font-size: medium;">This plugin requires WooCommerce to function properly. Please install and activate WooCommerce first.</p>
                        <a style="margin-left: auto;" href="<?php echo esc_url(admin_url('plugin-install.php?s=woocommerce&tab=search&type=term')); ?>" class="btn btn-primary btn-md">
                            Install WooCommerce
                        </a>
                    </div>
                    <?php
                } else {
                    // Show reconnect button for other types of errors
                    ?>
                    <button href="#_" id="etcpf_configure_etsy_shop_connect_button"
                            class="btn btn-primary btn-lg etsy-connector"
                            onclick="etcpf_redeleteEtsyShop()" style="margin-top: 10px;">
                        Try reconnecting your Etsy Shop
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"
                                style="display: none;"></span>
                    </button>
                    <?php
                }
                // Log the error
                if (function_exists('error_log')) {
                    error_log('Etsy Connector Error: ' . $e->getMessage());
                }
            }
        }
		public function check_and_send_failed_emails(){
			global $wpdb;
			$orders_table = $wpdb->prefix . 'etcpf_orders';
			$order_status = 'error';
			$shop = get_option( 'etcpf_etsy_shops' );
			$current_time_utc = gmdate("Y-m-d H:i:s");
			$last_email_timestamp = get_option('etcpf_failed_order_email_sent', $current_time_utc);
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM $orders_table
					WHERE (inventory_status = %s OR woo_error_message LIKE %s)
					AND updated_timestamp > %s",
					$order_status,
					'%Product is out of stock%',
					$last_email_timestamp
				)
			);
			if(!empty($results)){
				$to      = get_option( 'admin_email' );
				$subject = 'Orders failed to post to WooCommerce.';
				$headers = array(
					'Content-Type: text/html; charset=UTF-8',
					'From: DPL <support@exportfeed.com>',
					'Reply-To: support@exportfeed.com'
				);
				$message = $this->viewForOrder('email', array('etcpf_failedOrderDetails' => $results, 'shop' => $shop, 'admin' => $to));
				include_once( ABSPATH . '/wp-includes/pluggable.php' );
				if(function_exists('wp_mail')) {
					$mail_sent = wp_mail($to, $subject, $message, $headers);
					if($mail_sent){
						$current_time_utc = gmdate("Y-m-d H:i:s");
						update_option('etcpf_failed_order_email_sent', $current_time_utc);
						return $mail_sent;
					} else {
						return false;
					}
				} else {
					error_log('wp_mail() is not available. Failed to send email.');
					return false;
				}
			}
		}
		function viewForOrder( $insView, $inaData = array() ) {
			$sFile = dirname( __FILE__ ) . '/../etsy-views/' . $insView . '.php';
			if ( ! is_file( $sFile ) ) {
				return 'View not found: ' . esc_html( $sFile );
			}

			if ( count( $inaData ) > 0 ) {
				extract( $inaData, EXTR_PREFIX_ALL, 'cpf' );
			}

			ob_start();
			include $sFile;
			return ob_get_clean(); // Return the contents of the output buffer
		}
		function get_conversion_rate( $woo_currency, $etsy_currency ){
			$conversion_url = self::CONVERSION_URL;
			$conversion_api = self::CONVERSION_API;
			$url = "$conversion_url/$conversion_api/pair/$woo_currency/$etsy_currency";
			$response = wp_remote_get(
				$url,
				array(
					'timeout'     => 120,
					'redirection' => 5,
					'blocking'    => true,
					'method'      => 'GET',
					'headers'     => array(
						'Content-Type'  => 'application/json',
					),
				)
			);
			$data     = json_decode( wp_remote_retrieve_body( $response ) );
			if ( 'error' !== $data->result ) {
				return $data;	
			} else {
				return false;
			}
			
		}

		function listing_progress_view( $no_of_progress = 0 ) {
			if ( ! empty( $_REQUEST ) ) {
				if ( isset( $_REQUEST['uploadfailed'] ) ) {
					$requestType = 3;
				} elseif ( isset( $_REQUEST['resubmit'] ) ) {
					$requestType = 7;
				} else {
					$requestType = 0;
				}
			} else {
				$requestType = 0;
			}
			$msg = '';
			if ( $no_of_progress > 0 ) {
				$msg = $no_of_progress . ' products are ready to be uploaded';
			}
			$data       = $this->getPreparedListing( $requestType );
			$feedDetail = $this->getFeedDetail();
			$shop_name  = get_option('etcpf_etsy_shops');
			$feedDataCheck = $this->check_feed_data($feedDetail->url);
			$data_for_variation = $this->getAllProducts( $feedDetail->id );
			$this->view(
				'listing_progress_view',
				array(
					'msg'        => $msg,
					'data'       => $data,
					'feedDetail' => $feedDetail,
					'feedDataCheck' => $feedDataCheck,
					'data_for_variation' => $data_for_variation,
					'shop_name'  => $shop_name,
				)
			);
		}
		public function check_feed_data( $url ){
			$upload_dir   = wp_upload_dir();
			$dir          = $upload_dir['basedir'] . '/etsy_merchant_feeds/Etsy/';
			$url          = $dir . basename( $url );
			$feed_content = json_decode( json_encode( simplexml_load_file( $url, 'SimpleXMLElement', LIBXML_NOCDATA ) ) );
			if ( isset( $feed_content->channel->item ) ){
				return true;
			} else {
				return false;
			}
		}
		public function getAllProducts( $feedID ) {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_listings';
			$data   = array();
			$result = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT item_id FROM {$table} WHERE feed_id = %d",
					$feedID
				)
			);
			if ( $result ) {
				$available_variations = array();
				foreach( $result as $key => $variationData ){
					$product_id = $variationData->item_id;
					$data = wc_get_product( $product_id );
					if ($data && $data->is_type('variable')) {
						$available_variation = $data->get_children();
						foreach ($available_variation as $variation_id) {
							$available_variations[$key][] = wc_get_product($variation_id);
						}
					}
				}
				return $available_variations;
			}
			return null;
		}

		public function get_createfeeds_page() {
			require_once plugin_dir_path( __FILE__ ) . '../../etsy-export-feed-wpincludes.php';
			$source_feed_id = -1;
			$feed_type      = -1;
			$reg            = new ETCPF_EtsyValidation();

			if ( null == $this->api_key ) {
				$this->get_credentials();
			}
			if ( $this->mate->count == 0 ) {
				echo '<script>etcpf_call_out_for_account();</script>';
			}

			global $wpdb;
			$chosen_merchant = 'Etsy';
			if ( isset( $_GET['raw'] ) ) {
				$chosen_merchant = 'Productlistraw';
			}

			// Main content
			echo '<script type="text/javascript">
                jQuery( document ).ready( function( $ ) {
                feedajaxhost = "' . esc_url( plugins_url( '/', __FILE__ ) ) . '";
                chosen_merchant= "' . esc_html( $chosen_merchant ) . '";

                etcpf_doGoogleFeed();
                etcpf_doFetchLocalCategories_google();
                feed_type = ' . esc_html( $feed_type ) . ';
                window.feed_type = feed_type;
                feed_id = ' . esc_html( $source_feed_id ) . ';

                if(feed_id > 0 && feed_type == 1){
                    etcpf_googleSaveTocustomTable(feed_id);
                    googleShowSelectedProductTables(feed_id);
                }
            } );
            </script>';

			if ( isset( $_REQUEST['tab'] ) && $_REQUEST['tab'] == 'etsymanagefeed' ) {
				// WordPress Header ( May contain a message ).
				$reg = new ETCPF_EtsyValidation();
				if ( strlen( $this->message ) ) {
					$this->message .= '<br>';
				}
				// insert break after local message (if present).
				$this->message .= $reg->getMessage();

			}
			// $wpdb->query("TRUNCATE {$wpdb->prefix}etcpf_custom_products");
			// Page Header
			echo wp_kses( ETCPF_PageDialogs::pageHeader(), etcpf_kses_criteria() );
			// Page Body.
			echo wp_kses( ETCPF_PageDialogs::pageBody(), etcpf_kses_criteria() );
		}

		public function get_managefeed_page() {
			require_once plugin_dir_path( __FILE__ ) . '../../etsy-export-feed-wpincludes.php';
			require_once plugin_dir_path( __FILE__ ) . '../../etsy-export-feed-manage.php';
		}

		function fetchLoginToken() {
			[$verifier, $code_challenge] = $this->generateChallengeCode();
			$state = $this->createNonce();
			if ( get_option( 'etcpf_woo_etsy_connector_url' ) == self::CONNECTOR_URL || get_option( 'etcpf_woo_etsy_connector_url' ) == self::HTTPS_CONNECTOR_URL ) {
				update_option( 'etcpf_woo_etsy_connector_url', self::NEW_CONNECTOR_URL );
			}
			$redirect_uri = get_option( 'etcpf_woo_etsy_connector_url' ) . '/etsy-connector/oauth-callback';

			$ch = curl_init();

			$data = array(
				'domain' => isset( $_SERVER['SERVER_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) ) : null,
				'site_url'      => get_site_url(),
				'callback_url'  => admin_url( 'admin.php?page=etsy-export-feed-configure&stage=2' ),
				'state'         => $state,
				'code_verifier' => $verifier,
			);

			curl_setopt( $ch, CURLOPT_URL, get_option( 'etcpf_woo_etsy_connector_url' ) . '/etsy-connector/woo-etsy-site' );
			curl_setopt( $ch, CURLOPT_POST, true );
			curl_setopt( $ch, CURLOPT_POSTFIELDS, $data );
			curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false );
			$response = curl_exec( $ch );

			curl_close( $ch );

			$response = json_decode( $response );

			if ( empty( $response ) ) {
				return '';
			}

			$params   = array(
				'response_type'         => 'code',
				'redirect_uri'          => $redirect_uri,
				'scope'                 => 'shops_r shops_w email_r listings_r address_r billing_r listings_d listings_w transactions_r transactions_w billing_r', // not necessary for now
				'client_id'             => get_option( 'etcpf_api_key' ),
				'state'                 => $state,
				'code_challenge'        => $code_challenge,
				'code_challenge_method' => "S256",
			);
			return self::CONNECT_URL . "/?" . http_build_query( $params );
		}

		/**
		 * Generates a PKCE code challenge for use in OAuth requests. The verifier will also be needed for fetching an acess token.
		 *
		 * @return array
		 * @throws Exception
		 */
		private function generateChallengeCode() {
			// Create a random string.
			$string = $this->createNonce( 32 );
			// Base64 encode the string.
			$verifier = $this->base64Encode(
				pack( 'H*', $string )
			);
			// Create a SHA256 hash and base64 encode the string again.
			$code_challenge = $this->base64Encode(
				pack( 'H*', hash( 'sha256', $verifier ) )
			);
			return [ $verifier, $code_challenge ];
		}

		/**
		 * Generates a random string to act as a nonce in OAuth requests.
		 *
		 * @param int $bytes
		 * @return string
		 * @throws Exception
		 */
		private function createNonce( $bytes = 12 ) {
			return bin2hex( random_bytes( $bytes ) );
		}

		/**
		 * URL safe base64 encoding.
		 *
		 * @param string $string
		 * @return string
		 */
		private function base64Encode( $string ) {
			return strtr(
				trim(
					base64_encode( $string ),
					'='
				),
				'+/',
				'-_'
			);
		}

		function storeOauthVerifier( $token, $verfier ) {
			if ( $token ) {
				update_option( 'etcpf_oauth_token', $token );
			}

			if ( $verfier ) {
				update_option( 'etcpf_oauth_verfier', $verfier );
			}
		}

		function checkInformation() {

		}

		/*
			Step 2 : Requesting a login access with etsy through oauth
					*   Requesting a Token for access with ETSY
					*   Redirects users to etsy allow access page
		*/
		public function requestToken() {
			global $wpdb;

			// url for requesting a token.
			$url      = 'https://openapi.etsy.com/v2/oauth/request_token';
			$callback = wp_nonce_url( get_admin_url() . 'admin.php?page=etsy-export-feed-configure', 'get_etsy_token_request', 'etcpf_token_authorized' );

			$params = array(
				'scopes'         => 'email_r%20listings_r', // not necessary for now.
				'oauth_callback' => $callback, // if none set the value to 'oob'.
			);
			$this->_initiate();
			// preparing request data.
			$req_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, null, 'GET', $url, $params );

			$req_req->sign_request( $this->hmac_method, $this->consumer, null );

			// checking if all required parameters are validated or not.
			if ( ! empty( $req_req->base_string ) ) {

				// making a request with Etsy Server.
				$resp = $this->_curlRequest( $req_req );

				$lurl      = explode( 'login_url=', $resp );
				$login_url = $lurl[1];

				// saving secret token key.
				$oauth_data = explode( '&', urldecode( $login_url ) );

				$table_name = $wpdb->prefix . 'etcpf_etsy_token';

				$sql = $wpdb->prepare( "SELECT user_id FROM {$table_name} WHERE user_id = %d", array( get_current_user_id() ) );

				$check = $wpdb->get_row( $sql );

				$flag = false;
				if ( count( $check ) > 0 ) {
					$token        = explode( '=', $oauth_data[4] );
					$insert_array = array( 'token' => $token[1] );
					$wpdb->update( $table_name, $insert_array, array( 'user_id' => $check->user_id ) );
					$flag = true;

				} else {
					$token        = explode( '=', $oauth_data[4] );
					$insert_array = array(
						'user_id' => get_current_user_id(),
						'token'   => $token[1],
					);
					$wpdb->insert( $table_name, $insert_array );
					$flag = true;
				}
				if ( $flag ) {
					echo 'Redirecting to Etsy. Please Wait ...';
					echo "<script> window.location.href = '" . esc_url( urldecode( $login_url ) ) . "';</script>";
				}
			}
		}

		function doTheAuthorizingThingy() {
			$url            = 'https://openapi.etsy.com/v2/oauth/access_token';
			$oauth_token    = get_option( 'etcpf_oauth_token' );
			$oauth_verifier = get_option( 'etcpf_oauth_verfier' );

			$params = array(
				'oauth_token'    => $oauth_token,
				'oauth_verifier' => $oauth_verifier,
			);

			$token_secret = get_option( 'etcpf_oauth_token_secret' );
			$user_token   = new ETCPF_OauthConsumer( $oauth_token, $token_secret );

			$this->_initiate();
			$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $user_token, 'GET', $url, $params );
			$acc_req->sign_request( $this->hmac_method, $this->consumer, $user_token );
			$token_req = $this->_curlRequest( $acc_req );

			return $token_req;
		}

		/*
			Step 4 : Accessing Token from Oauth
					*   Steps: Request Etsy for access with oauth token key and verifier
					*          And Stores all the required information for future references
		*/
		public function authorize( $data ) {
			global $wpdb;

			// url for accessing token
			$url    = 'https://openapi.etsy.com/v2/oauth/access_token';
			$params = array();

			$params = array(
				'oauth_token'    => $data['oauth_token'],
				'oauth_verifier' => $data['oauth_verifier'],
			);

			$token        = $data['oauth_token'];
			$token_secret = $data['oauth_secret_token'];

			$user_token = null;
			if ( $token ) {
				$user_token = new ETCPF_OauthConsumer( $token, $token_secret );
			}

			$init = $this->_initiate();
			if ( $init ) {

				// preparing a request data for accessing token
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $user_token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $user_token );
			}
			// sending a request for access token.
			$token_req = $this->_curlRequest( $acc_req );
			// exploding the token and public token key from the request
			// reminder : data comes in string format.
			$t = explode( '&', $token_req );

			$table_name   = $wpdb->prefix . 'etcpf_etsy_token';
			$insert_array = array(
				'oauth_token'        => explode( '=', $t[0] )[1],
				'oauth_token_secret' => explode( '=', $t[1] )[1],
				'oauth_verifier'     => $data['oauth_verifier'],
				'is_default'         => 1,
			);

			// saving oauth_token and oauth_token_secret in database.

			if ( ! $wpdb->update( $table_name, $insert_array, array( 'user_id' => get_current_user_id() ) ) ) {
				echo esc_html( $wpdb->last_query );
			}
		}

		// initializing the setting for connection
		public function _initiate() {
			/*// $call_back = "https://localhost/wordpress/wp-admin/admin.php?page=etsy-configure";*/
			$call_back  = get_admin_url( '?page=etsy-export-feed-configure' );
			$api_key    = get_option( 'etcpf_api_key' );
			$secret_key = get_option( 'etcpf_secret_key' );

			$token_key    = '';
			$token_secret = '';

			$this->hmac_method = new ETCPF_OAuthSignatureMethod_HMAC_SHA1();
			$this->consumer    = new ETCPF_OauthConsumer( $api_key, $secret_key, $call_back );

			return true;
		}

		// executing every request needed to make with server through cURL php.
		protected function _curlRequest( $request ) {
			$response = wp_remote_get(
				$request,
				array(
					'timeout'     => 60,
					'redirection' => 5,
					'blocking'    => true,
				)
			);

			if ( wp_remote_retrieve_response_code( $response ) == 200 || wp_remote_retrieve_response_code( $response ) == 201 ) {
				$data = wp_remote_retrieve_body( $response );
			} else {
				$data = false;
			}

			return $data;
		}

		private function _old_client( $_id = null ) {
			$connect      = get_option( 'etcpf_connected_to_shop' );
			$data         = new stdClass();
			$data->count  = 0;
			$data->fields = new stdClass();
			if ( $connect ) {
				$data->count                        = 1;
				$data->fields->user_id              = get_current_user_id();
				$data->fields->token                = get_option( 'etcpf_oauth_token_secret' );
				$data->fields->oauth_token          = get_option( 'etcpf_oauth_token' );
				$data->fields->refresh_token        = get_option( 'etcpf_oauth_refresh_token' );
				$data->fields->oauth_verfier        = get_option( 'etcpf_oauth_verfier' );
				$data->fields->oauth_token_secret   = get_option( 'etcpf_oauth_token_secret' );
				$data->fields->shipping_template_id = get_option( 'etcpf_shipping_template_id' );
			}
			return $data;
		}

		function upload_listing( $upload_data = array() ) {
			global $wpdb;
			global $message;
			$id         = $upload_data['product_id'];
			$listing_id = 0;
			/*//$category_id = explode(":",$upload_data['category'])[1];*/
			$detail_id = $this->prepareListing( $id, 2, $upload_data['category'] );
			$table     = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			// items.
			$sql  = $wpdb->prepare( "SELECT image,description,quantity,title,listing_id,price,who_made,when_made,state,is_supply,category_id,shipping_template_id FROM {$table} WHERE id = (%d)", array( $detail_id ) );
			$item = $wpdb->get_row( $sql, 'ARRAY_A' );

			$image = $item['image'];
			unset( $item['image'] );
			$response = $this->doUploading( $item );
			$res      = json_decode( $response );
			// //print_r($res).
			$listing_id = $res->results[0]->listing_id;
			$user_id    = $res->results[0]->user_id;
			if ( $listing_id > 0 ) {
				$wpdb->update(
					$table,
					array(
						'listing_id' => $listing_id,
						'uploaded'   => 1,
						'shop_id'    => $user_id,
					),
					array( 'id' => $detail_id )
				);
				$imgRequest = $this->uploadImage( $listing_id, $image );

			}
			echo '<p>' . esc_html( $res->results[0]->title ) . ' has been uploaded. You can check you Etsy shop.</p>';
			sleep( $this->getConfig( 'request_per_minute' )->configuration_value );

		}

		function get_shipping_listing( $default ) {

			global $wpdb;

			if ( isset( $this->mate->fields->shipping_template_id ) && ! $this->mate->fields->shipping_template_id ) {
				$this->get_shipping_info_v3();
			}

			$ships = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}etcpf_shipping_template" );
			$html  = "<select name='shippingTemplate' id='shippingTemplate' value='{$this->mate->fields->shipping_template_id}'>";
			$html  .= "<option value=''>Shipping Template</option>";
			foreach ( $ships as $ship ) {
				$select = '';
				if ( $default == $ship->shipping_template_id ) {
					$select = ' selected="selected" ';
				}
				$html .= '<option value="' . $ship->shipping_template_id . '"' . $select . '>' . $ship->title . '</option>';
			}
			$html .= '</select>';
			return $html;
		}

		function doUploading( $data ) {
			$listing_id = $data['listing_id'];
			unset( $data['listing_id'] );
			$path = '';
			if ( $listing_id > 0 && $listing_id != null ) {
				$path = '/' . $listing_id;
			}

			$url = 'https://openapi.etsy.com/v3/listings' . $path . '?scopes=email_r%20listings_r%20listings_w';

			$init = $this->_initiate();
			if ( $init ) {

				$params = array(
					'shipping_template_id' => $data['shipping_template_id'],
					'method'               => $listing_id > 0 ? 'PUT' : 'POST',
				);

				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'POST', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
			}
			unset( $data['shipping_template_id'] );

			return $this->_curlPost( $acc_req, $data );
		}

		private function _curlPost( $res, $items = array() ) {
			update_option( 'etcpf_update_status', 'Making Changes in Etsy...' );
			$response = wp_remote_post(
				$res,
				array(
					'timeout'     => 60,
					'redirection' => 5,
					'blocking'    => true,
					'headers'     => array(
						'Content-Type' => 'application/json',
						'Expect'       => '',
					),
					'body'        => json_encode( $items ),
				)
			);

			$resposeCode = wp_remote_retrieve_response_code( $response );
			$data        = wp_remote_retrieve_body( $response );
			if ( $resposeCode !== 200 && $resposeCode !== 201 ) {
				echo 'Curl error: ' . esc_html( $resposeCode ) . esc_html( wp_remote_retrieve_response_message( $response ) );
				$resp = 0;
			}
			return $data;
		}

		function loadNavigationTab() {
			$this->view( 'navigation' );
		}

		public function getShopSection( $return = true ) {
			$init = $this->_initiate();
			if ( $init ) {
				$url     = 'https://openapi.etsy.com/v2/shops/' . get_option( 'etcpf_shop_id' ) . '/sections';
				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				$response      = wp_remote_get( $acc_req );
				$response_code = wp_remote_retrieve_response_code( $response );
				$body          = wp_remote_retrieve_body( $response );
				if ( $response_code == 200 && $return == true ) {
					return json_decode( $body );
				}
				return false;
			}
		}

		/**
		 * Get shop section using v3
		 *
		 * @params int $shop_id
		 * @return array | false
		 */
		public function get_shop_section_v3( $shop_id ) {
			$url           = self::API_URL . '/application/shops/' . $shop_id . '/sections';
			$response      = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);
			$response_code = wp_remote_retrieve_response_code( $response );
			$body          = wp_remote_retrieve_body( $response );
			if ( 200 === $response_code ) {
				return json_decode( $body );
			}

			return false;
		}

		/**
		 * Returns user address
		 *
		 * @return object | false
		 */
		public function get_user_address() {
			$url           = self::API_URL . '/application/user/addresses';
			$response      = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key' => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);
			$response_code = wp_remote_retrieve_response_code( $response );
			$body          = wp_remote_retrieve_body( $response );
			if ( $response_code != 200 ) {
				return false;
			}
			$address_response = json_decode( $body );

			if ( isset( $address_response ) && !empty( $address_response->results ) && count( $address_response->results ) == 0 ) {
				return false;
			}
			return $address_response->results[0];
		}

		/**
		 * Returns user shop information using v3 api
		 *
		 * @return object | false
		 */
		public function get_user_shop() {
			$url      = self::API_URL . '/application/users/me';
			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key' => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);

			$user = wp_remote_retrieve_body( $response );
			$user = json_decode( $user );

			if ( wp_remote_retrieve_response_code( $response ) != 200 ) {
				return false;
			}

			$shop_id = $user->shop_id;
			$url     = self::API_URL . '/application/shops/' . $shop_id;

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);

			$shop = wp_remote_retrieve_body( $response );
			$shop = json_decode( $shop );

			update_option( 'etcpf_shop_name', $shop->shop_name );
			update_option( 'etcpf_etsy_shops', $shop );

			if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
				return $shop;
			}

			return false;
		}

		/**
		 * Returns shop information using v3 api
		 *
		 * @return array
		 */
		function get_shop_v3() {
			$result = array();

			if ( 0 === $this->mate->count ) {
				$result['connection_exists'] = false;
				$result['error']             = 'Connect with your Etsy shop first.';
				update_option( 'etcpf_shop_disconnected', true );

				return $result;
			}

			$shop_id = get_option( 'etcpf_shop_id' );

			$url = self::API_URL . '/application/shops/' . $shop_id;

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
					),
				)
			);

			$data = wp_remote_retrieve_body( $response );
			$data = json_decode( $data );

			if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
				$result = (array) $data;

				$user_address = $this->get_user_address();
				if(isset($result['currency_code'])){
					update_option('etcpf_currency_code_etsy', $result['currency_code']);
				}

				if ( $user_address ) {
					$result['name'] = $user_address->name;
				} else {
					$result['name'] = $result['login_name'];
				}
			} else if ( isset( $data->error ) ) {
				$result['error'] = $data->error;
				update_option( 'etcpf_shop_disconnected', true );
			} else {
				$result['error'] = 'Something went wrong.';
				update_option( 'etcpf_shop_disconnected', true );
			}
			if( isset( $result['shop_name'] ) ){
				update_option( 'etcpf_shop_name', $result['shop_name'] );
				update_option( 'etcpf_etsy_shops', $result );
			}

			$result['connection_exists'] = true;

			return $result;
		}

		function get_shop() {
			$result['error'] = null;
			$result          = array();
			if ( $this->mate->count == 0 ) {
				$result['error'] = 'Connect with your Etsy shop first.';
				return $result;
			}
			$url  = 'https://openapi.etsy.com/v2/users/__SELF__/shops';
			$init = $this->_initiate();
			if ( $init ) {
				$params = array();
				$token  = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );

				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				$data = json_decode( $this->_curlRequest( $acc_req ) );
				if ( isset( $data->count ) ) {
					$result  = $data->results;
					$shop    = $result[0];
					$shop_id = $shop->shop_id;
					update_option( 'etcpf_shop_id', $shop_id );
					$shopSectionDetails = $this->getShopSection( true );
					if ( $shopSectionDetails !== true ) {
						if ( isset( $shopSectionDetails->count ) ) {
							if ( empty( get_option( 'etcpf_shop_sections_' . $shop_id ) )
								|| get_option( 'etcpf_shop_sections_count_' . $shop_id ) < $shopSectionDetails->count ) {
								update_option( 'etcpf_shop_sections_' . $shop_id, $shopSectionDetails );
								update_option( 'etcpf_shop_sections_count_' . $shop_id, $shopSectionDetails->count );
							}
						}
					}
				} else {
					$result['error'] = $data;
				}
			}
			return $result;
		}

        function get_token_scopes() {
            $url = self::API_URL . '/application/scopes';
            $response = wp_remote_post(
                $url,
                array(
                    'timeout' => 10,
                    'headers' => array(
                        'x-api-key' => get_option( 'etcpf_api_key' ),
                        'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
                    ),
                    'body' => array(
                        'token' => get_option( 'etcpf_oauth_token' ),
                    ),
                )
            );
            $data = wp_remote_retrieve_body( $response );
            return $data;
        }

		/**
		 * Returns shipping template id and title stored in database
		 *
		 * @return object
		 */
		function get_shipping_templates() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_shipping_template';
			$query = "SELECT shipping_template_id, title, processing_days_display_label, country, profile_type FROM {$table}";
			return $wpdb->get_results( $query );
		}
		function get_return_policies() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_return_policies';
			$query = "SELECT accepts_returns, accepts_exchanges, return_deadline FROM {$table}";
			return $wpdb->get_results( $query );
		}

		function get_production_partners(){
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_production_partner';
			$query = "SELECT production_partner_id, partner_name, location FROM {$table}";
			return $wpdb->get_results( $query );
		}

		function get_processing_profiles_list() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_processing_profiles';
			$query = "SELECT readiness_state_id, readiness_state, min_processing_days, max_processing_days, processing_days_display_label FROM {$table}";
			return $wpdb->get_results( $query );
		}

		public function get_processing_profiles(){
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Security problem.' ) ) );
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Does not have the capabilities.' ) ) );
			}

			if ( ! isset( $_POST['level'] ) && $_POST['level'] != 15 ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Level must be 15.' ) ) );
			}

			global $wpdb;

			$shop_id = get_option( 'etcpf_shop_id' );
			$url     = self::API_URL . "/application/shops/$shop_id/readiness-state-definitions";

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);

			$data = wp_remote_retrieve_body( $response );
			$data = json_decode( $data );

			if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
				$table = $wpdb->prefix . 'etcpf_processing_profiles';
				$wpdb->query( "TRUNCATE TABLE {$table}" );

				$definitions = isset( $data->results ) ? $data->results : array();
				if ( is_array( $definitions ) && count( $definitions ) > 0 ) {
					$default_processing_profile = get_option( 'etcpf_processing_profile_id' );
					$is_default_processing_profile_available = false;
					foreach ( $definitions as $def ) {
						$input = array(
							'readiness_state_id'             => isset( $def->readiness_state_id ) ? (int) $def->readiness_state_id : 0,
							'readiness_state'                => isset( $def->readiness_state ) ? sanitize_text_field( $def->readiness_state ) : '',
							'min_processing_days'            => isset( $def->min_processing_days ) ? (int) $def->min_processing_days : 0,
							'max_processing_days'            => isset( $def->max_processing_days ) ? (int) $def->max_processing_days : 0,
							'processing_days_display_label'  => isset( $def->processing_days_display_label ) ? sanitize_text_field( $def->processing_days_display_label ) : null,
						);

						if ( ! empty( $default_processing_profile ) && intval( $default_processing_profile ) === intval( $def->readiness_state_id ) ) {
							$is_default_processing_profile_available = true;
						}
						$status = $wpdb->insert( $table, $input );
						if ( ! $status ) {
							die( wp_json_encode( array( 'success' => false, 'error_message' => 'Something went wrong!' ) ) );
						}
					}

					// Ensure a default is set when missing or outdated
					if ( ! $is_default_processing_profile_available ) {
						if ( isset( $definitions[0]->readiness_state_id ) ) {
							update_option( 'etcpf_processing_profile_id', intval( $definitions[0]->readiness_state_id ) );
						}
					}
				}

				die( json_encode( array( 'success' => true ) ) );
			} else {
				die( json_encode( array( 'success' => false, 'error_message' => 'Something went wrong!' ) ) );
			}
		}

		function makeDefaultProcessingProfile( $id ) {
            if(! get_option( 'etcpf_processing_profile_id' )){
                add_option( 'etcpf_processing_profile_id', intval( $id ) );
            }
			update_option( 'etcpf_processing_profile_id', intval( $id ) );
		}

		function listShippingTemplate() {
			global $wpdb;
			$table     = $wpdb->prefix . 'etcpf_shipping_template';
			$sql       = "SELECT * FROM {$table}";
			$shippings = $wpdb->get_results( $sql );
			$msg       = '';
			$shop      = $this->get_shop_v3();
			$this->view(
				'shipping_index',
				array(
					'msg'       => $msg,
					'shippings' => $shippings,
					'country'   => $this->shippingTemplate(),
					'shop'      => $shop,
				)
			);
		}
		function listShippingTemplateConfig() {
			global $wpdb;
			$table     = $wpdb->prefix . 'etcpf_shipping_template';
			$sql       = "SELECT * FROM {$table}";
			$shippings = $wpdb->get_results( $sql );
			$msg       = '';
			$shop      = $this->get_shop_v3();
			$this->view(
				'settings/shipping_config',
				array(
					'msg'       => $msg,
					'shippings' => $shippings,
					'country'   => $this->shippingTemplate(),
					'shop'      => $shop,
				)
			);
		}

		function listReturnPolicies() {
			global $wpdb;
			$table     = $wpdb->prefix . 'etcpf_return_policies';
			$sql       = "SELECT * FROM {$table}";
			$return_policies = $wpdb->get_results( $sql );
			$msg       = '';
			$this->view(
				'return_policy_index',
				array(
					'msg'       => $msg,
					'return_policies' => $return_policies,
				)
			);
		}
		function listReturnPoliciesConfig() {
			global $wpdb;
			$table     = $wpdb->prefix . 'etcpf_return_policies';
			$sql       = "SELECT * FROM {$table}";
			$return_policies = $wpdb->get_results( $sql );
			$msg       = '';
			$this->view(
				'settings/return_policy_config',
				array(
					'msg'       => $msg,
					'return_policies' => $return_policies,
				)
			);
		}

		function listProcessingProfiles() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_processing_profiles';
			$sql   = "SELECT * FROM {$table}";
			$profiles = $wpdb->get_results( $sql );
			$msg   = '';
			$this->view(
				'processing_profiles_index',
				array(
					'msg'      => $msg,
					'profiles' => $profiles,
				)
			);
		}

		function listProcessingProfilesConfig() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_processing_profiles';
			$sql   = "SELECT * FROM {$table}";
			$profiles = $wpdb->get_results( $sql );
			$msg   = '';
			$this->view(
				'settings/processing_profiles_config',
				array(
					'msg'      => $msg,
					'profiles' => $profiles,
				)
			);
		}

        /**
         * Get shipping info from etsy with v3 api and save to database
         *
         */
        function get_shipping_info_v3() {

			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Security problem.' ) ) );
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Does not have the capabilities.' ) ) );
			}

			if ( ! isset( $_POST['level'] ) && $_POST['level'] != 11 ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Level must be 11.' ) ) );
			}

			global $wpdb;

			$shop_id = get_option( 'etcpf_shop_id' );
			$url     = self::API_URL . "/application/shops/$shop_id/shipping-profiles";

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);

			$data = wp_remote_retrieve_body( $response );
			$data = json_decode( $data );

			if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
				$etcpf_shipping_template_table = $wpdb->prefix . 'etcpf_shipping_template';
				$wpdb->query( "TRUNCATE TABLE {$etcpf_shipping_template_table}" );

				$default_shipping_template              = get_option( 'etcpf_shipping_template_id' );
				$is_default_shipping_template_available = false;

				$shipping_profiles = $data->results;

                if ( count( $shipping_profiles ) > 0 ) {
                    foreach ( $shipping_profiles as $shipping_profile ) {
                        $input = array(
                            'shipping_template_id'          => $shipping_profile->shipping_profile_id,
                            'title'                         => $shipping_profile->title,
                            'processing_days_display_label' => $shipping_profile->processing_days_display_label,
                            'country'                       => $shipping_profile->origin_country_iso,
							'profile_type'                  => $shipping_profile->profile_type,
							'postal_code'                   => $shipping_profile->origin_postal_code,
                        );

                        if ( $default_shipping_template == $shipping_profile->shipping_profile_id ) {
                            $is_default_shipping_template_available = true;
                        }
						$status = $wpdb->insert( $etcpf_shipping_template_table, $input );

						if ( ! $status ) {
							die(
								wp_json_encode(
									array(
										'success'       => false,
										'error_message' => 'Something went wrong!',
									)
								)
							);
						}
					}

					if ( ! $is_default_shipping_template_available ) {
						update_option( 'etcpf_shipping_template_id', $shipping_profiles[0]->shipping_profile_id );
					}
				}

				// update_option( 'etcpf_stage', 5 );

				die( json_encode( array( 'success' => true, "shipping_data" => $shipping_profiles ) ) );

			} else {
				die( json_encode( array( 'success' => false, 'error_message' => 'Something went wrong!' ) ) );
			}
		}

		public function get_return_policy(){
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Security problem.' ) ) );
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Does not have the capabilities.' ) ) );
			}

			if ( ! isset( $_POST['level'] ) && $_POST['level'] != 12 ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Level must be 11.' ) ) );
			}

			global $wpdb;

			$shop_id = get_option( 'etcpf_shop_id' );
			$url     = self::API_URL . "/application/shops/$shop_id/policies/return";

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);

			$data = wp_remote_retrieve_body( $response );
			$data = json_decode( $data );

			if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
				$etcpf_return_policy_table = $wpdb->prefix . 'etcpf_return_policies';
				$wpdb->query( "TRUNCATE TABLE {$etcpf_return_policy_table}" );

				$default_return_policies              = get_option( 'etcpf_return_policies' );
				$is_default_return_policy_available = false;

				$return_policies = $data->results;

                if ( count( $return_policies ) > 0 ) {
                    foreach ( $return_policies as $return_policy ) {
                        $input = array(
                            'return_policy_id'              => $return_policy->return_policy_id,
                            'accepts_returns'               => $return_policy->accepts_returns,
                            'accepts_exchanges'             => $return_policy->accepts_exchanges,
                            'return_deadline'               => $return_policy->return_deadline,
                        );

                        if ( $default_return_policies == $return_policy->return_policy_id ) {
                            $is_default_return_policy_available = true;
                        }
						$status = $wpdb->insert( $etcpf_return_policy_table, $input );

						if ( ! $status ) {
							die(
								wp_json_encode(
									array(
										'success'       => false,
										'error_message' => 'Something went wrong!',
									)
								)
							);
						}
					}

					if ( ! $is_default_return_policy_available ) {
						update_option( 'etcpf_return_policies', $return_policies[0]->return_policy_id );
					}
				} else {
					update_option( 'etcpf_return_policies', null );
				}

				die( json_encode( array( 'success' => true ) ) );

			} else {
				die( json_encode( array( 'success' => false, 'error_message' => 'Something went wrong!' ) ) );
			}
		}
		
		public function get_production_partner(){
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Security problem.' ) ) );
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Does not have the capabilities.' ) ) );
			}

			if ( ! isset( $_POST['level'] ) && $_POST['level'] != 14 ) {
				die( json_encode( array( 'success' => false, 'error_message' => 'Level must be 14.' ) ) );
			}

			global $wpdb;

			$shop_id = get_option( 'etcpf_shop_id' );
			$url     = self::API_URL . "/application/shops/$shop_id/production-partners";

			$response = wp_remote_get(
				$url,
				array(
					'timeout' => 10,
					'headers' => array(
						'x-api-key'     => get_option( 'etcpf_api_key' ),
						'Authorization' => 'Bearer ' . $this->mate->fields->oauth_token,
					),
				)
			);

			$data = wp_remote_retrieve_body( $response );
			$data = json_decode( $data );

			if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
				$etcpf_production_partner_table = $wpdb->prefix . 'etcpf_production_partner';
				$wpdb->query( "TRUNCATE TABLE {$etcpf_production_partner_table}" );

				$default_production_partners              = get_option( 'etcpf_production_partners' );

				$production_partners = $data->results;

                if (  $data->count > 0 ) {
                    foreach ( $production_partners as $production_partner ) {
                        $input = array(
                            'production_partner_id'         => $production_partner->production_partner_id,
                            'partner_name'                  => $production_partner->partner_name,
                            'location'                      => $production_partner->location,
                        );

                        if ( $default_production_partners == $production_partner->production_partner_id ) {
                            $is_default_return_policy_available = true;
                        }
						$status = $wpdb->insert( $etcpf_production_partner_table, $input );

						if ( ! $status ) {
							die(
								wp_json_encode(
									array(
										'success'       => false,
										'error_message' => 'Something went wrong!',
									)
								)
							);
						}
					}
				} else {
					update_option( 'etcpf_production_partners', null );
				}

				die( json_encode( array( 'success' => true ) ) );

			} else {
				die( json_encode( array( 'success' => false, 'error_message' => 'Something went wrong!' ) ) );
			}
		}

		public function getEtsyShopLang() {
			global $wpdb;
			$url  = 'https://openapi.etsy.com/v3/application/shops/' . $this->shop_id;
			$init = $this->_initiate();
			if ( $init ) {
				// $params  = array( 'scopes' => 'listings_r' );
				// $token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				// $acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				// $acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				// $data = json_decode( $this->_curlRequest( $acc_req ) );
				//$acc_req = $this->prepareHash( $url, 'GET', $type = true );
				$response = wp_remote_get(
					$url,
					array(
						'timeout'     => 120,
						'redirection' => 5,
						'blocking'    => true,
						'method'      => 'GET',
						'headers'     => array(
							'Content-Type'  => 'application/json',
							'x-api-key'     => get_option( 'etcpf_api_key' ),
							'Authorization' => 'Bearer ' . get_option( 'etcpf_oauth_token' ),
						),
					)
				);
				$data     = json_decode( wp_remote_retrieve_body( $response ) );
				if ( $data ) {
					// //$shopdata = $data->results;
					etcpf_update_etsy_settings( 'shop_language', $data->languages[0]);
					$shopIdsArray = array();
					$etsyShops    = array();
					foreach ( $data as $key => $value ) {
						$etsyShops[ $key ] = $value;
						$shopIdArray[]               = $data->shop_id;
						$shopIdsArray               = array_unique( $shopIdArray );
					}
					update_option( 'etcpf_etsy_shop_ids', $shopIdsArray );
					update_option( 'etcpf_etsy_shops', $etsyShops );
					return true;
				} else {
					$shopdata         = new stdClass();
					$shopdata->count  = 0;
					$shopdata->result = array();
					return false;
				}
			}
		}

		function shippingTemplate( $code = false, $flag = false ) {

			$url = 'https://openapi.etsy.com/v2/countries';
			if ( $code ) {
				$url = 'https://openapi.etsy.com/v2/countries/iso/' . $code;
			}
			$init = $this->_initiate();
			if ( $init && property_exists( $this->mate->fields, 'oauth_token' ) ) {
				// $url = "https://openapi.etsy.com/v2/taxonomy/categories";
				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				$countries = json_decode( $this->_curlRequest( $acc_req ) ); // getting country codes as per Etsy mentioned
				if ( $flag ) {
					return $countries;
				}
				$cntry = "<select name='origin_country_id' value >";
				if ( $countries ) {
					foreach ( $countries->results as $country ) {
						$cntry .= '<option value=' . $country->country_id . '>' . $country->name . '</option>';
					}
				}
				$cntry .= '</select>';
				return $cntry;
			} else {
				return false;
			}
			/* //$this->view('shipping_form', ['country' => $cntry*/
		}

		/**
		 * @param $shipping
		 */
		function createShippingTemplate( $shipping ) {
			$url  = 'https://openapi.etsy.com/v2/shipping/templates?scopes=listings_w';
			$init = $this->_initiate();
			if ( $init ) {
				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'POST', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
			}
			$data = $this->_curlPost( $acc_req, $shipping );
			return $data;
		}

		function configuration_tab() {
			$this->view( 'settings' );

		}

		function changeConfigurations() {
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				return;
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				return;
			}
			$result              = array();
			$result['errors']    = false;
			$result['status']    = true;
			$result['error_msg'] = '';
			$shop                = $this->mate->fields->user_id;
			global $wpdb;
			$data  = $_POST;
			$table = $wpdb->prefix . 'etcpf_etsy_configuration';
			unset( $data['level'] );
			unset( $data['unq'] );
			unset( $data['action'] );
			unset( $data['feedpath'] );
			unset( $data['security'] );
			foreach ( $data as $key => $value ) {
				$wpdb->update( $table, array( 'configuration_value' => $value ), array( 'configuration_title' => $key ) );
				if ( ! $wpdb->update( $table, array( 'configuration_value' => $value ), array( 'configuration_title' => $key ) ) && $wpdb->last_error ) {
					$result['status']    = false;
					$result['errors']    = true;
					$result['error_msg'] .= $wpdb->last_error . '\n';
				}
			}
			echo json_encode( $result );
		}

		function countryByID( $id ) {
			$url  = 'https://openapi.etsy.com/v2/countries/' . $id;
			$init = $this->_initiate();
			if ( $init ) {
				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );

				$data = $this->_curlRequest( $acc_req );
			}

			$country = json_decode( $data );
			if ( empty( $country->results ) ) {
				return false;
			}
			return $country->results[0]->name;
		}

		function deleteShipping() {
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				return;
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				return;
			}
			$url  = 'https://openapi.etsy.com/v2/shipping/templates/' . isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
			$init = $this->_initiate();
			if ( $init ) {
				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'DELETE', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				$data = $this->_curlDELETE( $acc_req );
				echo '<pre>';
				print_r( json_decode( $data ) );
				echo '</pre>';
			}
		}

		function deleteFromEtsy( $id ) {
			$url  = 'https://openapi.etsy.com/v2/listings/' . $id;
			$init = $this->_initiate();
			if ( $init ) {
				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'DELETE', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				$data = $this->_curlDELETE( $acc_req );
				return $data;
			}
			return null;
		}

		private function _curlDELETE( $res ) {
			$response = wp_remote_request(
				$res,
				array(
					'timeout'     => 60,
					'redirection' => 5,
					'blocking'    => true,
					'headers'     => array(
						'Expect' => '',
					),
					'method'      => 'DELETE',
				)
			);
			return $response;
		}

		function makeDefaultShipping( $id ) {
			if ( update_option( 'etcpf_shipping_template_id', $id ) ) {
				return true;
				// update_option( 'etcpf_stage', 5 );
			}
		}
		function makeDefaultReturnPolicy( $id ) {
			update_option( 'etcpf_return_policies', $id );
		}

		public function buildTree( $elements, $parentId = 0) {
			$branch = array();
			foreach ($elements as $element) {
				if ($element->category_parent_id == $parentId) {
					$children = $this->buildTree( $elements, $element->category_id );
					if ( $children ) {
						$element->children = $children;
					}
					$branch[] = $element;
				}
			}
			return $branch;
		}

		function fetchEtsyCategories() {
			// //$results = $this->curlForCategories();
			global $wpdb;
			$table = 'wp_etcpf_categories';
			$results = $wpdb->get_results("SELECT * from $table");
			$categories = $this->buildTree($results);
			$this->view(
				'etsy_categories',
				array(
					'categories' => ! empty( $categories ) ? $categories : 'Etsy categories not found',
				)
			);
		}

		public function getEtsyCategoriesForCustom( $local_cat_id, $localcategory = null ) {
			global $wpdb;
			$table      = 'wp_etcpf_categories';
			$results    = $wpdb->get_results( "SELECT * from $table" );
			$categories = $this->buildTree( $results );
			$this->view(
				'custom-views/custom_etsy_categories',
				array(
					'categories' => ! empty( $categories ) ? $categories : 'Etsy categories not found',
					'localcat'   => $localcategory,
					'localCatId' => $local_cat_id
				)
			);
		}

		public function curlForCategories() {
			$postfields = array(
				'level'     => 0,
				'parent_id' => 0,
			);
			$header     = array();
			$url        = 'http://apis.exportfeed.com/etsycategory';
			$result     = $this->_CURL( $url, $postfields, $header );
			return $result;
		}

		public function curlForAccessToken( $user, $pass ) {
			$postfields = array(
				'grant_type'    => 'password',
				'client_id'     => '2',
				'client_secret' => 'rnGzFotxOZyoLli8076mJAY0jcYCOIWeXag3Nt1b',
				'username'      => $user,
				'password'      => $pass,
			);
			$url        = 'http://apis.exportfeed.com/accessToken';
			$result     = $this->_CURL( $url, $postfields, false );
			return $result;
		}

		public function _CURL( $url, $postfields, $header = false ) {
			$data = wp_remote_post(
				$url,
				array(
					'timeout'     => 120,
					'redirection' => 5,
					'blocking'    => true,
					'body'        => $postfields,
				)
			);
			if ( ! empty( $data['errors'] ) ) {
				echo '<p>' . wp_kses( $data['errors'], etcpf_kses_criteria() ) . '</p>';
			} elseif ( isset( $data['response']['code'] ) && $data['response']['code'] == 200 ) {
				return $data['body'];
			} else {
				echo '<pre>';
				print_r( $data['response']['message'] );
				echo '</pre>';
				exit();
			}
			return null;
		}

		function manuals() {
			$this->view( 'manuals' );
		}

		function view( $insView, $inaData = array(), $echo = true ) {
			/*$sFile = dirname(__FILE__).DS.self::ViewDir.DS.$insView.self::ViewExt;*/
			$sFile = dirname( __FILE__ ) . '/../etsy-views/' . $insView . '.php';
			if ( ! is_file( $sFile ) ) {
				echo( 'View not found: ' . esc_html( $sFile ) );
				wp_die();
				return false;
			}
			if ( count( $inaData ) > 0 ) {
				extract( $inaData, EXTR_PREFIX_ALL, 'cpf' );
			}
			ob_start();
			include $sFile;
			$sContents = ob_get_contents();
			ob_end_clean();
			if ( $echo ) {
				echo wp_kses( $sContents, etcpf_kses_criteria() );
				return true;
			} else {
				return $sContents;
			}
		}

		function deleteAccount() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_shipping_template';
			$wpdb->query( $wpdb->prepare( "TRUNCATE TABLE {$table}" ) );

			delete_option( 'etcpf_oauth_token' );
			update_option( 'etcpf_connected_to_shop', 0 );
			delete_option( 'etcpf_oauth_token_secret' );
			delete_option( 'etcpf_oauth_token_secret' );
			delete_option( 'etcpf_oauth_verfier' );
			delete_option( 'etcpf_login_url' );
			delete_option( 'etcpf_shipping_template_id' );
			update_option( 'etcpf_stage', '-1' );
			update_option( 'etcpf_api_key', '' );
			update_option( 'etcpf_secret', '' );
			$result = array(
				'result' => true,
				'msg'    => 'Account Has been Deleted!',
			);

			/*
			--------------------------------------------------------------------------------------------------------
			*/
			// This code doesn't make any sense for now, so is commented. Can add later on with the appropriate use case.
			/** $id = 1;
			 * if ($id > 0) {
			 * $wpdb->delete($table, array('id' => $id));
			 *
			 * } else {
			 * $result = array('result' => false, 'msg' => 'Account deletion process failed.Please try again.');
			 * }/
			--------------------------------------------------------------------------------------------------------*/
			echo wp_json_encode( $result );
		}

		function parseSettingOptions( $config ) {
			$options = $config->options;
			if ( $options == '0' ) {
				$html = '<input type="text" id="' . $config->configuration_title . '" value="' . $config->configuration_value . '" name ="' . $config->configuration_title . '" />';
			} else {
				$opts = explode( ',', $options );
				$html = '<select id="' . $config->configuration_title . '" value="' . $config->configuration_value . '">';
				foreach ( $opts as $key => $value ) {
					$default    = '';
					$value_name = $opts;
					if ( $config->configuration_value == $value ) {
						$default = 'selected="selected"';
					}
					if ( $config->configuration_title == 'who_made' ) {
						$value_name = array( 'I did', 'My shop member', 'Another company or person' );
					}
					$html .= '<option value="' . $value . '" ' . $default . '>' . $value_name[ $key ] . '</option>';
				}
				$html .= '<select>';
			}
			echo wp_kses( $html, etcpf_kses_criteria() );
		}

		function get_uploaded_details( $product_id, $feed_id ) {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			$sql   = $wpdb->prepare( "SELECT id as details_id,shop_id,shipping_template_id,shop_id,listing_id,uploaded,who_made,when_made,state,is_supply,image FROM {$table} WHERE item_id = %d", array( $product_id ) );
			$item  = $wpdb->get_row( $sql );

			if ( sizeof( $item ) > 0 ) {
				return $item;
			} else {
				$item        = new stdClass();
				$item->error = 'Not Uploaded Yet!';
				return $item;
			}
		}

		function deleteListing( $id ) {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_listings';
			$wpdb->delete( $table, array( 'id' => $id ) );
			if ( empty( $wpdb->last_error ) ) {
				$product_upload_count = get_option( 'etsy_product_upload_count' );
				update_option( 'etsy_product_upload_count', ( intval( $product_upload_count ) - 1 ));
				return array(
					'status'  => 'SUCCESS',
					'message' => 'Listing Deleted Successfully',
				);
			}
			return array(
				'status'  => 'FAILED',
				'message' => 'Empty Listing Id',
			);
		}

		function updateUploadData( $data, $id ) {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			$wpdb->update( $table, $data, array( 'id' => $id ) );
		}

		function get_list_to_upload() {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			/*$lists = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE uploaded = %d",[0]));*/
			$lists = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE uploaded = %d", array( 0 ) ), 'ARRAY_A' );
			return $lists;
		}

		function getPreparedListing( $type ) {
			global $wpdb;
			$request_id = isset( $_REQUEST['id'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['id'] ) ) : '';
			$table      = $wpdb->prefix . 'etcpf_listings';
			if ( 0 === $type ) {
				$lists = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE feed_id = %d AND is_deleted = 0 ", array( $request_id ) ) );
			} else {
				$lists = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$table} WHERE feed_id = %d AND uploaded = %d AND is_deleted = 0 ORDER BY id ASC",
						array(
							$request_id,
							$type,
						)
					)
				);
			}
			update_option( 'etsy_current_uploading_' . isset( $request_id ) ? sanitize_text_field( wp_unslash( $request_id ) ) : '', count( $lists ) );

			return $lists;
		}

		public function getFeedDetail() {
			if ( $_GET ) {
				global $wpdb;
				if ( isset( $_GET['id'] ) ) {
					$id       = sanitize_text_field( wp_unslash( $_GET['id'] ) );
					$tbl      = $wpdb->prefix . 'etcpf_feeds';
					$feedData = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT * FROM {$tbl} WHERE id = %d",
							array( $id )
						)
					);

					return $feedData;
				}
			}

		}

		function startUpload( $item ) {
			$url                          = 'https://openapi.etsy.com/v2/listings?scopes=email_r%20listings_r%20listings_w';
			$item['shipping_template_id'] = $this->mate->fields->shipping_template_id;

			$listing_id = '';
			if ( $item['listing_id'] > 0 ) {
				$listing_id = $item['listing_id'];
				$url        = 'https://openapi.etsy.com/v2/listings/' . $listing_id . '?scopes=email_r%20listings_r%20listings_w';
			} else {
				unset( $item['listing_id'] );
			}

			unset( $item['shop_id'] );
			unset( $item['id'] );
			unset( $item['item_id'] );
			unset( $item['uploaded'] );
			unset( $item['feed_id'] );
			unset( $item['uploaded_date'] );
			unset( $item['image'] );
			unset( $item['additional_images'] );

			if ( strlen( $item['tags'] ) < 1 ) {
				unset( $item['tags'] );
			}

			if ( strlen( $item['materials'] ) < 1 ) {
				unset( $item['materials'] );
			}

			$init = $this->_initiate();

			if ( $init ) {

				$params = array(
					'shipping_template_id' => $item['shipping_template_id'],
					'method'               => $listing_id > 0 ? 'PUT' : 'POST',
				);

				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'POST', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
				update_option( 'etcpf_update_status', 'Configuring token access... ' );
				unset( $item['shipping_template_id'] );

				return $this->_curlPost( $acc_req, $item );
			}

			return false;

		}

		function purifyCategoryID( $id ) {
			if ( strlen( $id ) <= 0 ) {
				return false;
			}

			$id = explode( ':', $id );

			return end( $id );

		}

		function formartImageLink( $image ) {
			$name = basename( $image );
			/*'@/var/www/html/amazonfeed/wp-content/uploads/2017/01/unnamed-4e0ef91fda.jpg;type=image/jpeg'*/
			$mime_type = wp_check_filetype( $image );
			$format    = '@';
			$url       = wp_upload_dir();
			$pos       = strpos( $image, 'uploads' );
			$img       = substr( $image, $pos + 7 );
			$format   .= $url['basedir'] . $img;
			$format   .= ';type=' . $mime_type['type'];

			return $format;
		}

		function saveItem( $item ) {
			global $wpdb;
			$table = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			$id    = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE item_id = %d",
					array( $item['item_id'] )
				)
			);
			$res   = false;
			if ( $id ) {
				$update = $wpdb->update(
					$table,
					$item,
					array( 'id' => $id )
				);
				if ( $update ) {
					$res = $id;
				}
			} else {
				$insert = $wpdb->insert( $table, $item );
				if ( $insert ) {
					$res = $wpdb->insert_id;
				}
			}
			$count             = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} ORDER BY id DESC LIMIT 1"
				)
			);
			$this->product_ids = $count;

			return $res;
		}

		function get_configuration_value() {
			foreach ( $this->config as $key => $value ) {
				switch ( $value->configuration_title ) {
					case 'who_made':
					case 'when_made':
					case 'state':
						$data[ $value->configuration_title ] = $value->configuration_value;
						break;
					case 'default':
						break;
				}
			}

			return $data;
		}

		function checkItem( $id ) {
			global $wpdb;
			$table   = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			$item_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE item_id = %d AND listing_id = %s", array(
				$id,
				''
			) ) );
			if ( $item_id ) {
				return true;
			} else {
				return false;
			}
		}

		function get_category_details( $id ) {
			$url = 'https://openapi.etsy.com/v2/taxonomy/seller/' . $id . '/properties';

			$init = $this->_initiate();
			if ( $init ) {

				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
			}
			$data = $this->_curlRequest( $acc_req );

			return $data;
		}

		function get_remote_category() {
			$url = 'https://openapi.etsy.com/v2/taxonomy/seller/get';
			// $url = "https://openapi.etsy.com/v2/taxonomy/categories/accessories";
			$init = $this->_initiate();
			if ( $init ) {

				$params  = array();
				$token   = new ETCPF_OauthConsumer( $this->mate->fields->oauth_token, $this->mate->fields->oauth_token_secret );
				$acc_req = ETCPF_OAuthRequest::from_consumer_and_token( $this->consumer, $token, 'GET', $url, $params );
				$acc_req->sign_request( $this->hmac_method, $this->consumer, $token );
			}
			$data = json_decode( $this->_curlRequest( $acc_req ) );
			$this->view( 'etsy_cat_tree', array( 'categories' => $data->results ) );
		}

		function prepare_from_product() {
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				return;
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				return;
			}
			global $wpdb;
			$category_id = isset( $_POST['category'] ) ? explode( ':', sanitize_text_field( wp_unslash( $_POST['category'] ) ) ) : '';
			$category_id = $category_id[1];
			$selected    = isset( $_POST['selected_products'] ) ? sanitize_text_field( wp_unslash( $_POST['selected_products'] ) ) : '';
			$table       = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			$sql         = $wpdb->prepare(
				"UPDATE {$table} SET category_id = %d WHERE item_id IN (%s)",
				array(
					$category_id,
					$selected,
				)
			);
			$wpdb->query( $sql );
			echo 'Product with id ' . esc_html( $selected ) . ' are ready to upload!';
		}

		function upload_from_product() {
			if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' ) ) {
				return;
			}

			if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
				return;
			}
			global $wpdb;
			if ( isset( $_POST['selected_products'] ) ) {
				$selected_ids = sanitize_text_field( wp_unslash( $_POST['selected_products'] ) );
			}

			$table = $wpdb->prefix . 'etcpf_tmp_etsy_listing';
			$sql   = $wpdb->prepare( "SELECT id,image,description,listing_id,quantity,title,price,who_made,when_made,state,is_supply,category_id,shipping_template_id FROM {$table} WHERE item_id IN (%s)", array( $selected_ids ) );
			$data  = $wpdb->get_results( $sql, 'ARRAY_A' );

			$count = 0;
			foreach ( $data as $key => $item ) {
				$detail_id = $item['id'];
				$image     = $item['image'];
				unset( $item['id'] );
				unset( $item['image'] );
				$response = $this->doUploading( $item );
				$res      = json_decode( $response );

				$listing_id = $res->results[0]->listing_id;
				$user_id    = $res->results[0]->user_id;
				if ( $listing_id > 0 ) {
					$wpdb->update(
						$table,
						array(
							'listing_id'  => $listing_id,
							'uploaded'    => 1,
							'description' => 0,
							'shop_id'     => $user_id,
						),
						array( 'id' => $detail_id )
					);
					$imgRequest = $this->uploadImage( $listing_id, $image );
				}
				$count = $count + $res->count;
			}
			echo esc_html( $count );
		}

		function get_config( $name ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'etcpf_etsy_configuration';
			$sql    = $wpdb->prepare( "SELECT * FROM $table WHERE configuration_title = %s", array( $name ) );
			$config = $wpdb->get_row( $sql );

			return $config;
		}

		/**
		 * Gets the shipping template id of saved feed
		 *
		 * @param [type] $id
		 *
		 * @return mixed
		 */
		function get_saved_feed_shipping_template_id( $id ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'etcpf_feeds';
			$result = $wpdb->get_var( "SELECT SHIPPING_TEMPLATE_ID FROM $table WHERE id = $id" );

			return $result;
		}
		function get_saved_feed_return_policy_id( $id ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'etcpf_feeds';
			$result = $wpdb->get_var( "SELECT return_policy_id FROM $table WHERE id = $id" );

			return $result;
		}
		function get_saved_feed_production_partner( $id ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'etcpf_feeds';
			$result = $wpdb->get_var( "SELECT production_partner_ids FROM $table WHERE id = $id" );

			return $result;
		}
        function get_saved_feed_processing_profiles( $id ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'etcpf_feeds';
			$result = $wpdb->get_var( "SELECT processing_profile_id FROM $table WHERE id = $id" );

			return $result;
		}

		/**
		 * Etsy V3 access token authorization with refresh token
		 *
		 * @return mixed
		 */
		function do_authorizing_thingy_v3() {
			$url           = 'https://api.etsy.com/v3/public/oauth/token';
			$refresh_token = get_option( 'etcpf_oauth_refresh_token' );

			$params = array(
				'grant_type'    => 'refresh_token',
				'client_id'     => get_option( 'etcpf_api_key' ),
				'refresh_token' => $refresh_token,
			);

			$ch = curl_init();

			// Set the url, number of POST vars, POST data.
			curl_setopt( $ch, CURLOPT_URL, $url );
			curl_setopt( $ch, CURLOPT_POST, true );
			curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );

			// Disabling SSL Certificate support temporarily.
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false );

			curl_setopt( $ch, CURLOPT_POSTFIELDS, $params );
			// Execute post.
			$response = curl_exec( $ch );

			$response = json_decode( $response );

			if ( isset( $response->error ) ) {
				return false;
			}

			return $response;
		}

		/**
		 * Check for OAUTH 1.0 token and exchange with OAUTH 2.0
		 *
		 * @return void
		 */
		public function check_and_exchange_oauth_token() {
			if ( 1 === $this->mate->count && $this->mate->fields->refresh_token ) {
				$response = wp_remote_post(
					self::TOKEN_URL,
					array(
						'timeout' => 10,
						'body' => array(
							'grant_type'   => 'token_exchange',
							'client_id'    => $this->api_key,
							'legacy_token' => $this->mate->fields->oauth_token,
						),
					)
				);

				$data = wp_remote_retrieve_body( $response );
				$data = json_decode( $data );

				if ( wp_remote_retrieve_response_code( $response ) == 200 ) {
					update_option( 'etcpf_oauth_token', $data->access_token );
					update_option( 'etcpf_oauth_refresh_token', $data->refresh_token );
				}
			}
		}
		public function refetch_etsy_category(){
			global $wpdb;
			$table_name = $wpdb->prefix . 'etcpf_categories';
			$wpdb -> query("DROP TABLE IF EXISTS $table_name");
			$sql = file_get_contents(__DIR__.
				'/../../database/wp_etcpf_categories.sql');
			$result = dbDelta($sql);
			if ($result === false) {
				// Query execution failed
				$response = ['success' => false, 'message' => 'Error re-fetching Etsy categories'];
			} else {
				// Query execution was successful
				$response = ['success' => true, 'message' => 'Etsy categories have been re-fetched successfully'];
			}

			// Send a JSON response back to the Ajax request
			return $response;
		}

        /**
         * Modified version of fetchLoginToken specifically for reconnecting a shop
         * This preserves the current page as the return URL
         *
         * @param string $return_url The query parameters portion of the return URL
         * @return string The Etsy OAuth URL
         */
        public function fetchReconnectToken($return_url = '') {
            [$verifier, $code_challenge] = $this->generateChallengeCode();
            $state = $this->createNonce();

            if (get_option('etcpf_woo_etsy_connector_url') == self::CONNECTOR_URL || get_option('etcpf_woo_etsy_connector_url') == self::HTTPS_CONNECTOR_URL) {
                update_option('etcpf_woo_etsy_connector_url', self::NEW_CONNECTOR_URL);
            }

			$redirect_uri = get_option( 'etcpf_woo_etsy_connector_url' ) . '/etsy-connector/oauth-callback';

            $ch = curl_init();

            $data = array(
                'domain' => isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : null,
                'site_url' => get_site_url(),
                'callback_url' => admin_url('admin.php?' . $return_url), // Reconstruct admin URL with query params
                'state' => $state,
                'code_verifier' => $verifier,
            );

			curl_setopt( $ch, CURLOPT_URL, get_option( 'etcpf_woo_etsy_connector_url' ) . '/etsy-connector/woo-etsy-site' );
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);

            curl_close($ch);

            $response = json_decode($response);

            if (empty($response)) {
                return '';
            }

            $params = array(
                'response_type' => 'code',
                'redirect_uri' => $redirect_uri,
                'scope' => 'shops_r shops_w email_r listings_r address_r billing_r listings_d listings_w transactions_r transactions_w billing_r',
				'client_id' => get_option( 'etcpf_api_key' ),
                'state' => $state,
                'code_challenge' => $code_challenge,
                'code_challenge_method' => "S256",
            );

            return self::CONNECT_URL . "/?" . http_build_query($params);
        }
	}
}
