<article <?php post_class( 'qodef-blog-item qodef-e' ); ?>>
	<div class="qodef-e-inner">
		<?php
		// Include post media
		eona_template_part( 'blog', 'templates/parts/post-info/media' );
		?>
		<div class="qodef-e-content">
			<div class="qodef-e-info qodef-info--top">
				<?php
                // Include post date info
                eona_template_part( 'blog', 'templates/parts/post-info/date' );

                // Include post author info
                eona_template_part( 'blog', 'templates/parts/post-info/author' );

				// Include post category info
				eona_template_part( 'blog', 'templates/parts/post-info/category' );
				?>
			</div>
			<div class="qodef-e-text">
				<?php
				// Include post title
				eona_template_part( 'blog', 'templates/parts/post-info/title' );
				
				// Include post content
                the_content();
				
				// Hook to include additional content after blog single content
				do_action( 'eona_action_after_blog_single_content' );
				?>
			</div>
			<div class="qodef-e-info qodef-info--bottom">
				<div class="qodef-e-info-left">
					<?php
                    // Include post tags info
                    eona_template_part( 'blog', 'templates/parts/post-info/tags' );
					?>
				</div>
				<div class="qodef-e-info-right">
					<?php
                    // Include post share info
                    eona_template_part( 'blog', 'templates/parts/post-info/social-share' );
					?>
				</div>
			</div>
		</div>
	</div>
</article>