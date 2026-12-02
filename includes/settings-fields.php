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
