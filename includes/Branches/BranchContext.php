<?php
namespace RMM\Branches;

if (!defined('ABSPATH')) {
    exit;
}

class BranchContext {

    const COOKIE_NAME = 'rmm_selected_branch';
    private static $current_branch_id = null;

    public function __construct() {
        // Init branch context early
        add_action('init', [$this, 'init_branch_from_request'], 20);
        add_action('wp', [$this, 'resolve_branch_from_page'], 1);
        add_action('rest_api_init', [$this, 'register_rest_endpoints']);

        // WooCommerce Price and Stock Filters
        add_filter('woocommerce_product_get_price', [$this, 'filter_product_price'], 10, 2);
        add_filter('woocommerce_product_get_regular_price', [$this, 'filter_product_regular_price'], 10, 2);
        add_filter('woocommerce_product_get_sale_price', [$this, 'filter_product_sale_price'], 10, 2);
        add_filter('woocommerce_product_is_in_stock', [$this, 'filter_product_stock'], 10, 2);

        // Cart validation, checkout isolation, and recalculation
        add_filter('woocommerce_add_to_cart_validation', [$this, 'validate_add_to_cart'], 10, 4);
        add_action('woocommerce_store_api_validate_add_to_cart', [$this, 'validate_store_api_add_to_cart'], 10, 2);
        add_filter('woocommerce_update_cart_validation', [$this, 'validate_update_cart_item'], 10, 4);
        add_filter('woocommerce_add_cart_item_data', [$this, 'attach_branch_to_cart_item'], 10, 4);
        add_action('woocommerce_before_calculate_totals', [$this, 'enforce_cart_branch_prices'], 20, 1);
        add_action('woocommerce_check_cart_items', [$this, 'validate_cart_items_hook'], 10);
        add_action('woocommerce_after_checkout_validation', [$this, 'validate_checkout_after_validation'], 10, 2);
        add_action('woocommerce_checkout_process', [$this, 'validate_cart_items_hook'], 10);
        add_action('woocommerce_checkout_create_order', [$this, 'guard_order_creation_branch_isolation'], 10, 2);
        add_action('woocommerce_store_api_checkout_update_order_from_request', [$this, 'validate_store_api_checkout'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'save_branch_to_order_item'], 10, 4);

        // Cleanup hooks
        add_action('before_delete_post', function ($post_id) {
            if (get_post_type($post_id) === 'product') {
                InventoryRepository::delete_for_product($post_id);
            }
        });
        add_action('delete_rmm_branch', function ($term_id) {
            InventoryRepository::delete_for_branch($term_id);
        });
    }

    /**
     * Resolve current branch ID from URL param, Cookie, or Default
     */
    public static function get_active_branch_id() {
        if (!taxonomy_exists(BranchTaxonomy::TAXONOMY)) {
            return 0; // Taxonomy not registered yet; do not cache 0 prematurely
        }

        if (self::$current_branch_id !== null) {
            return self::$current_branch_id;
        }

        // 1. Check URL query param (?branch=12). This is a preview for the
        // current request only: writing the cookie is exclusively done by the
        // explicit POST /set-branch endpoint, so GET has no side effects.
        if (!empty($_GET['branch'])) {
            $branch_param = absint($_GET['branch']);
            if (term_exists($branch_param, BranchTaxonomy::TAXONOMY)) {
                self::$current_branch_id = $branch_param;
                return self::$current_branch_id;
            }
        }

        // 2. Check Cookie
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            $cookie_branch = absint($_COOKIE[self::COOKIE_NAME]);
            if (term_exists($cookie_branch, BranchTaxonomy::TAXONOMY)) {
                self::$current_branch_id = $cookie_branch;
                return self::$current_branch_id;
            }
        }

        // 3. Fallback: First published branch
        $branches = get_terms([
            'taxonomy'   => BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
            'number'     => 1,
            'orderby'    => 'term_id',
            'order'      => 'ASC',
        ]);

        if (!empty($branches) && !is_wp_error($branches)) {
            self::$current_branch_id = $branches[0]->term_id;
            return self::$current_branch_id;
        }

