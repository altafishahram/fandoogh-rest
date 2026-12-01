<?php
namespace RMM\DesignSystem;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Synchronizes the active Design System theme with Elementor's four system
 * colors and four system typography presets. Custom Elementor globals remain
 * untouched.
 */
class ElementorBridge {

    public static function is_available() {
        return class_exists('\Elementor\Plugin')
            && isset(\Elementor\Plugin::$instance)
            && isset(\Elementor\Plugin::$instance->kits_manager);
    }

    public static function get_status() {
        if (!self::is_available()) {
            return [
                'available' => false,
                'message' => __('المنتور فعال نیست.', 'fondogh-online-menu'),
            ];
        }

        try {
            $kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
            $kit_id = is_object($kit) && method_exists($kit, 'get_main_id') ? (int) $kit->get_main_id() : 0;
            if ($kit_id <= 0) {
                return [
                    'available' => false,
                    'message' => __('کیت فعال المنتور پیدا نشد.', 'fondogh-online-menu'),
                ];
            }
            return [
                'available' => true,
                'kit_id' => $kit_id,
                'message' => __('اتصال به Global Styles المنتور آماده است.', 'fondogh-online-menu'),
            ];
        } catch (\Throwable $e) {
            return [
                'available' => false,
                'message' => __('دریافت تنظیمات کیت المنتور ممکن نیست.', 'fondogh-online-menu'),
            ];
        }
    }

    public static function map_colors($rows, $tokens) {
        $map = [
            'primary' => ['title' => 'Primary', 'color' => isset($tokens['primary']) ? $tokens['primary'] : '#0369a1'],
            'secondary' => ['title' => 'Secondary', 'color' => isset($tokens['text_secondary']) ? $tokens['text_secondary'] : '#475569'],
            'text' => ['title' => 'Text', 'color' => isset($tokens['text']) ? $tokens['text'] : '#0f172a'],
            'accent' => ['title' => 'Accent', 'color' => isset($tokens['primary_hover']) ? $tokens['primary_hover'] : '#0369a1'],
        ];

        return self::upsert_rows($rows, $map, 'color');
    }

    public static function map_typography($rows, $tokens) {
        $family = isset($tokens['font_family']) ? self::get_primary_font_family($tokens['font_family']) : 'Vazirmatn';
        $map = [
            'primary' => self::font_row('Primary', $family, isset($tokens['title_size']) ? $tokens['title_size'] : '16px', isset($tokens['font_weight']) ? $tokens['font_weight'] : '600', $tokens),
            'secondary' => self::font_row('Secondary', $family, isset($tokens['title_size']) ? $tokens['title_size'] : '16px', isset($tokens['font_weight']) ? $tokens['font_weight'] : '600', $tokens),
            'text' => self::font_row('Text', $family, isset($tokens['desc_size']) ? $tokens['desc_size'] : '13px', '400', $tokens),
            'accent' => self::font_row('Accent', $family, isset($tokens['price_size']) ? $tokens['price_size'] : '15px', '700', $tokens),
        ];

        return self::upsert_rows($rows, $map, null);
    }

    private static function font_row($title, $family, $size, $weight, $tokens) {
        $row = [
            'title' => $title,
            'typography_typography' => 'custom',
            'typography_font_family' => $family,
            'typography_font_size' => self::parse_size($size),
            'typography_font_weight' => (string) $weight,
        ];
        if (!empty($tokens['line_height'])) {
            $row['typography_line_height'] = self::parse_size($tokens['line_height']);
        }
        if (!empty($tokens['letter_spacing'])) {
            $row['typography_letter_spacing'] = self::parse_size($tokens['letter_spacing']);
        }
        return $row;
    }

    private static function parse_size($value) {
        if (is_numeric($value)) {
            return ['unit' => 'px', 'size' => (float) $value];
        }
        if (preg_match('/^([0-9]+(?:\.[0-9]+)?)(px|rem|em|vw)$/i', (string) $value, $match)) {
            return ['unit' => strtolower($match[2]), 'size' => (float) $match[1]];
        }
        return ['unit' => 'px', 'size' => 16];
    }

    private static function get_primary_font_family($value) {
        $parts = explode(',', (string) $value);
        $family = trim($parts[0], " \t\n\r\0\x0B\"'");
        return $family !== '' ? $family : 'Vazirmatn';
    }

    private static function upsert_rows($rows, $map, $value_key) {
        if (!is_array($rows)) {
            $rows = [];
        }

        $rows = array_values($rows);
        foreach ($map as $id => $values) {
            $found = false;
            foreach ($rows as $index => $row) {
                if (is_array($row) && isset($row['_id']) && (string) $row['_id'] === (string) $id) {
                    $updates = $values;
                    unset($updates['title']);
                    $rows[$index] = array_merge($row, $updates);
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $row = ['_id' => $id];
                if ($value_key !== null) {
                    $row[$value_key] = $values[$value_key];
                    $row['title'] = $values['title'];
                } else {
                    $row = array_merge($row, $values);
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }

    public static function sync($settings) {
        if (!self::is_available()) {
            return ['success' => false, 'message' => __('افزونه Elementor فعال نیست.', 'fondogh-online-menu')];
        }

        if (!current_user_can('edit_theme_options')) {
            return ['success' => false, 'message' => __('مجوز ویرایش تنظیمات سراسری المنتور وجود ندارد.', 'fondogh-online-menu')];
        }

        try {
            $kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
            if (!is_object($kit) || !method_exists($kit, 'get_settings') || !method_exists($kit, 'update_settings')) {
                return ['success' => false, 'message' => __('کیت فعال المنتور در دسترس نیست.', 'fondogh-online-menu')];
            }
            if (method_exists($kit, 'is_editable_by_current_user') && !$kit->is_editable_by_current_user()) {
                return ['success' => false, 'message' => __('کیت فعال المنتور قابل ویرایش نیست.', 'fondogh-online-menu')];
            }

            $mode = isset($settings['default_theme']) && $settings['default_theme'] === 'light' ? 'light' : 'dark';
            $tokens = isset($settings[$mode]) && is_array($settings[$mode])
                ? $settings[$mode]
                : TokenSchema::get_default_tokens($mode);

            $colors = self::map_colors($kit->get_settings('system_colors'), $tokens);
            $typography = self::map_typography($kit->get_settings('system_typography'), $tokens);

            // update_settings merges only these two repeater controls into the kit,
            // preserving all unrelated Site Settings. Clear Elementor's generated CSS cache.
            $kit->update_settings([
                'system_colors' => $colors,
                'system_typography' => $typography,
            ]);

            $elementor = \\Elementor\\Plugin::$instance;
            if (isset($elementor->files_manager) && method_exists($elementor->files_manager, 'clear_cache')) {
                $elementor->files_manager->clear_cache();
            }

            return [
                'success' => true,
                'kit_id' => method_exists($kit, 'get_main_id') ? (int) $kit->get_main_id() : 0,
                'message' => __('رنگ‌ها و فونت‌های سیستمی المنتور به‌روزرسانی شدند.', 'fondogh-online-menu'),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => __('هنگام همگام‌سازی با المنتور خطایی رخ داد.', 'fondogh-online-menu')];
        }
    }
}
