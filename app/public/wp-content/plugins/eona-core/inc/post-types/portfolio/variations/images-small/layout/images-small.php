<article <?php post_class( 'qodef-portfolio-single-item qodef-e' ); ?>>
	<div class="qodef-e-inner">
		<div class="qodef-e-content qodef-grid qodef-layout--template <?php echo eona_core_get_grid_gutter_classes(); ?>">
			<div class="qodef-grid-inner clear">
				<div class="qodef-grid-item qodef-col--8">
                    <div class="qodef-media">
						<?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/media' ); ?>
                    </div>
				</div>
				<div class="qodef-grid-item qodef-col--4 ">
                    <div class="qodef-portfolio-info-sticky-holder">
                        <?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/content' ); ?>
                        <div class="qodef-portfolio-info">
                            <?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/custom-fields' ); ?>
                            <?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/categories' ); ?>
                            <?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/date' ); ?>
                            <?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/tags' ); ?>
                            <?php eona_core_template_part( 'post-types/portfolio', 'templates/parts/post-info/social-share' ); ?>
                        </div>
                    </div>
				</div>
			</div>
		</div>
	</div>
	<?php eona_core_template_part( 'post-types/portfolio', 'single-navigation/templates/single-navigation' ); ?>
</article>