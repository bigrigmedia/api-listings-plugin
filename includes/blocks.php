<?php
/**
 * Blocks
 *
 * ACF blocks used to keep layouts consistent across community sites. Each
 * block lives in includes/blocks/<name>/ (block.php, fields.php, template.php).
 *
 * @package ListingsAPI
 */

namespace ListingsAPI;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Blocks {

    /**
     * Block directory names under includes/blocks/. Each is registered as acf/<name>.
     */
    const BLOCKS = array(
        'listings-intro-dual-cta',
        'faq-accordion',
    );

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
        foreach (self::BLOCKS as $block) {
            require_once __DIR__ . '/blocks/' . $block . '/block.php';
        }

        // Register block categories
        add_filter('block_categories_all', array($this, 'register_block_categories'), 10, 2);

        // Set allowed block types
        add_filter('allowed_block_types', array($this, 'set_allowed_block_types'), 20, 2);
    }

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

        // If it's an array, add our blocks to it
        if (is_array($allowed_blocks)) {
            foreach (self::BLOCKS as $block) {
                $allowed_blocks[] = 'acf/' . $block;
            }
        }

        return $allowed_blocks;
    }
}

Blocks::get_instance();
