<?php

include_once EONA_CORE_CPT_PATH . '/clients/helper.php';

foreach ( glob( EONA_CORE_CPT_PATH . '/clients/dashboard/meta-box/*.php' ) as $module ) {
	include_once $module;
}