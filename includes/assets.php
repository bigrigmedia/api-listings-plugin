<?php
/**
 * Assets
 *
 * Frontend, block editor and admin script/style enqueueing, plus dequeueing
 * of the theme scripts this plugin replaces.
 *
 * @package ListingsAPI
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Assets {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        if (is_admin()) {
            add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        }

        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'), 110);
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_assets'));

        // Dequeue conflicting scripts - Use large number to ensure it runs last
        add_action('wp_enqueue_scripts', array($this, 'dequeue_conflicting_scripts'), 200);
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        // Hook suffixes under a custom menu are "toplevel_page_{slug}" or
        // "{sanitized menu title}_page_{slug}", so match on the slug.
        $allowed_pages = array(
            SettingsFields::MENU_SLUG,
            'brm-api-listings-contact-form',
            'brm-api-listings-tour-form',
            'brm-api-listings-landing-form',
        );
        $page = preg_replace('/^.*_page_/', '', (string) $hook);
        if (!in_array($page, $allowed_pages, true)) {
            return;
        }
        
        // Enqueue WordPress media uploader
        wp_enqueue_media();
        
        wp_enqueue_style(
            'brm-api-listings-plugin-admin',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION
        );
        
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script(
            'brm-api-listings-plugin-admin',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-color-picker'),
            BRM_API_LISTINGS_PLUGIN_VERSION,
            true
        );
        
        // Localize script for AJAX
        wp_localize_script('brm-api-listings-plugin-admin', 'brm_api_listings_plugin_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('brm_api_listings_plugin_nonce')
        ));
    }

    /**
     * Dequeue conflicting scripts
     */
    public function dequeue_conflicting_scripts() {
        //Dequeue the Sage Unit API scripts to prevent conflicts
        wp_dequeue_script('sage/unit-api.js');
        wp_dequeue_script('sage/unit-api-owner.js');
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        wp_enqueue_style(
            'brm-api-listings-plugin-frontend',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'dist/index.scss.css',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION
        );

        wp_enqueue_style(
            'brm-api-listings-plugin-print',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/css/print.css',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION
        );

        //Enqueue shame.scss to quickly fix style issues with the plugin
        wp_enqueue_style(
            'brm-api-listings-plugin-shame',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/css/shame.css',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION
        );

        //Enqueue Slick slider from CDN
        wp_enqueue_style(
            'slick-slider',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css',
            array(),
            '1.8.1'
        );

        wp_enqueue_script(
            'slick-slider',
            'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js',
            array('jquery'),
            '1.8.1',
            true
        );

        //Enqueue fancybox from CDN
        wp_enqueue_style(
            'fancybox',
            'https://cdn.jsdelivr.net/npm/@fancyapps/ui@6.0/dist/fancybox/fancybox.css',
            array(),
            '6.0'
        );

        wp_enqueue_script(
            'fancybox',
            'https://cdn.jsdelivr.net/npm/@fancyapps/ui@6.0/dist/fancybox/fancybox.umd.js',
            array('jquery'),
            '6.0',
            true
        );
        
        wp_enqueue_script(
            'brm-api-listings-plugin-frontend',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery', 'slick-slider'),
            BRM_API_LISTINGS_PLUGIN_VERSION,
            true
        );

        wp_enqueue_script(
            'brm-api-listings-plugin-form-util',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/js/form-util.js',
            array('jquery'),
            BRM_API_LISTINGS_PLUGIN_VERSION,
            true
        );

        $newsletter_form_data = array(
            'logo_url' => wp_get_attachment_image_url(get_option('api_listings_branding_image'), 'full'),
        );

        wp_localize_script('brm-api-listings-plugin-form-util', 'newsletter_form_data', $newsletter_form_data);

        wp_enqueue_script(
            'brm-api-listings-plugin-attribution-tracking',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/js/attribution-tracking-plugin.js',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION,
            true
        );

        wp_enqueue_script(
            'brm-api-listings-plugin-shortcode',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/js/shortcode.js',
            array('jquery'),
            BRM_API_LISTINGS_PLUGIN_VERSION,
            true
        );

        wp_localize_script('brm-api-listings-plugin-shortcode', 'api_listings_plugin_settings', array(
            'property_id' => get_option('api_listings_property_id', '')
        ));
    }

    /**
     * Enqueue plugin styles inside the block editor so ACF block previews render correctly.
     */
    public function enqueue_block_editor_assets() {
        wp_enqueue_style(
            'brm-api-listings-plugin-editor',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'dist/index.scss.css',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION
        );

        //Enqueue shame.scss to quickly fix style issues with the plugin
        wp_enqueue_style(
            'brm-api-listings-plugin-shame',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/css/shame.css',
            array(),
            BRM_API_LISTINGS_PLUGIN_VERSION
        );
    }
}

Assets::get_instance();
