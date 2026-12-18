<?php
/*
 * Template Name: Page Builder (Canvas)
 * Description: A blank page with no header, footer, title or sidebars. Build the whole page in Gutenberg, Elementor or another page builder.
 *
 * @package MagazineNP
 * @since 1.3.0
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class('theme-body mnp-canvas-template'); ?>>
<?php do_action('wp_body_open'); ?>
<main id="content" class="mnp-canvas-content">
	<?php
	while (have_posts()) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php wp_footer(); ?>
</body>
</html>
