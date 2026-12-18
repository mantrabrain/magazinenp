<?php
/**
 * The template for displaying all single posts
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#single-post
 *
 * @package MagazineNP
 */
get_header();

// An Elementor Pro Theme Builder template for this location replaces the theme layout.
if (!magazinenp_elementor_location('single')) {
	do_action('magazinenp_before_main_layout');

	do_action('magazinenp_main_layout');

	do_action('magazinenp_after_main_layout');
}

get_footer();
