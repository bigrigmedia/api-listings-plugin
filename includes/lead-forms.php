<?php
/**
 * Lead forms
 *
 * Contact, tour and landing page lead form shortcodes, their settings pages,
 * and the shared honeypot / disclaimer markup.
 *
 * @package ListingsAPI
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class LeadForms {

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
        }

        add_action('init', array($this, 'register_shortcodes'));
    }

    /**
     * Add one settings page per form.
     */
    public function add_admin_menu() {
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
     * Contact form page callback
     */
    public function listing_contact_form_page() {
        SettingsFields::render_page('api_listings_contact_form_settings');
    }

    /**
     * Tour form page callback
     */
    public function listing_tour_form_page() {
        SettingsFields::render_page('api_listings_tour_form_settings');
    }

    /**
     * Landing page form page callback
     */
    public function listing_landing_form_page() {
        SettingsFields::render_page('api_listings_landing_form_settings');
    }

    /**
     * Register settings for all three forms.
     */
    public function register_settings() {
        // --- Contact Form Settings ---
        $group = 'api_listings_contact_form_settings';
        $section = 'api_listings_contact_form_section';

        add_settings_section(
            $section,
            'Contact Form Settings',
            array($this, 'contact_form_section_callback'),
            $group
        );

        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_action', 'Form Action', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_contact_method_id', 'Contact Method Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_referral_source_id', 'Referral Source Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_message_field_id', 'Message Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_bg_color', 'Background Color', 'color', '#ffffff');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_label_color', 'Label Color', 'color', '#000000');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_button_color', 'Submit Button Color', 'color', '#287092');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_contact_form_button_text_color', 'Submit Button Text Color', 'color', '#ffffff');

        // --- Tour Form Settings ---
        $group = 'api_listings_tour_form_settings';
        $section = 'api_listings_tour_form_section';

        add_settings_section(
            $section,
            'Tour Form Settings',
            array($this, 'tour_form_section_callback'),
            $group
        );

        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_action', 'Form Action', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_contact_method_id', 'Contact Method Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_tour_date_id', 'Tour Date Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_message_id', 'Message Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_bg_color', 'Background Color', 'color', '#ffffff');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_label_color', 'Label Color', 'color', '#000000');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_button_color', 'Submit Button Color', 'color', '#287092');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_tour_form_button_text_color', 'Submit Button Text Color', 'color', '#ffffff');

        // --- Landing Page Form Settings ---
        $group = 'api_listings_landing_form_settings';
        $section = 'api_listings_landing_form_section';

        add_settings_section(
            $section,
            'Landing Page Form Settings',
            array($this, 'landing_form_section_callback'),
            $group
        );

        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_action', 'Form Action', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_contact_method_id', 'Contact Method Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_tour_date_id', 'Tour Date Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_message_id', 'Message Field ID', 'text', '');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_bg_color', 'Background Color', 'color', '#ffffff');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_label_color', 'Label Color', 'color', '#000000');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_button_color', 'Submit Button Color', 'color', '#287092');
        SettingsFields::add_field($group, $section, 'api_listings_shortcode_landing_form_button_text_color', 'Submit Button Text Color', 'color', '#ffffff');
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
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('api_listings_contact_form', array($this, 'api_listings_contact_form_callback'));
        add_shortcode('api_listings_tour_form', array($this, 'api_listings_tour_form_callback'));
        add_shortcode('api_listings_landing_form', array($this, 'api_listings_landing_form_callback'));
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
}

LeadForms::get_instance();
