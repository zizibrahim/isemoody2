<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !current_user_can( 'administrator' ) && !current_user_can( 'author' ) ) {
    exit;
}
global $cp_feed_order, $cp_feed_order_reverse;
require_once 'core/classes/dialogfeedsettings.php';
require_once 'core/data/savedfeed.php';
$ifpremium = false;
$iconurl = plugins_url( '/images/exf-sm-logo.png', __FILE__ );
?>
	<div class="etcpf_card etcpf_card_sticky etcpf_card_sticky--header">
		<div class="etcpf_card_body" id="faq-header">
			<div class="etcpf_logo_wrapper">
				<a target="_blank" href="https://dpl.company/woocommerce-etsy-integration/">
					<img class="exf-logo-style" src='<?php 
echo esc_url( $iconurl );
?>' alt="shopping cart logo">
				</a>
			</div>
			<div class="etcpf_links_wrapper">
				<button type="button" class="btn btn-outline-primary btn-sm" onclick="window.open('<?php 
echo esc_url( 'https://exportfeed.helpscoutdocs.com/collection/536-woocommerce-etsy-integration/' );
?>', '_blank');">
					<?php 
echo esc_html__( 'FAQ', 'etsy-exportfeed-strings' );
?>
				</button>
				<button type="button" class="btn btn-outline-primary btn-sm" onclick="window.open('<?php 
echo esc_url( 'https://www.exportfeed.com/contact/' );
?>', '_blank');">
					<?php 
echo esc_html__( 'Contact Support', 'etsy-exportfeed-strings' );
?>
				</button>
			</div>
		</div>
	</div>

	<div style="display: none;" id="ajax-loader-cat-import">
		<div id="gif-message-span-for-more-than-one-feed"></div>
		<div id="gif-message-span"></div>
		</span>
	</div>
	
	<div class="wrap m-0" style="padding: 0px 30px;">
		<?php 
$tab = ( isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '' );
if ( $tab !== 'etsymanagefeed' ) {
    ?>
			<div class='etcpf_page_heading etcpf_page_heading_withButton' style="display:flex;">
				<h3>
					<?php 
    esc_html_e( 'Manage Product Listings', 'etsy-exportfeed-strings' );
    $url = admin_url( 'admin.php?page=etsy-export-feed-manage&task=custom&feedType=1' );
    ?>
				</h3>
				<?php 
    echo '<div class="btn-wrapper">
								<input type="button" class="btn btn-primary btn-sm" onclick="document.location=\'' . esc_url( $url ) . '\';" value="' . esc_html__( 'Upload Products', 'etsy-exportfeed-strings' ) . '" />
							</div>
						';
    ?>
			</div>
			<?php 
    $active_tab = ( isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'managefeed' );
    ?>
			<div class="nav-wrapper" style="margin-bottom: -30px; margin-top: 40px;">
				<!-- <nav class="nav-tab-wrapper">
					<a href="<?php 
    echo esc_url( admin_url( 'admin.php?page=etsy-export-feed-manage&tab=managefeed' ) );
    ?>"
					   class="nav-tab <?php 
    echo ( $active_tab == 'managefeed' ? 'nav-tab-active ' : '' );
    ?>"><?php 
    esc_html_e( 'Manage Product Listings', 'etsy-exportfeed-strings' );
    ?></a>
				</nav> -->
			</div>
			<div class="clear"></div>
			<?php 
}
global $message;
// check for delete ID
if ( isset( $_GET['action'] ) ) {
    $action_ = sanitize_text_field( wp_unslash( $_GET['action'] ) );
    if ( $action_ == 'delete' ) {
        $id_ = ( isset( $_GET['id'] ) ? intval( sanitize_text_field( wp_unslash( $_GET['id'] ) ) ) : '' );
        if ( isset( $id_ ) ) {
            $delete_id = $id_;
            $message = etcpf_delete_feed( $delete_id );
        }
    }
}
if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON == true ) {
    $message = '<p>';
    $message .= '<span style="color:green;font-weight: bold">WordPress Cron is disabled. Set your Cron on server to update feeds.</span>';
    $message .= '<ol>';
    $message .= '<li>Log in to your hosting cpanel using your username and password.</li>';
    $message .= '<li>When you log into your cpanel you will see an option for cron jobs or scheduled tasks.</li>';
    $message .= '<li>Under the Common Settings, select <strong>Twice Per Hour</strong> to run cron every 30 minutes.</li>';
    $message .= '<li>Add Cron Command to Run as: <strong>wget -O /dev/null ' . site_url( 'wp-cron.php' ) . '</strong></li>';
    $message .= '<li>Click on <strong>Add New Cron Job</strong>, and then you are all ready.</li>';
    $message .= '</ol>';
    $message .= '<span style="color:green;font-weight: bold">If you have any confusion you can check our documentation. <a href="http://www.exportfeed.com/documentation/install-shoppingcartproductfeed-wordpress-plugin/" target="_blank">Click here</a> </span>';
    $message .= '</p>';
}
// WordPress Header ( May contain a message )
$reg = new ETCPF_EtsyValidation();
if ( isset( $message ) && strlen( $message ) ) {
    $message .= '<br>';
    // insert break after local message (if present)
}
$message .= $reg->getMessage();
$url = admin_url( 'admin.php?page=etsy-export-feed-admin' );
?>

		<br/>
		<?php 
