<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly.
if ( ! is_admin() ) {
	die( 'Permission Denied!' );
}
define( 'XMLRPC_REQUEST', true );
if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'exportfeed_etsy_cpf' )) {
	return;
}

if ( ! current_user_can( 'administrator' ) && ! current_user_can( 'author' ) ) {
	return;
}
ob_start();
require_once dirname( __FILE__ ) . '/../../../etsy-export-feed-wpincludes.php';
global $cp_feed_order, $cp_feed_order_reverse;
require_once dirname( __FILE__ ) . '/../../../core/classes/dialogfeedsettings.php';
require_once dirname( __FILE__ ) . '/../../../core/data/savedfeed.php';

// ********************************************************************
// Load the products
// ********************************************************************
global $wpdb;

$feed_type = isset( $_POST['feed_type'] ) ? intval( $_POST['feed_type'] ) : '';
if ( $feed_type == 1 ) {
	$where = ' WHERE feed_type = 1';
}
if ( $feed_type == 2 ) {
	$where = ' WHERE feed_type = 0';
}
if ( $feed_type == 0 ) {
	$where = 'WHERE feed_type IN (0,1)';
}

// The feeds table flat.
global $wpdb;
$feed_table   = $wpdb->prefix . 'etcpf_feeds';
$providerList = new ETCPF_ProviderList();

