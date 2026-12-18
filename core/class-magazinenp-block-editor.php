<?php
/**
 * Block editor support: editor styles, colour palette and font sizes.
 *
 * Deliberately uses add_theme_support() rather than a theme.json file: adding theme.json to a
 * classic theme changes front-end output for existing sites (Group block markup, core block
 * styles, layout CSS). Theme supports only add options to the editor.
 *
 * @package MagazineNP
 * @since 1.3.0
 */

defined('ABSPATH') || exit;

class MagazineNP_Block_Editor
{
	public function __construct()
	{
		add_action('after_setup_theme', array($this, 'setup'));
		add_action('init', array($this, 'register_block_styles'));
		add_action('init', array($this, 'register_block_patterns'), 20);
	}

	public function setup()
	{
		// Make the block editor look like the front end: same font, text colour and link colour.
		add_theme_support('editor-styles');
		add_editor_style(array('assets/fonts/roboto.css', 'assets/css/editor-style.css', 'assets/css/block-styles.css'));

		// Theme colours and sizes are added next to WordPress's own, which stay available
		// so blocks already using them keep working in the editor.
		add_theme_support('default-color-palette');
		add_theme_support('default-gradient-presets');
		add_theme_support('editor-color-palette', apply_filters('magazinenp_editor_color_palette', array(
			array('name' => esc_html__('MagazineNP Blue', 'magazinenp'), 'slug' => 'mnp-primary', 'color' => '#1151d3'),
			array('name' => esc_html__('MagazineNP Navy', 'magazinenp'), 'slug' => 'mnp-navy', 'color' => '#202f5b'),
			array('name' => esc_html__('MagazineNP Text', 'magazinenp'), 'slug' => 'mnp-text', 'color' => '#555555'),
			array('name' => esc_html__('MagazineNP Heading', 'magazinenp'), 'slug' => 'mnp-heading', 'color' => '#333333'),
			array('name' => esc_html__('MagazineNP Light Grey', 'magazinenp'), 'slug' => 'mnp-light', 'color' => '#f2f2f2'),
			array('name' => esc_html__('MagazineNP White', 'magazinenp'), 'slug' => 'mnp-white', 'color' => '#ffffff'),
			array('name' => esc_html__('MagazineNP Red', 'magazinenp'), 'slug' => 'mnp-red', 'color' => '#c8232c'),
		)));
	}

	/**
	 * Extra looks for core blocks (Block styles). Each style only changes blocks where it is chosen.
	 */
	public function register_block_styles()
	{
		if (!function_exists('register_block_style')) {
			return;
		}
		wp_register_style('magazinenp-block-styles', get_template_directory_uri() . '/assets/css/block-styles.css', array(), MAGAZINENP_THEME_VERSION);

		$styles = array(
			'core/heading'            => array(
				'mnp-section-title' => __('Section title', 'magazinenp'),
				'mnp-section-line'  => __('Section title with line', 'magazinenp'),
				'mnp-section-tab'   => __('Section title tab', 'magazinenp'),
			),
			'core/post-terms'         => array(
				'mnp-badge' => __('Badges', 'magazinenp'),
			),
			'core/group'              => array(
				'mnp-card'         => __('Card', 'magazinenp'),
				'mnp-overlay-card' => __('Text over image', 'magazinenp'),
			),
			'core/post-template'      => array(
				'mnp-numbered' => __('Numbered', 'magazinenp'),
				'mnp-divided'  => __('Divided', 'magazinenp'),
			),
			'core/post-featured-image' => array(
				'mnp-zoom' => __('Zoom on hover', 'magazinenp'),
			),
		);
		foreach ($styles as $block => $block_styles) {
			foreach ($block_styles as $name => $label) {
				register_block_style($block, array(
					'name'         => $name,
					'label'        => $label,
					'style_handle' => 'magazinenp-block-styles',
				));
			}
		}
	}

	/**
	 * Magazine block patterns built only from core blocks, so they keep working without any plugin.
	 */
	public function register_block_patterns()
	{
		// The patterns use Query Loop features from WordPress 6.3.
		if (!function_exists('register_block_pattern') || version_compare(get_bloginfo('version'), '6.3', '<')) {
			return;
		}
		if (!apply_filters('magazinenp_register_block_patterns', true)) {
			return;
		}
		require_once MAGAZINENP_THEME_DIR . '/core/patterns/class-magazinenp-patterns.php';
		MagazineNP_Patterns::register();
	}
}

new MagazineNP_Block_Editor();
