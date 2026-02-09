<div id="qodef-404-page">
	<h1 class="qodef-404-title"><?php echo esc_html( $title ); ?></h1>
	
	<p class="qodef-404-text"><?php echo wp_kses_post( $text ); ?></p>

	<div class="qodef-404-button">
		<?php
		$button_params = array(
		    'size'                   => 'large',
			'button_layout'          => 'outlined',
			'link'                   => esc_url( home_url( '/' ) ),
			'text'                   => esc_html( $button_text ),
            'padding'                => '13px 50px 15px',
            'color'                  => eona_is_installed('core') ? $button_color : '#fff',
            'hover_color'            => eona_is_installed('core') ? $button_hover_color : '#fff',
            'hover_background_color' => eona_is_installed('core') ? $button_hover_background_color : '#2b2b2b',
            'border_color'           => eona_is_installed('core') ? $button_border_color : 'transparent',
            'hover_border_color'     => eona_is_installed('core') ? $button_hover_border_color : 'transparent',
		);
		
		eona_render_button_element( $button_params ); ?>
	</div>
</div>