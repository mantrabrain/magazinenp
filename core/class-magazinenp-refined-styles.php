<?php
/**
 * "Refined styles": small front-end improvements that change how a site looks, so they are
 * switched on for new installs only. Sites updating from an earlier version keep their look
 * until the option is switched on in Customize → Theme Options → Base (Global) → Layouts.
 *
 * - Block-based widgets: a heading at the top of a widget gets the theme's widget title style.
 * - Search block: the button uses the theme colour.
 * - Phones: the "News Flash" label sits beside the ticker instead of on its own row.
 *
 * @package MagazineNP
 * @since 1.3.0
 */

defined('ABSPATH') || exit;

class MagazineNP_Refined_Styles
{
	const KEY = 'refined_styles';

	public static function init()
	{
		add_action('after_switch_theme', array(__CLASS__, 'on_activation'));
		add_filter('body_class', array(__CLASS__, 'body_class'));
		add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 20);
		add_filter('widget_block_content', array(__CLASS__, 'widget_title'), 10, 3);
	}

	/**
	 * @return bool
	 */
	public static function enabled()
	{
		return (bool) apply_filters('magazinenp_refined_styles', (bool) magazinenp_get_option(self::KEY));
	}

	/**
	 * First activation of MagazineNP on this site: no saved theme setting yet, so switch the
	 * refinements on. A site that used the theme before keeps its settings and its look.
	 */
	public static function on_activation()
	{
		$mods   = get_theme_mods();
		$prefix = MAGAZINENP_THEME_SETTINGS . '_';
		if (is_array($mods)) {
			foreach (array_keys($mods) as $key) {
				if (0 === strpos((string) $key, $prefix)) {
					return;
				}
			}
		}
		set_theme_mod(magazinenp_get_customizer_id(self::KEY), true);
	}

	/**
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function body_class($classes)
	{
		if (self::enabled()) {
			$classes[] = 'mnp-refined';
		}
		return $classes;
	}

	public static function enqueue()
	{
		if (self::enabled()) {
			wp_enqueue_style('magazinenp-refined', get_template_directory_uri() . '/assets/css/refined.css', array('magazinenp-main-style'), MAGAZINENP_THEME_VERSION);
		}
	}

	/**
	 * A heading at the very top of a block widget (alone or as the first block of a group)
	 * becomes the widget title, in the same markup as classic widget titles, so every
	 * title style of the theme applies.
	 *
	 * @param string    $content   Rendered widget content.
	 * @param array     $instance  Widget settings.
	 * @param WP_Widget $widget    Widget.
	 * @return string
	 */
	public static function widget_title($content, $instance = array(), $widget = null)
	{
		if (!self::enabled() || '' === $content) {
			return $content;
		}
		$pattern = '#^(\s*(?:<div class="wp-block-group[^"]*"[^>]*>\s*(?:<div class="wp-block-group__inner-container[^"]*"[^>]*>\s*)?)?)<h([1-6])([^>]*)>(.*?)</h\2>#s';
		if (!preg_match($pattern, $content, $m)) {
			return $content;
		}
		$attrs = $m[3];
		if (preg_match('/class="([^"]*)"/', $attrs)) {
			$attrs = preg_replace('/class="([^"]*)"/', 'class="$1 widget-title"', $attrs, 1);
		} else {
			$attrs .= ' class="widget-title"';
		}
		$title = '<div class="widget-title-wrapper"><h' . $m[2] . $attrs . '>' . $m[4] . '</h' . $m[2] . '></div>';
		return $m[1] . $title . substr($content, strlen($m[0]));
	}
}

MagazineNP_Refined_Styles::init();
