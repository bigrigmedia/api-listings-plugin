<?php
/**
 * Settings field utilities
 *
 * Shared helpers used by every settings page in the plugin to register
 * options, render their inputs, and render the options page wrapper.
 *
 * @package ListingsAPI
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class SettingsFields {

    /**
     * Slug of the plugin's top-level admin menu. It is also the slug of the main
     * "API Listings" settings page, which is the menu's first item.
     */
    const MENU_SLUG = 'brm-api-listings';

    /**
     * Settings page slugs that were moved from Settings to the plugin's own menu.
     * Old options-general.php?page=... links are redirected for these.
     */
    const MOVED_PAGES = array(
        'brm-api-listings',
        'brm-api-listings-contact-form',
        'brm-api-listings-tour-form',
        'brm-api-listings-landing-form',
        'brm-api-markup',
    );

    /**
     * Add a page under the plugin's top-level menu.
     *
     * @param string   $slug       Page slug (?page=...).
     * @param string   $page_title Title shown in the page's <h1> and browser tab.
     * @param string   $menu_title Label shown in the admin menu.
     * @param callable $callback   Page render callback.
     * @return string|false Hook suffix.
     */
    public static function add_page($slug, $page_title, $menu_title, $callback) {
        return add_submenu_page(self::MENU_SLUG, $page_title, $menu_title, 'manage_options', $slug, $callback);
    }

    /**
     * Redirect old Settings > ... links (options-general.php?page=brm-api-*) to the
     * new menu location.
     */
    public static function redirect_moved_pages() {
        global $pagenow;

        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ('options-general.php' !== $pagenow || !in_array($page, self::MOVED_PAGES, true)) {
            return;
        }

        $args = wp_unslash($_GET);
        wp_safe_redirect(add_query_arg(array_map('rawurlencode', $args), admin_url('admin.php')));
        exit;
    }

    /**
     * Register an option and add its field to a settings section.
     *
     * The field ID is always "{$option_name}_field".
     *
     * @param string $group       Settings group / page slug passed to settings_fields().
     * @param string $section     Settings section ID.
     * @param string $option_name Option name stored in wp_options.
     * @param string $label       Field label.
     * @param string $type        One of text, checkbox, color, range, image.
     * @param mixed  $default     Default value.
     * @param array  $extra       Extra render args (range: min, max, step, unit, description).
     */
    public static function add_field($group, $section, $option_name, $label, $type, $default = '', $extra = array()) {
        register_setting($group, $option_name);

        add_settings_field(
            $option_name . '_field',
            $label,
            array(__CLASS__, 'render_field'),
            $group,
            $section,
            array_merge(
                array(
                    'type' => $type,
                    'option_name' => $option_name,
                    'default' => $default,
                ),
                $extra
            )
        );
    }

    /**
     * Render a standard options page for a settings group.
     *
     * @param string $group Settings group / page slug.
     */
    public static function render_page($group) {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <?php
            // Pages outside Settings don't get the "Settings saved." notice automatically.
            settings_errors();
            ?>
            <form method="post" action="options.php">
                <?php
                settings_fields($group);
                do_settings_sections($group);
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Modular settings field callback
     */
    public static function render_field($args) {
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
}
