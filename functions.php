<?php
/**
 * Plugin Name: Legacy Listings API
 * Plugin URI: https://www.getindio.com/
 * Description: Adds shortcodes for displaying home listings from the Legacy listings API.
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
 */
class BrmApiListingsPlugin {
    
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
        $this->init_hooks();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Plugin activation and deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Initialize plugin
        add_action('plugins_loaded', array($this, 'init'));
        
        // Admin hooks
        if (is_admin()) {
            add_action('admin_menu', array($this, 'add_admin_menu'));
            add_action('admin_init', array($this, 'admin_init'));
            add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        }
        
        // Frontend hooks
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'), 110);
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_assets'));
        add_action('init', array($this, 'register_shortcodes'));

        // Dequeue conflicting scripts - Use large number to ensure it runs last
        add_action('wp_enqueue_scripts', array($this, 'dequeue_conflicting_scripts'), 200);

        // Same-origin image proxy for the Home Listing PDF export (listing photos are
        // served by the Legacy parent site without CORS headers).
        add_action('rest_api_init', array($this, 'register_image_proxy_route'));

        // Add page templates
        add_filter('theme_page_templates', array($this, 'register_page_templates'));
        add_filter('template_include', array($this, 'add_page_template'));


        // Register block categories
        add_filter('block_categories_all', array($this, 'register_block_categories'), 10, 2);

