<?php $item_classes .= ' qodef-item--first ' ?>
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

                // Include post category info
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/category' );
                ?>
            </div>
            <div class="qodef-e-text">
                <?php
                // Include post title
                eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/title', '', $params );

                eona_core_render_page_builder_post_content( get_the_ID() );
                ?>
            </div>
            <div class="qodef-e-info qodef-info--bottom">
                <div class="qodef-e-info-left">
                    <?php
                    // Include post tags info
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/tags' );
                    ?>
                </div>
                <div class="qodef-e-info-right">
                    <?php
                    // Include post share info
                    eona_core_template_part( 'blog/shortcodes/blog-list', 'templates/post-info/social-share' );
                    ?>
                </div>
            </div>
        </div>
    </div>
</article>
