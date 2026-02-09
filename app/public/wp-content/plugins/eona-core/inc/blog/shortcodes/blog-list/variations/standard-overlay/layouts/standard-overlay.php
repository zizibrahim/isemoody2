<article <?php post_class( $item_classes ); ?>>
    <div class="qodef-e-inner">
        <?php
        // Include post media
        eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/media' );
        ?>
        <div class="qodef-e-content">
            <div class="qodef-e-info qodef-info--top">
                <?php
                // Include post date info
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/date' );

                // Include post author info
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/author' );
                ?>
            </div>
            <div class="qodef-e-info qodef-info--bottom">
                <?php
                // Include post title
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/title', '', array('title_tag' => 'h2', 'this_shortcode' => $this_shortcode) );
                ?>
            </div>
        </div>
    </div>
</article>
