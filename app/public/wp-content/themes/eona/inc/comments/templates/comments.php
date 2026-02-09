<div id="qodef-page-comments">
	<?php if ( have_comments() ) {
		$comments_number = get_comments_number();
		?>
		<div id="qodef-page-comments-list" class="qodef-m">
			<h3 class="qodef-m-title"><?php echo sprintf( _n( '%s Comment', '%s Comments', $comments_number, 'eona' ), $comments_number ); ?></h3>
			<ul class="qodef-m-comments">
				<?php wp_list_comments( array_unique( array_merge( array( 'callback' => 'eona_get_comments_list_template' ), apply_filters( 'eona_filter_comments_list_template_callback', array() ) ) ) ); ?>
			</ul>
			
			<?php if ( get_comment_pages_count() > 1 ) { ?>
				<div class="qodef-m-pagination qodef--wp">
					<?php the_comments_pagination( array(
						'prev_text'          => eona_get_icon( 'arrow_carrot-left', 'elegant-icons', esc_html__( '< Prev', 'eona' ) ),
						'next_text'          => eona_get_icon( 'arrow_carrot-right', 'elegant-icons', esc_html__( 'Next >', 'eona' ) ),
						'before_page_number' => '0'
					) ); ?>
				</div>
			<?php } ?>
		</div>
	<?php } ?>
	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) { ?>
		<p class="qodef-page-comments-not-found"><?php esc_html_e( 'Comments are closed.', 'eona' ); ?></p>
	<?php } ?>
    <div id="qodef-page-comments-form">
        <?php comment_form( eona_get_comment_form_args() ); ?>
    </div>
</div>