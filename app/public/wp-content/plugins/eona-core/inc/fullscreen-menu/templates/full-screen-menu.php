<div id="qodef-fullscreen-area">

    <?php
    // include logo
    eona_core_get_header_logo_image( array( 'fullscreen_menu_logo' => true ) );
    ?>

	<div class="qodef-content-grid">
		<div id="qodef-fullscreen-area-inner">
			<?php if ( has_nav_menu( 'fullscreen-menu-navigation' ) ) { ?>
				<nav class="qodef-fullscreen-menu">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'fullscreen-menu-navigation',
							'container'         => '',
							'link_before'       => '<span class="qodef-menu-item-text">',
							'link_after'        => '</span>',
							'walker'         => new EonaCoreRootMainMenuWalker()
						)
					);
					?>
				</nav>

                <?php if ( is_active_sidebar( 'qodef-fullscreen-menu-widget-area' ) ) { ?>
                    <div class="qodef-widget-holder">
                        <?php dynamic_sidebar( 'qodef-fullscreen-menu-widget-area' ); ?>
                    </div>
                <?php }

			} ?>
		</div>
	</div>
</div>