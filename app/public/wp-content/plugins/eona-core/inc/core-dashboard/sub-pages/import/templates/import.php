<div class="wrap about-wrap qodef-core-dashboard">
    <h1 class="qodef-cd-title"><?php esc_html_e( 'Import', 'eona-core' ); ?></h1>
    <h4 class="qodef-cd-subtitle"><?php esc_html_e( 'You can import the theme demo content here.', 'eona-core' ); ?></h4>
    <div class="qodef-core-dashboard-inner">
        <div class="qodef-core-dashboard-column">
            <div class="qodef-core-dashboard-box qodef-cd-import-box">
                <?php if ( ! empty( EonaCoreDashboard::get_instance()->get_purchased_code() ) ) { ?>
                    <div class="qodef-cd-box-title-holder">
                        <h3><?php esc_html_e( 'Import demo content', 'eona-core' ); ?></h3>
                        <p><?php esc_html_e( 'Start the demo import process by choosing which content you wish to import. ', 'eona-core' ); ?></p>
                    </div>
                    <div class="qodef-cd-box-inner">
                        <form method="post" class="qodef-cd-import-form" data-confirm-message="<?php esc_attr_e( 'Are you sure, you want to import Demo Data now?', 'eona-core' ); ?>">
                            <div class="qodef-cd-box-form-section">
                                <?php eona_core_template_part( 'core-dashboard/sub-pages/import/templates', 'notice' ); ?>
                                <label class="qodef-cd-label"><?php esc_html_e( 'Select Demo to import', 'eona-core' ); ?></label>
                                <select name="demo" class="qodef-import-demo">
                                    <option value="eona" data-thumb="<?php echo EONA_CORE_INC_URL_PATH . '/core-dashboard/assets/img/demo.png'; ?>"><?php esc_html_e( 'Eona', 'eona-core' ); ?></option>
                                </select>
                            </div>
                            <div class="qodef-cd-box-form-section qodef-cd-box-form-section-columns">
                                <div class="qodef-cd-box-form-section-column">
                                    <label class="qodef-cd-label"><?php esc_html_e( 'Select Import Option', 'eona-core' ); ?></label>
                                    <select name="import_option" class="qodef-cd-import-option" data-option-name="import_option" data-option-type="selectbox">
                                        <option value="none"><?php esc_html_e( 'Please Select', 'eona-core' ); ?></option>
                                        <option value="complete"><?php esc_html_e( 'All', 'eona-core' ); ?></option>
                                        <option value="content"><?php esc_html_e( 'Content', 'eona-core' ); ?></option>
                                        <option value="widgets"><?php esc_html_e( 'Widgets', 'eona-core' ); ?></option>
                                        <option value="options"><?php esc_html_e( 'Options', 'eona-core' ); ?></option>
                                        <option value="single-page"><?php esc_html_e( 'Single Page', 'eona-core' ); ?></option>
                                        <option value="rev-slider"><?php esc_html_e( 'Revolution Sliders', 'eona-core' ); ?></option>
                                    </select>
                                </div>
                                <div class="qodef-cd-box-form-section-column">
                                    <label class="qodef-cd-label"><?php esc_html_e( 'Import Attachments', 'eona-core' ); ?></label>
                                    <div class="qodef-cd-switch">
                                        <label class="qodef-cd-cb-enable selected"><span><?php esc_html_e( 'Yes', 'eona-core' ); ?></span></label>
                                        <label class="qodef-cd-cb-disable"><span><?php esc_html_e( 'No', 'eona-core' ); ?></span></label>
                                        <input type="checkbox" class="qodef-cd-import-attachments checkbox" name="import_attachments" value="1" checked="checked">
                                    </div>
                                </div>
                            </div>
                            <div class="qodef-cd-box-form-section qodef-cd-box-form-section-dependency"></div>
                            <div class="qodef-cd-box-form-section qodef-cd-box-form-section-progress">
                                <span><?php esc_html_e( 'The import process may take some time. Please be patient.', 'eona-core' ) ?></span>
                                <progress id="qodef-progress-bar" value="0" max="100"></progress>
                                <span class="qodef-cd-progress-percent"><?php esc_attr_e( '0%', 'eona-core' ); ?></span>
                            </div>
                            <div class="qodef-cd-box-form-section qodef-cd-box-form-last-section">
                                <span class="qodef-cd-import-is-completed"><?php esc_html_e( 'Import is completed', 'eona-core' ) ?></span>
                                <input type="submit" class="qodef-cd-button" value="<?php esc_attr_e( 'Import', 'eona-core' ); ?>" name="import" id="qodef-<?php echo esc_attr( $submit ); ?>"/>
                            </div>
                            <?php wp_nonce_field( "qodef_cd_import_nonce", "qodef_cd_import_nonce" ) ?>
                        </form>
                    </div>
                <?php } else { ?>
                    <div class="qodef-cd-box-title-holder">
                        <h3><?php esc_html_e( 'Import demo content', 'eona-core' ); ?></h3>
                        <p><?php esc_html_e( 'Please activate your copy of the theme by registering the theme so you could proceed with the demo import process. ', 'eona-core' ); ?></p>
                    </div>
                    <div class="qodef-cd-box-inner">
                        <div class="qodef-cd-box-section">
                            <div class="qodef-cd-field-holder">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=eona_core_dashboard' ) ); ?>" class="qodef-cd-button"><?php esc_attr_e( 'Activate your theme copy', 'eona-core' ); ?></a>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>