<?php
/**
 * Plugin Name: The Legacy Plugin
 * Plugin URI: https://www.getindio.com/
 * Description: Adds various functionality to site that is needed by Legacy Communities.
 * Version: 2.76
 * Author: Adrian Figueroa
 * Author URI: https://www.getindio.com
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BRM_API_LISTINGS_PLUGIN_VERSION', '2.76');
define('BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BRM_API_LISTINGS_PLUGIN_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BRM_API_LISTINGS_PLUGIN_PLUGIN_FILE', __FILE__);


// Include the updater class
// Temporarily disabled due to issues with site performance
//require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/updater.php';

// Include the logger class
require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/logger.php';

/**
 * Main Plugin Class
 *
 * Handles activation/deactivation and loads each feature module from includes/.
 * Every module is a self-bootstrapping singleton that registers its own hooks.
 */
class BrmApiListingsPlugin {

    /**
     * Feature modules, in load order. Order matters for the Settings menu:
     * pages appear in the order their modules register them.
     */
    const MODULES = array(
        'settings-fields.php', // Shared settings field/page helpers
        'assets.php',          // Frontend, editor and admin asset enqueueing
        'image-proxy.php',     // Same-origin image proxy REST route for the PDF export
        'listings.php',        // Main settings page, listing cards + details shortcodes, page template
        'lead-forms.php',      // Contact / tour / landing form shortcodes + their settings pages
        'blocks.php',          // ACF blocks, block category and allowed block types
    );

    /**
     * Modules loaded on plugins_loaded rather than immediately. The Markup API has
     * always loaded here, which places its Settings menu item after other plugins'.
     */
    const LATE_MODULES = array(
        'markup-api.php',      // Markup API endpoint (parent site) + markup shortcodes (child sites)
    );

    /**
     * Plugin instance
     */
    private static $instance = null;

    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // Plugin activation and deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        foreach (self::MODULES as $module) {
            require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/' . $module;
        }

        add_action('plugins_loaded', array($this, 'load_late_modules'));
    }

    /**
     * Load modules that must wait for other plugins.
     */
    public function load_late_modules() {
        foreach (self::LATE_MODULES as $module) {
            require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/' . $module;
        }
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        add_option('brm_api_listings_plugin_version', BRM_API_LISTINGS_PLUGIN_VERSION);

        // Flush rewrite rules if needed
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
        flush_rewrite_rules();
    }
}

// Initialize the plugin
BrmApiListingsPlugin::get_instance();

// Initialize the updater
//Updater::get_instance();

/**
 * Helper function to get plugin instance
 */
function get_api_listings_plugin() {
    return BrmApiListingsPlugin::get_instance();
}
