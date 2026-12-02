<?php
/**
 * Listings
 *
 * Home listings pulled from the Legacy corporate site: the main "API Listings"
 * settings page, the [api_listings_cards] shortcode (rendered client-side by
 * assets/js/shortcode.js), and the [api_listing_details] shortcode / page
 * template (rendered server-side by templates/listing-details.php).
 *
 * @package ListingsAPI
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Listings {

    const SETTINGS_GROUP = 'api_listings_plugin_settings';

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
            add_action('admin_menu', array($this, 'add_admin_menu'));
            add_action('admin_init', array($this, 'register_settings'));
            // Subpages hit access-denied under the old parent; the top-level page
            // still renders there (wrong menu highlighted), so catch it on admin_init.
            add_action('admin_page_access_denied', array(SettingsFields::class, 'redirect_moved_pages'));
            add_action('admin_init', array(SettingsFields::class, 'redirect_moved_pages'));
        }

        add_action('init', array($this, 'register_shortcodes'));

        // Add page templates
        add_filter('theme_page_templates', array($this, 'register_page_templates'));
        add_filter('template_include', array($this, 'add_page_template'));
    }

    /**
     * Add the plugin's top-level admin menu. This page is its first item; other
     * modules add their pages with SettingsFields::add_page().
     */
    public function add_admin_menu() {
        add_menu_page(
            'API Listings Settings',
            'Legacy Plugin',
            'manage_options',
            SettingsFields::MENU_SLUG,
            array($this, 'render_settings_page'),
            'dashicons-admin-home',
            81 // Directly below Settings
        );

        // Same slug as the parent: renames the auto-created first submenu item.
        SettingsFields::add_page(
            SettingsFields::MENU_SLUG,
            'API Listings Settings',
            'Listings',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Admin page callback
     */
    public function render_settings_page() {
        SettingsFields::render_page(self::SETTINGS_GROUP);
    }

    /**
     * Register the main plugin settings (listings, details page form, reCAPTCHA).
     */
    public function register_settings() {
        $group = self::SETTINGS_GROUP;
        $section = 'api_listings_settings_section';

        add_settings_section(
            $section,
            'Plugin Settings',
            array($this, 'settings_section_callback'),
            $group
        );

        //Settings for the property ID
        SettingsFields::add_field($group, $section, 'api_listings_property_id', 'Property ID', 'text', '');

        //Settings for the default listing image
        SettingsFields::add_field($group, $section, 'api_listings_branding_image', 'Branding Image', 'image', '');

        //Settings for the card color
        SettingsFields::add_field($group, $section, 'api_listings_card_color', 'Listing Card Color', 'color', '#26bbe0');

        //Settings for the button color
        SettingsFields::add_field($group, $section, 'api_listings_button_color', 'Listing Card Button Color', 'color', '#287092');

        //Settings for the button text color
        SettingsFields::add_field($group, $section, 'api_listings_button_text_color', 'Listing Card Button Text Color', 'color', '#ffffff');

        //Settings for the card text color
        SettingsFields::add_field($group, $section, 'api_listings_card_text_white', 'White Text On Card', 'checkbox', false);

        //Settings for card drop shadow effect
        SettingsFields::add_field($group, $section, 'api_listings_card_drop_shadow', 'Card Drop Shadow Effect', 'checkbox', false);

        //Settings for single listing page contact form background color
        SettingsFields::add_field($group, $section, 'api_listings_contact_form_color', 'Contact Form Background Color', 'color', '#8c9d66');

        //Settings for single listing page contact form button color
        SettingsFields::add_field($group, $section, 'api_listings_contact_form_button_color', 'Contact Form Button Color', 'color', '#8c9d66');

        //Settings for single listing page contact form button text color
        SettingsFields::add_field($group, $section, 'api_listings_contact_form_button_text_color', 'Contact Form Button Text Color', 'color', '#ffffff');

        //Setting for the form text color
        SettingsFields::add_field($group, $section, 'api_listings_contact_form_text_white', 'White Text On Contact Form', 'checkbox', false);

        //Setting for the form action
        SettingsFields::add_field($group, $section, 'api_listings_contact_form_action', 'Contact Form Action', 'text', '');

        //Setting for the contact method field ID
        SettingsFields::add_field($group, $section, 'api_listings_contact_method_field_id', 'Contact Method Field ID', 'text', '');

        //Setting for the move in date field ID
        SettingsFields::add_field($group, $section, 'api_listings_move_in_date_field_id', 'Move In Date Field ID', 'text', '');

        //Setting for the referral source field ID
        SettingsFields::add_field($group, $section, 'api_listings_referral_source_field_id', 'Referral Source Field ID', 'text', '');

        //Setting for the message field ID
        SettingsFields::add_field($group, $section, 'api_listings_message_field_id', 'Message Field ID', 'text', '');

        //Settings for the hidden field ID
        SettingsFields::add_field($group, $section, 'api_listings_hidden_field_id', 'Hidden Field ID', 'text', '');

        //Settings for the recaptcha site key
        SettingsFields::add_field($group, $section, 'api_listings_recaptcha_site_key', 'Recaptcha Site Key', 'text', '');

        //Settings for the details page top margin
        SettingsFields::add_field($group, $section, 'api_listings_details_page_margin', 'Details Page Top Margin', 'range', 0, array(
            'min' => 0,
            'max' => 400,
            'step' => 5,
            'unit' => 'px',
            'description' => 'Set the top margin of the details page'
        ));

        //Settings for the details page top margin on mobile
        SettingsFields::add_field($group, $section, 'api_listings_details_page_margin_mobile', 'Details Page Top Margin on Mobile', 'range', 0, array(
            'min' => 0,
            'max' => 400,
            'step' => 5,
            'unit' => 'px',
            'description' => 'Set the top margin of the details page on mobile'
        ));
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
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('api_listings_cards', array($this, 'api_listings_cards_callback'));
        add_shortcode('api_listing_details', array($this, 'api_listing_details_callback'));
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
            'allowedHosts' => ImageProxy::allowed_hosts(),
            'fileBase'     => sanitize_title(get_bloginfo('name') . '-home-listing'),
        ));

        ob_start();
        include BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'templates/listing-details.php';
        return ob_get_clean();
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
                $custom = BRM_API_LISTINGS_PLUGIN_PLUGIN_DIR . 'templates/listing-details.php';
                if (file_exists($custom)) {
                    return $custom;
                }
            }
        }
        return $template;
    }
}

Listings::get_instance();
