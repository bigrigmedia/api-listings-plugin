<?php
/**
 * FAQ accordion: optional blurb followed by question/answer accordions.
 *
 * @var array $block      Block settings and attributes.
 * @var bool  $is_preview True when rendering inside the block editor.
 */

if (!defined('ABSPATH')) {
    exit;
}

$blurb = get_field('faq_blurb');
$items = get_field('faq_items');
$items = is_array($items) ? $items : array();

// frontend.js isn't loaded in the editor, so answers stay expanded there for editing.
$is_preview = !empty($is_preview);

$block_id = !empty($block['id']) ? sanitize_html_class($block['id']) : wp_unique_id('faq-');

$wrapper_classes = array('listings-api-faq-block');
if (!empty($block['className'])) {
    $extra = preg_split('/\s+/', $block['className'], -1, PREG_SPLIT_NO_EMPTY);
    foreach ($extra as $c) {
        $wrapper_classes[] = sanitize_html_class($c);
    }
}

$wrapper_attributes = get_block_wrapper_attributes(array(
    'class' => implode(' ', array_unique($wrapper_classes)),
));
?>
<div <?php echo $wrapper_attributes; ?>>
    <div class="listings-api-faq-block__inner">
        <?php if ($blurb) : ?>
            <div class="listings-api-faq-block__blurb">
                <?php echo $blurb; ?>
            </div>
        <?php endif; ?>

        <?php if ($items) : ?>
            <div class="listings-api-faq-block__items js-faq-accordion">
                <?php foreach ($items as $index => $item) :
                    $question = isset($item['question']) ? $item['question'] : '';
                    $answer = isset($item['answer']) ? $item['answer'] : '';

                    if ($question === '') {
                        continue;
                    }

                    if (!$is_preview && function_exists('listings_api_faq_schema_items')) {
                        listings_api_faq_schema_items(array(
                            'question' => $question,
                            'answer' => $answer,
                        ));
                    }

                    $button_id = $block_id . '-question-' . $index;
                    $panel_id = $block_id . '-answer-' . $index;
                ?>
                    <div class="listings-api-faq-block__item<?php echo $is_preview ? ' is-open' : ''; ?>">
                        <h3 class="listings-api-faq-block__question">
                            <button
                                type="button"
                                class="listings-api-faq-block__toggle js-faq-toggle"
                                id="<?php echo esc_attr($button_id); ?>"
                                aria-controls="<?php echo esc_attr($panel_id); ?>"
                                aria-expanded="<?php echo $is_preview ? 'true' : 'false'; ?>"
                            >
                                <span class="listings-api-faq-block__question-text"><?php echo esc_html($question); ?></span>
                                <span class="listings-api-faq-block__icon" aria-hidden="true"></span>
                            </button>
                        </h3>
                        <div
                            class="listings-api-faq-block__answer"
                            id="<?php echo esc_attr($panel_id); ?>"
                            role="region"
                            aria-labelledby="<?php echo esc_attr($button_id); ?>"
                            <?php echo $is_preview ? '' : 'hidden'; ?>
                        >
                            <div class="listings-api-faq-block__answer-inner">
                                <?php echo $answer; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($is_preview) : ?>
            <p class="listings-api-faq-block__placeholder"><?php esc_html_e('Add questions in the block settings sidebar.', 'textdomain'); ?></p>
        <?php endif; ?>
    </div>
</div>
