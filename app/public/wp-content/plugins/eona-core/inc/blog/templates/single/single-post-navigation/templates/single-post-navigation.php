<?php
$is_enabled = eona_core_get_post_value_through_levels( 'qodef_blog_single_enable_single_post_navigation' );
$post_navigation[][] = array();

if ( $is_enabled === 'yes' ) {
	$through_same_category = eona_core_get_post_value_through_levels( 'qodef_blog_single_post_navigation_through_same_category' ) === 'yes';
	?>
	<div id="qodef-single-post-navigation" class="qodef-m">
		<div class="qodef-m-inner">
			<?php
			
			if ( $through_same_category ) {
				if ( get_previous_post( true ) !== '' ) {
					$post_navigation['prev']['post'] = get_previous_post( true );
					$post_navigation['prev']['image'] = get_the_post_thumbnail( $post_navigation['prev']['post']->ID, array( 100, 100));
					$post_navigation['prev']['title'] = '<h5 class="qodef-m-nav__title">' . $post_navigation['prev']['post']->post_title . '</h5>';
                    $post_navigation['prev']['date'] = '<h6 class="qodef-m-nav__date">' . date('F j, Y', strtotime($post_navigation['prev']['post']->post_date)) . '</h6>';
				}
				if ( get_next_post( true ) !== '' ) {
					$post_navigation['next']['post'] = get_next_post( true );
                    $post_navigation['next']['image'] = get_the_post_thumbnail( $post_navigation['next']['post']->ID, array( 100, 100));
                    $post_navigation['next']['title'] = '<h5 class="qodef-m-nav__title">' . $post_navigation['next']['post']->post_title . '</h5>';
                    $post_navigation['next']['date'] = '<h6 class="qodef-m-nav__date">' . date('F j, Y', strtotime($post_navigation['next']['post']->post_date)) . '</h6>';
				}
			} else {
				if ( get_previous_post() !== '' ) {
					$post_navigation['prev']['post'] = get_previous_post();
                    $post_navigation['prev']['image'] = get_the_post_thumbnail( $post_navigation['prev']['post']->ID, array( 100, 100));
                    $post_navigation['prev']['title'] = '<h5 class="qodef-m-nav__title">' . $post_navigation['prev']['post']->post_title . '</h5>';
                    $post_navigation['prev']['date'] = '<h6 class="qodef-m-nav__date">' . date('F j, Y', strtotime($post_navigation['prev']['post']->post_date)) . '</h6>';
				}
				if ( get_next_post() !== '' ) {
					$post_navigation['next']['post'] = get_next_post();
                    $post_navigation['next']['image'] = get_the_post_thumbnail( $post_navigation['next']['post']->ID, array( 100, 100));
                    $post_navigation['next']['title'] = '<h5 class="qodef-m-nav__title">' . $post_navigation['next']['post']->post_title . '</h5>';
                    $post_navigation['next']['date'] = '<h6 class="qodef-m-nav__date">' . date('F j, Y', strtotime($post_navigation['next']['post']->post_date)) . '</h6>';
				}
			}
			
			foreach ( $post_navigation as $key => $value ) {
				if ( isset( $post_navigation[ $key ]['post'] ) ) {
					$current_post = $value['post'];
					$post_id      = $current_post->ID;
					?>
					<a itemprop="url" class="qodef-m-nav qodef--<?php echo esc_attr( $key ); ?>" href="<?php echo get_permalink( $post_id ); ?>">
                        <?php echo wp_kses( $value['image'], array( 'img' => array( 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'class' => true, 'srcset' => true, 'sizes' => true ) ) ); ?>
                        <?php echo wp_kses( $value['title'], array('h5' => array('class' => true))); ?>
						<?php echo wp_kses( $value['date'], array( 'h6' => array( 'class' => true ) ) ); ?>
					</a>
				<?php }
			}
			?>
		</div>
	</div>
<?php } ?>