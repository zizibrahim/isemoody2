<?php if( $button == 'yes') { ?>
    <div class="qodef-m-button">
        <?php
        $button_params = array(
            'button_layout'          => $button_style,
            'size'                   => $button_size,
            'text'                   => $button_text,
            'link'                   => $button_link,
            'target'                 => $button_link_target,
            'margin'                 => $button_margin,
            'color'                  => $button_color,
            'hover_color'            => $button_hover_color,
            'background_color'       => $button_background_color,
            'hover_background_color' => $button_hover_background_color,
            'border_color'           => $button_border_color,
            'hover_border_color'     => $button_hover_border_color
        );

        echo EonaCoreButtonShortcode::call_shortcode( $button_params );
        ?>
    </div>
<?php } ?>