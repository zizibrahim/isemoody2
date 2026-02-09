<?php
// Load title image template
eona_core_get_page_title_image();
?>

<div class="qodef-m-content <?php echo esc_attr( eona_core_get_page_title_content_classes() ); ?>">
    <?php
    // Load caption template
    eona_core_template_part( 'title/layouts/standard', 'templates/parts/caption', '', eona_core_get_standard_title_layout_caption_text() );
    ?>
    <<?php echo esc_attr( $title_tag ); ?> class="qodef-m-title entry-title">
        <?php if ( qode_framework_is_installed( 'theme' ) ) {
            echo esc_html( eona_get_page_title_text() );
        } else {
            echo get_option( 'blogname' );
        } ?>
    </<?php echo esc_attr( $title_tag ); ?>>
    <?php
    // Load subtitle template
    eona_core_template_part( 'title/layouts/standard', 'templates/parts/subtitle', '', eona_core_get_standard_title_layout_subtitle_text() );
    ?>
</div>