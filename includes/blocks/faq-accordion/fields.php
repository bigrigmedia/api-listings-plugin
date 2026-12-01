<?php
/**
 * Field group: FAQ intro blurb + repeater of question/answer accordions.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('acf_add_local_field_group')) {
    return;
}

acf_add_local_field_group(array(
    'key' => 'group_listings_api_faq_accordion',
    'title' => 'Listings API — FAQ accordion',
    'fields' => array(
        array(
            'key' => 'field_listings_api_faq_blurb',
            'label' => 'Blurb',
            'name' => 'faq_blurb',
            'type' => 'wysiwyg',
            'instructions' => 'Optional content shown above the accordions.',
            'tabs' => 'all',
            'toolbar' => 'full',
            'media_upload' => 1,
            'delay' => 0,
        ),
        array(
            'key' => 'field_listings_api_faq_items',
            'label' => 'Accordions',
            'name' => 'faq_items',
            'type' => 'repeater',
            'layout' => 'block',
            'collapsed' => 'field_listings_api_faq_item_question',
            'button_label' => 'Add question',
            'sub_fields' => array(
                array(
                    'key' => 'field_listings_api_faq_item_question',
                    'label' => 'Question',
                    'name' => 'question',
                    'type' => 'text',
                    'required' => 1,
                ),
                array(
                    'key' => 'field_listings_api_faq_item_answer',
                    'label' => 'Answer',
                    'name' => 'answer',
                    'type' => 'wysiwyg',
                    'tabs' => 'all',
                    'toolbar' => 'full',
                    'media_upload' => 1,
                    'delay' => 0,
                ),
            ),
        ),
    ),
    'location' => array(
        array(
            array(
                'param' => 'block',
                'operator' => '==',
                'value' => 'acf/faq-accordion',
            ),
        ),
    ),
    'active' => true,
));
