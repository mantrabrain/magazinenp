<?php

class MagazineNP_About
{
	static $_instance;

	public $title;

	public $config;

	public $current_tab = '';

	public $url = '';

	public $from_plugin = false;

	static function get_instance($from_plugin = false)
	{
		if (is_null(self::$_instance)) {
			self::$_instance = new self();


			self::$_instance->url = admin_url('admin.php');
			self::$_instance->url = add_query_arg(
				array('page' => 'magazinenp-options'),
				self::$_instance->url
			);


			self::$_instance->from_plugin = $from_plugin;

			self::$_instance->title = esc_html__('MagazineNP Options', 'magazinenp');

			self::$_instance->setup();

			add_action('admin_menu', array(self::$_instance, 'add_menu'), 5);

			add_action('admin_enqueue_scripts', array(self::$_instance, 'scripts'));

			add_action('magazinenp_about_menu_tabs', array(self::$_instance, 'menu_tabs'), 5);
			add_action('magazinenp_about_main', array(self::$_instance, 'box_links'), 15);
			add_action('magazinenp_about_main', array(self::$_instance, 'box_build'), 16);
			add_action('magazinenp_about_main', array(self::$_instance, 'premium_features'), 17);

			add_action('magazinenp_about_sidebar', array(self::$_instance, 'box_plugins'), 10);
			add_action('magazinenp_about_sidebar', array(self::$_instance, 'box_community'), 25);
			add_action('magazinenp_about_sidebar', array(self::$_instance, 'box_documentation'), 30);

			add_action('admin_notices', array(self::$_instance, 'admin_notice'));


			add_action('wp_ajax_magazinenp_getting_started', array(self::$_instance, 'getting_started'));

			// Tabs.
			add_action('magazinenp_about_tab_changelog', array(self::$_instance, 'tab_changelog'));

		}
		return self::$_instance;
	}


	public function getting_started()
	{
		check_ajax_referer('magazinenp_theme_starter_site_install_nonce', 'security');

		$magazinenp_all_plugins = magazinenp_get_recommanded_plugins();

		$installation_details = array(
			'total_plugins' => count($magazinenp_all_plugins),
			'plugin' => array(),
			'redirect' => admin_url('/themes.php?page=magazinenp-options')
		);
		if (class_exists('Mantrabrain_Starter_Sites')) {
			$installation_details['redirect'] = admin_url('/themes.php?page=starter-sites&browse=all');
		} else {
			$installation_details['redirect'] = admin_url('/themes.php?page=magazinenp-options');
		}

		include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		include_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		foreach ($magazinenp_all_plugins as $plugin_data) {

			$slug = isset($plugin_data['slug']) ? $plugin_data['slug'] : '';

			$installation_details['plugin'][$slug] = false;

			$plugin = $slug . '/' . $slug . '.php';

			if (current_user_can('install_plugins')) {

				if (is_plugin_active_for_network($plugin) || is_plugin_active($plugin)) {
					// Plugin is activated
					$installation_details['plugin'][$slug] = 'active';
				}

				if (file_exists(WP_PLUGIN_DIR . '/' . $slug)) {

					$plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);

					$status['plugin'] = $plugin;

					$status['pluginName'] = $plugin_data['Name'];

					if (current_user_can('activate_plugin', $plugin) && is_plugin_inactive($plugin)) {

						$result = activate_plugin($plugin);

						if (!is_wp_error($result)) {

							$installation_details['plugin'][$slug] = 'active';

						}
					} else if (is_plugin_active($plugin)) {

						$installation_details['plugin'][$slug] = 'active';
					}

				} else {

					$api = plugins_api(
						'plugin_information',
						array(
							'slug' => sanitize_key(wp_unslash($slug)),
							'fields' => array(
								'sections' => false,
							),
						)
					);

					if (!is_wp_error($api)) {

						$status['pluginName'] = $api->name;

						$skin = new WP_Ajax_Upgrader_Skin();

						$upgrader = new Plugin_Upgrader($skin);

						$result = $upgrader->install($api->download_link);

						if (!is_wp_error($result) && !is_wp_error($skin->result) && !is_null($result)) {

							$install_status = install_plugin_install_status($api);

							if (!is_wp_error($install_status)) {

								$installation_details['plugin'][$slug] = 'installed';

								if (current_user_can('activate_plugin', $install_status['file']) && is_plugin_inactive($install_status['file'])) {

									$result = activate_plugin($install_status['file']);

									if (!is_wp_error($result)) {

										$installation_details['plugin'][$slug] = 'active';
									}
								}
							}
						}
					}


				}
			}
		}

