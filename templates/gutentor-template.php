<?php
/*
 * Template Name: Page Builder (Full Width)
 * Description: Shows only the page content, without title or sidebars. For Gutenberg, Elementor and other page builders.
 *
 * The file name is kept as gutentor-template.php so pages that already use this template keep it.
 */
get_header();
// Target for the "Skip to content" link (this template has no #content wrapper).
echo '<span id="content" tabindex="-1"></span>';
while (have_posts()) :
	the_post();

	the_content();

endwhile; // End of the loop.
get_footer();
