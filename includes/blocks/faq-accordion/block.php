<?php
/**
 * Listings API — FAQ accordion block (intro blurb + question/answer accordions).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('acf/init', function () {
    if (!function_exists('acf_register_block_type')) {
        return;
    }

    require_once __DIR__ . '/fields.php';

    acf_register_block_type(array(
        'name' => 'faq-accordion',
        'title' => __('FAQ accordion', 'textdomain'),
        'description' => __('Optional intro blurb followed by expandable question and answer accordions.', 'textdomain'),
        'category' => 'brm-api-listings',
        'icon' => 'editor-help',
        'keywords' => array('faq', 'accordion', 'questions'),
        'mode' => 'preview',
        'supports' => array(
            'align' => array('wide', 'full'),
            'anchor' => true,
            'jsx' => true,
        ),
        'render_template' => __DIR__ . '/template.php',
    ));
});

/**
 * Collect FAQ entries rendered on the current request for the FAQPage schema.
 *
 * @param array|null $item Array with 'question' and 'answer' keys, or null to only read.
 * @return array Collected entries.
 */
function listings_api_faq_schema_items($item = null) {
    static $items = array();

    if (is_array($item) && !empty($item['question'])) {
        $items[md5($item['question'])] = $item;
    }

    return $items;
}

// One FAQPage per page: Google flags duplicate FAQPage entities when multiple blocks are used.
add_action('wp_footer', function () {
    $items = listings_api_faq_schema_items();

    if (!$items) {
        return;
    }

    $allowed_answer_tags = array(
        'h1' => array(), 'h2' => array(), 'h3' => array(), 'h4' => array(), 'h5' => array(), 'h6' => array(),
        'br' => array(), 'ol' => array(), 'ul' => array(), 'li' => array(), 'p' => array(), 'div' => array(),
        'b' => array(), 'strong' => array(), 'i' => array(), 'em' => array(),
        'a' => array('href' => array()),
    );

    $entities = array();
    foreach ($items as $item) {
        $answer = trim(wp_kses($item['answer'], $allowed_answer_tags));

        if ($answer === '') {
            continue;
        }

        $entities[] = array(
            '@type' => 'Question',
            'name' => wp_strip_all_tags($item['question']),
            'acceptedAnswer' => array(
                '@type' => 'Answer',
                'text' => $answer,
            ),
        );
    }

    if (!$entities) {
        return;
    }

    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $entities,
    );

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>' . "\n";
});
