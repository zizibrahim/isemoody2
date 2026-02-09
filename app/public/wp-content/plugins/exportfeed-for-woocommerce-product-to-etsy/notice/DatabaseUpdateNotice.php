<?php

// Notice to update etsy database
if ( ! function_exists( 'display_etcpf_db_update_notice' ) ) :
	function display_etcpf_db_update_notice() {
		$screen = get_current_screen();
		if ( is_plugin_active( 'etsy-plugin/exportfeed-for-etsy-product-feed.php' ) && $screen->parent_base == 'etsy-export-feed-configure' ) :
			?>
            <div class="notice notice-warning btn">
                <h3>Etsy Integration For WooCommerce plugin database update required</h3>
                <p id="etcpf_db_update_content">Etsy Integration For WooCommerce plugin is updated. Your database must also be updated to the
                    newest version to keep things running smoothly. Please click on the update button below to start the
                    process.</p>
                <p>The sync mechanism will be on pause until the upgrade process is complete. <b>This is mandatory for plugin version 6.0</b></p>

                <div>
                    <button class="button" id="etcpf_update_plugin_database">Update Now
                    </button>
                </div>
            </div>
		<?php
		endif;
	}
endif;