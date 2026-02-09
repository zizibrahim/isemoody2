<?php

include_once EONA_CORE_SHORTCODES_PATH . '/countdown/countdown.php';

foreach ( glob( EONA_CORE_SHORTCODES_PATH . '/countdown/variations/*/include.php' ) as $variation ) {
	include_once $variation;
}