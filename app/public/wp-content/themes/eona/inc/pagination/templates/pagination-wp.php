<?php if ( get_the_posts_pagination() !== '' ): ?>

    <div class="qodef-m-pagination qodef--wp">
        <?php
        // Load posts pagination (in order to override template use navigation_markup_template filter hook)
        the_posts_pagination( array(
            'prev_text' => eona_get_icon( 'lnr-chevron-left', 'linear-icons', esc_html__( '< Prev', 'eona' ) ),
            'next_text' => eona_get_icon( 'lnr-chevron-right', 'linear-icons', esc_html__( 'Next >', 'eona' ) ),
        ) ); ?>
    </div>

<?php endif; ?>