echo '
        <script type="text/javascript">
        jQuery( document ).ready( function( $ ) {
           feedajaxhost = "' . esc_url( plugins_url( '/', __FILE__ ) ) . '";
        } );
        </script>';
// The table of existing feeds
etcpf_manage_page_main_table();
?>
		<br/>
	</div>
<?php 
// The feeds table flat
/**
 *
 */
function etcpf_manage_page_main_table() {
    global $wpdb;
    $feed_table = $wpdb->prefix . 'etcpf_feeds';
    $providerList = new ETCPF_ProviderList();
    $categoryMappingTable = $wpdb->prefix . 'etcpf_category_mappings';
    // Read the feeds
    $sql_feeds = "SELECT f.*,description, GROUP_CONCAT(CM.local_category_slug) as mappedlocalcategory,GROUP_CONCAT(CM.showValue) as mappedremotecategory FROM {$feed_table} as f LEFT JOIN {$wpdb->term_taxonomy} on ( f.category=term_id and taxonomy='product_cat'  ) LEFT JOIN {$categoryMappingTable} CM on f.id=CM.feed_id  GROUP BY f.id";
    $list_of_feeds = $wpdb->get_results( $sql_feeds, 'ARRAY_A' );
    // Find the ordering method
    $reverse = false;
    if ( isset( $_GET['order_by'] ) ) {
        $order = sanitize_text_field( wp_unslash( $_GET['order_by'] ) );
    } else {
        $order = '';
    }
    if ( $order == '' ) {
        $order = get_option( 'et_cp_feed_order' );
        $reverse = get_option( 'et_cpf_feed_order_reverse' );
    } else {
        $old_order = get_option( 'et_cp_feed_order' );
        $reverse = get_option( 'et_cpf_feed_order_reverse' );
        if ( $old_order == $order ) {
            $reverse = !$reverse;
        } else {
            $reverse = false;
        }
        update_option( 'et_cp_feed_order', $order );
        if ( $reverse ) {
            update_option( 'et_cpf_feed_order_reverse', true );
        } else {
            update_option( 'et_cpf_feed_order_reverse', false );
        }
    }
    if ( !empty( $list_of_feeds ) ) {
        // Setup the sequence array
        echo '
		<div class="banner-info">
			<div class="banner-content">
				<span>These are the product lists that you have uploaded to Etsy. Any updates or new products you add on WooCommerce in the uploaded collection will reflect on Etsy automatically. Please review your "Etsy Configuration Settings" in the <a href="admin.php?page=etsy-export-feed-setting">Settings page.</a></span>
			</div>
		</div>';
        $seq = false;
        $num = false;
        foreach ( $list_of_feeds as $this_feed ) {
            $this_feed_ex = new ETCPF_SavedFeed($this_feed['id']);
            switch ( $order ) {
                case 'name':
                    $seq[] = strtolower( stripslashes( $this_feed['filename'] ) );
                    break;
                case 'description':
                    $seq[] = strtolower( stripslashes( $this_feed_ex->local_category ) );
                    break;
                case 'url':
                    $seq[] = strtolower( $this_feed['url'] );
                    break;
                case 'category':
                    $seq[] = $this_feed['category'];
                    $num = true;
                    break;
                case 'google_category':
                    $seq[] = $this_feed['remote_category'];
                    break;
                case 'type':
                    $seq[] = $this_feed['type'];
                    break;
                default:
                    $seq[] = ( false !== $this_feed['id'] ? $this_feed['id'] : array() );
                    $num = true;
                    break;
            }
        }
        // Sort the seq array
        if ( is_array( $seq ) ) {
            if ( $num ) {
                asort( $seq, SORT_NUMERIC );
            } else {
                asort( $seq, SORT_REGULAR );
            }
        }
        // Reverse ?
        if ( $reverse ) {
            $t = $seq;
            $c = ( is_array( $t ) ? count( $t ) : 0 );
            $tmp = ( is_array( $t ) ? array_keys( $t ) : array() );
            $seq = false;
            for ($i = $c - 1; $i >= 0; $i--) {
                $seq[$tmp[$i]] = '0';
            }
        }
        $image['down_arrow'] = '<img src="' . ETCPF_URL . 'images/down.png" alt="down" style=" height:12px; position:relative; top:2px; " />';
        $image['up_arrow'] = '<img src="' . ETCPF_URL . 'images/down.png" alt="up" style=" height:12px; position:relative; top:2px; " />';
        ?>

		<table class="widefat" style="margin:12px 0px; " id="etcpf_manage_table_originals">
			<thead>
			<tr>
				<?php 
        $url = get_admin_url() . 'admin.php?page=etsy-export-feed-manage&amp;order_by=';
        ?>
				<th scope="col" style="min-width: 120px;">
					<?php 
        echo '<strong>' . esc_html__( 'Product List Title', 'etsy-exportfeed-strings' ) . '</strong>';
        ?>
				</th>
				<th scope="col">
					<?php 
        echo '<strong>' . esc_html__( 'WooCommerce Categories', 'etsy-exportfeed-strings' ) . '</strong>';
        ?>
				</th>
				<th scope="col" style="min-width: 100px;">
					<?php 
        echo '<strong>' . esc_html__( 'Etsy Categories', 'etsy-exportfeed-strings' ) . '</strong>';
        ?>
				</th>
				<th scope="col" style="width: 15%;"><?php 
        echo '<strong>' . esc_html__( 'Action', 'etsy-exportfeed-strings' ) . '</strong>';
        ?></th>
				<th scope="col"><?php 
        echo '<strong>' . esc_html__( 'No. of Products', 'etsy-exportfeed-strings' ) . '</strong>';
        ?></th>
			</tr>
			</thead>
			<tbody>
			<?php 
        $alt = ' class=alternate ';
        ?>

			<?php 
        $idx = '0';
        if ( is_array( $seq ) ) {
            foreach ( array_keys( $seq ) as $s ) {
                $this_feed = $list_of_feeds[$s];
                $this_feed_ex = new ETCPF_SavedFeed($this_feed['id']);
                $pendcount = false;
                ?>
					<tr 
					<?php 
                echo esc_html( $alt );
                if ( $pendcount ) {
                    echo 'style="background-color:#ffdddd"';
                }
                ?>
					>
						<td><?php 
                echo esc_html( $this_feed['filename'] );
                ?>
						</td>
						<td>
							<small>
							<?php 
                echo esc_attr( stripslashes( $this_feed_ex->local_category ) );
                ?>
							</small>
						</td>
						<td>
							<?php 
                if ( $this_feed['remote_category'] === 'will_be_got_from_mapping_table' ) {
                    echo esc_html( $this_feed['mappedremotecategory'] );
                } else {
                    if ( $this_feed['remote_category'] ) {
                        echo esc_html( $this_feed['remote_category'] );
                    } else {
                        echo esc_html( substr( str_replace( '.and.', ' & ', str_replace( '.in.', ' > ', esc_attr( stripslashes( $this_feed['remote_category'] ) ) ) ), 0, 100 ) ) . '...';
                    }
                }
                ?>
						</td>
						<td>
						<?php 
                if ( $this_feed['feed_type'] == 1 ) {
                    $url_edit = get_admin_url() . 'admin.php?page=etsy-export-feed-manage&task=custom&action=edit&id=' . $this_feed['id'] . '&feed_type=' . $this_feed['feed_type'];
                } else {
                    $url_edit = get_admin_url() . 'admin.php?page=etsy-export-feed-manage&cmd=edit&task=upload&id=' . $this_feed['id'] . '&feed_type=' . $this_feed['feed_type'];
                }
                ?>
								<span class="purple_xmlsedit"><a href="<?php 
                echo esc_url( $url_edit );
                ?>"
																title="Edit this Feed" rel="permalink">Update Listings</a> | </span>
								<?php 
                $url = wp_nonce_url( get_admin_url() . 'admin.php?page=etsy-export-feed-manage&action=delete&id=' . $this_feed['id'], 'delete_feed', 'ETCPF_security' );
                ?>
								<span class="delete"><a href="<?php 
                echo esc_url( $url );
                ?>"
														title="Delete this Feed"
														style="color:#b32d2e;"
														onclick="return confirm('Are you sure you want to delete this feed?');">Delete</a></span>
						</td>
						<td><?php 
                echo esc_html( $this_feed['product_count'] );
                ?></td>
					</tr>
					<?php 
                if ( $alt == '' ) {
                    $alt = ' class=alternate ';
                } else {
                    $alt = '';
                }
                $idx++;
            }
        }
        ?>
			</tbody>
			<tfoot>
			<tr>
				<?php 
        $url = get_admin_url() . 'admin.php?page=google-merchant-manage-page&amp;order_by=';
        $order = '';
        ?>
				<th scope="col" style="min-width: 120px;">
					<?php 
        echo '<strong>' . esc_html__( 'Product List Title', 'etsy-exportfeed-strings' ) . '</strong>';
        ?>
				</th>
				<th scope="col">
					<?php 
        echo '<strong>' . esc_html__( 'WooCommerce Categories', 'etsy-exportfeed-strings' ) . '</strong>';
        ?>
				</th>
				<th scope="col" style="min-width: 100px;">
					<?php 
        echo '<strong>' . esc_html__( 'Etsy Categories', 'etsy-exportfeed-strings' ) . '</strong>';
        ?>
				</th>
				<th scope="col"><?php 
        echo '<strong>' . esc_html__( 'Action', 'etsy-exportfeed-strings' ) . '</strong>';
        ?></th>
				<th scope="col"><?php 
        echo '<strong>' . esc_html__( 'No. of Products', 'etsy-exportfeed-strings' ) . '</strong>';
        ?></th>
			</tr>
			</tfoot>

		</table>
		<?php 
        $update = ( __get_option( 'etcpf_db_upgrade_available' ) == 'true' ? true : false );
        ?>
		<?php 
        ?>
		<div id="update-message">&nbsp;</div>
        <div>
	        <?php 
        if ( $update ) {
            echo "<label><span style='color:red'>*</span><span> There's a new database update available for the Etsy plugin. Please upgrade it to enable the feed update button.</span></br></label>";
            echo "<div>";
            echo "<button class='button' id='etcpf_update_plugin_database' style='margin-top: 10px'>Update Database</button>";
            echo "</div>";
        }
        ?>
        </div>
		<?php 
    } else {
        ?>
		<p class="mt-2">
			<?php 
        esc_html_e( 'No Listings yet!  ', 'etsy-exportfeed-strings' );
        echo wp_kses( '<a href="admin.php?page=etsy-export-feed-manage&task=custom&feedType=1">Upload Products </a>', etcpf_kses_criteria() );
        ?>
		</p>
		<?php 
    }
}

