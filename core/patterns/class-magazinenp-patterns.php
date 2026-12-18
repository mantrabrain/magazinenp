<?php
/**
 * Magazine block patterns (core blocks only).
 *
 * Patterns are built from small helpers so every Query Loop uses the same, valid block markup.
 *
 * @package MagazineNP
 * @since 1.3.0
 */

defined('ABSPATH') || exit;

class MagazineNP_Patterns
{
	/** @var int */
	private static $query_id = 100;

	public static function register()
	{
		$categories = array(
			'magazinenp-sections' => __('MagazineNP: Sections', 'magazinenp'),
			'magazinenp-pages'    => __('MagazineNP: Homepages', 'magazinenp'),
			'magazinenp-site'     => __('MagazineNP: Header & Footer', 'magazinenp'),
		);
		foreach ($categories as $slug => $label) {
			register_block_pattern_category($slug, array('label' => $label));
		}

		foreach (self::patterns() as $name => $pattern) {
			register_block_pattern('magazinenp/' . $name, $pattern);
		}
	}

	/**
	 * @return array
	 */
	public static function patterns()
	{
		$sections = array(
			'hero-grid'          => array(__('Hero post with grid', 'magazinenp'), self::hero_grid()),
			'news-three-columns' => array(__('News in three columns', 'magazinenp'), self::section(__('Latest News', 'magazinenp'), self::grid(3, 3, '3/2', true))),
			'news-four-columns'  => array(__('News in four columns', 'magazinenp'), self::section(__('Editor\'s Picks', 'magazinenp'), self::grid(4, 4, '4/3', false), 'is-style-mnp-section-line')),
			'overlay-grid'       => array(__('Posts with text over images', 'magazinenp'), self::section(__('Featured', 'magazinenp'), self::overlay_grid(3, 3))),
			'split-feature-list' => array(__('Big post with a list', 'magazinenp'), self::split()),
			'post-list'          => array(__('Post list with thumbnails', 'magazinenp'), self::section(__('More Stories', 'magazinenp'), self::thumb_list(5))),
			'numbered-list'      => array(__('Numbered popular list', 'magazinenp'), self::section(__('Most Read', 'magazinenp'), self::numbered(5), 'is-style-mnp-section-tab')),
			'category-row'       => array(__('Category row', 'magazinenp'), self::category_row()),
			'cards-grid'         => array(__('Cards with excerpt', 'magazinenp'), self::section(__('In Depth', 'magazinenp'), self::cards(3))),
			'dark-section'       => array(__('Dark section', 'magazinenp'), self::dark_section()),
			'breaking-bar'       => array(__('Breaking news bar', 'magazinenp'), self::breaking()),
			'newsletter'         => array(__('Newsletter call to action', 'magazinenp'), self::newsletter()),
			'ad-banner'          => array(__('Advertisement space', 'magazinenp'), self::ad()),
			'archive-grid'       => array(__('Post grid with pagination', 'magazinenp'), self::paged_grid()),
		);

		$patterns = array();
		foreach ($sections as $name => $data) {
			$patterns[$name] = array(
				'title'      => $data[0],
				'categories' => array('magazinenp-sections'),
				'keywords'   => array('magazine', 'news', 'posts'),
				'content'    => $data[1],
			);
		}

		$pages = array(
			'home-news'      => array(__('Homepage: News', 'magazinenp'), self::breaking() . self::hero_grid() . self::ad() . self::section(__('Latest News', 'magazinenp'), self::grid(3, 6, '3/2', true)) . self::category_row() . self::newsletter()),
			'home-lifestyle' => array(__('Homepage: Lifestyle', 'magazinenp'), self::section(__('Featured', 'magazinenp'), self::overlay_grid(3, 3)) . self::section(__('Latest Stories', 'magazinenp'), self::cards(3), 'is-style-mnp-section-line') . self::newsletter()),
			'home-tech'      => array(__('Homepage: Tech', 'magazinenp'), self::split() . self::dark_section() . self::section(__('Latest', 'magazinenp'), self::grid(4, 8, '4/3', false), 'is-style-mnp-section-line')),
		);
		foreach ($pages as $name => $data) {
			$patterns[$name] = array(
				'title'      => $data[0],
				'categories' => array('magazinenp-pages'),
				'keywords'   => array('magazine', 'homepage', 'front page'),
				'content'    => $data[1],
			);
		}

		$patterns['header-default'] = array(
			'title'      => __('Magazine header', 'magazinenp'),
			'categories' => array('magazinenp-site', 'header'),
			'blockTypes' => array('core/template-part/header'),
			'content'    => self::header(),
		);
		$patterns['footer-default'] = array(
			'title'      => __('Magazine footer', 'magazinenp'),
			'categories' => array('magazinenp-site', 'footer'),
			'blockTypes' => array('core/template-part/footer'),
			'content'    => self::footer(),
		);

		return apply_filters('magazinenp_block_patterns', $patterns);
	}

