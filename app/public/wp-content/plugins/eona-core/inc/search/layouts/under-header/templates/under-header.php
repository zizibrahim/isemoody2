<form action="<?php echo esc_url( home_url( '/' ) ); ?>" class="qodef-search-under" method="get">
    <div class="qodef-form-holder">
        <input type="text" placeholder="<?php esc_attr_e( 'Search here...', 'eona-core' ); ?>" name="s" class="qodef-search-field" autocomplete="off" required />
        <button type="submit" class="qodef-search-submit <?php echo eona_core_get_open_close_icon_class('qodef_search_icon_source', 'qodef-search-submit'); ?>">
            <?php echo qode_framework_icons()->render_icon( 'arrow_right', 'elegant-icons' ); ?>
        </button>
        <div class="qodef-line"></div>
    </div>
</form>