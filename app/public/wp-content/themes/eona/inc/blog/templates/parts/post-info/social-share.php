<?php
    $params = array(
        'layout' => 'dropdown',
        'dropdown_behavior' => 'left'
    );
?>
<?php if ( eona_is_installed('core') ) { ?>
    <div class="qodef-e-info-item qodef-e-info-share">
        <?php eona_render_social_share_element( $params ); ?>
    </div>
<?php } ?>