function etcpf_delete_feed(  $delete_id = null  ) {
    if ( !isset( $_GET['ETCPF_security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['ETCPF_security'] ) ), 'delete_feed' ) ) {
        return false;
    }
    if ( !current_user_can( 'administrator' ) && !current_user_can( 'author' ) ) {
        return false;
    }
    // Delete a Feed
    global $wpdb;
    $feed_table = $wpdb->prefix . 'etcpf_feeds';
    $sql_feeds = $wpdb->prepare( "SELECT * FROM {$feed_table} where id= %s", $delete_id );
    $list_of_feeds = $wpdb->get_results( $sql_feeds, 'ARRAY_A' );
    if ( isset( $list_of_feeds[0] ) ) {
        $this_feed = $list_of_feeds[0];
        $ext = '.xml';
        if ( strpos( strtolower( $this_feed['url'] ), '.csv' ) > 0 ) {
            $ext = '.csv';
        }
        $upload_dir = wp_upload_dir();
        $feed_file = $upload_dir['basedir'] . '/etsy_merchant_feeds/' . $this_feed['type'] . '/' . $this_feed['filename'] . $ext;
        if ( file_exists( $feed_file ) ) {
            unlink( $feed_file );
        }
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$feed_table} where id=%s", $delete_id ) );
        return 'Feed deleted successfully!';
    }
    return false;
}
