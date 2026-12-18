<?php
/**
 * The main template file
 *
 * This is the most generic template file in a WordPress theme
 * and one of the two required files for a theme (the other being style.css).
 * It is used to display a page when nothing more specific matches a query.
 * E.g., it puts together the home page when no home.php file exists.
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package MagazineNP
 */
get_header();

// An Elementor Pro Theme Builder template for this location replaces the theme layout.
if (!magazinenp_elementor_location('archive')) {
	do_action('magazinenp_before_main_layout');

	do_action('magazinenp_main_layout');

	do_action('magazinenp_after_main_layout');
}

get_footer();
