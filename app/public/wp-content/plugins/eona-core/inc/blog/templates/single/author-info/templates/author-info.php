<?php
$is_enabled = eona_core_get_post_value_through_levels( 'qodef_blog_single_enable_author_info' );

if ( $is_enabled === 'yes' && get_the_author_meta( 'description' ) !== '' ) {
	$author_id     = get_the_author_meta('ID');
	$author_link   = get_author_posts_url( $author_id );
	$email_enabled = eona_core_get_post_value_through_levels( 'qodef_blog_single_enable_author_info_email' ) === 'yes';
	$user_socials  = eona_core_get_author_social_networks( $author_id );
	?>
	<div id="qodef-author-info" class="qodef-m">
		<div class="qodef-m-inner">
			<div class="qodef-m-image">
				<a itemprop="url" href="<?php echo esc_url( $author_link ); ?>" title="<?php the_title_attribute(); ?>">
					<?php echo get_avatar( $author_id, 150 ); ?>
				</a>
			</div>
			<div class="qodef-m-content">
				<h4 class="qodef-m-author vcard author">
					<a itemprop="url" href="<?php echo esc_url( $author_link ); ?>" title="<?php the_title_attribute(); ?>">
						<span class="fn"><?php echo esc_html( get_the_author_meta( 'display_name' ) ); ?></span>
					</a>
				</h4>
				<?php if ( $email_enabled && is_email( get_the_author_meta( 'email' ) ) ) { ?>
					<p itemprop="email" class="qodef-m-email"><?php echo sanitize_email( get_the_author_meta( 'email' ) ); ?></p>
				<?php } ?>
                <h6 itemprop="position" class="qodef-m-position"><?php echo wp_kses_post( get_the_author_meta( 'qodef_user_position' ) ); ?></h6>
				<p itemprop="description" class="qodef-m-description"><?php echo wp_kses_post( get_the_author_meta( 'description' ) ); ?></p>
				<?php if ( ! empty( $user_socials ) ) { ?>
					<div class="qodef-m-social-icons">
						<?php foreach ( $user_socials as $social ) { ?>
                            <?php

                            switch( $social['icon'] ) {

                                case 'social_facebook':
                                    echo '<a itemprop="url" href="' . esc_attr( $social["url"] ) . '" class="' . esc_attr( $social["class"] ) . '" target="_blank">' . esc_html__('Fb.', 'eona-core') . '</a>';
                                    break;

                                case 'social_instagram':
                                    echo '<a itemprop="url" href="' . esc_attr( $social["url"] ) . '" class="' . esc_attr( $social["class"] ) . '" target="_blank">' . esc_html__('Ig.', 'eona-core') . '</a>';
                                    break;

                                case 'social_twitter':
                                    echo '<a itemprop="url" href="' . esc_attr( $social["url"] ) . '" class="' . esc_attr( $social["class"] ) . '" target="_blank">' . esc_html__('Tw.', 'eona-core') . '</a>';
                                    break;

                                case 'social_linkedin':
                                    echo '<a itemprop="url" href="' . esc_attr( $social["url"] ) . '" class="' . esc_attr( $social["class"] ) . '" target="_blank">' . esc_html__('Ln.', 'eona-core') . '</a>';
                                    break;

                                case 'social_pinterest':
                                    echo '<a itemprop="url" href="' . esc_attr( $social["url"] ) . '" class="' . esc_attr( $social["class"] ) . '" target="_blank">' . esc_html__('Pt.', 'eona-core') . '</a>';
                                    break;
                            }

                            ?>
						<?php } ?>
					</div>
				<?php } ?>
			</div>
		</div>
	</div>
<?php } ?>