// Read the feeds.
$sql_feeds     = ( "SELECT f.*,description FROM $feed_table as f LEFT JOIN $wpdb->term_taxonomy on ( f.category=term_id and taxonomy='product_cat'  ) {$where} ORDER BY f.id" );
$list_of_feeds = $wpdb->get_results( $sql_feeds, 'ARRAY_A' );
// Find the ordering method.
$reverse = false;
if ( isset( $_GET['order_by'] ) ) {
	$order = sanitize_text_field( wp_unslash( $_GET['order_by'] ) );
} else {
	$order = '';
}
if ( $order == '' ) {
	$order   = get_option( 'et_cp_feed_order' );
	$reverse = get_option( 'et_cpf_feed_order_reverse' );
} else {
	$old_order = get_option( 'et_cp_feed_order' );
	$reverse   = get_option( 'et_cpf_feed_order_reverse' );
	if ( $old_order == $order ) {
		$reverse = ! $reverse;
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

if ( ! empty( $list_of_feeds ) ) {

	// Setup the sequence array
	$seq = false;
	$num = false;
	foreach ( $list_of_feeds as $this_feed ) {
		$this_feed_ex = new ETCPF_SavedFeed( $this_feed['id'] );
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
				$num   = true;
				break;
			case 'google_category':
				$seq[] = $this_feed['remote_category'];
				break;
			case 'type':
				$seq[] = $this_feed['type'];
				break;
			default:
				$seq[] = $this_feed['id'];
				$num   = true;
				break;
		}
	}

	// Sort the seq array
	if ( $num ) {
		if ( is_array( $seq ) ) {
    		asort($seq, SORT_NUMERIC);
		}
	} else {
		if ( is_array( $seq ) ) {
			asort( $seq, SORT_REGULAR );
		}
	}

	// Reverse ?
	if ( $reverse ) {
		$t   = $seq;
		$c   = is_countable( $t ) ? count( $t ) : 0;
		$tmp = is_array( $t ) ? array_keys( $t ) : [];
		$seq = false;
		for ( $i = $c - 1; $i >= 0; $i-- ) {
			$seq[ $tmp[ $i ] ] = '0';
		}
	}

	$image['down_arrow'] = '<img src="' . ETCPF_URL
		. 'images/down.png" alt="down" style=" height:12px; position:relative; top:2px; " />';
	$image['up_arrow']   = '<img src="' . ETCPF_URL
		. 'images/down.png" alt="up" style=" height:12px; position:relative; top:2px; " />';
	?>
	<table class="widefat" style="margin-top:12px;">
		<thead>
		<tr>
			<?php
			$url = get_admin_url()
				. 'admin.php?page=etsy-export-feed-manage&amp;order_by=';
			?>
			<th scope="col" style="min-width: 40px;">
				<a href="<?php echo esc_url( $url ) . 'id'; ?>">
					<?php
					esc_html_e( 'ID', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="min-width: 120px;">
				<a href="<?php echo esc_url( $url ) . 'name'; ?>">
					<?php
					esc_html_e( 'Name', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col">
				<a href="<?php echo esc_url( $url ) . 'category'; ?>">
					<?php
					esc_html_e( 'Local category', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="min-width: 100px;">
				<a href="<?php echo esc_url( $url ) . 'google_category'; ?>">
					<?php
					esc_html_e( 'Export category', 'etsy-exportfeed-strings' );

					?>
				</a>
			</th>
			<th scope="col" style="min-width: 50px;">
				<a href="<?php echo esc_html( $url ) . 'type'; ?>">
					<?php
					esc_html_e( 'Type', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="width: 120px;">
				<a href="<?php echo esc_url( $url ) . 'url'; ?>">
					<?php
					esc_html_e( 'URL', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="width: 80px;">
			<?php
			esc_html_e(
				'Last Updated',
				'etsy-exportfeed-strings'
			);
			?>
				</th>
			<th scope="col">
			<?php
			esc_html_e(
				'Products',
				'etsy-exportfeed-strings'
			);
			?>
				</th>
		</tr>
		</thead>
		<tbody>
		<?php $alt = ' class="alternate" '; ?>

		<?php
		$idx = '0';
		if ( is_array( $seq ) ) {
			foreach ( array_keys( $seq ) as $s ) {
				$this_feed    = $list_of_feeds[ $s ];
				$this_feed_ex = new ETCPF_SavedFeed( $this_feed['id'] );
				$pendcount    = false;
				?>
				<tr
				<?php
				echo( esc_html( $alt ) );
				if ( $pendcount ) {
					echo 'style="background-color:#ffdddd"';
				}
				?>
				>
					<td><?php echo esc_html( $this_feed['id'] ); ?></td>
					<td><?php echo esc_html( $this_feed['filename'] ); ?>
						<div class="row-actions"><span
								class="id">ID: <?php echo esc_html( $this_feed['id'] ); ?>
								| </span>
							<span class="purple_xmlsedit">
									<a href="<?php echo esc_url( $this_feed['url'] ); ?>"
										target="_blank" title="View this Feed"
										rel="permalink">View</a> |
								</span>
							<?php
							$url_edit = get_admin_url()
								. 'admin.php?page=etsy-export-feed-admin&action=edit&id='
								. $this_feed['id'];
							?>
							<span class="purple_xmlsedit">
									<a href="<?php echo( esc_url( $url_edit ) ); ?>"
										title="Edit this Feed"
										rel="permalink">Update Listings</a> |
								</span>
							<?php
							$url = get_admin_url()
								. 'admin.php?page=etsy-export-feed-manage&action=delete&id='
								. $this_feed['id'];
							?>
							<span class="delete">
									<a href="<?php echo( esc_url( $url ) ); ?>"
										title="Delete this Feed">Delete</a> |
								</span>
						</div>
					</td>
					<td>
						<small>
						<?php
						echo esc_attr(
							stripslashes( $this_feed_ex->local_category )
						)
						?>
							</small>
					</td>
					<td>
					<?php
					echo esc_html(
						str_replace(
							'.and.',
							' & ',
							str_replace(
								'.in.',
								' > ',
								esc_attr(
									stripslashes( $this_feed['remote_category'] )
								)
							)
						)
					);
					?>
						</td>
					<td>
					<?php
					echo esc_html(
						$providerList->getPrettyNameByType(
							$this_feed['type']
						)
					);
					?>
						</td>
					<td><?php echo esc_url( $this_feed['url'] ); ?></td>
					<?php
					// $url = get_admin_url() . 'admin.php?page=??? ( edit feed ) &amp;tab=edit&amp;edit_id=' . $this_feed['id'];
					?>
					<td>
					<?php
						$ext       = '.' . $providerList->getExtensionByType(
							$this_feed['type']
						);
						$feed_file = ETCPF_FeedFolder::uploadFolder()
							. $this_feed['type'] . '/' . $this_feed['filename']
							. $ext;
					if ( file_exists( $feed_file ) ) {
						echo esc_html( date( 'd-m-Y H:i:s', filemtime( $feed_file ) ) );
					} else {
						echo 'DNE';
					}
					?>
						</td>

					<!--  <td><a href="<?php echo esc_url( $this_feed['url'] ); ?>" target="_blank" class="purple_xmlsedit">
												<?php
													esc_html_e(
														'View',
														'etsy-exportfeed-strings'
													);
													?>
					</a></td>
							<?php
							$url_edit = get_admin_url()
							. 'admin.php?page=etsy-export-feed-admin&action=edit&id='
							. $this_feed['id'];
							?>
							<td><a href="<?php echo( esc_url( $url_edit ) ); ?>" class="purple_xmlsedit">
													<?php
														esc_html_e(
															'Edit',
															'etsy-exportfeed-strings'
														);
														?>
					</a></td>
							<?php
							$url = get_admin_url()
							. 'admin.php?page=etsy-export-feed-manage&action=delete&id='
							. $this_feed['id'];
							?>
							<td><a href="<?php echo( esc_url( $url ) ); ?>" class="purple_xmlsedit">
													<?php
														esc_html_e(
															'Delete',
															'etsy-exportfeed-strings'
														);
														?>
					</a></td>
							<?php if ( $this_feed['type'] == 'eBaySeller' ) : ?>
								<?php
								$upload_url = get_admin_url()
								. 'admin.php?page=etsy-export-feed-admin&action=uploadFeed&id='
								. $this_feed['id'];
								?>
								<td><a href="<?php echo( esc_url( $upload_url ) ); ?>" class="purple_xmlsedit">
														<?php
															esc_html_e(
																'Upload',
																'etsy-exportfeed-strings'
															);
															?>
					</a></td>
							<?php endif; ?>     -->
					<td><?php echo esc_html( $this_feed['product_count'] ); ?></td>

				</tr>
				<?php
				if ( $alt == '' ) {
					$alt = ' class="alternate" ';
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
			$url   = get_admin_url()
				. 'admin.php?page=google-merchant-manage-page&amp;order_by=';
			$order = '';
			?>
			<th scope="col" style="min-width: 40px;">
				<a href="<?php echo esc_url( $url ) . 'id'; ?>">
					<?php
					esc_html_e( 'ID', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="min-width: 120px;">
				<a href="<?php echo esc_url( $url ) . 'name'; ?>">
					<?php
					esc_html_e( 'Name', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col">
				<a href="<?php echo esc_url( $url ) . 'category'; ?>">
					<?php
					esc_html_e( 'Local Category', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="min-width: 100px;">
				<a href="<?php echo esc_url( $url ) . 'google_category'; ?>">
					<?php
					esc_html_e( 'Export category', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="min-width: 50px;">
				<a href="<?php echo esc_url( $url ) . 'type'; ?>">
					<?php
					esc_html_e( 'Type', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="width: 120px;">
				<a href="<?php echo esc_url( $url ) . 'url'; ?>">
					<?php
					esc_html_e( 'URL', 'etsy-exportfeed-strings' );
					?>
				</a>
			</th>
			<th scope="col" style="width: 80px;">
				<?php
				esc_html_e(
					'Last Updated',
					'etsy-exportfeed-strings'
				);
				?>
			</th>
		 
		 
			<th scope="col">
			<?php
			esc_html_e(
				'Products',
				'etsy-exportfeed-strings'
			);
			?>
							</th>
		</tr>
		</tfoot>

	</table>
	<?php
} else {
	?>
	<p><?php esc_html_e( 'No feeds yet!', 'etsy-exportfeed-strings' ); ?></p>
	<?php
}
