<?php
/**
 * Site Editor template parts for the header and footer.
 *
 * WordPress 6.1+ lets classic themes offer template parts. MagazineNP ships a block
 * header and footer (parts/header.html, parts/footer.html). They are used on the site
 * only after someone edits and saves them in Appearance > Template Parts; until then
 * the theme's own header and footer (and all their Customizer settings) stay in use.
 *
 * @package MagazineNP
 * @since 1.3.0
 */

defined('ABSPATH') || exit;

class MagazineNP_Template_Parts
{
	public function __construct()
	{
		add_action('after_setup_theme', array($this, 'setup'));
	}

	public function setup()
	{
		add_theme_support('block-template-parts');
	}

	/**
	 * Whether the given part was customized and saved in the Site Editor.
	 *
	 * @param string $slug header or footer.
	 * @return bool
	 */
	public static function is_customized($slug)
	{
		if (!function_exists('get_block_template') || !function_exists('block_template_part')) {
			return false;
		}
		$cache_key = 'magazinenp_part_' . $slug;
		$found     = wp_cache_get($cache_key, 'magazinenp');
		if (false !== $found) {
			return 'yes' === $found;
		}
		$template = get_block_template(get_stylesheet() . '//' . $slug, 'wp_template_part');
		$custom   = $template && isset($template->source) && 'custom' === $template->source;
		wp_cache_set($cache_key, $custom ? 'yes' : 'no', 'magazinenp');
		return $custom;
	}
}

new MagazineNP_Template_Parts();

if (!function_exists('magazinenp_block_template_part')) {
	/**
	 * Print the Site Editor version of the header or footer, if the site owner made one.
	 *
	 * @param string $slug header or footer.
	 * @return bool True when the template part was printed.
	 */
	function magazinenp_block_template_part($slug)
	{
		if (!apply_filters('magazinenp_use_block_template_part', MagazineNP_Template_Parts::is_customized($slug), $slug)) {
			return false;
		}
		echo '<div class="mnp-block-template-part mnp-block-' . esc_attr($slug) . '">';
		block_template_part($slug);
		echo '</div>';
		return true;
	}
}
