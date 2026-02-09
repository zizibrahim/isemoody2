<article <?php post_class( $item_classes ); ?>>
	<div class="qodef-e-inner">
		<?php
		// Include post media
		eona_core_theme_template_part( 'blog', 'templates/parts/post-info/media' );
		?>
		<div class="qodef-e-content">
			<div class="qodef-e-info qodef-info--top">
				<?php
                // Include post date info
                eona_core_theme_template_part( 'blog', 'templates/parts/post-info/date' );

                // Include post author info
                eona_core_theme_template_part( 'blog', 'templates/parts/post-info/author' );

				// Include post category info
                if ( $show_category === 'yes' ) {
                    eona_core_theme_template_part('blog', 'templates/parts/post-info/category');
                }
				?>
			</div>
			<div class="qodef-e-text">
				<?php
				// Include post title
				eona_core_theme_template_part( 'blog', 'templates/parts/post-info/title', '', array( 'title_tag' => $title_tag ) );
				
				// Include post excerpt
				eona_core_theme_template_part( 'blog', 'templates/parts/post-info/excerpt', '', $params );
				
				// Hook to include additional content after blog single content
				do_action( 'eona_action_after_blog_single_content' );
				?>
			</div>
			<div class="qodef-e-info qodef-info--bottom">
				<div class="qodef-e-info-left">
					<?php
					// Include post read more
					eona_core_theme_template_part( 'blog', 'templates/parts/post-info/read-more', '', $params );
					?>
				</div>
			</div>
		</div>
	</div>
</article>