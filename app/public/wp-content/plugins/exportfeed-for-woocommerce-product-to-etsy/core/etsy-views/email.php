<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<meta name="x-apple-disable-message-reformatting">
	<title></title>
	<style>
		table, td, div, h1, p {
			font-family: Arial, sans-serif;
		}

		#failedOrderTable {
			border-collapse: collapse;
			width: 100%;
		}

		#failedOrderTable td, #failedOrderTable th {
			border: 1px solid #ddd;
			padding: 8px;
		}

		#failedOrderTable th {
			padding-top: 12px;
			padding-bottom: 12px;
			text-align: left;
			background-color: #f89021;
			color: white;
		}

		#failedOrderTable tr:nth-child(2n) {
			background-color: #f2f2f2;
		}
		@media screen and (max-width: 530px) {
			.unsub {
				display: block;
				padding: 8px;
				margin-top: 14px;
				border-radius: 6px;
				background-color: #555555;
				text-decoration: none !important;
				font-weight: bold;
			}

			.col-lge {
				max-width: 100% !important;
			}
		}

		@media screen and (min-width: 531px) {
			.col-sml {
				max-width: 27% !important;
			}

			.col-lge {
				max-width: 73% !important;
			}
		}


	</style>
</head>
<body style="margin:0;padding:0;word-spacing:normal;background-color:#6c757d;">
<div role="article" aria-roledescription="email" lang="en"
	style="text-size-adjust:100%;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;background-color:#cccccc;">
	<table role="presentation" style="width:100%;border:none;border-spacing:0;">
		<tr>
			<td align="center" style="padding:0;padding-bottom: 50px;">
				<table role="presentation"
						style="width:94%;max-width:900px;border:none;border-spacing:0;text-align:left;font-family:Arial,sans-serif;font-size:16px;line-height:22px;color:#363636;">
					<tr>
						<td style="padding:40px 30px 30px 30px;text-align:center;font-size:24px;font-weight:bold;">
						</td>
					</tr>
					<tr>
						<td style="padding:30px;background-color:#ffffff;">
							<p style="margin:0; margin-bottom:10px; font-size:14px">Hi <?php echo $cpf_admin; ?>,</p>
							<p style="margin:0; margin-bottom:10px; font-size:14px">We are emailing you to let you know that your recent order from Etsy couldn't be sent to WooCommerce because of the following reasons:</p>
						</td>
					</tr>
					<tr>
						<td style="padding: 0 30px;background-color:#ffffff;">
							<table id="failedOrderTable" CELLSPACING=0 >
								<thead>
								<tr>
									<th width="15%"><p style="margin:0; margin-bottom:10px; font-size:14px; font-weight:bold;">Etsy Order Id</p></th>
									<th width="15%"><p style="margin:0; margin-bottom:10px; font-size:14px; font-weight:bold;">Customer</p></th>
									<th width="15%"><p style="margin:0; margin-bottom:10px; font-size:14px; font-weight:bold;">Order Total</p></th>
									<th width="15%"><p style="margin:0; margin-bottom:10px; font-size:14px; font-weight:bold;">Remarks</p></th>
								</tr>
								</thead>
								<tbody>
								<?php
								foreach ( $cpf_etcpf_failedOrderDetails as $failedOrderDetail ) :
									?>
									<?php
									$etsy_order_url = 'https://www.etsy.com/your/orders/sold?order_id=' . $failedOrderDetail->receipt_id;
									$buyer_details  = json_decode( $failedOrderDetail->buyers_info );
									?>
									<tr>
										<td><a style="color:#2c8c80; font-size: 14px" href="
										<?php
											echo $etsy_order_url
										?>
										">
											<?php
												echo $failedOrderDetail->receipt_id
											?>
											</a></td>
										<td>
											<?php
												echo '<span style="font-size: 14px">' . ( isset( $buyer_details->name ) ) ? $buyer_details->name : $buyer_details->email . '</span>';
											?>
										</td>
										<td>
										<p style="font-size: 14px">

											<?php
												$currency_code = ( isset( $buyer_details->currency_code ) ) ? $buyer_details->currency_code : 'USD';
												echo '<span style="font-size: 14px">' . $currency_code . ' ' . $failedOrderDetail->price . '</span>';
											?>
										</p>
										</td>
										<td>
											<p style="font-size: 14px">
												<?php
													$error_remarks = '';
													if (isset($failedOrderDetail->woo_error_message) && strpos($failedOrderDetail->woo_error_message, 'Product is out of stock.') !== false) {
														$error_remarks = 'Product is out of stock';
													} elseif (isset($failedOrderDetail->inventory_error_message)) {
														$error_remarks = $failedOrderDetail->inventory_error_message;
													}
													echo '<span style="font-size: 14px">' . esc_html($error_remarks) . '</span>';
												?>
											</p>
										</td>
									</tr>
									<?php
								endforeach;
								?>
								</tbody>
							</table>
						</td>
					</tr>
					<tr>
						<td style="padding:30px;background-color:#ffffff;">
							<p style="margin:0; margin-bottom:10px; font-size:14px">Let us know if you need any help.</p>
							<p style="margin:0; font-size:14px">Regards</p>
							<p style="margin:0; font-size:14px">Etsy Integration For WooCommerce</p>
						</td>
					</tr>
					<tr>
						<td style="padding:30px;text-align:center;font-size:12px;background-color:#2c8c80;color:#cccccc;">
							<p style="margin:0;font-size:14px;line-height:20px;">Copyright &copy; Etsy Integration For WooCommerce, <?php echo date( 'Y' ); ?><br>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</div>
</body>
</html>
