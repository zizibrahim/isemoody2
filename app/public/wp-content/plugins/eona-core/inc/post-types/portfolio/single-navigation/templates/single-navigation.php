<?php
$is_enabled = eona_core_get_post_value_through_levels( 'qodef_portfolio_enable_navigation' );

if ( $is_enabled === 'yes' ) {
	$through_same_category = eona_core_get_post_value_through_levels( 'qodef_portfolio_navigation_through_same_category' ) === 'yes';
    $overview_link         = eona_core_get_post_value_through_levels( 'qodef_portfolio_overview_link' );
	?>
	<div id="qodef-single-portfolio-navigation" class="qodef-m">
		<div class="qodef-m-inner">
			<?php

			$post_navigation = array(
				'prev' => array(
					'label' => '<span class="qodef-m-nav-label">' . esc_html__( 'Previous', 'eona-core' ) . '</span>',
					'icon'  => qode_framework_icons()->render_icon( 'lnr-chevron-left', 'linear-icons' )
				),
				'next' => array(
					'label' => '<span class="qodef-m-nav-label">' . esc_html__( 'Next', 'eona-core' ) . '</span>',
					'icon'  => qode_framework_icons()->render_icon( 'lnr-chevron-right', 'linear-icons' )
				)
			);
			
			if ( $through_same_category ) {
				if ( get_adjacent_post( true, '', true, 'portfolio-category') !== '' ) {
					$post_navigation['prev']['post'] = get_adjacent_post( true, '', true, 'portfolio-category');
				}
				if ( get_adjacent_post( true, '', false, 'portfolio-category' ) !== '' ) {
					$post_navigation['next']['post'] = get_adjacent_post( true, '', false, 'portfolio-category' );
				}
			} else {
				if ( get_adjacent_post(false, '', true) !== '' ) {
					$post_navigation['prev']['post'] = get_adjacent_post(false, '', true);
				}
				if ( get_adjacent_post(false, '', false) !== '' ) {
					$post_navigation['next']['post'] = get_adjacent_post(false, '', false);
				}
			} ?>

            <span class="qodef-m-nav-wrap">
                <?php if ( isset( $post_navigation['prev']['post'] ) ) {
                    $current_post = $post_navigation['prev']['post'];
                    $post_id      = $current_post->ID;
                    ?>
                    <a itemprop="url" class="qodef-m-nav qodef--<?php echo esc_attr( 'prev' ); ?>" href="<?php echo get_permalink( $post_id ); ?>">
                        <?php echo wp_kses( $post_navigation['prev']['icon'], array( 'span' => array( 'class' => true ) ) ); ?>
                        <?php echo wp_kses( $post_navigation['prev']['label'], array( 'span' => array( 'class' => true ) ) ); ?>
                    </a>
                <?php } ?>
            </span>

            <span class="qodef-m-nav-wrap">
                <?php if (! empty ( $overview_link ) ) { ?>
                    <a itemprop="url" class="qodef-m-nav qodef--overview" href="<?php echo esc_url( $overview_link ) ?>"><?php esc_html_e( 'Project Overview', 'eona-core' ) ?></a>
                <?php } ?>
            </span>

            <span class="qodef-m-nav-wrap">
                <?php if ( isset( $post_navigation['next']['post'] ) ) {
                    $current_post = $post_navigation['next']['post'];
                    $post_id      = $current_post->ID;
                    ?>
                    <a itemprop="url" class="qodef-m-nav qodef--<?php echo esc_attr( 'next' ); ?>" href="<?php echo get_permalink( $post_id ); ?>">
                        <?php echo wp_kses(  $post_navigation['next']['icon'], array( 'span' => array( 'class' => true ) ) ); ?>
                        <?php echo wp_kses(  $post_navigation['next']['label'], array( 'span' => array( 'class' => true ) ) ); ?>
                    </a>
                <?php } ?>
            </span>
		</div>
	</div>
<?php } ?>