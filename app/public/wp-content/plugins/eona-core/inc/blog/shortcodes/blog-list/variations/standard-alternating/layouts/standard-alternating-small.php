<?php $item_classes .= ' qodef-item--small ' ?>
<article <?php post_class( $item_classes ); ?>>
    <div class="qodef-e-inner">
        <div class="qodef-e-content">
            <div class="qodef-e-content-left">
                <?php
                // Include post media
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/media' );
                ?>
            </div>
            <div class="qodef-e-content-right">
                <div class="qodef-e-info qodef-info--top">
                    <?php
                    // Include post date info
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/date' );

                    // Include post author info
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/author' );

                    // Include post category info
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/category' );
                    ?>
                </div>
                <div class="qodef-e-text">
                    <?php
                    // Include post title
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/title', '', array( 'title_tag' => 'h2', 'this_shortcode' => $this_shortcode ) );

                    // Include post excerpt
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/excerpt', '', $params );
                    ?>
                </div>
                <div class="qodef-e-info qodef-info--bottom">
                    <div class="qodef-e-info-left">
                        <?php
                        // Include post read more
                        eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/read-more', '', $params );
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</article>
