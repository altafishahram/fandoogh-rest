<?php
namespace RMM\Branches;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public branch information shortcode.
 *
 * Usage:
 * [rmm_branch_info]
 * [rmm_branch_info id="12"]
 * [rmm_branch_info fields="name,phone,address,hours,branch_style,short_description"]
 */
class BranchInfoShortcode {

    public function __construct() {
        add_shortcode('rmm_branch_info', [$this, 'render']);
    }

    public function render($atts = [], $content = null) {
        $atts = shortcode_atts([
            'id'        => 0,
            'branch_id' => 0,
            'fields'    => 'name,phone,address,hours,branch_style,short_description',
            'class'     => '',
        ], $atts, 'rmm_branch_info');

        $branch_id = absint($atts['branch_id'] ?: $atts['id']);
        if (!$branch_id) {
            $branch_id = BranchContext::get_active_branch_id();
        }

        if (!$branch_id || !taxonomy_exists(BranchTaxonomy::TAXONOMY)) {
            return '';
        }

        $branch = get_term($branch_id, BranchTaxonomy::TAXONOMY);
        if (!$branch || is_wp_error($branch)) {
            return '';
        }

        $allowed_fields = ['name', 'phone', 'address', 'hours', 'branch_style', 'short_description'];
        $requested_fields = array_filter(array_map('sanitize_key', explode(',', (string) $atts['fields'])));
        $fields = array_values(array_intersect($allowed_fields, $requested_fields));
        if (empty($fields)) {
            return '';
        }

        $labels = [
            'name'              => __('نام شعبه', 'fondogh-online-menu'),
            'phone'             => __('شماره تماس', 'fondogh-online-menu'),
            'address'           => __('آدرس', 'fondogh-online-menu'),
            'hours'             => __('ساعات کاری', 'fondogh-online-menu'),
            'branch_style'      => __('سبک فعالیت', 'fondogh-online-menu'),
            'short_description' => __('توضیحات', 'fondogh-online-menu'),
        ];

        $language = \RMM\I18n\MultiLangManager::get_current_language();
        $values = [
            'name'              => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'name', $language) ?: $branch->name,
            'phone'             => get_term_meta($branch_id, '_rmm_phone', true),
            'address'           => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'address', $language) ?: get_term_meta($branch_id, '_rmm_address', true),
            'hours'             => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'hours', $language) ?: get_term_meta($branch_id, '_rmm_hours', true),
            'branch_style'      => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'branch_style', $language) ?: get_term_meta($branch_id, '_rmm_branch_style', true),
            'short_description' => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'short_description', $language) ?: get_term_meta($branch_id, '_rmm_short_description', true),
        ];

        $classes = ['rmm-branch-info'];
        $custom_classes = preg_split('/\\s+/', (string) $atts['class']);
        foreach ($custom_classes as $custom_class) {
            $custom_class = sanitize_html_class($custom_class);
            if ($custom_class !== '') {
                $classes[] = $custom_class;
            }
        }

        $items = '';
        foreach ($fields as $field) {
            $value = isset($values[$field]) ? trim((string) $values[$field]) : '';
            if ($value === '') {
                continue;
            }

            $items .= '<div class="rmm-branch-info__item rmm-branch-info__item--' . esc_attr($field) . '">';
            $items .= '<span class="rmm-branch-info__label">' . esc_html($labels[$field]) . '</span>';
            $items .= '<div class="rmm-branch-info__value">' . nl2br(esc_html($value)) . '</div>';
            $items .= '</div>';
        }

        if ($items === '') {
            return '';
        }

        return '<div class="' . esc_attr(implode(' ', $classes)) . '" data-branch-id="' . esc_attr($branch_id) . '">' . $items . '</div>';
    }
}
