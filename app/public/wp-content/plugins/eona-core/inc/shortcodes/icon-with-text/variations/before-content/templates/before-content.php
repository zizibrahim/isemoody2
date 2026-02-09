<div <?php qode_framework_class_attribute( $holder_classes ); ?>>
	<div class="qodef-m-icon-wrapper">
		<?php eona_core_template_part( 'shortcodes/icon-with-text', 'templates/parts/' . $icon_type, '', $params ) ?>
	</div>
	<div class="qodef-m-content">
		<?php eona_core_template_part( 'shortcodes/icon-with-text', 'templates/parts/title', '', $params ) ?>
        <?php eona_core_template_part( 'shortcodes/icon-with-text', 'templates/parts/subtitle', '', $params ) ?>
		<?php eona_core_template_part( 'shortcodes/icon-with-text', 'templates/parts/text', '', $params ) ?>
	</div>
</div>