        self::$current_branch_id = 0;
        return 0;
    }

    /**
     * Get operation mode of branch (or fallback to global)
     */
    public static function get_branch_mode($branch_id = null) {
        if ($branch_id === null) {
            $branch_id = self::get_active_branch_id();
        }

        if ($branch_id) {
            $mode = get_term_meta($branch_id, '_rmm_mode', true);
            if ($mode && $mode !== 'global') {
                return $mode;
            }
        }

        return \RMM\Core\Settings::get('operation_mode', 'online_delivery');
    }

    /**
     * Reset the request-scoped active branch cache.
     */
    public static function reset_active_branch_cache() {
        self::$current_branch_id = null;
    }

    /**
     * Set branch cookie securely (HttpOnly and SameSite flags)
     */
    public static function set_branch_cookie($branch_id) {
        if (!headers_sent()) {
            $options = [
                'expires'  => time() + (86400 * 30),
                'path'     => COOKIEPATH ?: '/',
                'domain'   => COOKIE_DOMAIN ?: '',
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ];
            setcookie(self::COOKIE_NAME, absint($branch_id), $options);
        }
    }

    public function init_branch_from_request() {
        self::get_active_branch_id();
    }

    /**
     * Resolve the branch from its assigned public page.
     */
    public function resolve_branch_from_page() {
        if (!empty($_GET['branch']) || !is_singular('page')) {
            return;
        }

        $page_id = absint(get_queried_object_id());
        if (!$page_id) {
            return;
        }

        $terms = get_terms([
            'taxonomy'   => BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
            'number'     => 1,
            'fields'     => 'ids',
            'meta_query' => [[
                'key'     => '_rmm_branch_page_id',
                'value'   => $page_id,
                'compare' => '=',
            ]],
        ]);

        if (!empty($terms) && !is_wp_error($terms)) {
            self::$current_branch_id = absint($terms[0]);
        }
    }

    /**
     * Return the public URL assigned to a branch, preserving table/language context.
     */
    public static function get_branch_page_url($branch_id, $extra_args = []) {
        $page_id = absint(get_term_meta(absint($branch_id), '_rmm_branch_page_id', true));
        if (!$page_id || get_post_status($page_id) !== 'publish') {
            return '';
        }

        $url = get_permalink($page_id);
        if (!$url) {
            return '';
        }

        $args = is_array($extra_args) ? $extra_args : [];
        foreach (['table', 'lang'] as $key) {
            if (!isset($args[$key]) && isset($_GET[$key])) {
                $args[$key] = sanitize_text_field(wp_unslash($_GET[$key]));
            }
        }

        return !empty($args) ? add_query_arg($args, $url) : $url;
    }

    /**
     * REST Endpoints
     */
    public function register_rest_endpoints() {
        // Read-only branch menu and inventory sync (No side-effects on GET)
        register_rest_route('rmm/v1', '/branch-menu-sync', [
            'methods'             => 'GET',
            'callback'            => [$this, 'rest_sync_branch_menu'],
            'permission_callback' => '__return_true',
            'args'                => [
                'branch_id' => [
                    'required'          => true,
                    'validate_callback' => function ($param) {
                        return is_numeric($param);
                    }
                ]
            ]
        ]);

        // Explicit POST endpoint to set active branch cookie safely
        register_rest_route('rmm/v1', '/set-branch', [
            'methods'             => 'POST',
            'callback'            => [$this, 'rest_set_branch'],
            'permission_callback' => '__return_true',
            'args'                => [
                'branch_id' => [
                    'required'          => true,
                    'validate_callback' => function ($param) {
                        return is_numeric($param);
                    }
                ]
            ]
        ]);
    }

    /**
     * GET endpoint: sync branch info & inventory without side-effects
     */
    public function rest_sync_branch_menu(\WP_REST_Request $request) {
        $branch_id = absint($request->get_param('branch_id'));
        $branch = get_term($branch_id, BranchTaxonomy::TAXONOMY);

        if (!$branch || is_wp_error($branch)) {
            return new \WP_Error('rmm_invalid_branch', __('شعبه نامعتبر است', 'fondogh-online-menu'), ['status' => 404]);
        }

        $inventory = InventoryRepository::get_branch_inventory($branch_id);
        $is_open   = get_term_meta($branch_id, '_rmm_is_open', true) !== '0';
        $mode      = self::get_branch_mode($branch_id);
        $language  = \RMM\I18n\MultiLangManager::get_current_language();

        return rest_ensure_response([
            'success'   => true,
            'branch'    => [
                'id'       => $branch->term_id,
                'name'     => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'name', $language) ?: $branch->name,
                'is_open'  => $is_open,
                'mode'     => $mode,
                'phone'    => get_term_meta($branch_id, '_rmm_phone', true),
                'address'  => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'address', $language) ?: get_term_meta($branch_id, '_rmm_address', true),
                'hours'    => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'hours', $language) ?: get_term_meta($branch_id, '_rmm_hours', true),
                'branch_style' => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'branch_style', $language) ?: get_term_meta($branch_id, '_rmm_branch_style', true),
                'short_description' => \RMM\I18n\MultiLangManager::get_branch_translation($branch_id, 'short_description', $language) ?: get_term_meta($branch_id, '_rmm_short_description', true),
            ],
            'inventory' => $inventory,
        ]);
    }

    /**
     * POST endpoint: switch active branch and set secure cookie
     */
    public function rest_set_branch(\WP_REST_Request $request) {
        $branch_id = absint($request->get_param('branch_id'));
        $branch = get_term($branch_id, BranchTaxonomy::TAXONOMY);

        if (!$branch || is_wp_error($branch)) {
            return new \WP_Error('rmm_invalid_branch', __('شعبه نامعتبر است', 'fondogh-online-menu'), ['status' => 404]);
        }

        self::set_branch_cookie($branch_id);
        self::$current_branch_id = $branch_id;

        return rest_ensure_response([
            'success'   => true,
            'branch_id' => $branch_id,
            'message'   => __('شعبه با موفقیت انتخاب شد.', 'fondogh-online-menu'),
        ]);
    }

    /**
     * WooCommerce Price Filter: Regular Price
     */
    public function filter_product_regular_price($price, $product) {
        if (is_admin() && !wp_doing_ajax()) {
            return $price;
        }

        $branch_id = self::get_active_branch_id();
        if (!$branch_id) {
            return $price;
        }

        $item = InventoryRepository::get_item($product->get_id(), $branch_id);
        if ($item && $item->regular_price !== null && $item->regular_price !== '') {
            return (string) $item->regular_price;
        }

        return $price;
    }

    /**
     * WooCommerce Price Filter: Sale Price
     */
    public function filter_product_sale_price($price, $product) {
        if (is_admin() && !wp_doing_ajax()) {
            return $price;
        }

        $branch_id = self::get_active_branch_id();
        if (!$branch_id) {
            return $price;
        }

        $item = InventoryRepository::get_item($product->get_id(), $branch_id);
        if ($item) {
            if ($item->sale_price !== null && $item->sale_price > 0) {
                return (string) $item->sale_price;
            }
            if ($item->regular_price !== null && $item->regular_price !== '') {
                return '';
            }
        }

        return $price;
    }

    /**
     * WooCommerce Price Filter: Active Price (regular or sale)
     */
    public function filter_product_price($price, $product) {
        if (is_admin() && !wp_doing_ajax()) {
            return $price;
        }

        $branch_id = self::get_active_branch_id();
        if (!$branch_id) {
            return $price;
        }

        $item = InventoryRepository::get_item($product->get_id(), $branch_id);
        if ($item) {
            if ($item->sale_price !== null && $item->sale_price > 0) {
                return (string) $item->sale_price;
            } elseif ($item->regular_price !== null && $item->regular_price !== '') {
                return (string) $item->regular_price;
            }
        }

        return $price;
    }

    /**
     * WooCommerce Stock Status Filter
     */
    public function filter_product_stock($in_stock, $product) {
        if (is_admin() && !wp_doing_ajax()) {
            return $in_stock;
        }

        $branch_id = self::get_active_branch_id();
        if (!$branch_id) {
            return $in_stock;
        }

        $item = InventoryRepository::get_item($product->get_id(), $branch_id);
        if ($item) {
            if (!$item->is_available || $item->stock_status === 'outofstock') {
                return false;
            } else {
                return true;
            }
        }

        return $in_stock;
    }

    /**
     * Add a WooCommerce error notice once per request without emitting duplicates.
     */
    private static function add_error_notice($message) {
        if (!function_exists('wc_add_notice')) {
            return;
        }
        if (function_exists('wc_has_notice') && wc_has_notice($message, 'error')) {
            return;
        }
        wc_add_notice($message, 'error');
    }

    /**
     * Whether at least one branch term is configured on the site.
     */
    public static function has_configured_branches() {
        if (!taxonomy_exists(BranchTaxonomy::TAXONOMY)) {
            return false;
        }

        $branches = get_terms([
            'taxonomy'   => BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
            'number'     => 1,
            'fields'     => 'ids',
        ]);

        return !empty($branches) && !is_wp_error($branches);
    }

    /**
     * Collect explicit branch IDs assigned directly on a single post ID (product or variation).
     *
     * @param int $target_id
     * @return int[]
     */
    private static function get_direct_product_assigned_branches($target_id) {
        $target_id = absint($target_id);
        if (!$target_id) {
            return [];
        }

        $assigned      = [];
        $meta_branches = get_post_meta($target_id, '_rmm_branches', true);
        if (!empty($meta_branches)) {
            foreach ((array) $meta_branches as $branch_id) {
                $branch_id = absint($branch_id);
                if ($branch_id > 0) {
                    $assigned[] = $branch_id;
                }
            }
        }

        if (taxonomy_exists(BranchTaxonomy::TAXONOMY) && function_exists('wp_get_post_terms')) {
            $term_branches = wp_get_post_terms($target_id, BranchTaxonomy::TAXONOMY, ['fields' => 'ids']);
            if (!empty($term_branches) && !is_wp_error($term_branches)) {
                foreach ((array) $term_branches as $term_item) {
                    $term_id = is_object($term_item) && isset($term_item->term_id)
                        ? absint($term_item->term_id)
                        : absint($term_item);
                    if ($term_id > 0) {
                        $assigned[] = $term_id;
                    }
                }
            }
        }

        return array_values(array_unique($assigned));
    }

    /**
     * Collect explicit branch IDs assigned to a product via _rmm_branches meta or branch taxonomy.
     *
     * Empty result indicates a shared product available across all branches.
     *
     * @param int $product_id
     * @return int[]
     */
    public static function get_product_assigned_branches($product_id) {
        $product_id = absint($product_id);
        if (!$product_id) {
            return [];
        }

        $own_branches    = self::get_direct_product_assigned_branches($product_id);
        $parent_id       = function_exists('wp_get_post_parent_id') ? absint(wp_get_post_parent_id($product_id)) : 0;
        $parent_branches = $parent_id > 0 ? self::get_direct_product_assigned_branches($parent_id) : [];

        if (!empty($own_branches) && !empty($parent_branches)) {
            return array_values(array_intersect($own_branches, $parent_branches));
        }

        return !empty($own_branches) ? $own_branches : $parent_branches;
    }

    /**
     * Check whether a product (and optional selected variation) may be ordered in $branch_id.
     *
     * Both parent product and selected variation are checked independently so a
     * variation-level branch restriction cannot be bypassed when the parent is shared
     * (or vice versa).
     *
     * @param int $product_id
     * @param int $branch_id
     * @param int $variation_id
     * @return bool
     */
    public static function is_product_available_for_branch($product_id, $branch_id, $variation_id = 0) {
        $branch_id    = absint($branch_id);
        $product_id   = absint($product_id);
        $variation_id = absint($variation_id);

        if ($product_id > 0 && function_exists('wp_get_post_parent_id')) {
            $parent_id = absint(wp_get_post_parent_id($product_id));
            if ($parent_id > 0) {
                if ($variation_id === 0) {
                    $variation_id = $product_id;
                }
                $product_id = $parent_id;
            }
        }

        $check_ids = array_values(array_unique(array_filter([$product_id, $variation_id])));
        foreach ($check_ids as $target_id) {
            $assigned = self::get_direct_product_assigned_branches($target_id);
            if (!empty($assigned) && ($branch_id <= 0 || !in_array($branch_id, $assigned, true))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Verify a branch can currently accept orders (exists, not view_only, and open).
     *
     * @param int $branch_id
     * @return true|\WP_Error
     */
    public static function validate_branch_for_ordering($branch_id) {
        $branch_id = absint($branch_id);

        if ($branch_id > 0 && !term_exists($branch_id, BranchTaxonomy::TAXONOMY)) {
            return new \WP_Error(
                'rmm_invalid_branch',
                __('شعبه انتخاب‌شده معتبر نیست یا حذف شده است.', 'fondogh-online-menu')
            );
        }

        if ($branch_id === 0 && self::has_configured_branches()) {
            return new \WP_Error(
                'rmm_branch_required',
                __('لطفاً پیش از افزودن به سبد یا ثبت سفارش، یک شعبه معتبر انتخاب کنید.', 'fondogh-online-menu')
            );
        }

        if (self::get_branch_mode($branch_id) === 'view_only') {
            return new \WP_Error(
                'rmm_view_only_mode',
                __('این منو صرفاً برای مشاهده است و سفارش‌گیری آنلاین فعال نیست.', 'fondogh-online-menu')
            );
        }

        if ($branch_id > 0 && get_term_meta($branch_id, '_rmm_is_open', true) === '0') {
            return new \WP_Error(
                'rmm_branch_closed',
                __('متأسفانه این شعبه در حال حاضر تعطیل است و سفارش جدید ثبت نمی‌کند.', 'fondogh-online-menu')
            );
        }

        return true;
    }

    /**
     * Verify a product (and optional variation) is published, assigned to $branch_id, and in stock for that branch.
     *
     * @param int         $product_id
     * @param int         $branch_id
     * @param int         $quantity
     * @param object|null $product
     * @param int         $variation_id
     * @return true|\WP_Error
     */
    public static function validate_product_for_branch($product_id, $branch_id, $quantity = 1, $product = null, $variation_id = 0) {
        $product_id   = absint($product_id);
        $variation_id = absint($variation_id);
        $branch_id    = absint($branch_id);
        $quantity     = max(1, absint($quantity));

        if ($variation_id === 0 && is_object($product) && method_exists($product, 'get_id')) {
            $obj_id        = absint($product->get_id());
            $obj_parent_id = method_exists($product, 'get_parent_id') ? absint($product->get_parent_id()) : 0;
            if ($obj_parent_id > 0) {
                $variation_id = $obj_id;
                if ($product_id === 0) {
                    $product_id = $obj_parent_id;
                }
            } elseif ($obj_id > 0 && $product_id > 0 && $obj_id !== $product_id) {
                $variation_id = $obj_id;
            }
        }

        $target_lookup_id = $variation_id ?: $product_id;
        if (!is_object($product) && $target_lookup_id && function_exists('wc_get_product')) {
            $product = wc_get_product($target_lookup_id);
        }

        if (!is_object($product)) {
            return new \WP_Error(
                'rmm_invalid_product',
                __('محصول انتخاب‌شده یافت نشد یا نامعتبر است.', 'fondogh-online-menu')
            );
        }

        $status = method_exists($product, 'get_status') ? $product->get_status() : '';
        if ($status === '' && function_exists('get_post_status')) {
            $status = (string) get_post_status($target_lookup_id);
        }
        if ($status !== 'publish') {
            return new \WP_Error(
                'rmm_unavailable_product',
                __('این محصول در حال حاضر قابل سفارش نیست.', 'fondogh-online-menu')
            );
        }

        if ($variation_id > 0 && $product_id > 0 && $product_id !== $variation_id && function_exists('get_post_status')) {
            $parent_status = (string) get_post_status($product_id);
            if ($parent_status !== '' && $parent_status !== 'publish') {
                return new \WP_Error(
                    'rmm_unavailable_product',
                    __('این محصول در حال حاضر قابل سفارش نیست.', 'fondogh-online-menu')
                );
            }
        }

        if (!self::is_product_available_for_branch($product_id, $branch_id, $variation_id)) {
            return new \WP_Error(
                'rmm_product_not_in_branch',
                __('این محصول به شعبه انتخابی شما اختصاص ندارد و قابل افزودن یا سفارش نیست.', 'fondogh-online-menu')
            );
        }

        $has_branch_inventory = false;
        if ($branch_id > 0) {
            foreach (array_values(array_unique(array_filter([$variation_id, $product_id]))) as $inv_product_id) {
                $inv_item = InventoryRepository::get_item($inv_product_id, $branch_id);
                if ($inv_item) {
                    $has_branch_inventory = true;
                    if (!$inv_item->is_available || $inv_item->stock_status === 'outofstock') {
                        return new \WP_Error(
                            'rmm_out_of_stock',
                            __('این غذا در حال حاضر در شعبه انتخابی شما تمام شده است.', 'fondogh-online-menu')
                        );
                    }
                }
            }
        }

        if (!$has_branch_inventory && method_exists($product, 'is_in_stock') && !$product->is_in_stock()) {
            return new \WP_Error(
                'rmm_out_of_stock',
                __('این غذا در حال حاضر ناموجود است.', 'fondogh-online-menu')
            );
        }

        if (
            method_exists($product, 'managing_stock')
            && $product->managing_stock()
            && method_exists($product, 'has_enough_stock')
            && !$product->has_enough_stock($quantity)
        ) {
            return new \WP_Error(
                'rmm_insufficient_stock',
                __('تعداد درخواستی بیش از موجودی مجاز این محصول است.', 'fondogh-online-menu')
            );
        }

        return true;
    }

    /**
     * Validate an add-to-cart request against branch status, cart mixing, and product/variation assignment.
     *
     * @param int $product_id
     * @param int $quantity
     * @param int $variation_id
     * @return true|\WP_Error
     */
    public static function validate_add_to_cart_request($product_id, $quantity = 1, $variation_id = 0) {
        $branch_id    = self::get_active_branch_id();
        $branch_check = self::validate_branch_for_ordering($branch_id);
        if (is_wp_error($branch_check)) {
            return $branch_check;
        }

        // Ensure cart doesn't mix items from different or missing branches
        if (function_exists('WC') && WC()->cart && !WC()->cart->is_empty()) {
            foreach (WC()->cart->get_cart() as $cart_item) {
                $cart_branch_id = absint($cart_item['_rmm_branch_id'] ?? 0);
                if (($branch_id > 0 && $cart_branch_id !== $branch_id) || ($cart_branch_id > 0 && $cart_branch_id !== $branch_id)) {
                    return new \WP_Error(
                        'rmm_mixed_branch_cart',
                        __('سبد خرید شما حاوی آیتم‌هایی از شعبه دیگری است. لطفاً ابتدا سبد خرید را خالی کنید یا به همان شعبه بازگردید.', 'fondogh-online-menu')
                    );
                }
            }
        }

        $product_id   = absint($product_id);
        $variation_id = absint($variation_id);
        if ($product_id > 0 && function_exists('wp_get_post_parent_id')) {
            $parent_id = absint(wp_get_post_parent_id($product_id));
            if ($parent_id > 0) {
                if ($variation_id === 0) {
                    $variation_id = $product_id;
                }
                $product_id = $parent_id;
            }
        }

        $target_product = ($variation_id && function_exists('wc_get_product')) ? wc_get_product($variation_id) : null;
        return self::validate_product_for_branch($product_id, $branch_id, $quantity, $target_product, $variation_id);
    }

    /**
     * Validate Add to Cart against current branch (WC_Form_Handler & WC_AJAX)
     */
    public function validate_add_to_cart($passed, $product_id, $quantity, $variation_id = 0) {
        if (!$passed) {
            return false;
        }

        $result = self::validate_add_to_cart_request($product_id, $quantity, $variation_id);
        if (is_wp_error($result)) {
            self::add_error_notice($result->get_error_message());
            return false;
        }

        return true;
    }

    /**
     * Validate WooCommerce Blocks Store API Add-to-Cart requests.
     *
     * @throws \Exception When branch or product assignment validation fails.
     */
    public function validate_store_api_add_to_cart($product, $request = null) {
        if (!is_object($product) || !method_exists($product, 'get_id')) {
            return;
        }

        $parent_id    = method_exists($product, 'get_parent_id') ? absint($product->get_parent_id()) : 0;
        $product_id   = $parent_id > 0 ? $parent_id : absint($product->get_id());
        $variation_id = $parent_id > 0 ? absint($product->get_id()) : 0;
        $quantity     = (is_array($request) || (is_object($request) && method_exists($request, 'offsetGet')))
            ? max(1, absint($request['quantity'] ?? 1))
            : 1;

        $result = self::validate_add_to_cart_request($product_id, $quantity, $variation_id);
        if (!is_wp_error($result)) {
            return;
        }

        $route_exception = '\\Automattic\\WooCommerce\\StoreApi\\Exceptions\\RouteException';
        if (class_exists($route_exception)) {
            throw new $route_exception($result->get_error_code(), $result->get_error_message(), 400);
        }

        throw new \Exception($result->get_error_message());
    }

    /**
     * Validate cart item quantity updates against current branch state and assignment.
     */
    public function validate_update_cart_item($passed, $cart_item_key, $values, $quantity) {
        if (!$passed) {
            return false;
        }

        $active_branch_id    = self::get_active_branch_id();
        $item_branch_id      = absint($values['_rmm_branch_id'] ?? 0);
        $branches_configured = ($active_branch_id > 0) || self::has_configured_branches();

        if ($branches_configured || $item_branch_id > 0) {
            if ($item_branch_id <= 0 || ($active_branch_id > 0 && $item_branch_id !== $active_branch_id)) {
                self::add_error_notice(__('شعبه این آیتم با شعبه فعال فعلی مطابقت ندارد. لطفاً سبد خرید را به‌روزرسانی یا خالی کنید.', 'fondogh-online-menu'));
                return false;
            }
        }

        $branch_check = self::validate_branch_for_ordering($item_branch_id);
        if (is_wp_error($branch_check)) {
            self::add_error_notice($branch_check->get_error_message());
            return false;
        }

        $product_id    = absint($values['product_id'] ?? 0);
        $variation_id  = absint($values['variation_id'] ?? 0);
        $product       = (isset($values['data']) && is_object($values['data'])) ? $values['data'] : null;
        $product_check = self::validate_product_for_branch($product_id, $item_branch_id, $quantity, $product, $variation_id);
        if (is_wp_error($product_check)) {
            self::add_error_notice($product_check->get_error_message());
            return false;
        }

        return true;
    }

    /**
     * Re-validate the entire cart before checkout or order creation.
     *
     * Detects branch mismatches, stale/branchless items, closed branches,
     * view_only mode switches, changed product-branch assignments, and out-of-stock items.
     *
     * @param object|null $cart
     * @param int|null    $active_branch_id
     * @return true|\WP_Error
     */
    public static function validate_cart_items($cart = null, $active_branch_id = null) {
        if (!$cart && function_exists('WC') && WC()->cart) {
            $cart = WC()->cart;
        }

        if (!$cart || !method_exists($cart, 'is_empty') || $cart->is_empty()) {
            return true;
        }

        $active_branch_id    = ($active_branch_id !== null) ? absint($active_branch_id) : self::get_active_branch_id();
        $branches_configured = ($active_branch_id > 0) || self::has_configured_branches();
        $cart_items          = $cart->get_cart();

        $cart_branch_ids   = [];
        $has_missing_meta  = false;
        $has_any_branch_id = false;

        foreach ($cart_items as $cart_item) {
            $item_branch_id = absint($cart_item['_rmm_branch_id'] ?? 0);
            if ($item_branch_id <= 0) {
                $has_missing_meta = true;
            } else {
                $has_any_branch_id = true;
                $cart_branch_ids[$item_branch_id] = true;
            }
        }

        if ($branches_configured || $has_any_branch_id) {
            if ($has_missing_meta) {
                return new \WP_Error(
                    'rmm_stale_cart_item',
                    __('اطلاعات شعبه برخی آیتم‌های سبد خرید معتبر یا به‌روز نیست. لطفاً سبد خرید را خالی کرده و دوباره سفارش دهید.', 'fondogh-online-menu')
                );
            }

            if (count($cart_branch_ids) > 1) {
                return new \WP_Error(
                    'rmm_mixed_branch_cart',
                    __('سبد خرید شما شامل آیتم‌هایی از چند شعبه مختلف است. لطفاً فقط از یک شعبه سفارش ثبت کنید.', 'fondogh-online-menu')
                );
            }

            $target_branch_id = (int) array_key_first($cart_branch_ids);
            if ($active_branch_id > 0 && $target_branch_id !== $active_branch_id) {
                return new \WP_Error(
                    'rmm_branch_mismatch',
                    __('سبد خرید شما متعلق به شعبه دیگری است. لطفاً به همان شعبه بازگردید یا سبد خرید را خالی کنید.', 'fondogh-online-menu')
                );
            }
        } else {
            $target_branch_id = 0;
        }

        $branch_check = self::validate_branch_for_ordering($target_branch_id);
        if (is_wp_error($branch_check)) {
            return $branch_check;
        }

        // Always verify live inventory from DB rather than stale in-request cache during checkout.
        if ($target_branch_id > 0) {
            InventoryRepository::clear_cache(0, $target_branch_id);
        }

        $quantities_by_stock_key = [];
        foreach ($cart_items as $cart_item) {
            $product_id   = absint($cart_item['product_id'] ?? 0);
            $variation_id = absint($cart_item['variation_id'] ?? 0);
            $stock_key    = $variation_id ?: $product_id;
            $qty          = max(1, absint($cart_item['quantity'] ?? 1));

            if ($stock_key > 0) {
                $quantities_by_stock_key[$stock_key] = ($quantities_by_stock_key[$stock_key] ?? 0) + $qty;
            }
        }

        foreach ($cart_items as $cart_item) {
            $product_id   = absint($cart_item['product_id'] ?? 0);
            $variation_id = absint($cart_item['variation_id'] ?? 0);
            $stock_key    = $variation_id ?: $product_id;
            $qty          = $quantities_by_stock_key[$stock_key] ?? max(1, absint($cart_item['quantity'] ?? 1));
            $product      = (isset($cart_item['data']) && is_object($cart_item['data'])) ? $cart_item['data'] : null;

            $item_check = self::validate_product_for_branch($product_id, $target_branch_id, $qty, $product, $variation_id);
            if (is_wp_error($item_check)) {
                return $item_check;
            }
        }

        return true;
    }

    /**
     * Hook callback for woocommerce_check_cart_items and woocommerce_checkout_process.
     */
    public function validate_cart_items_hook() {
        $result = self::validate_cart_items();
        if (is_wp_error($result)) {
            self::add_error_notice($result->get_error_message());
        }
    }

    /**
     * Hook callback for woocommerce_after_checkout_validation.
     */
    public function validate_checkout_after_validation($data, $errors) {
        $result = self::validate_cart_items();
        if (!is_wp_error($result)) {
            return;
        }

        if (is_object($errors) && method_exists($errors, 'add')) {
            $existing = method_exists($errors, 'get_error_messages')
                ? $errors->get_error_messages($result->get_error_code())
                : [];
            if (empty($existing)) {
                $errors->add($result->get_error_code(), $result->get_error_message());
            }
        } else {
            self::add_error_notice($result->get_error_message());
        }
    }

    /**
     * Fail-safe order creation guard on classic checkout.
     *
     * @throws \Exception When cart items fail branch, mode, assignment, or stock validation.
     */
    public function guard_order_creation_branch_isolation($order, $data) {
        $result = self::validate_cart_items();
        if (is_wp_error($result)) {
            throw new \Exception($result->get_error_message());
        }
    }

    /**
     * Enforce branch isolation on WooCommerce Blocks Store API checkout requests.
     *
     * @throws \Exception When cart items fail branch, mode, assignment, or stock validation.
     */
    public function validate_store_api_checkout($order, $request) {
        $result = self::validate_cart_items();
        if (!is_wp_error($result)) {
            return;
        }

        $route_exception = '\\Automattic\\WooCommerce\\StoreApi\\Exceptions\\RouteException';
        if (class_exists($route_exception)) {
            throw new $route_exception($result->get_error_code(), $result->get_error_message(), 400);
        }

        throw new \Exception($result->get_error_message());
    }

    /**
     * Enforce branch isolation inside WC_Cart::add_to_cart() and attach current branch metadata.
     *
     * Throwing an Exception here is caught by WC_Cart::add_to_cart() which emits an
     * error notice and returns false, closing programmatic and Store API bypasses of
     * woocommerce_add_to_cart_validation.
     *
     * @throws \Exception When add-to-cart validation fails for the active branch.
     */
    public function attach_branch_to_cart_item($cart_item_data, $product_id, $variation_id, $quantity = 1) {
        $result = self::validate_add_to_cart_request($product_id, $quantity, $variation_id);
        if (is_wp_error($result)) {
            throw new \Exception($result->get_error_message());
        }

        $cart_item_data['_rmm_branch_id'] = self::get_active_branch_id();
        return $cart_item_data;
    }

    /**
     * Enforce branch price on cart calculation
     */
    public function enforce_cart_branch_prices($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        foreach ($cart->get_cart() as $cart_item) {
            $branch_id = $cart_item['_rmm_branch_id'] ?? self::get_active_branch_id();
            if (!$branch_id) {
                continue;
            }

            $product_id = $cart_item['product_id'];
            $item = InventoryRepository::get_item($product_id, $branch_id);

            if ($item) {
                $custom_price = null;
                if ($item->sale_price !== null && $item->sale_price > 0) {
                    $custom_price = $item->sale_price;
                } elseif ($item->regular_price !== null && $item->regular_price !== '') {
                    $custom_price = $item->regular_price;
                }

                if ($custom_price !== null && isset($cart_item['data']) && is_object($cart_item['data'])) {
                    // Set base branch price here; ModifiersEngine (priority 25) adds portion/addons idempotently
                    $cart_item['data']->set_price(floatval($custom_price));
                }
            }
        }
    }

    /**
     * Save branch meta to WC order line item
     */
    public function save_branch_to_order_item($item, $cart_item_key, $values, $order) {
        if (!empty($values['_rmm_branch_id'])) {
            $branch_id = absint($values['_rmm_branch_id']);
            $branch_term = get_term($branch_id, BranchTaxonomy::TAXONOMY);
            if ($branch_term && !is_wp_error($branch_term)) {
                $item->add_meta_data(__('شعبه', 'fondogh-online-menu'), $branch_term->name, true);
                $item->add_meta_data('_rmm_branch_id', $branch_id, true);
                $order->update_meta_data('_rmm_order_branch_id', $branch_id);
            }
        }
    }
}
