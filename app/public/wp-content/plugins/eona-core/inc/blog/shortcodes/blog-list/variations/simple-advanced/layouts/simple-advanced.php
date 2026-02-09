<article <?php post_class( $item_classes ); ?>>
    <div class="qodef-e-inner">
        <?php eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/image', '', $params ); ?>
        <div class="qodef-e-content">
            <div class="qodef-e-info qodef-info--top">
                <?php
                    // Include post date info
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/date' );

                    // Include post category info
                    if ( $show_category === 'yes' ) {
                        eona_core_theme_template_part('blog', 'templates/parts/post-info/category');
                    }
                ?>
            </div>
            <?php eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/title', '', $params ); ?>
            <div class="qodef-e-info qodef-info--bottom">
                <?php
                // Include post read more
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/read-more', '', $params );
                ?>
            </div>
        </div>
    </div>
</article>
