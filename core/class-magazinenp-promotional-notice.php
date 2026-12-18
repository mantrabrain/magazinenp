<?php

/**
 * MagazineNP Promotional Notice Class
 * 
 * Handles promotional notices for MagazineNP Pro upgrade
 *
 * @package MagazineNP
 * @since 1.0.0
 */

if (!class_exists('MagazineNP_Promotional_Notice')) {

    class MagazineNP_Promotional_Notice
    {
        /**
         * Single instance of the class
         *
         * @var MagazineNP_Promotional_Notice
         */
        private static $instance = null;

        /**
         * Get single instance of the class
         *
         * @return MagazineNP_Promotional_Notice
         */
        public static function get_instance()
        {
            if (is_null(self::$instance)) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        /**
         * Constructor
         */
        public function __construct()
        {
            $this->hooks();
        }

        /**
         * Initialize hooks
         */
        public function hooks()
        {
            // Promotional notice hooks
            add_action('admin_notices', array($this, 'show_promotional_notice'));
            add_action('wp_ajax_magazinenp_dismiss_promo', array($this, 'dismiss_promotional_notice'));
            add_action('admin_enqueue_scripts', array($this, 'enqueue_promotional_scripts'));
        }

        /**
         * Check if promotional notice should be displayed.
         *
         * Any earlier dismissal (the old "temporary" one included) now hides the notice for good,
         * as WordPress.org requires notices to be one-time or permanently dismissible.
         */
        private function should_show_promotional_notice()
        {
            // Only people who manage the theme see it.
            if (!current_user_can('edit_theme_options')) {
                return false;
            }

            // Don't show if MagazineNP Pro is already active
            if (class_exists('MagazineNP_Pro')) {
                return false;
            }

            $dismissed_data = get_option('magazinenp_promo_dismissed', array());

            return empty($dismissed_data);
        }

        /**
         * Display promotional notice, in the standard WordPress notice style.
         */
        public function show_promotional_notice()
        {
            if (!$this->should_show_promotional_notice()) {
                return;
            }
            ?>
            <div id="magazinenp-promotional-notice" class="notice notice-info is-dismissible">
                <p>
                    <strong><?php esc_html_e('MagazineNP Pro', 'magazinenp'); ?></strong>
                    &mdash;
                    <?php esc_html_e('Get advanced typography, colors, layout options and premium widgets for your magazine.', 'magazinenp'); ?>
                </p>
                <p>
                    <a href="<?php echo esc_url('https://mantrabrain.com/themes/magazinenp-pro/'); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Learn about MagazineNP Pro', 'magazinenp'); ?></a>
                    <button type="button" class="button-link magazinenp-dismiss-permanent"><?php esc_html_e('Dismiss', 'magazinenp'); ?></button>
                </p>
            </div>
            <?php
        }

        /**
         * Handle AJAX dismissal of promotional notice. Dismissal is always permanent.
         */
        public function dismiss_promotional_notice()
        {
            check_ajax_referer('magazinenp_promo_nonce', 'nonce');

            if (!current_user_can('edit_theme_options')) {
                wp_send_json_error(null, 403);
            }

            update_option('magazinenp_promo_dismissed', array(
                'permanent' => true,
                'dismissed_time' => current_time('timestamp')
            ));
            wp_send_json_success();
        }

        /**
         * Enqueue promotional notice scripts, only where the notice is shown.
         */
        public function enqueue_promotional_scripts($hook)
        {
            if (!$this->should_show_promotional_notice()) {
                return;
            }

            wp_enqueue_script('jquery');
            wp_add_inline_script('jquery', '
                jQuery(function($) {
                    function magazinenpDismissPromo() {
                        $.post(ajaxurl, {
                            action: "magazinenp_dismiss_promo",
                            nonce: "' . esc_js(wp_create_nonce('magazinenp_promo_nonce')) . '"
                        });
                    }
                    // Core\'s own dismiss (X) button and our Dismiss link both dismiss for good.
                    $(document).on("click", "#magazinenp-promotional-notice .notice-dismiss", magazinenpDismissPromo);
                    $(document).on("click", "#magazinenp-promotional-notice .magazinenp-dismiss-permanent", function(e) {
                        e.preventDefault();
                        magazinenpDismissPromo();
                        $("#magazinenp-promotional-notice").fadeOut(200, function() { $(this).remove(); });
                    });
                });
            ');
        }
    }
}

// Initialize the promotional notice class
MagazineNP_Promotional_Notice::get_instance();
