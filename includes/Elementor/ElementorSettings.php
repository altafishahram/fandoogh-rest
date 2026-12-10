<?php
namespace RMM\Elementor;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Small set of site-wide defaults owned by the Elementor integration.
 * Visual styling itself is controlled by Elementor widget controls and Site Settings.
 */
class ElementorSettings {

    const OPTION_KEY = 'rmm_elementor_defaults';

    public function __construct() {
        add_action('admin_menu', [$this, 'register_menu'], 99);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public static function get_settings() {
        $saved = get_option(self::OPTION_KEY, []);
        if (!is_array($saved)) {
            $saved = [];
        }

        $legacy_language = class_exists('RMM\\Core\\Settings')
            ? \\RMM\\Core\\Settings::get('default_language', 'fa')
            : 'fa';

        $languages = class_exists('RMM\\I18n\\MultiLangManager')
            ? \\RMM\\I18n\\MultiLangManager::get_all_languages()
            : ['fa' => ['native' => 'فارسی'], 'en' => ['native' => 'English']];

        $theme = isset($saved['default_theme']) ? sanitize_key($saved['default_theme']) : 'dark';
        if (!in_array($theme, ['light', 'dark'], true)) {
            $theme = 'dark';
        }

        $language = isset($saved['default_language']) ? sanitize_key($saved['default_language']) : sanitize_key($legacy_language);
        if (!isset($languages[$language])) {
            $language = 'fa';
        }

        return [
            'default_theme' => $theme,
            'default_language' => $language,
        ];
    }

    public static function get_default_theme() {
        $settings = self::get_settings();
        return $settings['default_theme'];
    }

    public static function get_default_language() {
        $settings = self::get_settings();
        return $settings['default_language'];
    }

    public function register_menu() {
        add_submenu_page(
            'elementor',
            __('تنظیمات منوی فندق', 'fondogh-online-menu'),
            __('تنظیمات فندق', 'fondogh-online-menu'),
            'manage_options',
            'rmm-elementor-settings',
            [$this, 'render_page']
        );
    }

    public function register_settings() {
        register_setting(
            'rmm_elementor_settings_group',
            self::OPTION_KEY,
            ['sanitize_callback' => [$this, 'sanitize_settings']]
        );

        add_settings_section(
            'rmm_elementor_defaults_section',
            __('تنظیمات پیش‌فرض منوی فندق', 'fondogh-online-menu'),
            function () {
                echo '<p>' . esc_html__('این گزینه‌ها فقط حالت اولیه نمایش منو را مشخص می‌کنند. استایل ویجت‌ها از تنظیمات خود Elementor کنترل می‌شود.', 'fondogh-online-menu') . '</p>';
            },
            'rmm-elementor-settings'
        );

        add_settings_field(
            'rmm_default_theme',
            __('حالت پیش‌فرض نمایش', 'fondogh-online-menu'),
            [$this, 'render_theme_field'],
            'rmm-elementor-settings',
            'rmm_elementor_defaults_section'
        );

        add_settings_field(
            'rmm_default_language',
            __('زبان پیش‌فرض منو', 'fondogh-online-menu'),
            [$this, 'render_language_field'],
            'rmm-elementor-settings',
            'rmm_elementor_defaults_section'
        );
    }

    public function sanitize_settings($input) {
        $input = is_array($input) ? $input : [];
        $languages = \\RMM\\I18n\\MultiLangManager::get_all_languages();

        $theme = isset($input['default_theme']) ? sanitize_key($input['default_theme']) : 'dark';
        $language = isset($input['default_language']) ? sanitize_key($input['default_language']) : 'fa';

        return [
            'default_theme' => in_array($theme, ['light', 'dark'], true) ? $theme : 'dark',
            'default_language' => isset($languages[$language]) ? $language : 'fa',
        ];
    }

    public function render_theme_field() {
        $settings = self::get_settings();
        ?>
        <select name="<?php echo esc_attr(self::OPTION_KEY); ?>[default_theme]">
            <option value="light" <?php selected($settings['default_theme'], 'light'); ?>><?php esc_html_e('روز (روشن)', 'fondogh-online-menu'); ?></option>
            <option value="dark" <?php selected($settings['default_theme'], 'dark'); ?>><?php esc_html_e('شب (تیره)', 'fondogh-online-menu'); ?></option>
        </select>
        <?php
    }

    public function render_language_field() {
        $settings = self::get_settings();
        $languages = \\RMM\\I18n\\MultiLangManager::get_all_languages();
        ?>
        <select name="<?php echo esc_attr(self::OPTION_KEY); ?>[default_language]">
            <?php foreach ($languages as $code => $language) : ?>
                <option value="<?php echo esc_attr($code); ?>" <?php selected($settings['default_language'], $code); ?>>
                    <?php echo esc_html($language['native'] ?? $language['name'] ?? strtoupper($code)); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    public function render_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('شما اجازه دسترسی به این بخش را ندارید.', 'fondogh-online-menu'));
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('تنظیمات Elementor برای منوی فندق', 'fondogh-online-menu'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('rmm_elementor_settings_group');
                do_settings_sections('rmm-elementor-settings');
                submit_button(__('ذخیره تنظیمات', 'fondogh-online-menu'));
                ?>
            </form>
        </div>
        <?php
    }
}
