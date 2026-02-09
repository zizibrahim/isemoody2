<?php
// Include mobile logo
eona_core_get_mobile_header_logo_image();

// Include mobile widget area one
if ( is_active_sidebar( 'qodef-mobile-header-widget-area' ) ) { ?>
	<div class="qodef-widget-holder">
		<?php dynamic_sidebar( 'qodef-mobile-header-widget-area' ); ?>
	</div>
<?php } ?>

<a href="javascript:void(0)" class="qodef-fullscreen-menu-opener <?php echo eona_core_get_open_close_icon_class('qodef_fullscreen_menu_icon_source','qodef-fullscreen-menu-opener') ?>">
	<span class="qodef-open-icon">
		<?php echo eona_core_get_fullscreen_icon_html(); ?>
	</span>
    <span class="qodef-close-icon">
		<?php echo eona_core_get_fullscreen_icon_html(true); ?>
	</span>
</a>