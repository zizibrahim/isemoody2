<?php if ( ! post_password_required() ) { ?>
	<div class="qodef-e-read-more">
		<?php
        $read_more_style = isset( $read_more_style ) && ! empty( $read_more_style ) ? $read_more_style : 'filled';

		if ( eona_post_has_read_more() ) {
			$button_params = array(
				'link'          => get_permalink() . '#more-' . get_the_ID(),
                'button_layout' => $read_more_style,
				'text'          => esc_html__( 'Continue Reading', 'eona' )
			);
		} else {
			$button_params = array(
				'link'          => get_the_permalink(),
				'button_layout' => $read_more_style,
				'text'          => esc_html__( 'Read More', 'eona' )
			);
		}
		
		eona_render_button_element( $button_params ); ?>
	</div>
<?php } ?>