        // Set allowed block types
        add_filter('allowed_block_types', array($this, 'set_allowed_block_types'), 20, 2);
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
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize components
        $this->load_dependencies();
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Include additional files - here
        require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/blocks/listings-intro-dual-cta/block.php';
        require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/blocks/faq-accordion/block.php';
        require_once BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'includes/markup-api.php';
    }

    /**
     * Register block categories
     */
    public function register_block_categories($categories) {
        return array_merge(
            $categories,
            [
                [
                    'slug'  => 'brm-api-listings',
                    'title' => 'BRM API Listings',
                ],
            ]
        );
    }

    /**
     * Set allowed block types
     */
    public function set_allowed_block_types($allowed_blocks) {
        // If all blocks are allowed (true), keep it that way
        if ($allowed_blocks === true) {
            return true;
        }
        
        // If it's an array, add your block to it
        if (is_array($allowed_blocks)) {
            //Keep existing blocks but add our new block
            //$allowed_blocks[] = 'acf/example-block';
            $allowed_blocks[] = 'acf/listings-intro-dual-cta';
            $allowed_blocks[] = 'acf/faq-accordion';
        }
        
        return $allowed_blocks;
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_options_page(
            'API Listings Settings',
            'API Listings',
            'manage_options',
            'brm-api-listings',
            array($this, 'listing_module_page')
        );

        add_options_page(
            'API Listings Contact Form',
            'API Listings Contact Form',
            'manage_options',
            'brm-api-listings-contact-form',
            array($this, 'listing_contact_form_page')
        );

        add_options_page(
            'API Listings Tour Form',
            'API Listings Tour Form',
            'manage_options',
            'brm-api-listings-tour-form',
            array($this, 'listing_tour_form_page')
        );

        add_options_page(
            'API Listings Landing Page Form',
            'API Listings Landing Page Form',
            'manage_options',
            'brm-api-listings-landing-form',
            array($this, 'listing_landing_form_page')
        );
    }
    
    /**
     * Admin page callback
     */
    public function listing_module_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('api_listings_plugin_settings');
                do_settings_sections('api_listings_plugin_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Contact form page callback
     */
    public function listing_contact_form_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('api_listings_contact_form_settings');
                do_settings_sections('api_listings_contact_form_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Tour form page callback
     */
    public function listing_tour_form_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('api_listings_tour_form_settings');
                do_settings_sections('api_listings_tour_form_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Landing page form page callback
     */
    public function listing_landing_form_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('api_listings_landing_form_settings');
                do_settings_sections('api_listings_landing_form_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Initialize admin settings
     */
    public function admin_init() {
        add_settings_section(
            'api_listings_settings_section',
            'Plugin Settings',
            array($this, 'settings_section_callback'),
            'api_listings_plugin_settings'
        );

        //Settings for the property ID
        register_setting('api_listings_plugin_settings', 'api_listings_property_id');
        
        add_settings_field(
            'api_listings_property_id_field',
            'Property ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_property_id',
                'default' => ''
            )
        );

        //Settings for the default listing image
        register_setting('api_listings_plugin_settings', 'api_listings_branding_image');

        add_settings_field(
            'api_listings_branding_image_field',
            'Branding Image',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'image',
                'option_name' => 'api_listings_branding_image',
                'default' => ''
            )
        );

        //Settings for the card color
        register_setting('api_listings_plugin_settings', 'api_listings_card_color');

        add_settings_field(
            'api_listings_card_color_field',
            'Listing Card Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_card_color',
                'default' => '#26bbe0'
            )
        );

        //Settings for the button color
        register_setting('api_listings_plugin_settings', 'api_listings_button_color');

        add_settings_field(
            'api_listings_button_color_field',
            'Listing Card Button Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_button_color',
                'default' => '#287092'
            )
        );

        //Settings for the button text color
        register_setting('api_listings_plugin_settings', 'api_listings_button_text_color');

        add_settings_field(
            'api_listings_button_text_color_field',
            'Listing Card Button Text Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_button_text_color',
                'default' => '#ffffff'
            )
        );

        //Settings for the card text color
        register_setting('api_listings_plugin_settings', 'api_listings_card_text_white');

        add_settings_field(
            'api_listings_card_text_white_field',
            'White Text On Card',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'checkbox',
                'option_name' => 'api_listings_card_text_white',
                'default' => false
            )
        );


        //Settings for card drop shadow effect
        register_setting('api_listings_plugin_settings', 'api_listings_card_drop_shadow');

        add_settings_field(
            'api_listings_card_drop_shadow_field',
            'Card Drop Shadow Effect',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'checkbox',
                'option_name' => 'api_listings_card_drop_shadow',
                'default' => false
            )
        );

        //Settings for single listing page contact form background color
        register_setting('api_listings_plugin_settings', 'api_listings_contact_form_color');

        add_settings_field(
            'api_listings_contact_form_color_field',
            'Contact Form Background Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_contact_form_color',
                'default' => '#8c9d66'
            )
        );

        //Settings for single listing page contact form button color
        register_setting('api_listings_plugin_settings', 'api_listings_contact_form_button_color');

        add_settings_field(
            'api_listings_contact_form_button_color_field',
            'Contact Form Button Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_contact_form_button_color',
                'default' => '#8c9d66'
            )
        );

        //Settings for single listing page contact form button text color
        register_setting('api_listings_plugin_settings', 'api_listings_contact_form_button_text_color');

        add_settings_field(
            'api_listings_contact_form_button_text_color_field',
            'Contact Form Button Text Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_contact_form_button_text_color',
                'default' => '#ffffff'
            )
        );


        //Setting for the form text color
        register_setting('api_listings_plugin_settings', 'api_listings_contact_form_text_white');

        add_settings_field(
            'api_listings_contact_form_text_white_field',
            'White Text On Contact Form',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'checkbox',
                'option_name' => 'api_listings_contact_form_text_white',
                'default' => false
            )
        );

        //Setting for the form action
        register_setting('api_listings_plugin_settings', 'api_listings_contact_form_action');

        add_settings_field(
            'api_listings_contact_form_action_field',
            'Contact Form Action',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_contact_form_action',
                'default' => ''
            )
        );

        //Setting for the contact method field ID
        register_setting('api_listings_plugin_settings', 'api_listings_contact_method_field_id');

        add_settings_field(
            'api_listings_contact_method_field_id_field',
            'Contact Method Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_contact_method_field_id',
                'default' => ''
            )
        );

        //Setting for the move in date field ID
        register_setting('api_listings_plugin_settings', 'api_listings_move_in_date_field_id');

        add_settings_field(
            'api_listings_move_in_date_field_id_field',
            'Move In Date Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_move_in_date_field_id',
                'default' => ''
            )
        );

        //Setting for the referral source field ID
        register_setting('api_listings_plugin_settings', 'api_listings_referral_source_field_id');

        add_settings_field(
            'api_listings_referral_source_field_id_field',
            'Referral Source Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_referral_source_field_id',
                'default' => ''
            )
        );

        //Setting for the message field ID
        register_setting('api_listings_plugin_settings', 'api_listings_message_field_id');

        add_settings_field(
            'api_listings_message_field_id_field',
            'Message Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_message_field_id',
                'default' => ''
            )
        );

        //Settings for the hidden field ID
        register_setting('api_listings_plugin_settings', 'api_listings_hidden_field_id');

        add_settings_field(
            'api_listings_hidden_field_id_field',
            'Hidden Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_hidden_field_id',
                'default' => ''
            )
        );

        //Settings for the recaptcha site key
        register_setting('api_listings_plugin_settings', 'api_listings_recaptcha_site_key');

        add_settings_field(
            'api_listings_recaptcha_site_key_field',
            'Recaptcha Site Key',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_recaptcha_site_key',
                'default' => ''
            )
        );

        //Settings for the details page top margin
        register_setting('api_listings_plugin_settings', 'api_listings_details_page_margin');

        add_settings_field(
            'api_listings_details_page_margin_field',
            'Details Page Top Margin',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'range',
                'option_name' => 'api_listings_details_page_margin',
                'default' => 0,
                'min' => 0,
                'max' => 400,
                'step' => 5,
                'unit' => 'px',
                'description' => 'Set the top margin of the details page'
            )
        );

        //Settings for the details page top margin on mobile
        register_setting('api_listings_plugin_settings', 'api_listings_details_page_margin_mobile');

        add_settings_field(
            'api_listings_details_page_margin_mobile_field',
            'Details Page Top Margin on Mobile',
            array($this, 'modular_settings_field_callback'),
            'api_listings_plugin_settings',
            'api_listings_settings_section',
            array(
                'type' => 'range',
                'option_name' => 'api_listings_details_page_margin_mobile',
                'default' => 0,
                'min' => 0,
                'max' => 400,
                'step' => 5,
                'unit' => 'px',
                'description' => 'Set the top margin of the details page on mobile'
            )
        );

        // --- Contact Form Settings Page ---
        add_settings_section(
            'api_listings_contact_form_section',
            'Contact Form Settings',
            array($this, 'contact_form_section_callback'),
            'api_listings_contact_form_settings'
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_action');

        add_settings_field(
            'api_listings_shortcode_contact_form_action_field',
            'Form Action',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_contact_form_action',
                'default' => ''
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_contact_method_id');

        add_settings_field(
            'api_listings_shortcode_contact_form_contact_method_id_field',
            'Contact Method Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_contact_form_contact_method_id',
                'default' => ''
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_referral_source_id');

        add_settings_field(
            'api_listings_shortcode_contact_form_referral_source_id_field',
            'Referral Source Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_contact_form_referral_source_id',
                'default' => ''
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_message_field_id');

        add_settings_field(
            'api_listings_shortcode_contact_form_message_field_id_field',
            'Message Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_contact_form_message_field_id',
                'default' => ''
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_bg_color');

        add_settings_field(
            'api_listings_shortcode_contact_form_bg_color_field',
            'Background Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_contact_form_bg_color',
                'default' => '#ffffff'
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_label_color');

        add_settings_field(
            'api_listings_shortcode_contact_form_label_color_field',
            'Label Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_contact_form_label_color',
                'default' => '#000000'
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_button_color');

        add_settings_field(
            'api_listings_shortcode_contact_form_button_color_field',
            'Submit Button Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_contact_form_button_color',
                'default' => '#287092'
            )
        );

        register_setting('api_listings_contact_form_settings', 'api_listings_shortcode_contact_form_button_text_color');

        add_settings_field(
            'api_listings_shortcode_contact_form_button_text_color_field',
            'Submit Button Text Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_contact_form_settings',
            'api_listings_contact_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_contact_form_button_text_color',
                'default' => '#ffffff'
            )
        );

        // --- Tour Form Settings Page ---
        add_settings_section(
            'api_listings_tour_form_section',
            'Tour Form Settings',
            array($this, 'tour_form_section_callback'),
            'api_listings_tour_form_settings'
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_action');

        add_settings_field(
            'api_listings_shortcode_tour_form_action_field',
            'Form Action',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_tour_form_action',
                'default' => ''
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_contact_method_id');

        add_settings_field(
            'api_listings_shortcode_tour_form_contact_method_id_field',
            'Contact Method Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_tour_form_contact_method_id',
                'default' => ''
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_tour_date_id');

        add_settings_field(
            'api_listings_shortcode_tour_form_tour_date_id_field',
            'Tour Date Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_tour_form_tour_date_id',
                'default' => ''
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_message_id');

        add_settings_field(
            'api_listings_shortcode_tour_form_message_id_field',
            'Message Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_tour_form_message_id',
                'default' => ''
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_bg_color');

        add_settings_field(
            'api_listings_shortcode_tour_form_bg_color_field',
            'Background Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_tour_form_bg_color',
                'default' => '#ffffff'
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_label_color');

        add_settings_field(
            'api_listings_shortcode_tour_form_label_color_field',
            'Label Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_tour_form_label_color',
                'default' => '#000000'
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_button_color');

        add_settings_field(
            'api_listings_shortcode_tour_form_button_color_field',
            'Submit Button Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_tour_form_button_color',
                'default' => '#287092'
            )
        );

        register_setting('api_listings_tour_form_settings', 'api_listings_shortcode_tour_form_button_text_color');

        add_settings_field(
            'api_listings_shortcode_tour_form_button_text_color_field',
            'Submit Button Text Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_tour_form_settings',
            'api_listings_tour_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_tour_form_button_text_color',
                'default' => '#ffffff'
            )
        );

        // --- Landing Page Form Settings Page ---
        add_settings_section(
            'api_listings_landing_form_section',
            'Landing Page Form Settings',
            array($this, 'landing_form_section_callback'),
            'api_listings_landing_form_settings'
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_action');

        add_settings_field(
            'api_listings_shortcode_landing_form_action_field',
            'Form Action',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_landing_form_action',
                'default' => ''
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_contact_method_id');

        add_settings_field(
            'api_listings_shortcode_landing_form_contact_method_id_field',
            'Contact Method Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_landing_form_contact_method_id',
                'default' => ''
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_tour_date_id');

        add_settings_field(
            'api_listings_shortcode_landing_form_tour_date_id_field',
            'Tour Date Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_landing_form_tour_date_id',
                'default' => ''
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_message_id');

        add_settings_field(
            'api_listings_shortcode_landing_form_message_id_field',
            'Message Field ID',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'text',
                'option_name' => 'api_listings_shortcode_landing_form_message_id',
                'default' => ''
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_bg_color');

        add_settings_field(
            'api_listings_shortcode_landing_form_bg_color_field',
            'Background Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_landing_form_bg_color',
                'default' => '#ffffff'
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_label_color');

        add_settings_field(
            'api_listings_shortcode_landing_form_label_color_field',
            'Label Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_landing_form_label_color',
                'default' => '#000000'
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_button_color');

        add_settings_field(
            'api_listings_shortcode_landing_form_button_color_field',
            'Submit Button Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_landing_form_button_color',
                'default' => '#287092'
            )
        );

        register_setting('api_listings_landing_form_settings', 'api_listings_shortcode_landing_form_button_text_color');

        add_settings_field(
            'api_listings_shortcode_landing_form_button_text_color_field',
            'Submit Button Text Color',
            array($this, 'modular_settings_field_callback'),
            'api_listings_landing_form_settings',
            'api_listings_landing_form_section',
            array(
                'type' => 'color',
                'option_name' => 'api_listings_shortcode_landing_form_button_text_color',
                'default' => '#ffffff'
            )
        );
        
    }
    
    /**
     * Contact form settings section callback
     */
    public function contact_form_section_callback() {
        echo '<p>Configure contact form settings below.</p>';
        echo '<p>Use the shortcode <code>[api_listings_contact_form]</code> to display the contact form on your page.</p>';
    }

    /**
     * Tour form settings section callback
     */
    public function tour_form_section_callback() {
        echo '<p>Configure tour scheduling form settings below.</p>';
        echo '<p>Use the shortcode <code>[api_listings_tour_form]</code> to display the tour form on your page.</p>';
    }

    /**
     * Landing page form settings section callback
     */
    public function landing_form_section_callback() {
        echo '<p>Configure landing page form settings below.</p>';
        echo '<p>Use the shortcode <code>[api_listings_landing_form]</code> to display the landing page form on your page.</p>';
    }

    /**
     * Settings section callback
     */
    public function settings_section_callback() {
        echo '
        <p>Configure the plugin settings below.</p>
        <p>Use the shortcode <code>[api_listings_cards]</code> to display the listings cards on your page.</p>
        <p>Use the shortcode <code>[api_listing_details]</code> to display the listing details on your page.</p>';
    }
    
    /**
     * Modular settings field callback
     */
    public function modular_settings_field_callback($args) {
        $option = get_option($args['option_name'], $args['default']);
        
        switch ($args['type']) {
            case 'text':
                echo '<input type="text" name="' . esc_attr($args['option_name']) . '" value="' . esc_attr($option) . '" class="regular-text" />';
                break;
            case 'checkbox':
                echo '<input type="checkbox" name="' . esc_attr($args['option_name']) . '" value="1" ' . checked(1, $option, false) . ' />';
                break;
            case 'color':
                echo '<input type="text" name="' . esc_attr($args['option_name']) . '" value="' . esc_attr($option) . '" class="api-plugin-color-picker" data-default-color="' . esc_attr($args['default']) . '" />';
                break;
            case 'range':
                $min = isset($args['min']) ? $args['min'] : 0;
                $max = isset($args['max']) ? $args['max'] : 100;
                $step = isset($args['step']) ? $args['step'] : 1;
                $unit = isset($args['unit']) ? $args['unit'] : '';
                $description = isset($args['description']) ? $args['description'] : '';
                
                echo '<div class="api-plugin-range-field">';
                echo '<input type="range" name="' . esc_attr($args['option_name']) . '" id="' . esc_attr($args['option_name']) . '" value="' . esc_attr($option) . '" min="' . esc_attr($min) . '" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" class="api-plugin-range-slider" />';
                echo '<div class="range-display">';
                echo '<span class="range-value">' . esc_html($option) . '</span>';
                if ($unit) {
                    echo '<span class="range-unit">' . esc_html($unit) . '</span>';
                }
                echo '</div>';
                if ($description) {
                    echo '<p class="description">' . esc_html($description) . '</p>';
                }
                echo '</div>';
                break;
            case 'image':
                $image_id = $option;
                $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
                echo '<div class="api-plugin-image-field">';
                echo '<input type="hidden" name="' . esc_attr($args['option_name']) . '" id="' . esc_attr($args['option_name']) . '" value="' . esc_attr($image_id) . '" />';
                echo '<div class="image-preview" style="margin-bottom: 10px;">';
                if ($image_url) {
                    echo '<img src="' . esc_url($image_url) . '" style="max-width: 200px; max-height: 200px; display: block;" />';
                }
                echo '</div>';
                echo '<button type="button" class="button api-plugin-upload-image" data-field="' . esc_attr($args['option_name']) . '">' . (__('Select Image', 'textdomain')) . '</button>';
                if ($image_id) {
                    echo ' <button type="button" class="button api-plugin-remove-image" data-field="' . esc_attr($args['option_name']) . '">' . (__('Remove Image', 'textdomain')) . '</button>';
                }
                echo '</div>';
                break;
        }
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        $allowed_pages = array(
            'settings_page_brm-api-listings',
            'settings_page_brm-api-listings-contact-form',
            'settings_page_brm-api-listings-tour-form',
            'settings_page_brm-api-listings-landing-form',
        );
        if (!in_array($hook, $allowed_pages, true)) {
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

    /**
     * Hosts whose images the export proxy is allowed to fetch.
     *
     * @return string[]
     */
    public static function image_proxy_allowed_hosts() {
        $hosts = array('www.legacymhc.com', 'legacymhc.com');
        $home  = wp_parse_url(home_url(), PHP_URL_HOST);
        if ($home) {
            $hosts[] = strtolower($home);
        }
        return apply_filters('brm_api_listings_image_proxy_hosts', array_values(array_unique($hosts)));
    }

    /**
     * GET /wp-json/listings-api/v1/image-proxy?url=https://www.legacymhc.com/app/uploads/...
     *
     * Re-serves a listing photo from this site's own origin so the PDF export canvas
     * is not tainted. Restricted to https URLs on allow-listed hosts that actually
     * return an image.
     */
    public function register_image_proxy_route() {
        register_rest_route('listings-api/v1', '/image-proxy', array(
            'methods'             => \WP_REST_Server::READABLE,
            'callback'            => array($this, 'handle_image_proxy'),
            'permission_callback' => '__return_true', // public images only; host allow-list enforced in the callback
            'args'                => array(
                'url' => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'esc_url_raw',
                ),
            ),
        ));
    }

    public function handle_image_proxy(\WP_REST_Request $request) {
        $url   = (string) $request->get_param('url');
        $parts = wp_parse_url($url);
        $host  = isset($parts['host']) ? strtolower($parts['host']) : '';
        $path  = isset($parts['path']) ? $parts['path'] : '';

        if (empty($parts['scheme']) || $parts['scheme'] !== 'https' || !in_array($host, self::image_proxy_allowed_hosts(), true)) {
            return new \WP_Error('forbidden_host', 'Image host not allowed.', array('status' => 403));
        }
        if (!preg_match('/\.(jpe?g|png|gif|webp)$/i', $path)) {
            return new \WP_Error('not_image', 'Only image files can be proxied.', array('status' => 400));
        }

        $response = wp_safe_remote_get($url, array(
            'timeout'             => 15,
            'redirection'         => 2,
            'limit_response_size' => 12 * MB_IN_BYTES,
        ));
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return new \WP_Error('fetch_failed', 'Image could not be fetched.', array('status' => 502));
        }

        $type = wp_remote_retrieve_header($response, 'content-type');
        if (!is_string($type) || strpos($type, 'image/') !== 0) {
            return new \WP_Error('not_image', 'Upstream did not return an image.', array('status' => 502));
        }

        $body = wp_remote_retrieve_body($response);
        nocache_headers();
        header('Content-Type: ' . $type);
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: public, max-age=86400');
        header('Access-Control-Allow-Origin: *');
        header('X-Content-Type-Options: nosniff');
        echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- binary image body
        exit;
    }

    /**
     * Register plugin page templates
     */
    public function register_page_templates($templates) {
        $templates['listings-api/templates/listing-details.php'] = 'Listing Details';
        return $templates;
    }

    /**
     * Add page template
     */
    public function add_page_template($template) {
        if (is_page()) {
            $template_slug = get_page_template_slug();
            if ($template_slug === 'listings-api/templates/listing-details.php') {
                $custom = plugin_dir_path(__FILE__) . 'templates/listing-details.php';
                if (file_exists($custom)) {
                    return $custom;
                }
            }
        }
        return $template;
    }
    
    /**
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('api_listings_cards', array($this, 'api_listings_cards_callback'));
        add_shortcode('api_listing_details', array($this, 'api_listing_details_callback'));
        add_shortcode('api_listing_api_form', array($this, 'api_listing_api_form_callback'));
        add_shortcode('api_listings_contact_form', array($this, 'api_listings_contact_form_callback'));
        add_shortcode('api_listings_tour_form', array($this, 'api_listings_tour_form_callback'));
        add_shortcode('api_listings_landing_form', array($this, 'api_listings_landing_form_callback'));
    }
    
    /**
     * Shortcode callback
     */
    public function api_listings_cards_callback($atts, $content = '') {
        $atts = shortcode_atts(array(
            'new-only' => 'false',
            'featured-homes' => 'false',
            'brokered-only' => 'false',
            'active-only' => 'false',
            'randomize' => 'false',
            'white-notice-text' => 'false',
            'white-card-text' => 'false',
            'hide-filters' => 'true',
            'hide-filters-classic' => 'false',
            'slider' => 'false',
            'sos-number' => '',
            //Optional redirect URL if there are no listings found
            'redirect-url' => '',
            //Optional selector for the elements to display if there are no listings found.
            'no-listings-elements' => '',
            //Optional selector for the elements to display if there are listings found.
            'listings-found-elements' => '',
            //Override for property ID. Used for testing purposes
            'property-id-override' => ''
        ), $atts, 'api_listings_cards');

        $card_color = get_option('api_listings_card_color', '#26bbe0');
        $button_color = get_option('api_listings_button_color', '#287092');
        $button_text_color = get_option('api_listings_button_text_color', '#ffffff');
        $card_text_white = get_option('api_listings_card_text_white', false) || $atts['white-card-text'] === 'true' ? 'white-card' : '';
        $card_drop_shadow = get_option('api_listings_card_drop_shadow', false) ? 'card-drop-shadow' : '';
        $is_slider = $atts['slider'] === 'true' ? 'is-slider' : 'not-slider';
        $section_id = 'api-listings-' . uniqid();
        $rounded_corners = $card_color ? '' : 'rounded-corners';
        
        //The inner content of the shortcode is what is displayed if there are no listings found
        //Its container is set to display: none by default
        //If there are no listings found its container is set to display: block by shortcode.js
        $content = do_shortcode( $content ) ? do_shortcode( $content ) : '
            <p>Homes in this community sell quickly, and availability can change at any time. If you’re interested in calling this neighborhood home, we encourage you to reach out so we can keep
            you informed of upcoming opportunities.</p>
            <p>For information about future availability, please contact us.</p>';
        
        ob_start();
        ?>
        <div id="<?php echo esc_attr($section_id); ?>" class="plugin-api-listings">
            <?php if (!is_front_page() && $atts['hide-filters'] === 'false') : ?>
            <form class="sort-form">
                <div style="display: none;">
                    <select id="listing-sos-number" name="sos_number">
                        <option value="">Filter by Home Type</option>
                        <option value="Community Owned - New">New Construction</option>
                        <option value="used">Previously Owned</option>
                    </select>
                </div>
                <div class="bedroom-filter-container">
                    <select id="listing-bedrooms" name="bedrooms">
                        <option value="">Beds</option>
                        <option value="1">1 Bedroom</option>
                        <option value="2">2 Bedrooms</option>
                        <option value="3">3 Bedrooms</option>
                        <option value="4">4 Bedrooms</option>
                    </select>
                </div>
                <div class="bathroom-filter-container">
                    <select id="listing-bathrooms" name="bathrooms">
                        <option value="">Baths</option>
                        <option value="1">1 Bathroom</option>
                        <option value="2">2 Bathrooms</option>
                        <option value="3">3 Bathrooms</option>
                    </select>
                </div>
                <div style="display: none;">
                    <input type="number" id="listing-min-price" name="min_price" placeholder="Min Price">
                    <input type="number" id="listing-max-price" name="max_price" placeholder="Max Price">
                </div>
                <div style="display: none;">
                    <label for="listing-sort-order">Sort by Date:</label>
                    <select id="listing-sort-order" name="sortOrder" style="padding: 0;">
                        <option value="newest">Descending</option>
                        <option value="oldest">Ascending</option>
                    </select>
                </div>
            </form>
            
            <div class="listing-filter-container">
                <div class="listing-filter-pills">
                    <div class="listing-result-count">
                    </div>
                    <div class="listing-filter-pill bedrooms" style="display: none;">
                        <span></span>
                        <img src="https://www.legacymhc.com/app/themes/sage/assets/images/clear-filter.svg">
                    </div>
                    <div class="listing-filter-pill bathrooms" style="display: none;">
                        <span></span>
                        <img src="https://www.legacymhc.com/app/themes/sage/assets/images/clear-filter.svg">
                    </div>
                    <div class="listing-filter-pill min-price" style="display: none;">
                        <span></span>
                        <img src="https://www.legacymhc.com/app/themes/sage/assets/images/clear-filter.svg">
                    </div>
                    <div class="listing-filter-pill max-price" style="display: none;">
                        <span></span>
                        <img src="https://www.legacymhc.com/app/themes/sage/assets/images/clear-filter.svg">
                    </div>
                </div>
                <div class="listing-filter-clear-all">
                    CLEAR FILTERS
                    <img src="https://www.legacymhc.com/app/themes/sage/assets/images/clear-filters.svg">
                </div>
            </div>
            <?php endif; ?>


            <?php if (!is_front_page() && $atts['hide-filters-classic'] === 'false') : ?>
            <form class="sort-form-classic">
                <div>
                    <select id="listing-sos-number" name="sos_number">
                        <option value="">Filter by Home Type</option>
                        <option value="Community Owned - New">New Construction</option>
                        <option value="used">Previously Owned</option>
                    </select>
                </div>
            </form>
            <?php endif; ?>

            <div
            id="plugin-api-listings-container"
            <?php if (is_front_page()) { echo 'data-home="true"'; } ?>
            <?php if ($atts['new-only'] === 'true') { echo 'data-new-only="true"'; } ?>
            <?php if ($atts['active-only'] === 'true') { echo 'data-active-only="true"'; } ?>
            <?php if ($atts['randomize'] === 'true') { echo 'data-randomize="true"'; } ?>
            <?php if ($atts['white-notice-text'] === 'true') { echo 'data-white-notice-text="true"'; } ?>
            <?php if ($atts['featured-homes'] === 'true') { echo 'data-featured-homes="true"'; } ?>
            <?php if ($atts['brokered-only'] === 'true') { echo 'data-brokered-only="true"'; } ?>
            <?php if ($atts['slider'] === 'true') { echo 'data-slider="true"'; } ?>
            <?php if ($atts['redirect-url'] !== '') { echo 'data-redirect-url="' . esc_attr($atts['redirect-url']) . '"'; } ?>
            <?php echo 'data-sos-number="' . esc_attr($atts['sos-number']) . '"'; ?>
            <?php if ($atts['property-id-override'] !== '') { echo 'data-property-id-override="' . esc_attr($atts['property-id-override']) . '"'; } ?>
            <?php if ($atts['no-listings-elements'] !== '') { echo 'data-no-listings-elements="' . esc_attr($atts['no-listings-elements']) . '"'; } ?>
            <?php if ($atts['listings-found-elements'] !== '') { echo 'data-listings-found-elements="' . esc_attr($atts['listings-found-elements']) . '"'; } ?>

            class="
            <?php echo esc_attr($card_text_white); ?>
            <?php echo esc_attr($card_drop_shadow); ?>
            <?php echo esc_attr($rounded_corners); ?>
            <?php echo esc_attr($is_slider); ?>"
            >
               
            </div>

            <div id="no-listings-found-container" style="display: none;">
                <div class="no-listings-found <?php echo $atts['white-notice-text'] === 'true' ? 'white-notice-text' : ''; ?>" 
                style="<?php echo $atts['white-notice-text'] === 'true' ? 'color: white;' : ''; ?>"
                >
                    <?php echo $content; ?>
                </div>
            </div>

            <div id="api-listings-loading-spinner" style="display: none;">Loading Home Listings...</div>
            
            <?php if (!is_front_page() && $atts['slider'] !== 'true') : ?>
                <div id="listings-pagination-container">
                    <a id="load-listings-btn" class="button-api-listing" style="display: none">Load More...</a>
                </div>
            <?php endif; ?>
        </div>

        <style>
            #<?php echo esc_attr($section_id); ?> {
                --card-color: <?php echo esc_attr($card_color); ?>;
                --button-color: <?php echo esc_attr($button_color); ?>;
                --button-text-color: <?php echo esc_attr($button_text_color); ?>;
            }
        </style>
        <?php
        return ob_get_clean();
    }

    public function honeypot_fields() {
        echo '
        <div class="honeypot-fields">
        <label class="x-oh" for="xoname"></label>
        <input class="x-oh" autocomplete="off" type="text" id="xo-name" name="xoname" placeholder="Your name here">
        <label class="x-oh" for="xoemail"></label>
        <input class="x-oh" autocomplete="off" type="email" id="xo-email" name="xoemail" placeholder="Your e-mail here">
        </div>
        ';
    }

    public function form_disclaimer() {
        echo '
        <p class="form-disclaimer" style="font-size: 10px; margin-top: 0.75rem; line-height: 1.4;">By pressing the SEND button, you hereby consent to receive automated marketing phone, email, and/or SMS messages from Legacy Communities using the contact information above. Consent is not required for residency application or approval. Message and data rates may apply. Message frequency varies. Wireless carriers are not liable for delayed or undelivered messages. Text [HELP] for help and [STOP] to cancel. For questions, please contact us. <a href="/privacy-policy/" style="text-decoration: underline; font-weight: bold; font-size: 0.75rem;">View our Privacy Policy</a>.</p>
        ';
    }

    public function form_validation_script() {
        ob_start();
        ?>
        <script>
            function checkForm(form) {
                return true;
            }
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode callback for markup API form
     */
    public function api_listing_api_form_callback($atts, $content = '') {
        $atts = shortcode_atts(array(
            'markupkey' => 'default',
            'community-id' => '',
            'baseurl' => 'https://www.legacymhc.com/wp-json/listings-api/v1/markup',
        ), $atts, 'api_listing_api_form');

        ob_start();
        ?>

        <div class="api-form-container api-listings-markup" data-markup-key="<?php echo esc_attr($atts['markupkey']); ?>" data-base-url="<?php echo esc_attr($atts['baseurl']); ?>" data-community-id="<?php echo esc_attr($atts['community-id']); ?>">
        </div>

        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode callback for contact form
     */
    public function api_listings_contact_form_callback($atts, $content = '') {
        $atts = shortcode_atts(array(
            'submit-button-class' => 'api-listings-form-submit',
        ), $atts, 'api_listings_contact_form');

        $submit_button_class = $atts['submit-button-class'];
        $form_action = get_option('api_listings_shortcode_contact_form_action', '');
        $contact_method_id = get_option('api_listings_shortcode_contact_form_contact_method_id', '');
        $referral_source_id = get_option('api_listings_shortcode_contact_form_referral_source_id', '');
        $message_field_id = get_option('api_listings_shortcode_contact_form_message_field_id', '');
        $recaptcha_site_key = get_option('api_listings_recaptcha_site_key', '');
        $bg_color = get_option('api_listings_shortcode_contact_form_bg_color', '#ffffff');
        $label_color = get_option('api_listings_shortcode_contact_form_label_color', '#000000');
        $button_color = get_option('api_listings_shortcode_contact_form_button_color', '#287092');
        $button_text_color = get_option('api_listings_shortcode_contact_form_button_text_color', '#ffffff');

        ob_start();
        ?>
        <div class="api-listings-contact-form" style="--form-bg-color: <?php echo esc_attr($bg_color); ?>; --form-label-color: <?php echo esc_attr($label_color); ?>; --form-button-color: <?php echo esc_attr($button_color); ?>; --form-button-text-color: <?php echo esc_attr($button_text_color); ?>;">
            <script>
                function checkContactForm(form) {
                    if (!form.first.value.trim()) {
                        alert('Please enter your first name');
                        form.first.focus();
                        return false;
                    }
                    if (!form.last.value.trim()) {
                        alert('Please enter your last name');
                        form.last.focus();
                        return false;
                    }
                    if (!form.email.value.trim()) {
                        alert('Please enter your email');
                        form.email.focus();
                        return false;
                    }
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.value.trim())) {
                        alert('Please enter a valid email address');
                        form.email.focus();
                        return false;
                    }
                    if (!form.phone.value.trim()) {
                        alert('Please enter your phone number');
                        form.phone.focus();
                        return false;
                    }
                    var contactMethodName = '<?php echo esc_js($contact_method_id ?: 'contact_method'); ?>';
                    var contactChecked = form.querySelectorAll('input[name="' + contactMethodName + '[]"]:checked');
                    if (contactChecked.length === 0) {
                        alert('Please select at least one preferred contact method');
                        return false;
                    }
                    
                    /*
                    var referralField = form.querySelector('select[name="<?php echo esc_js($referral_source_id ?: 'referral_source'); ?>"]');
                    if (!referralField || !referralField.value) {
                        alert('Please select how you heard about us');
                        if (referralField) referralField.focus();
                        return false;
                    }
                    */

                    if (typeof grecaptcha !== 'undefined') {
                        try {
                            var recaptchaResponse = grecaptcha.getResponse();
                            if (!recaptchaResponse || recaptchaResponse.length === 0) {
                                alert('Please complete the reCAPTCHA verification');
                                return false;
                            }
                        } catch(e) {
                            alert('Please complete the reCAPTCHA verification');
                            return false;
                        }
                    }

                    window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push({
                        'event': 'formSubmission_success'
                    });

                    return true;
                }
            </script>
            <form class="api-listings-form" method="post" action="<?php echo esc_url($form_action); ?>" onsubmit="return checkContactForm(this);" novalidate>
                <div class="api-listings-form-row">
                    <p>
                        <label for="contact-first-name">First Name *</label>
                        <input type="text" id="contact-first-name" name="first" required />
                    </p>
                    <p>
                        <label for="contact-last-name">Last Name *</label>
                        <input type="text" id="contact-last-name" name="last" required />
                    </p>
                </div>
                <div class="api-listings-form-row">
                    <p>
                        <label for="contact-email">Email *</label>
                        <input type="email" id="contact-email" name="email" required />
                    </p>
                    <p>
                        <label for="contact-phone">Phone *</label>
                        <input type="tel" id="contact-phone" name="phone" required/>
                    </p>
                </div>
                <fieldset class="api-listings-form-checkboxes" id="contact-contact-method">
                    <legend>Preferred Contact Method *</legend>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="phone" /> Phone</label>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="email" /> Email</label>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="text" /> Text</label>
                </fieldset>
                <p>
                    <label for="contact-referral-source">How did you hear about us?</label>
                    <select id="contact-referral-source" name="<?php echo esc_attr($referral_source_id ?: 'referral_source'); ?>">
                        <option value=""></option>
                        <option value="Google">Google</option>
                        <option value="MH Village">MH Village</option>
                        <option value="Retirenet.com">Retirenet.com</option>
                        <option value="Zillow">Zillow</option>
                        <option value="Social Media">Social Media</option>
                        <option value="Drive By">Drive By</option>
                        <option value="TV">TV</option>
                        <option value="Realtor">Realtor</option>
                        <option value="Newspaper/Magazine">Newspaper/Magazine</option>
                        <option value="Resident Referral">Resident Referral</option>
                        <option value="Event">Event</option>
                        <option value="MLS">MLS</option>
                        <option value="Radio">Radio</option>
                        <option value="RV'r">RV'r</option>
                        <option value="Phone Call">Phone Call</option>
                        <option value="Other">Other</option>
                    </select>
                </p>
                <p>
                    <label for="contact-message">Message</label>
                    <textarea id="contact-message" name="<?php echo esc_attr($message_field_id ?: 'message'); ?>" rows="4"></textarea>
                </p>

                <?php if ($recaptcha_site_key) : ?>
                <div>
                    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                    <div class="g-recaptcha" data-sitekey="<?php echo esc_attr($recaptcha_site_key); ?>"></div>
                </div>
                <?php endif; ?>

                <?php $this->honeypot_fields(); ?>

                <p>
                    <button type="submit" class="<?php echo esc_attr($submit_button_class); ?>">Send</button>
                </p>

                <?php $this->form_disclaimer(); ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode callback for tour form
     */
    public function api_listings_tour_form_callback($atts, $content = '') {
        $atts = shortcode_atts(array(
            'submit-button-class' => 'api-listings-form-submit',
        ), $atts, 'api_listings_tour_form');

        $submit_button_class = $atts['submit-button-class'];
        $form_action = get_option('api_listings_shortcode_tour_form_action', '');
        $contact_method_id = get_option('api_listings_shortcode_tour_form_contact_method_id', '');
        $tour_date_id = get_option('api_listings_shortcode_tour_form_tour_date_id', '');
        $message_id = get_option('api_listings_shortcode_tour_form_message_id', '');
        $recaptcha_site_key = get_option('api_listings_recaptcha_site_key', '');
        $bg_color = get_option('api_listings_shortcode_tour_form_bg_color', '#ffffff');
        $label_color = get_option('api_listings_shortcode_tour_form_label_color', '#000000');
        $button_color = get_option('api_listings_shortcode_tour_form_button_color', '#287092');
        $button_text_color = get_option('api_listings_shortcode_tour_form_button_text_color', '#ffffff');

        ob_start();
        ?>
        <div class="api-listings-tour-form" style="--form-bg-color: <?php echo esc_attr($bg_color); ?>; --form-label-color: <?php echo esc_attr($label_color); ?>; --form-button-color: <?php echo esc_attr($button_color); ?>; --form-button-text-color: <?php echo esc_attr($button_text_color); ?>;">
            <script>
                function checkTourForm(form) {
                    if (!form.first.value.trim()) {
                        alert('Please enter your first name');
                        form.first.focus();
                        return false;
                    }
                    // if (!form.last.value.trim()) {
                    //     alert('Please enter your last name');
                    //     form.last.focus();
                    //     return false;
                    // }
                    if (!form.email.value.trim()) {
                        alert('Please enter your email');
                        form.email.focus();
                        return false;
                    }
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.value.trim())) {
                        alert('Please enter a valid email address');
                        form.email.focus();
                        return false;
                    }
                    if (!form.phone.value.trim()) {
                        alert('Please enter your phone number');
                        form.phone.focus();
                        return false;
                    }
                    // var contactMethodName = '<?php echo esc_js($contact_method_id ?: 'contact_method'); ?>';
                    // var contactChecked = form.querySelectorAll('input[name="' + contactMethodName + '[]"]:checked');
                    // if (contactChecked.length === 0) {
                    //     alert('Please select at least one preferred contact method');
                    //     return false;
                    // }
                    // var tourDateField = form.querySelector('input[name="<?php echo esc_js($tour_date_id ?: 'tour_date'); ?>"]');
                    // if (!tourDateField || !tourDateField.value) {
                    //     alert('Please select a preferred tour date');
                    //     if (tourDateField) tourDateField.focus();
                    //     return false;
                    // }
                    if (typeof grecaptcha !== 'undefined') {
                        try {
                            var recaptchaResponse = grecaptcha.getResponse();
                            if (!recaptchaResponse || recaptchaResponse.length === 0) {
                                alert('Please complete the reCAPTCHA verification');
                                return false;
                            }
                        } catch(e) {
                            alert('Please complete the reCAPTCHA verification');
                            return false;
                        }
                    }

                    window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push({
                        'event': 'formSubmission_success'
                    });

                    return true;
                }
            </script>
            <form class="api-listings-form" method="post" action="<?php echo esc_url($form_action); ?>" onsubmit="return checkTourForm(this);" novalidate>
                <div class="api-listings-form-row">
                    <p>
                        <label for="tour-first-name">First Name *</label>
                        <input type="text" id="tour-first-name" name="first" required />
                    </p>
                    <p>
                        <label for="tour-last-name">Last Name *</label>
                        <input type="text" id="tour-last-name" name="last" required />
                    </p>
                </div>
                <div class="api-listings-form-row">
                    <p>
                        <label for="tour-email">Email *</label>
                        <input type="email" id="tour-email" name="email" required />
                    </p>
                    <p>
                        <label for="tour-phone">Phone *</label>
                        <input type="tel" id="tour-phone" name="phone" required/>
                    </p>
                </div>
                <fieldset class="api-listings-form-checkboxes" id="tour-contact-method">
                    <legend>Preferred Contact Method *</legend>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="phone" /> Phone</label>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="email" /> Email</label>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="text" /> Text</label>
                </fieldset>
                <p>
                    <label for="tour-date">Preferred Tour Date *</label>
                    <input type="date" id="tour-date" name="<?php echo esc_attr($tour_date_id ?: 'tour_date'); ?>" />
                </p>
                <p>
                    <label for="tour-message">Message</label>
                    <textarea id="tour-message" name="<?php echo esc_attr($message_id ?: 'message'); ?>" rows="4"></textarea>
                </p>

                <?php if ($recaptcha_site_key) : ?>
                <div>
                    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                    <div class="g-recaptcha" data-sitekey="<?php echo esc_attr($recaptcha_site_key); ?>"></div>
                </div>
                <?php endif; ?>

                <?php $this->honeypot_fields(); ?>

                <p>
                    <button type="submit" class="<?php echo esc_attr($submit_button_class); ?>">Send</button>
                </p>

                <?php $this->form_disclaimer(); ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode callback for landing page form
     */
    public function api_listings_landing_form_callback($atts, $content = '') {
        $atts = shortcode_atts(array(
            'submit-button-class' => 'api-listings-form-submit',
        ), $atts, 'api_listings_landing_form');

        $submit_button_class = $atts['submit-button-class'];
        $form_action = get_option('api_listings_shortcode_landing_form_action', '');
        $contact_method_id = get_option('api_listings_shortcode_landing_form_contact_method_id', '');
        $tour_date_id = get_option('api_listings_shortcode_landing_form_tour_date_id', '');
        $message_id = get_option('api_listings_shortcode_landing_form_message_id', '');
        $recaptcha_site_key = get_option('api_listings_recaptcha_site_key', '');
        $bg_color = get_option('api_listings_shortcode_landing_form_bg_color', '#ffffff');
        $label_color = get_option('api_listings_shortcode_landing_form_label_color', '#000000');
        $button_color = get_option('api_listings_shortcode_landing_form_button_color', '#287092');
        $button_text_color = get_option('api_listings_shortcode_landing_form_button_text_color', '#ffffff');

        ob_start();
        ?>
        <div class="api-listings-landing-form" style="--form-bg-color: <?php echo esc_attr($bg_color); ?>; --form-label-color: <?php echo esc_attr($label_color); ?>; --form-button-color: <?php echo esc_attr($button_color); ?>; --form-button-text-color: <?php echo esc_attr($button_text_color); ?>;">
            <script>
                function checkLandingForm(form) {
                    if (!form.first.value.trim()) {
                        alert('Please enter your first name');
                        form.first.focus();
                        return false;
                    }
                    // if (!form.last.value.trim()) {
                    //     alert('Please enter your last name');
                    //     form.last.focus();
                    //     return false;
                    // }
                    if (!form.email.value.trim()) {
                        alert('Please enter your email');
                        form.email.focus();
                        return false;
                    }
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.value.trim())) {
                        alert('Please enter a valid email address');
                        form.email.focus();
                        return false;
                    }
                    if (!form.phone.value.trim()) {
                        alert('Please enter your phone number');
                        form.phone.focus();
                        return false;
                    }
                    // var contactMethodName = '<?php echo esc_js($contact_method_id ?: 'contact_method'); ?>';
                    // var contactChecked = form.querySelectorAll('input[name="' + contactMethodName + '[]"]:checked');
                    // if (contactChecked.length === 0) {
                    //     alert('Please select at least one preferred contact method');
                    //     return false;
                    // }
                    // var tourDateField = form.querySelector('input[name="<?php echo esc_js($tour_date_id ?: 'tour_date'); ?>"]');
                    // if (!tourDateField || !tourDateField.value) {
                    //     alert('Please select a preferred tour date');
                    //     if (tourDateField) tourDateField.focus();
                    //     return false;
                    // }
                    if (typeof grecaptcha !== 'undefined') {
                        try {
                            var recaptchaResponse = grecaptcha.getResponse();
                            if (!recaptchaResponse || recaptchaResponse.length === 0) {
                                alert('Please complete the reCAPTCHA verification');
                                return false;
                            }
                        } catch(e) {
                            alert('Please complete the reCAPTCHA verification');
                            return false;
                        }
                    }

                    window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push({
                        'event': 'formSubmission_success'
                    });

                    return true;
                }
            </script>
            <form class="api-listings-form" method="post" action="<?php echo esc_url($form_action); ?>" onsubmit="return checkLandingForm(this);" novalidate>
                <div class="api-listings-form-row">
                    <p>
                        <label for="landing-first-name">First Name *</label>
                        <input type="text" id="landing-first-name" name="first" required />
                    </p>
                    <p>
                        <label for="landing-last-name">Last Name *</label>
                        <input type="text" id="landing-last-name" name="last" required />
                    </p>
                </div>
                <div class="api-listings-form-row">
                    <p>
                        <label for="landing-email">Email *</label>
                        <input type="email" id="landing-email" name="email" required />
                    </p>
                    <p>
                        <label for="landing-phone">Phone *</label>
                        <input type="tel" id="landing-phone" name="phone" required/>
                    </p>
                </div>
                <fieldset class="api-listings-form-checkboxes" id="landing-contact-method">
                    <legend>Preferred Contact Method *</legend>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="phone" /> Phone</label>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="email" /> Email</label>
                    <label><input type="checkbox" name="<?php echo esc_attr($contact_method_id ?: 'contact_method'); ?>[]" value="text" /> Text</label>
                </fieldset>
                <p>
                    <label for="landing-tour-date">Preferred Tour Date *</label>
                    <input type="date" id="landing-tour-date" name="<?php echo esc_attr($tour_date_id ?: 'tour_date'); ?>" />
                </p>
                <p>
                    <label for="landing-message">Message</label>
                    <textarea id="landing-message" name="<?php echo esc_attr($message_id ?: 'message'); ?>" rows="4"></textarea>
                </p>

                <?php if ($recaptcha_site_key) : ?>
                <div>
                    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                    <div class="g-recaptcha" data-sitekey="<?php echo esc_attr($recaptcha_site_key); ?>"></div>
                </div>
                <?php endif; ?>

                <?php $this->honeypot_fields(); ?>

                <p>
                    <button type="submit" class="<?php echo esc_attr($submit_button_class); ?>">Send</button>
                </p>

                <?php $this->form_disclaimer(); ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode callback for custom template
     */
    public function api_listing_details_callback($atts, $content = '') {
        $atts = shortcode_atts(array(
            // Define any default attributes here
        ), $atts, 'api_listing_details');

        // Home Listing PDF export - only loaded on pages that render the detail sheet.
        wp_enqueue_script('html2canvas', 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js', array(), '1.4.1', true);
        wp_enqueue_script('jspdf', 'https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js', array(), '2.5.2', true);
        wp_enqueue_script(
            'brm-api-listings-home-listing-export',
            BRM_API_LISTINGS_PLUGIN_PLUGIN_URL . 'assets/js/price-sheet-export.js',
            array('html2canvas', 'jspdf'),
            BRM_API_LISTINGS_PLUGIN_VERSION,
            true
        );
        wp_localize_script('brm-api-listings-home-listing-export', 'brmPriceSheetExport', array(
            'proxy'        => esc_url_raw(rest_url('listings-api/v1/image-proxy')),
            'allowedHosts' => self::image_proxy_allowed_hosts(),
            'fileBase'     => sanitize_title(get_bloginfo('name') . '-home-listing'),
        ));

        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/listing-details.php'; // Adjust the path if necessary
        return ob_get_clean();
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