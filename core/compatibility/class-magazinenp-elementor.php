<?php
/**
 * Elementor Pro Theme Builder support.
 *
 * Registers the header, footer, single and archive locations so templates made in
 * Elementor Pro's Theme Builder replace the matching part of the theme. Without
 * Elementor Pro, or without a template assigned to a location, the theme's own
 * output is used unchanged.
 *
 * @package MagazineNP
 * @since 1.3.0
 */

defined('ABSPATH') || exit;

class MagazineNP_Elementor
{
	public function __construct()
	{
		add_action('elementor/theme/register_locations', array($this, 'register_locations'));
	}

	/**
	 * @param \ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager $manager Locations manager.
	 */
	public function register_locations($manager)
	{
		if (is_object($manager) && method_exists($manager, 'register_all_core_location')) {
			$manager->register_all_core_location();
		}
	}
}

new MagazineNP_Elementor();

if (!function_exists('magazinenp_elementor_location')) {
	/**
	 * Print an Elementor Pro Theme Builder location if a template is assigned to it.
	 *
	 * @param string $location header, footer, single or archive.
	 * @return bool True when Elementor printed the location, so the theme should skip its own output.
	 */
	function magazinenp_elementor_location($location)
	{
		if (!function_exists('elementor_theme_do_location')) {
			return false;
		}
		return (bool) elementor_theme_do_location($location);
	}
}