		if (
			isset($installation_details['plugin']['mantrabrain-starter-sites'])
			&&
			'active' === $installation_details['plugin']['mantrabrain-starter-sites']

		) {
			$installation_details['redirect'] = admin_url('/themes.php?page=starter-sites&browse=all');

		}

		$is_redirect = isset($_POST['redirect']) && $_POST['redirect'] == 'no' ? false : true;
		if (!$is_redirect) {
			unset ($installation_details['redirect']);
		}
		wp_send_json($installation_details);
	}


	function add_url_args($args = array())
	{
		return add_query_arg($args, self::$_instance->url);
	}

	/**
	 * Add admin notice when active theme.
	 */
	function admin_notice()
	{
		global $pagenow;

		if (is_admin() && ('themes.php' == $pagenow) && isset($_GET['activated'])) {
			?>
			<div
				class="magazinenp-notice-wrapper notice notice-info is-dismissible magazinenp-plugin-install-notice-wrap">
				<div class="magazinenp-notice">
					<div class="magazinenp-notice-content">
						<h3><?php
							echo sprintf(esc_html__('Thanks for installing %s. To fully take advantage of the best our theme can offer, click on get started ', 'magazinenp'), $this->config['name']);
							?>
						</h3>
						<?php

						$magazinenp_get_recommanded_plugins = magazinenp_get_recommanded_plugins();

						$plugin_name_text = '';

						if (count($magazinenp_get_recommanded_plugins) > 0) {

							$plugin_name_array = wp_list_pluck($magazinenp_get_recommanded_plugins, 'name');

							$plugin_name_text = count($plugin_name_array) > 0 ? join(' & ', $plugin_name_array) : '';

							$plugin_name_text .= count($plugin_name_array) > 1 ? esc_html__(' plugins', 'magazinenp') : esc_html__(' plugin', 'magazinenp');
						}

						if (!empty($plugin_name_text)) {
							?>

							<p><?php echo sprintf(esc_html__('Clicking on get started will install & activate %s.', 'magazinenp'), $plugin_name_text); ?></p>
						<?php } ?>
						<a href="#" class="button">
							<?php echo sprintf(esc_html__('Get started with %s', 'magazinenp'), $this->config['name']); ?>
						</a>
					</div>
				</div>
			</div>
			<?php
		}
	}

	function menu_tabs()
	{
		$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : '';
		$menus = array(
			'' => esc_html__('General', 'magazinenp'),
			'changelog' => esc_html__('Changelog', 'magazinenp')

		);

		echo '<ul class="tab-menu">';

		foreach ($menus as $menu_key => $title) {

			$active_class = $current_tab == $menu_key ? 'active' : '';
			echo '<li class="' . esc_attr($active_class) . '">';

			?>
			<a class="mb-about-top-link"
			   href="<?php echo esc_url($this->add_url_args(array('tab' => $menu_key))); ?>"><?php echo esc_html($title); ?></a>
			<?php

			echo '</li>';
		}
		echo '<li><a target="_blank" class="mb-about-top-link" href="https://mantrabrain.com/themes/magazinenp/?ref=magazinenppaneltablink" style="font-weight:bold;color:#000;">' . esc_html__('Learn more about MagazineNP theme &#187;', 'magazinenp') . '</a>';
		echo '</li>';

		echo '</ul>';
	}

	function add_menu()
	{
		add_theme_page(
			$this->title,
			$this->title,
			'manage_options',
			'magazinenp-options',
			array($this, 'page')
		);
	}

	/**
	 * Register scripts
	 *
	 * @param string $id
	 */
	function scripts($id)
	{
		if (('appearance_page_magazinenp-options' != $id && 'themes.php' != $id) && $id != 'toplevel_page_magazinenp-options') {

			return;
		}

		wp_enqueue_style('magazinenp-admin-about', esc_url(get_template_directory_uri()) . '/core/info/assets/css/about.css', false, MAGAZINENP_THEME_VERSION);
		wp_register_script('magazinenp-admin-about-js', esc_url(get_template_directory_uri()) . '/core/info/assets/js/about.js', array('jquery'), MAGAZINENP_THEME_VERSION);
		$translation = array(
			'button_text' => esc_html__('Processing...', 'magazinenp'),
			'nonce' => wp_create_nonce('magazinenp_theme_starter_site_install_nonce'),
			'admin_url' => admin_url(),
			'starter_site_install_action' => 'magazinenp_getting_started',
			'redirect' => admin_url('/themes.php?page=magazinenp-options')
		);
		wp_localize_script('magazinenp-admin-about-js', 'magazinenp_about_obj', $translation);

		wp_enqueue_media();
		wp_enqueue_script('magazinenp-admin-about-js');
		if ('themes' != $id) {
			wp_enqueue_style('plugin-install');
			wp_enqueue_script('plugin-install');
			wp_enqueue_script('updates');
			add_thickbox();
		}
	}

	function setup()
	{
		$theme = wp_get_theme();
		if (is_child_theme()) {
			$theme = $theme->parent();
		}
		$this->config = array(
			'name' => $theme->get('Name'),
			'theme_uri' => $theme->get('ThemeURI'),
			'desc' => $theme->get('Description'),
			'author' => $theme->get('Author'),
			'author_uri' => $theme->get('AuthorURI'),
			'version' => $theme->get('Version'),
		);

		$this->current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : ''; // phpcs:ignore
	}

	function page()
	{
		$this->setup();
		$this->page_header();
		echo '<div class="wrap">';
		$cb = apply_filters('magazinenp_about_content_cb', false);
		if (!is_callable($cb)) {
			$cb = array($this, 'page_inner');
		}

		if (is_callable($cb)) {
			call_user_func_array($cb, array($this));
		}

		echo '</div>';
	}

	public function page_header()
	{
		?>
		<div class="mb-about-header">
			<div class="mb-about-row">
				<div class="mb-about-header-inner">
					<h1><?php echo esc_html__('MagazineNP', 'magazinenp'); ?></h1>
					<span class="mb-about-version"><?php echo esc_html($this->config['version']); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	function tab_changelog()
	{
		// A file bundled with the theme: read it directly. WP_Filesystem() can need FTP
		// credentials on some hosts and then leaves $wp_filesystem unset.
		$file = get_template_directory() . '/changelog.txt';
		$file_contents = '';
		if (is_readable($file)) {
			$file_contents = (string) file_get_contents($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		}

		?>

		<?php
		do_action('magazinenp_about_changelog_before');
		?>
		<div class="mb-about-box theme-changelog">
			<div class="mb-about-box-top"><?php _e('Changelog', 'magazinenp'); ?></div>
			<div class="mb-about-box-content">
				<pre
					style="width: 100%; max-height: 60vh; overflow: auto"><?php echo esc_textarea($file_contents); ?></pre>
			</div>
		</div>
		<?php
		do_action('magazinenp_about_changelog_after');
	}


	function box_links()
	{
		$url = admin_url('customize.php');

		$links = array(
			array(
				'label' => esc_html__('Logo & Site Identity', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'title_tagline')), $url),
				'icon' => 'dashicons dashicons-format-image'
			),
			array(
				'label' => esc_html__('Global Layouts', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_theme_base_layouts')), $url),
				'icon' => 'dashicons dashicons-admin-site'
			),
			array(
				'label' => esc_html__('Theme Style Home', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'static_front_page')), $url),
				'icon' => 'dashicons dashicons-admin-home'
			),
			array(
				'label' => esc_html__('Feature Slider/Banner', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_banner_options')), $url),
				'icon' => 'dashicons dashicons-admin-settings'
			),
			array(
				'label' => esc_html__('Title Layouts', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_theme_base_title_option')), $url),
				'icon' => 'dashicons dashicons-images-alt2'
			),
			array(
				'label' => esc_html__('Global Colors', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'colors')), $url),
				'icon' => 'dashicons dashicons-edit'
			),
			array(
				'label' => esc_html__('Top Bar', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_top_header_options')), $url),
				'icon' => 'dashicons dashicons-editor-kitchensink'
			),
			array(
				'label' => esc_html__('Mid Bar', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_mid_header_options')), $url),
				'icon' => 'dashicons dashicons-editor-kitchensink'
			),
			array(
				'label' => esc_html__('Main Header', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_bottom_header_options')), $url),
				'icon' => 'dashicons dashicons-editor-kitchensink'
			),
			array(
				'label' => esc_html__('Blog/Archive', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_blog_archive_options')), $url),
				'icon' => 'dashicons dashicons-media-archive'
			),
			array(
				'label' => esc_html__('Single Post', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_single_post_options')), $url),
				'icon' => 'dashicons dashicons-media-default'
			),
			array(
				'label' => esc_html__('Single Page', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_single_page_options')), $url),
				'icon' => 'dashicons dashicons-media-text'
			),
			array(
				'label' => esc_html__('Sidebar', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_theme_base_sidebar')), $url),
				'icon' => 'dashicons dashicons-controls-pause'
			),
			array(
				'label' => esc_html__('Footer', 'magazinenp'),
				'url' => add_query_arg(array('autofocus' => array('section' => 'magazinenp_section_footer_options')), $url),
				'icon' => 'dashicons dashicons-minus'
			),
		);

		$links = apply_filters('magazinenp_about_links', $links);
		?>
		<div class="mb-about-box">
			<div class="mb-about-box-top">
				<span class="dashicons dashicons-admin-links"></span>
				<?php _e('Links to Customizer Settings', 'magazinenp'); ?></div>
			<div class="mb-about-box-content">
				<ul class="mb-about-list-flex">
					<?php foreach ($links as $l) {
						$icon = isset($l['icon']) ? $l['icon'] : '';
						?>
						<li class="">
							<?php if (!empty($icon)) { ?>
								<span class="<?php echo esc_attr($icon); ?>"></span>
							<?php } ?>
							<a class="mb-about-quick-setting-link" href="<?php echo esc_url($l['url']); ?>"
							   target="_blank"><?php echo esc_html($l['label']); ?></a>
						</li>
					<?php } ?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * Block patterns, page templates and template parts: where to find them.
	 */
	function box_build()
	{
		$wp_version = get_bloginfo('version');
		$items      = array();
		if (version_compare($wp_version, '6.3', '>=')) {
			$items[] = array(
				'name' => esc_html__('Block patterns', 'magazinenp'),
				'desc' => esc_html__('Ready-made sections and three full homepages. In the block editor, click + and open Patterns, then MagazineNP.', 'magazinenp'),
				'url'  => admin_url('post-new.php?post_type=page'),
				'link' => esc_html__('New page', 'magazinenp'),
			);
		}
		$items[] = array(
			'name' => esc_html__('Page templates', 'magazinenp'),
			'desc' => esc_html__('"Page Builder (Full Width)" shows only the content between the header and footer. "Page Builder (Canvas)" is a blank page with no header or footer. Pick one under Page → Template.', 'magazinenp'),
		);
		if (version_compare($wp_version, '6.3', '>=') && current_theme_supports('block-template-parts')) {
			$items[] = array(
				'name' => esc_html__('Header and footer in the Site Editor', 'magazinenp'),
				'desc' => esc_html__('Optional. The theme keeps its own header and footer until you save one in the Site Editor.', 'magazinenp'),
				'url'  => admin_url('site-editor.php?postType=wp_template_part'),
				'link' => esc_html__('Open the Site Editor', 'magazinenp'),
			);
		}
		$items[] = array(
			'name' => esc_html__('Elementor', 'magazinenp'),
			'desc' => esc_html__('Works with Elementor pages. Header, footer, single and archive templates from the Elementor Pro Theme Builder replace the theme\'s own.', 'magazinenp'),
		);
		$items = apply_filters('magazinenp_about_build_items', $items);
		?>
		<div class="mb-about-box">
			<div class="mb-about-box-top">
				<span class="dashicons dashicons-layout"></span>
				<?php esc_html_e('Build with blocks and page builders', 'magazinenp'); ?></div>
			<div class="mb-about-box-content mb-about-modules">
				<?php foreach ($items as $item) { ?>
					<div class="mb-about-module-item">
						<div class="mb-about-module-info">
							<div class="mb-about-module-name"><?php echo esc_html($item['name']); ?></div>
							<div class="mb-about-module-desc"><?php echo esc_html($item['desc']); ?></div>
							<?php if (!empty($item['url'])) { ?>
								<a class="mb-about-module-link" href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['link']); ?> &rarr;</a>
							<?php } ?>
						</div>
					</div>
				<?php } ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Display community info
	 */
	function box_community()
	{
		?>
		<div class="mb-about-box">
			<div class="mb-about-box-top">
				<span class="dashicons dashicons-facebook-alt"></span>
				<?php _e('Join Mantra Brain Community!', 'magazinenp'); ?></div>
			<div class="mb-about-box-content">
				<p><?php _e('Join our facebook community group so that you can post question and help each other.', 'magazinenp'); ?></p>
				<a target="_blank"
				   href="https://www.facebook.com/groups/mantrabraincommunity/"><?php _e('Join our facebook community group', 'magazinenp'); ?>
					&#187;</a>
			</div>
		</div>
		<?php
	}

	function box_documentation()
	{
		?>
		<div class="mb-about-box">
			<div class="mb-about-box-top">
				<span class="dashicons dashicons-edit"></span>
				<?php _e('MagazineNP Documentation', 'magazinenp'); ?></div>
			<div class="mb-about-box-content">
				<p><?php _e('MagazineNP theme documentations and tutorial.', 'magazinenp'); ?></p>
				<a target="_blank"
				   href="https://docs.mantrabrain.com/magazinenp-wordpress-theme/?ref=magazinenpthemepaneldocs"><?php _e('MagazineNP Documentation', 'magazinenp'); ?>
					&#187;</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Display recommend plugins
	 */
	function box_plugins()
	{

		?>
		<div class="mb-about-box box-plugins">
			<div class="mb-about-box-top">
				<span class="dashicons dashicons-admin-customizer"></span>
				<?php _e('Demo Import', 'magazinenp'); ?></div>

			<div class="mb-about-box-content">
				<p><?php _e('<strong>Mantra Brain Starter Sites</strong> is free WordPress plugin from which you can import ready made site within few clicks.', 'magazinenp'); ?></p>
				<?php

				$plugin_slug = 'mantrabrain-starter-sites';
				$plugin_info = array(
					'name' => 'mantrabrain-starter-sites',
					'active_filename' => 'mantrabrain-starter-sites/mantrabrain-starter-sites.php',
				);

				$plugin_info = wp_parse_args(
					$plugin_info,
					array(
						'name' => '',
						'active_filename' => '',
					)
				);
				$status = is_dir(WP_PLUGIN_DIR . '/' . $plugin_slug);
				$button_class = 'install-now';
				if ($plugin_info['active_filename']) {
					$active_file_name = $plugin_info['active_filename'];
				} else {
					$active_file_name = $plugin_slug . '/' . $plugin_slug . '.php';
				}


				if (class_exists('Mantrabrain_Starter_Sites')) {

					$view_site_txt = esc_html__('View Site Library / Install Demo', 'magazinenp');
					$sites_url = add_query_arg(
						array(
							'page' => 'starter-sites',
						),
						admin_url('themes.php')
					);

				} else {

					$view_site_txt = esc_html__('Go to MagazineNP Options', 'magazinenp');
					$sites_url = add_query_arg(
						array(
							'page' => 'magazinenp-options',
						),
						admin_url('admin.php')
					);
				}

				if (!is_plugin_active($active_file_name)) {
					$button_txt = esc_html__('Install Importer Plugin', 'magazinenp');
					if (!$status) {
						$install_url = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'install-plugin',
									'plugin' => $plugin_slug,
								),
								network_admin_url('update.php')
							),
							'install-plugin_' . $plugin_slug
						);

					} else {
						$install_url = add_query_arg(
							array(
								'action' => 'active',
								'plugin' => ($active_file_name),
								'plugin_status' => 'all',
								'paged' => '1',
								'_wpnonce' => wp_create_nonce('activate-plugin_' . $active_file_name),
							),
							network_admin_url('plugins.php')
						);
						$button_class = 'activate-now button-primary';
						$button_txt = esc_html__('Active Now', 'magazinenp');
					}

					$detail_link = add_query_arg(
						array(
							'tab' => 'plugin-information',
							'plugin' => $plugin_slug,
							'TB_iframe' => 'true',
							'width' => '772',
							'height' => '349',

						),
						network_admin_url('plugin-install.php')
					);

					echo '<div class="rcp" data-sites-url="' . esc_url($sites_url) . '" data-view-site-text="' . esc_attr($view_site_txt) . '">';
					echo '<p class="action-btn plugin-card-' . esc_attr($plugin_slug) . '"><a href="' . esc_url($install_url) . '" data-slug="' . esc_attr($plugin_slug) . '" class="' . esc_attr($button_class) . '">' . $button_txt . '</a></p>'; // WPCS: XSS OK.
					echo '<a class="plugin-detail thickbox open-plugin-details-modal" href="' . esc_url($detail_link) . '">' . esc_html__('Details', 'magazinenp') . '</a>';
					echo '</div>';
				} else {
					echo '<div class="rcp" data-sites-url="' . esc_url($sites_url) . '" data-view-site-text="' . esc_attr($view_site_txt) . '">';
					echo '<p ><a href="' . esc_url($sites_url) . '" data-slug="' . esc_attr($plugin_slug) . '" class="view-site-library">' . $view_site_txt . '</a></p>'; // // WPCS: XSS OK.
					echo '</div>';
				}

				?>

			</div>
		</div>
		<?php
	}

	function get_plugin_file($plugin_slug)
	{
		$installed_plugins = get_plugins();
		foreach ((array)$installed_plugins as $plugin_file => $info) {
			if (strpos($plugin_file, $plugin_slug . '/') === 0) {
				return $plugin_file;
			}
		}
		return false;
	}

	function get_first_tag($content)
	{
		$content = wp_kses(
			$content,
			array(
				'a' => array(
					'href' => array(),
					'title' => array(),
				),
				'br' => array(),
				'p' => array(),
				'em' => array(),
				'strong' => array(),
			)
		);
		$content = substr($content, 0, strpos($content, '</p>') + 4);
		return $content;
	}


	function premium_features()
	{

		$modules = array(

			array(
				'name' => esc_html__('14 magazine modules', 'magazinenp'),
				'desc' => esc_html__('Post grids and lists, hero, mosaic, slider, news ticker, breaking news, category tabs and boxes, trending, video gallery, authors, ads and newsletter. Each works as a block, in Elementor and as a shortcode.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Dark mode, reading progress and view counts', 'magazinenp'),
				'desc' => esc_html__('A dark mode switch for visitors, a reading progress bar, and "most viewed" posts.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Ad slots and sponsored posts', 'magazinenp'),
				'desc' => esc_html__('Ads in the header, inside articles and above the footer; a sponsored label and rel="sponsored" links.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Advanced Typography Customization', 'magazinenp'),
				'desc' => esc_html__('Gives you creative control on typography for whole website.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Advanced Color Customization', 'magazinenp'),
				'desc' => esc_html__('Advance color customization options.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Advanced Breadcrumb', 'magazinenp'),
				'desc' => esc_html__('Change breadcrumb background image etc.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Mid Bar Layout ( Header Layout )', 'magazinenp'),
				'desc' => esc_html__('Different type of header', 'magazinenp'),
				'url' => '',
			), array(
				'name' => esc_html__('Archive Page Layout', 'magazinenp'),
				'desc' => esc_html__('Layout for archive page.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Advanced Post Widget ( Post Master Widget)', 'magazinenp'),
				'desc' => esc_html__('Most Advance Post Widget', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Two full width sidebars', 'magazinenp'),
				'desc' => esc_html__('Full width sidebars before and after home page content area.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Footer Credit Link', 'magazinenp'),
				'desc' => esc_html__('You can change or remove footer credit link.', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Footer Widget Area Column', 'magazinenp'),
				'desc' => esc_html__('You can customize footer widget area column', 'magazinenp'),
				'url' => '',
			),
			array(
				'name' => esc_html__('Premium Support', 'magazinenp'),
				'desc' => esc_html__('Premium support', 'magazinenp'),
				'url' => '',
			)

		);

		?>
		<div class="mb-about-box pro">
			<div class="mb-about-box-top"><span
					class="dashicons dashicons-admin-plugins"></span> <?php _e('MagazineNP Pro', 'magazinenp'); ?>
				<?php
				if (!class_exists('MagazineNP_Pro')) {
					?>
					<a class="mb-about-upgrade" target="_blank"
					   href="https://mantrabrain.com/themes/magazinenp-pro/?ref=themepanel-upgradenow">
						<?php _e('Upgrade Now &rarr;', 'magazinenp'); ?>
					</a>
				<?php } else { ?>
					<span class="mb-about-upgrade mb-about-pro-active"><?php esc_html_e('Active', 'magazinenp'); ?></span>
				<?php } ?>
			</div>
			<div class="mb-about-box-content mb-about-modules">
				<?php if (class_exists('MagazineNP_Pro') && class_exists('MagazineNP_Pro_Features')) { ?>
					<div class="mb-about-module-item mb-about-pro-links">
						<div class="mb-about-module-info">
							<div class="mb-about-module-desc"><?php esc_html_e('Thank you for using MagazineNP Pro. Switch on its site features in the Customizer; find the modules in the block inserter (also in block-based widget areas) and in the Elementor panel.', 'magazinenp'); ?></div>
							<a class="mb-about-module-link" href="<?php echo esc_url(add_query_arg(array('autofocus' => array('panel' => 'magazinenp_pro_features')), admin_url('customize.php'))); ?>"><?php esc_html_e('Pro features in the Customizer', 'magazinenp'); ?> &rarr;</a>
						</div>
					</div>
				<?php } ?>
				<?php foreach ($modules as $m) { ?>
					<div
						class="mb-about-module-item <?php echo isset($m['sub']) && $m['sub'] ? 'mb-about-sub-module' : ''; ?>">
						<div class="mb-about-module-info">
							<div class="mb-about-module-name"><?php echo esc_html($m['name']); ?></div>
							<?php if (isset($m['desc'])) { ?>
								<div class="mb-about-module-desc"><?php echo esc_html($m['desc']); ?></div>
							<?php } ?>
						</div>
					</div>
				<?php } ?>
			</div>
		</div>
		<?php
	}

	private function page_inner()
	{
		?>
		<div id="plugin-filter" class="mb-about-row metabox-holder">
			<hr class="wp-header-end">
			<?php

			do_action('magazinenp_about_start', $this);

			?>
			<div class="mb-about-menu-tabs">
				<div class="mb-about-box">
					<?php do_action('magazinenp_about_menu_tabs', $this); ?>
				</div>
			</div>
			<?php
			if ($this->current_tab && has_action('magazinenp_about_tab_' . $this->current_tab)) {
				do_action('magazinenp_about_tab_' . $this->current_tab, $this);
			} else {
				?>
				<div class="mb-about-main">
					<?php do_action('magazinenp_about_main', $this); ?>
				</div>
				<div class="mb-about-sidebar">
					<?php do_action('magazinenp_about_sidebar', $this); ?>
				</div>
				<?php
			}

			do_action('magazinenp_about_end', $this);

			?>
		</div>
		<?php
	}

}

MagazineNP_About::get_instance();