	/* ---------------------------------------------------------------------
	 * Building blocks
	 * ------------------------------------------------------------------ */

	private static function json($attrs)
	{
		return $attrs ? ' ' . wp_json_encode($attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
	}

	/**
	 * A static Group block. $attrs may hold className, backgroundColor, textColor, tagName, padding.
	 */
	private static function group($inner, $attrs = array())
	{
		$comment = array();
		$classes = array('wp-block-group');
		$style   = '';
		$tag     = 'div';

		if (!empty($attrs['tagName'])) {
			$comment['tagName'] = $attrs['tagName'];
			$tag                = $attrs['tagName'];
		}
		if (!empty($attrs['className'])) {
			$comment['className'] = $attrs['className'];
			$classes[]            = $attrs['className'];
		}
		if (!empty($attrs['backgroundColor'])) {
			$comment['backgroundColor'] = $attrs['backgroundColor'];
		}
		if (!empty($attrs['textColor'])) {
			$comment['textColor'] = $attrs['textColor'];
			$classes[]            = 'has-' . $attrs['textColor'] . '-color';
		}
		if (!empty($attrs['backgroundColor'])) {
			$classes[] = 'has-' . $attrs['backgroundColor'] . '-background-color';
		}
		if (!empty($attrs['textColor'])) {
			$classes[] = 'has-text-color';
		}
		if (!empty($attrs['backgroundColor'])) {
			$classes[] = 'has-background';
		}
		if (!empty($attrs['padding'])) {
			$p                  = $attrs['padding'];
			$comment['style']   = array('spacing' => array('padding' => array('top' => $p[0], 'right' => $p[1], 'bottom' => $p[2], 'left' => $p[3])));
			$style              = sprintf(' style="padding-top:%s;padding-right:%s;padding-bottom:%s;padding-left:%s"', $p[0], $p[1], $p[2], $p[3]);
		}
		$comment['layout'] = isset($attrs['layout']) ? $attrs['layout'] : array('type' => 'default');

		return '<!-- wp:group' . self::json($comment) . " -->\n<{$tag} class=\"" . implode(' ', $classes) . "\"{$style}>\n" . $inner . "</{$tag}>\n<!-- /wp:group -->\n";
	}

	private static function heading($text, $class = 'is-style-mnp-section-title', $level = 2)
	{
		$attrs = array('className' => $class);
		if (2 !== $level) {
			$attrs = array('level' => $level) + $attrs;
		}
		return '<!-- wp:heading' . self::json($attrs) . " -->\n<h{$level} class=\"wp-block-heading {$class}\">" . esc_html($text) . "</h{$level}>\n<!-- /wp:heading -->\n";
	}

	private static function paragraph($text, $class = '')
	{
		$attrs = $class ? array('className' => $class) : array();
		$open  = $class ? '<p class="' . esc_attr($class) . '">' : '<p>';
		return '<!-- wp:paragraph' . self::json($attrs) . " -->\n{$open}" . esc_html($text) . "</p>\n<!-- /wp:paragraph -->\n";
	}

	private static function query($inner, $per_page, $offset = 0, $extra = array())
	{
		self::$query_id++;
		$attrs = array(
			'queryId' => self::$query_id,
			'query'   => array(
				'perPage'  => $per_page,
				'pages'    => 0,
				'offset'   => $offset,
				'postType' => 'post',
				'order'    => 'desc',
				'orderBy'  => 'date',
				'author'   => '',
				'search'   => '',
				'exclude'  => array(),
				'sticky'   => '',
				'inherit'  => false,
			),
		) + $extra;
		return '<!-- wp:query' . self::json($attrs) . " -->\n<div class=\"wp-block-query\">\n" . $inner . self::no_results() . "</div>\n<!-- /wp:query -->\n";
	}

	private static function no_results()
	{
		return "<!-- wp:query-no-results -->\n" . self::paragraph(__('No posts found.', 'magazinenp')) . "<!-- /wp:query-no-results -->\n";
	}

	private static function template($inner, $columns = 0, $class = '')
	{
		$attrs = array();
		if ($class) {
			$attrs['className'] = $class;
		}
		$attrs['layout'] = $columns > 1 ? array('type' => 'grid', 'columnCount' => $columns) : array('type' => 'default');
		return '<!-- wp:post-template' . self::json($attrs) . " -->\n" . $inner . "<!-- /wp:post-template -->\n";
	}

	private static function image($ratio = '16/9', $class = '')
	{
		$attrs = array('isLink' => true, 'aspectRatio' => $ratio);
		if ($class) {
			$attrs['className'] = $class;
		}
		return '<!-- wp:post-featured-image' . self::json($attrs) . " /-->\n";
	}

	private static function terms()
	{
		return '<!-- wp:post-terms' . self::json(array('term' => 'category', 'className' => 'is-style-mnp-badge')) . " /-->\n";
	}

	private static function title($size = '18px', $level = 3)
	{
		return '<!-- wp:post-title' . self::json(array('level' => $level, 'isLink' => true, 'style' => array('typography' => array('fontSize' => $size, 'lineHeight' => '1.35'), 'spacing' => array('margin' => array('top' => '6px', 'bottom' => '6px'))))) . " /-->\n";
	}

	private static function date()
	{
		return '<!-- wp:post-date' . self::json(array('style' => array('typography' => array('fontSize' => '13px')))) . " /-->\n";
	}

	private static function excerpt($words = 20)
	{
		return '<!-- wp:post-excerpt' . self::json(array('excerptLength' => $words, 'style' => array('typography' => array('fontSize' => '14px')))) . " /-->\n";
	}

	private static function section($title, $body, $heading_class = 'is-style-mnp-section-title')
	{
		return self::group(self::heading($title, $heading_class) . $body, array('tagName' => 'section', 'className' => 'mnp-pattern mnp-pattern-section', 'padding' => array('20px', '0', '20px', '0')));
	}

	/* ---------------------------------------------------------------------
	 * Sections
	 * ------------------------------------------------------------------ */

	private static function grid($columns, $count, $ratio, $excerpt)
	{
		$card = self::image($ratio, 'is-style-mnp-zoom') . self::terms() . self::title() . self::date() . ($excerpt ? self::excerpt(18) : '');
		return self::query(self::template($card, $columns), $count);
	}

	private static function overlay_card($size, $ratio)
	{
		$text = self::group(self::terms() . self::title($size) . self::date());
		return self::group(self::image($ratio) . $text, array('className' => 'is-style-mnp-overlay-card'));
	}

	private static function overlay_grid($columns, $count)
	{
		return self::query(self::template(self::overlay_card('20px', '4/3'), $columns), $count);
	}

	private static function hero_grid()
	{
		$big   = self::query(self::template(self::overlay_card('30px', '4/3')), 1);
		$small = self::query(self::template(self::overlay_card('16px', '4/3'), 2), 4, 1);
		$cols  = "<!-- wp:columns -->\n<div class=\"wp-block-columns\">\n"
			. "<!-- wp:column {\"width\":\"50%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:50%\">\n" . $big . "</div>\n<!-- /wp:column -->\n"
			. "<!-- wp:column {\"width\":\"50%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:50%\">\n" . $small . "</div>\n<!-- /wp:column -->\n"
			. "</div>\n<!-- /wp:columns -->\n";
		return self::group($cols, array('tagName' => 'section', 'className' => 'mnp-pattern mnp-pattern-hero', 'padding' => array('20px', '0', '20px', '0')));
	}

	private static function thumb_row($ratio = '1', $width = '110px')
	{
		$image = '<!-- wp:post-featured-image' . self::json(array('isLink' => true, 'aspectRatio' => $ratio, 'width' => $width)) . " /-->\n";
		$text  = self::group(self::title('16px') . self::date());
		return self::group($image . $text, array('layout' => array('type' => 'flex', 'flexWrap' => 'nowrap', 'verticalAlignment' => 'top')));
	}

	private static function thumb_list($count, $offset = 0)
	{
		return self::query(self::template(self::thumb_row(), 0, 'is-style-mnp-divided'), $count, $offset);
	}

	private static function numbered($count)
	{
		return self::query(self::template(self::title('16px') . self::date(), 0, 'is-style-mnp-numbered is-style-mnp-divided'), $count);
	}

	private static function split()
	{
		$big   = self::query(self::template(self::image('16/9', 'is-style-mnp-zoom') . self::terms() . self::title('28px', 2) . self::date() . self::excerpt(35)), 1);
		$list  = self::thumb_list(4, 1);
		$cols  = "<!-- wp:columns -->\n<div class=\"wp-block-columns\">\n"
			. "<!-- wp:column {\"width\":\"60%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:60%\">\n" . $big . "</div>\n<!-- /wp:column -->\n"
			. "<!-- wp:column {\"width\":\"40%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:40%\">\n" . $list . "</div>\n<!-- /wp:column -->\n"
			. "</div>\n<!-- /wp:columns -->\n";
		return self::group(self::heading(__('Top Stories', 'magazinenp')) . $cols, array('tagName' => 'section', 'className' => 'mnp-pattern mnp-pattern-section', 'padding' => array('20px', '0', '20px', '0')));
	}

	private static function category_row()
	{
		$big   = self::query(self::template(self::image('3/2', 'is-style-mnp-zoom') . self::title('22px') . self::date() . self::excerpt(25)), 1);
		$small = self::query(self::template(self::image('3/2', 'is-style-mnp-zoom') . self::title('16px') . self::date(), 2), 4, 1);
		$cols  = "<!-- wp:columns -->\n<div class=\"wp-block-columns\">\n"
			. "<!-- wp:column -->\n<div class=\"wp-block-column\">\n" . $big . "</div>\n<!-- /wp:column -->\n"
			. "<!-- wp:column -->\n<div class=\"wp-block-column\">\n" . $small . "</div>\n<!-- /wp:column -->\n"
			. "</div>\n<!-- /wp:columns -->\n";
		return self::group(self::heading(__('Category Name', 'magazinenp'), 'is-style-mnp-section-line') . $cols, array('tagName' => 'section', 'className' => 'mnp-pattern mnp-pattern-section', 'padding' => array('20px', '0', '20px', '0')));
	}

	private static function cards($columns)
	{
		$card = self::group(self::image('16/9') . self::terms() . self::title('19px') . self::excerpt(22) . self::date(), array('className' => 'is-style-mnp-card'));
		return self::query(self::template($card, $columns), $columns * 2);
	}

	private static function dark_section()
	{
		$inner = self::heading(__('Don\'t Miss', 'magazinenp'), 'is-style-mnp-section-line') . self::query(self::template(self::image('16/9', 'is-style-mnp-zoom') . self::title('17px') . self::date(), 4), 4);
		return self::group($inner, array('tagName' => 'section', 'className' => 'mnp-pattern mnp-pattern-dark', 'backgroundColor' => 'mnp-navy', 'textColor' => 'white', 'padding' => array('30px', '30px', '30px', '30px')));
	}

	private static function breaking()
	{
		$label = self::paragraph(__('Breaking', 'magazinenp'), 'mnp-pattern-breaking-label');
		$label = str_replace(array('<!-- wp:paragraph {"className":"mnp-pattern-breaking-label"} -->', '<p class="mnp-pattern-breaking-label">'), array('<!-- wp:paragraph {"className":"mnp-pattern-breaking-label","backgroundColor":"mnp-red","textColor":"white","style":{"spacing":{"padding":{"top":"4px","right":"12px","bottom":"4px","left":"12px"}},"typography":{"fontWeight":"700","textTransform":"uppercase","fontSize":"13px"}}} -->', '<p class="mnp-pattern-breaking-label has-white-color has-mnp-red-background-color has-text-color has-background" style="padding-top:4px;padding-right:12px;padding-bottom:4px;padding-left:12px;font-size:13px;font-weight:700;text-transform:uppercase">'), $label);
		$title = self::query(self::template('<!-- wp:post-title' . self::json(array('isLink' => true, 'level' => 3, 'style' => array('typography' => array('fontSize' => '15px')))) . " /-->\n"), 1);
		return self::group($label . $title, array('className' => 'mnp-pattern mnp-pattern-breaking', 'backgroundColor' => 'mnp-light', 'padding' => array('8px', '12px', '8px', '12px'), 'layout' => array('type' => 'flex', 'flexWrap' => 'nowrap')));
	}

	private static function newsletter()
	{
		$button = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button {\"backgroundColor\":\"mnp-primary\",\"textColor\":\"white\"} -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link has-white-color has-mnp-primary-background-color has-text-color has-background wp-element-button\">" . esc_html__('Subscribe', 'magazinenp') . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n";
		$inner  = self::heading(__('Get the best stories in your inbox', 'magazinenp'), 'mnp-pattern-newsletter-title') . self::paragraph(__('One email a week with the stories you should not miss. No spam.', 'magazinenp')) . $button;
		return self::group($inner, array('tagName' => 'section', 'className' => 'mnp-pattern mnp-pattern-newsletter', 'backgroundColor' => 'mnp-navy', 'textColor' => 'white', 'padding' => array('40px', '30px', '40px', '30px'), 'layout' => array('type' => 'constrained')));
	}

	private static function ad()
	{
		return self::group(self::paragraph(__('Advertisement', 'magazinenp')), array('className' => 'mnp-pattern mnp-pattern-ad', 'padding' => array('30px', '20px', '30px', '20px')));
	}

	private static function paged_grid()
	{
		self::$query_id++;
		$card       = self::image('3/2', 'is-style-mnp-zoom') . self::terms() . self::title() . self::date() . self::excerpt(18);
		$pagination = "<!-- wp:query-pagination -->\n<!-- wp:query-pagination-previous /-->\n<!-- wp:query-pagination-numbers /-->\n<!-- wp:query-pagination-next /-->\n<!-- /wp:query-pagination -->\n";
		$attrs      = array(
			'queryId' => self::$query_id,
			'query'   => array('perPage' => 9, 'pages' => 0, 'offset' => 0, 'postType' => 'post', 'order' => 'desc', 'orderBy' => 'date', 'author' => '', 'search' => '', 'exclude' => array(), 'sticky' => '', 'inherit' => false),
		);
		$query      = '<!-- wp:query' . self::json($attrs) . " -->\n<div class=\"wp-block-query\">\n" . self::template($card, 3) . $pagination . self::no_results() . "</div>\n<!-- /wp:query -->\n";
		return self::group($query, array('className' => 'mnp-pattern mnp-pattern-archive', 'padding' => array('20px', '0', '20px', '0')));
	}

	/* ---------------------------------------------------------------------
	 * Header and footer (used by parts/header.html and parts/footer.html)
	 * ------------------------------------------------------------------ */

	private static function header()
	{
		$brand  = self::group("<!-- wp:site-logo {\"width\":60} /-->\n" . self::group("<!-- wp:site-title {\"style\":{\"typography\":{\"fontSize\":\"34px\",\"fontWeight\":\"700\"}}} /-->\n<!-- wp:site-tagline {\"style\":{\"typography\":{\"fontSize\":\"14px\"}}} /-->\n"), array('layout' => array('type' => 'flex', 'flexWrap' => 'nowrap')));
		$mid    = self::group($brand, array('backgroundColor' => 'mnp-light', 'padding' => array('24px', '20px', '24px', '20px'), 'layout' => array('type' => 'flex', 'justifyContent' => 'space-between')));
		$nav    = "<!-- wp:navigation {\"textColor\":\"white\",\"overlayBackgroundColor\":\"mnp-navy\",\"overlayTextColor\":\"white\",\"style\":{\"typography\":{\"fontSize\":\"15px\",\"fontWeight\":\"500\",\"textTransform\":\"uppercase\"}}} /-->\n";
		$search = "<!-- wp:search {\"label\":\"" . esc_attr__('Search', 'magazinenp') . "\",\"showLabel\":false,\"buttonText\":\"" . esc_attr__('Search', 'magazinenp') . "\",\"buttonPosition\":\"button-only\",\"buttonUseIcon\":true,\"isSearchFieldHidden\":true} /-->\n";
		$bottom = self::group($nav . $search, array('backgroundColor' => 'mnp-navy', 'textColor' => 'white', 'padding' => array('8px', '20px', '8px', '20px'), 'layout' => array('type' => 'flex', 'justifyContent' => 'space-between', 'flexWrap' => 'nowrap')));
		return self::group($mid . $bottom, array('className' => 'mnp-site-header-block'));
	}

	private static function footer()
	{
		$col = function ($inner) {
			return "<!-- wp:column -->\n<div class=\"wp-block-column\">\n" . $inner . "</div>\n<!-- /wp:column -->\n";
		};
		$about  = "<!-- wp:site-title {\"level\":3} /-->\n<!-- wp:site-tagline /-->\n";
		$latest = self::heading(__('Latest', 'magazinenp'), 'mnp-footer-title', 3) . "<!-- wp:latest-posts {\"postsToShow\":4} /-->\n";
		$cats   = self::heading(__('Categories', 'magazinenp'), 'mnp-footer-title', 3) . "<!-- wp:categories /-->\n";
		$cols   = "<!-- wp:columns -->\n<div class=\"wp-block-columns\">\n" . $col($about) . $col($latest) . $col($cats) . "</div>\n<!-- /wp:columns -->\n";
		/* translators: %s: WordPress. */
		$credit = self::paragraph(sprintf(__('Proudly powered by %s', 'magazinenp'), 'WordPress'), 'mnp-footer-credit');
		return self::group($cols . $credit, array('tagName' => 'footer', 'className' => 'mnp-site-footer-block', 'backgroundColor' => 'mnp-navy', 'textColor' => 'white', 'padding' => array('40px', '20px', '24px', '20px')));
	}
}
