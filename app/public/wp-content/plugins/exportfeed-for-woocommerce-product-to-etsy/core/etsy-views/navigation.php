<?php
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'accounts';

$cpf_settings_url = 'admin.php?page=etsy-export-feed-configure';
if ( ! isset( $_GET['site_id'] ) ) {
	$style = 'display:block';
} else {
	$style = 'display:none';
}

switch ( $active_tab ) {
	case 'accounts':
		$this->display();
		break;
	case 'settings':
		$this->listShippingTemplate();
		break;
	case 'createfeed':
		$this->get_createfeeds_page();
		break;
	case 'etsymanagefeed':
		$this->get_managefeed_page();
		break;
	case 'manuals':
		$this->manuals();
		break;
	case 'configuration':
		$this->configuration_tab();
		break;
	default:
		break;
}
?>
