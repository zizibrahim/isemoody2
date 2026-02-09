<div <?php qode_framework_class_attribute( $holder_classes ); ?>>
	<?php eona_core_template_part( 'shortcodes/image-with-text', 'templates/parts/image', '', $params ) ?>
	<div class="qodef-m-content" <?php qode_framework_inline_style( $content_styles ); ?>>
		<?php eona_core_template_part( 'shortcodes/image-with-text', 'templates/parts/subtitle', '', $params ) ?>
		<?php eona_core_template_part( 'shortcodes/image-with-text', 'templates/parts/title', '', $params ) ?>
	</div>
</div>