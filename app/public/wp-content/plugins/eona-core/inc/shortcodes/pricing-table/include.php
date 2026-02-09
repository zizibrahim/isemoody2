<?php

include_once 'pricing-table.php';

foreach ( glob( EONA_CORE_SHORTCODES_PATH . '/pricing-table/variations/*/include.php' ) as $variation ) {
	include_once $variation;
}