<?php
namespace RMM\Core;

if (!defined('ABSPATH')) {
    exit;
}

class Assets {

    /**
     * Return a modification-time-based asset version so browsers and page caches fetch
     * changed plugin assets even when the public plugin version is unchanged.
     *
     * @param string $relative_path Path relative to the plugin root.
     * @return string
     */
    private static function get_asset_version($relative_path) {
        $asset_path = RMM_PLUGIN_PATH . ltrim((string) $relative_path, '/');
        if (is_file($asset_path)) {
            $modified = filemtime($asset_path);
            if ($modified) {
                return (string) $modified;
            }
        }

        return (string) RMM_VERSION;
    }

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'register_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'register_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'optimize_view_only_mode'], 99);
        add_filter('woocommerce_add_to_cart_fragments', [$this, 'add_floating_cart_fragments']);
    }

    public function register_admin_assets() {
        wp_enqueue_style(
            'rmm-admin-ui',
            RMM_PLUGIN_URL . 'assets/css/admin-ui.css',
            [],
            self::get_asset_version('assets/css/admin-ui.css')
        );
    }

    public function register_frontend_assets() {
        // Frontend styles are split into ordered, cacheable layers; the final layer contains the Modern menu presentation.
        wp_register_style(
            'rmm-frontend-menu-base',
            RMM_PLUGIN_URL . 'assets/css/frontend-menu-base.css',
            [],
            self::get_asset_version('assets/css/frontend-menu-base.css')
        );

        wp_register_style(
            'rmm-frontend-menu-widgets',
            RMM_PLUGIN_URL . 'assets/css/frontend-menu-widgets.css',
            ['rmm-frontend-menu-base'],
            self::get_asset_version('assets/css/frontend-menu-widgets.css')
        );

        // Preserve the public handle and make it the final layer in the chain.
        wp_register_style(
            'rmm-frontend-menu',
            RMM_PLUGIN_URL . 'assets/css/frontend-menu-modern.css',
            ['rmm-frontend-menu-widgets'],
            self::get_asset_version('assets/css/frontend-menu-modern.css')
        );

        // Theme fallbacks load after structural styles but remain lower-specificity
        // than Elementor-generated widget selectors and user-authored CSS.
        wp_register_style(
            'rmm-tastymenu-grid-theme',
            RMM_PLUGIN_URL . 'assets/css/tastymenu-grid-theme.css',
            ['rmm-frontend-menu'],
            self::get_asset_version('assets/css/tastymenu-grid-theme.css')
        );

        // Register core frontend scripts
        wp_register_script(
            'rmm-frontend-menu',
            RMM_PLUGIN_URL . 'assets/js/frontend-menu.js',
            ['jquery'],
            self::get_asset_version('assets/js/frontend-menu.js'),
            true
        );

        // Category Sheet widget (independent from the classic Category Bar)
        wp_register_style(
            'rmm-category-sheet',
            RMM_PLUGIN_URL . 'assets/css/category-sheet.css',
            ['rmm-frontend-menu'],
            self::get_asset_version('assets/css/category-sheet.css')
        );

        wp_register_script(
            'rmm-category-sheet',
            RMM_PLUGIN_URL . 'assets/js/category-sheet.js',
            ['jquery', 'rmm-frontend-menu'],
            self::get_asset_version('assets/js/category-sheet.js'),
            true
        );

        // Get current active branch and mode
        $active_branch_id = \RMM\Branches\BranchContext::get_active_branch_id();
        $branch_mode = \RMM\Branches\BranchContext::get_branch_mode($active_branch_id);
        $curr_lang = class_exists('RMM\\I18n\\MultiLangManager') ? \RMM\I18n\MultiLangManager::get_current_language() : 'fa';
        $ui_strings = class_exists('RMM\\I18n\\MultiLangManager') ? \RMM\I18n\MultiLangManager::get_all_ui_strings($curr_lang) : [];
        $default_theme = class_exists('RMM\\Elementor\\ElementorSettings') ? \RMM\Elementor\ElementorSettings::get_default_theme() : 'dark';

        wp_localize_script('rmm-frontend-menu', 'rmmConfig', [
            'ajax_url'        => admin_url('admin-ajax.php'),
            'wc_ajax_url'     => class_exists('WC_AJAX') ? \WC_AJAX::get_endpoint('%%endpoint%%') : '',
            'nonce'           => wp_create_nonce('rmm_frontend_nonce'),
            'rest_url'        => esc_url_raw(rest_url('rmm/v1/')),
            'rest_nonce'      => wp_create_nonce('wp_rest'),
            'active_branch'   => $active_branch_id,
            'active_lang'     => $curr_lang,
            'active_direction' => (class_exists('RMM\\I18n\\MultiLangManager') && \RMM\I18n\MultiLangManager::is_rtl()) ? 'rtl' : 'ltr',
            'default_theme'   => $default_theme,
            'operation_mode'     => $branch_mode,
            'is_view_only'       => ($branch_mode === 'view_only'),
            'catalog_hide_price' => (\RMM\Core\Settings::get('catalog_hide_price', 'no') === 'yes'),
            'whatsapp_number'    => \RMM\Core\Settings::get('whatsapp_number', ''),
            'currency_symbol'    => function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : 'تومان',
            'cart_url'            => function_exists('wc_get_cart_url') ? esc_url_raw(wc_get_cart_url()) : esc_url_raw(home_url('/')),
            'strings'         => $ui_strings
        ]);

        // Keep menu interactions and cart feedback available on every frontend
        // page where this plugin can render Elementor or shortcode content.
        wp_enqueue_style('rmm-frontend-menu');
        wp_enqueue_style('rmm-tastymenu-grid-theme');
        wp_enqueue_script('rmm-frontend-menu');
    }

    /**
     * Refresh floating mini-cart count and subtotal in WooCommerce AJAX fragments.
     *
     * @param array $fragments
     * @return array
     */
    public function add_floating_cart_fragments($fragments) {
        if (!function_exists('WC') || !WC()->cart) {
            return $fragments;
        }

        $count = (int) WC()->cart->get_cart_contents_count();
        $total = WC()->cart->get_cart_subtotal();

        $fragments['#rmm-cart-count'] = '<span class="rmm-cart-badge-count" id="rmm-cart-count" data-count="' . esc_attr($count) . '">' . esc_html($count) . '</span>';
        $fragments['#rmm-cart-total'] = '<span class="rmm-cart-total" id="rmm-cart-total">' . wp_kses_post($total) . '</span>';

        return $fragments;
    }

    /**
     * Cache-friendly performance optimization:
     * In view_only mode, remove WooCommerce checkout & cart scripts
     */
    public function optimize_view_only_mode() {
        $active_branch_id = \RMM\Branches\BranchContext::get_active_branch_id();
        $is_view_only = \RMM\Branches\BranchContext::get_branch_mode($active_branch_id) === 'view_only';

        if ($is_view_only && !is_admin()) {
            // Dequeue cart fragments which causes excessive AJAX requests
            wp_dequeue_script('wc-cart-fragments');
            wp_dequeue_script('wc-add-to-cart');
            
            // Optionally dequeue cart styles if checkout is disabled
            if (!is_cart() && !is_checkout()) {
                wp_dequeue_style('woocommerce-layout');
            }
        }
    }
}
