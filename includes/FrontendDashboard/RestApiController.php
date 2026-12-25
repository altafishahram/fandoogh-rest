<?php
namespace RMM\FrontendDashboard;

if (!defined('ABSPATH')) {
    exit;
}

class RestApiController {

    const NAMESPACE = 'rmm/v1';

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    /**
     * Explicit role/route matrix. A single boolean permission for every route is
     * not acceptable: kitchen staff may only read orders and update their status.
     *
     | Route | Permission callback |
     | --- | --- |
     | stats / products / categories / branches (read) | can_view |
     | toggle-stock / update-price | can_manage_inventory |
     | save-product / delete-product | can_manage_menu |
     | reorder-categories / reorder-foods / save-category / delete-category | can_manage_categories |
     | save-branch | can_manage_branches |
     | live-orders / order-receipt | can_view_orders |
     | update-order-status | can_update_orders |
     | toggle-branch | can_manage_inventory |
     | ai-translate | can_manage_menu |
     | upload-image | can_upload |
     */
    public function register_routes() {
        // Stats
        register_rest_route(self::NAMESPACE, '/portal/stats', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_stats'],
            'permission_callback' => [$this, 'can_view'],
        ]);

        // Products for Menu & Stock manager
        register_rest_route(self::NAMESPACE, '/portal/products', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_products'],
            'permission_callback' => [$this, 'can_view'],
        ]);

        // Quick toggle stock status
        register_rest_route(self::NAMESPACE, '/portal/toggle-stock', [
            'methods'             => 'POST',
            'callback'            => [$this, 'toggle_stock'],
            'permission_callback' => [$this, 'can_manage_inventory'],
        ]);

        // Quick update price
        register_rest_route(self::NAMESPACE, '/portal/update-price', [
            'methods'             => 'POST',
            'callback'            => [$this, 'update_price'],
            'permission_callback' => [$this, 'can_manage_inventory'],
        ]);

        // Create or Edit Food item
        register_rest_route(self::NAMESPACE, '/portal/save-product', [
            'methods'             => 'POST',
            'callback'            => [$this, 'save_product'],
            'permission_callback' => [$this, 'can_manage_menu'],
        ]);

        // Delete Food item
        register_rest_route(self::NAMESPACE, '/portal/delete-product', [
            'methods'             => 'POST',
            'callback'            => [$this, 'delete_product'],
            'permission_callback' => [$this, 'can_manage_menu'],
        ]);

        // Product categories list
        register_rest_route(self::NAMESPACE, '/portal/categories', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_categories'],
            'permission_callback' => [$this, 'can_view'],
        ]);

        // Category-scoped food priority management (Global managers only)
        register_rest_route(self::NAMESPACE, '/portal/category-foods', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_category_foods'],
            'permission_callback' => [$this, 'can_manage_categories'],
        ]);

        register_rest_route(self::NAMESPACE, '/portal/reorder-foods', [
            'methods'             => 'POST',
            'callback'            => [$this, 'reorder_foods'],
            'permission_callback' => [$this, 'can_manage_categories'],
        ]);

        // Reorder categories for the selected branch (global fallback remains available to global managers).
        register_rest_route(self::NAMESPACE, '/portal/reorder-categories', [
            'methods'             => 'POST',
            'callback'            => [$this, 'reorder_categories'],
            'permission_callback' => [$this, 'can_manage_category_order'],
        ]);

        // Save Category (Create or Edit - Global managers only)
        register_rest_route(self::NAMESPACE, '/portal/save-category', [
            'methods'             => 'POST',
            'callback'            => [$this, 'save_category'],
            'permission_callback' => [$this, 'can_manage_categories'],
        ]);

        // Delete Category (Global managers only)
        register_rest_route(self::NAMESPACE, '/portal/delete-category', [
            'methods'             => 'POST',
            'callback'            => [$this, 'delete_category'],
            'permission_callback' => [$this, 'can_manage_categories'],
        ]);

        // Branches list
        register_rest_route(self::NAMESPACE, '/portal/branches', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_portal_branches'],
            'permission_callback' => [$this, 'can_view'],
        ]);

        // Save Branch (Create or Edit)
        register_rest_route(self::NAMESPACE, '/portal/save-branch', [
            'methods'             => 'POST',
            'callback'            => [$this, 'save_branch'],
            'permission_callback' => [$this, 'can_manage_branches'],
        ]);

        // Live orders feed for Kitchen Display (KDS)
        register_rest_route(self::NAMESPACE, '/portal/live-orders', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_live_orders'],
            'permission_callback' => [$this, 'can_view_orders'],
        ]);

        // Update order status (Processing -> Completed etc.)
        register_rest_route(self::NAMESPACE, '/portal/update-order-status', [
            'methods'             => 'POST',
            'callback'            => [$this, 'update_order_status'],
            'permission_callback' => [$this, 'can_update_orders'],
        ]);

        // Toggle branch open/closed
        register_rest_route(self::NAMESPACE, '/portal/toggle-branch', [
            'methods'             => 'POST',
            'callback'            => [$this, 'toggle_branch_open_status'],
            'permission_callback' => [$this, 'can_manage_inventory'],
        ]);

        // Get single order for 80mm thermal receipt
        register_rest_route(self::NAMESPACE, '/portal/order-receipt', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_order_receipt_data'],
            'permission_callback' => [$this, 'can_view_orders'],
        ]);

        // AI Translation endpoint
        register_rest_route(self::NAMESPACE, '/portal/ai-translate', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_ai_translate'],
            'permission_callback' => [$this, 'can_manage_menu'],
        ]);

        // Branch-specific translation endpoint: branch managers may translate branch details
        // without requiring menu-edit permissions.
        register_rest_route(self::NAMESPACE, '/portal/branch-ai-translate', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_ai_translate'],
            'permission_callback' => [$this, 'can_manage_branches'],
        ]);

        // Upload Image endpoint (Featured & Gallery)
        register_rest_route(self::NAMESPACE, '/portal/upload-image', [
            'methods'             => 'POST',
            'callback'            => [$this, 'upload_image'],
            'permission_callback' => [$this, 'can_upload'],
        ]);
    }

    /**
     * Portal REST endpoints use WordPress cookie authentication only.
     * Require the REST nonce explicitly as a fail-closed defense in depth.
     */
    private function has_valid_portal_nonce($request) {
        if (!is_user_logged_in() || !is_object($request) || !method_exists($request, 'get_header')) {
            return false;
        }

        $nonce = $request->get_header('X-WP-Nonce');
        if (!is_string($nonce) || $nonce === '') {
            return false;
        }

        return (bool) wp_verify_nonce(wp_unslash($nonce), 'wp_rest');
    }

    public function check_permission($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::is_authorized();
    }

    public function can_view($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_view_catalog();
    }

    public function can_manage_menu($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_manage_menu();
    }

    public function can_manage_categories($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_manage_categories();
    }

    public function can_manage_category_order($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_manage_category_order();
    }

    public function can_manage_inventory($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_manage_inventory();
    }

    public function can_manage_branches($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_manage_branches();
    }

    public function can_view_orders($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_view_orders();
    }

    public function can_update_orders($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_update_order_status();
    }

    public function can_upload($request = null) {
        return $this->has_valid_portal_nonce($request) && AuthController::can_upload_media();
    }

    /**
     * Central branch guard. The client-supplied branch_id is a claim, not a
     * permission: it is always checked against AuthController::get_user_branches().
     *
     * @param \WP_REST_Request $request
     * @return int|\WP_Error
     */
    private function resolve_request_branch(\WP_REST_Request $request) {
        $branch_id = absint($request->get_param('branch_id'));
        if (!$branch_id) {
            $branch_id = absint(\RMM\Branches\BranchContext::get_active_branch_id());
        }

        if (!$branch_id || !term_exists($branch_id, \RMM\Branches\BranchTaxonomy::TAXONOMY)) {
            return new \WP_Error('rmm_invalid_branch', __('شعبه نامعتبر است.', 'fondogh-online-menu'), ['status' => 404]);
        }

        if (!current_user_can('manage_options') && !AuthController::user_can_access_branch($branch_id)) {
            return new \WP_Error('rmm_forbidden_branch', __('شما به این شعبه دسترسی ندارید.', 'fondogh-online-menu'), ['status' => 403]);
        }

        return $branch_id;
    }

    /**
     * Resolve the branch context used by category ordering endpoints.
     *
     * Global managers may omit branch_id to retain the legacy global order.
     * Branch-scoped users must explicitly submit a branch they can access.
     *
     * @param \WP_REST_Request $request
     * @return int|\WP_Error
     */
    private function resolve_category_order_branch(\WP_REST_Request $request) {
        $branch_id = absint($request->get_param('branch_id'));
        if (!$branch_id) {
            return AuthController::is_global_manager()
                ? 0
                : new \WP_Error('rmm_branch_required', __('برای مدیریت ترتیب دسته‌بندی باید شعبه انتخاب‌شده مشخص باشد.', 'fondogh-online-menu'), ['status' => 400]);
        }

        return $this->resolve_request_branch($request);
    }

    /**
     * Add the branch metadata filter supported by the active WooCommerce order store.
     *
     * Legacy post-based storage uses meta_key/meta_value. HPOS supports meta_query
     * from WooCommerce 8.2. Older experimental HPOS installations fall back to
     * item-by-item filtering in the result loop.
     *
     * @param array $args
     * @param int $branch_id
     * @return array
     */
    private function add_branch_order_query_filter(array $args, $branch_id) {
        $order_util = '\Automattic\WooCommerce\Utilities\OrderUtil';
        $hpos_enabled = class_exists($order_util)
            && method_exists($order_util, 'custom_orders_table_usage_is_enabled')
            && call_user_func([$order_util, 'custom_orders_table_usage_is_enabled']);

        if ($hpos_enabled && defined('WC_VERSION') && version_compare(WC_VERSION, '8.2', '>=')) {
            $args['meta_query'] = [
                [
                    'key'     => '_rmm_order_branch_id',
                    'value'   => (string) absint($branch_id),
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ],
            ];
        } elseif ($hpos_enabled) {
            // Metadata queries are not available in pre-8.2 HPOS; callers must
            // verify each result and may receive a wider database result set.
            $args['limit'] = -1;
        } else {
            $args['meta_key']   = '_rmm_order_branch_id';
            $args['meta_value'] = absint($branch_id);
        }

        return $args;
    }

    /**
     * Verify ownership of an order based on its stored branch, not on a param.
     *
     * @param \WC_Order|false $order
     * @return true|\WP_Error
     */
    private function assert_order_branch($order) {
        if (!$order) {
            return new \WP_Error('rmm_order_not_found', __('سفارش یافت نشد.', 'fondogh-online-menu'), ['status' => 404]);
        }

        $branch_id = absint($order->get_meta('_rmm_order_branch_id'));
        if (!$branch_id) {
            // Legacy orders without a branch are visible to global managers only.
            if (!AuthController::is_global_manager()) {
                return new \WP_Error('rmm_forbidden_order', __('شما به این سفارش دسترسی ندارید.', 'fondogh-online-menu'), ['status' => 403]);
            }
            return true;
        }

        if (!AuthController::is_global_manager() && !AuthController::user_can_access_branch($branch_id)) {
            return new \WP_Error('rmm_forbidden_order', __('شما به این سفارش دسترسی ندارید.', 'fondogh-online-menu'), ['status' => 403]);
        }

        return true;
    }

    /**
     * Verify a branch-scoped user can modify/delete an existing product.
     *
     * @param int $product_id
     * @return true|\WP_Error
     */
    private function assert_product_branch_access($product_id) {
        $product = wc_get_product($product_id);
        if (!$product) {
            return new \WP_Error('rmm_product_not_found', __('محصول مورد نظر یافت نشد.', 'fondogh-online-menu'), ['status' => 404]);
        }

        if (AuthController::is_global_manager()) {
            return true;
        }

        $prod_branches = array_values(array_filter(array_map('absint', (array) get_post_meta($product_id, '_rmm_branches', true))));
        if (empty($prod_branches)) {
            return new \WP_Error('rmm_forbidden_product', __('شما مجاز به تغییر یا حذف محصولات سراسری نیستید.', 'fondogh-online-menu'), ['status' => 403]);
        }

        foreach ($prod_branches as $b_id) {
            if (!AuthController::user_can_access_branch($b_id)) {
                return new \WP_Error('rmm_forbidden_product', __('شما به تمام شعبات این محصول دسترسی ندارید.', 'fondogh-online-menu'), ['status' => 403]);
            }
        }

        return true;
    }

    /**
     * Verify a product can receive a branch-specific inventory update.
     * Global managers may manage any product. Branch-scoped users may manage
     * branch-scoped stock and prices for products assigned to the requested
     * branch as well as shared products (empty _rmm_branches), matching what
     * get_products() displays in their portal.
     *
     * @param int $product_id
     * @param int $branch_id
     * @return true|\WP_Error
     */
    private function assert_product_branch_inventory_access($product_id, $branch_id) {
        $product = wc_get_product($product_id);
        if (!$product) {
            return new \WP_Error('rmm_product_not_found', __('محصول مورد نظر یافت نشد.', 'fondogh-online-menu'), ['status' => 404]);
        }

        if (AuthController::is_global_manager()) {
            return true;
        }

        $prod_branches = array_values(array_filter(array_map('absint', (array) get_post_meta($product_id, '_rmm_branches', true))));

        if (!empty($prod_branches) && !in_array(absint($branch_id), $prod_branches, true)) {
            return new \WP_Error('rmm_forbidden_product_branch', __('این محصول به شعبه انتخاب‌شده اختصاص ندارد یا دسترسی آن برای شما مجاز نیست.', 'fondogh-online-menu'), ['status' => 403]);
        }

        return true;
    }

    /**
     * Dashboard Stats
     */
    public function get_stats(\WP_REST_Request $request) {
        $branch_id = $this->resolve_request_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $today_start = date('Y-m-d 00:00:00');
        $args = [
            'date_created' => '>=' . strtotime($today_start),
            'limit'        => -1,
            'return'       => 'ids',
        ];
        $args = $this->add_branch_order_query_filter($args, $branch_id);

        $order_ids = wc_get_orders($args);
        $total_orders = 0;
        $pending_orders = 0;
        $total_sales = 0;

        foreach ($order_ids as $id) {
            $order = wc_get_order($id);
            if (!$order || absint($order->get_meta('_rmm_order_branch_id')) !== $branch_id) {
                continue;
            }

            $total_orders++;
            if (in_array($order->get_status(), ['processing', 'pending', 'on-hold'], true)) {
                $pending_orders++;
            }
            if ($order->get_status() !== 'cancelled') {
                $total_sales += (float) $order->get_total();
            }
        }

        $branch = get_term($branch_id, \RMM\Branches\BranchTaxonomy::TAXONOMY);
        $is_open = ($branch && !is_wp_error($branch)) ? (get_term_meta($branch_id, '_rmm_is_open', true) !== '0') : true;

        return rest_ensure_response([
            'success'        => true,
            'total_orders'   => $total_orders,
            'pending_orders' => $pending_orders,
            'total_sales'    => $total_sales,
            // Return a plain UTF-8 symbol for the dashboard's textContent renderer.
            'currency'       => html_entity_decode(
                wp_specialchars_decode(
                    stripslashes((string) get_woocommerce_currency_symbol()),
                    ENT_QUOTES
                ),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ),
            'branch_is_open' => $is_open,
        ]);
    }

    /**
     * Food Products list for fast inventory management
     */
    public function get_products(\WP_REST_Request $request) {
        $branch_id = $this->resolve_request_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $branch_inventory = \RMM\Branches\InventoryRepository::get_branch_inventory($branch_id);
        $is_global_manager = AuthController::is_global_manager();
        $user_branches = $is_global_manager ? [] : AuthController::get_user_branches();

        $posts = get_posts([
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => -1,
            'orderby'                => 'title',
            'order'                  => 'ASC',
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
        ]);

        $items = [];
        foreach ($posts as $post) {
            $product = wc_get_product($post->ID);
            if (!$product) continue;

            $assigned_branches = array_values(array_filter(array_map('absint', (array) get_post_meta($post->ID, '_rmm_branches', true))));
            // Shared products remain visible; products assigned exclusively to
            // another branch must not appear in a branch manager's portal.
            if (!$is_global_manager && !empty($assigned_branches) && !in_array($branch_id, $assigned_branches, true)) {
                continue;
            }

            $inv = isset($branch_inventory[$post->ID]) ? $branch_inventory[$post->ID] : null;

            $reg_price = ($inv && $inv->regular_price !== null) ? $inv->regular_price : $product->get_regular_price();
            $sale_price = ($inv && $inv->sale_price !== null) ? $inv->sale_price : $product->get_sale_price();
            $clean_reg_price = ($reg_price !== '' && $reg_price !== null) ? intval(round(floatval($reg_price))) : '';
            $clean_sale_price = ($sale_price !== '' && $sale_price !== null) ? intval(round(floatval($sale_price))) : '';
            $stock_status = ($inv) ? $inv->stock_status : $product->get_stock_status();
            $is_available = ($inv) ? (bool) $inv->is_available : ($stock_status === 'instock');

            // Categories (single query)
            $cat_terms = wp_get_post_terms($post->ID, 'product_cat');
            $cats = [];
            $cat_ids = [];
            if (!empty($cat_terms) && !is_wp_error($cat_terms)) {
                foreach ($cat_terms as $ct) {
                    $cats[]    = $ct->name;
                    $cat_ids[] = $ct->term_id;
                }
            }

            // Gallery images
            $gallery_ids = (array) $product->get_gallery_image_ids();
            $gallery_urls = [];
            foreach ($gallery_ids as $g_id) {
                $url = wp_get_attachment_image_url($g_id, 'medium') ?: wp_get_attachment_url($g_id);
                if ($url) {
                    $gallery_urls[] = [
                        'id'  => absint($g_id),
                        'url' => $url,
                    ];
                }
            }

            $items[] = [
                'id'            => $post->ID,
                'name'          => get_post_field('post_title', $post->ID),
                'name_en'       => get_post_meta($post->ID, '_rmm_title_en', true),
                'description'   => get_post_field('post_excerpt', $post->ID) ?: get_post_field('post_content', $post->ID),
                'image'         => wp_get_attachment_image_url($product->get_image_id(), 'medium') ?: wc_placeholder_img_src(),
                'image_id'      => $product->get_image_id(),
                'gallery_ids'   => $gallery_ids,
                'gallery'       => $gallery_urls,
                'categories'    => $cats,
                'category_id'   => !empty($cat_ids) ? $cat_ids[0] : 0,
                'category_ids'  => array_values(array_map('absint', $cat_ids)),
                'regular_price' => $clean_reg_price,
                'sale_price'    => $clean_sale_price,
                'stock_status'  => $stock_status,
                'is_available'  => $is_available,
                'calories'      => get_post_meta($post->ID, '_rmm_calories', true),
                'prep_time'     => get_post_meta($post->ID, '_rmm_prep_time', true),
                'ingredients'       => get_post_meta($post->ID, '_rmm_ingredients', true),
                'badge'             => get_post_meta($post->ID, '_rmm_badge_icon', true) ?: 'none',
                'badge_text'        => get_post_meta($post->ID, '_rmm_badge_text', true) ?: '',
                'badge_custom_icon' => get_post_meta($post->ID, '_rmm_badge_custom_icon', true) ?: '',
                'badge_image'       => get_post_meta($post->ID, '_rmm_badge_image', true) ?: '',
                'branches'          => $assigned_branches,
                'can_edit'          => ($is_global_manager || (!empty($assigned_branches) && empty(array_diff($assigned_branches, $user_branches)))),
                'translations'  => get_post_meta($post->ID, '_rmm_translations', true) ?: (object)[],
            ];
        }

        return rest_ensure_response([
            'success'  => true,
            'products' => $items,
        ]);
    }

    /**
     * Toggle Stock Status
     */
    public function toggle_stock(\WP_REST_Request $request) {
        $product_id = absint($request->get_param('product_id'));
        $status     = sanitize_key($request->get_param('status'));

        if (!$product_id) {
            return new \WP_Error('rmm_missing_params', __('شناسه محصول الزامی است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        if (!in_array($status, ['instock', 'outofstock'], true)) {
            return new \WP_Error('rmm_invalid_stock_status', __('وضعیت موجودی نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $branch_id = $this->resolve_request_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $product_guard = $this->assert_product_branch_inventory_access($product_id, $branch_id);
        if (is_wp_error($product_guard)) {
            return $product_guard;
        }

        // Branch-scoped change only. Never touch the global WooCommerce product.
        $updated = \RMM\Branches\InventoryRepository::toggle_stock($product_id, $branch_id, $status);
        if (!$updated) {
            error_log(sprintf('RMM inventory toggle failed for product %d, branch %d.', $product_id, $branch_id));
            return new \WP_Error('rmm_inventory_update_failed', __('ذخیره وضعیت موجودی با خطا مواجه شد. لطفاً دوباره تلاش کنید.', 'fondogh-online-menu'), ['status' => 500]);
        }

        return rest_ensure_response([
            'success'      => true,
            'product_id'   => $product_id,
            'branch_id'    => $branch_id,
            'stock_status' => $status,
            'is_available' => ($status === 'instock'),
        ]);
    }

    /**
     * Update Price
     */
    public function update_price(\WP_REST_Request $request) {
        $product_id = absint($request->get_param('product_id'));
        $raw_regular_price = $request->get_param('regular_price');
        $raw_sale_price = $request->get_param('sale_price');

        if (!$product_id) {
            return new \WP_Error('rmm_missing_params', __('شناسه محصول الزامی است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        if (!is_numeric($raw_regular_price)) {
            return new \WP_Error('rmm_invalid_regular_price', __('قیمت عادی باید یک عدد معتبر باشد.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $regular_price = (float) $raw_regular_price;
        $max_price = 99999999.99; // DECIMAL(10,2) capacity of the branch inventory table.
        if ($regular_price < 0 || $regular_price > $max_price) {
            return new \WP_Error('rmm_invalid_regular_price', __('قیمت عادی نمی‌تواند منفی باشد و نباید از ۹۹٬۹۹۹٬۹۹۹٫۹۹ بیشتر شود.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $sale_price = null;
        if ($raw_sale_price !== null && $raw_sale_price !== '') {
            if (!is_numeric($raw_sale_price)) {
                return new \WP_Error('rmm_invalid_sale_price', __('قیمت فروش ویژه باید یک عدد معتبر باشد.', 'fondogh-online-menu'), ['status' => 400]);
            }

            $sale_price = (float) $raw_sale_price;
            if ($sale_price <= 0 || $sale_price >= $regular_price || $sale_price > $max_price) {
                return new \WP_Error('rmm_invalid_sale_price', __('قیمت فروش ویژه باید بیشتر از صفر و کمتر از قیمت عادی باشد.', 'fondogh-online-menu'), ['status' => 400]);
            }
        }

        $branch_id = $this->resolve_request_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $product_guard = $this->assert_product_branch_inventory_access($product_id, $branch_id);
        if (is_wp_error($product_guard)) {
            return $product_guard;
        }

        // Branch-scoped price only. Never call set_regular_price()/set_price() on
        // the global WooCommerce product; that would reprice every other branch.
        $updated = \RMM\Branches\InventoryRepository::update_price($product_id, $branch_id, $regular_price, $sale_price);
        if (!$updated) {
            error_log(sprintf('RMM inventory price update failed for product %d, branch %d.', $product_id, $branch_id));
            return new \WP_Error('rmm_price_update_failed', __('ذخیره قیمت شعبه با خطا مواجه شد. لطفاً دوباره تلاش کنید.', 'fondogh-online-menu'), ['status' => 500]);
        }

        return rest_ensure_response([
            'success'       => true,
            'product_id'    => $product_id,
            'branch_id'     => $branch_id,
            'regular_price' => $regular_price,
            'sale_price'    => $sale_price,
        ]);
    }

    /**
     * Live Orders for KDS
     */
    public function get_live_orders(\WP_REST_Request $request) {
        $branch_id = $this->resolve_request_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $query_args = [
            'status'  => ['processing', 'pending', 'on-hold', 'completed'],
            'limit'   => 30,
            'orderby' => 'date',
            'order'   => 'DESC',
        ];
        $query_args = $this->add_branch_order_query_filter($query_args, $branch_id);

        $orders = wc_get_orders($query_args);
        $data = [];

        foreach ($orders as $order) {
            // Never disclose order data until the exact selected branch is verified.
            if (!$order || absint($order->get_meta('_rmm_order_branch_id')) !== $branch_id) {
                continue;
            }
            if (count($data) >= 30) {
                break;
            }

            $table_no = $order->get_meta('_rmm_table_number');
            $order_type = $order->get_meta('_rmm_order_type') ?: ($table_no ? 'dine_in' : 'delivery');

            // Counter-pickup orders are paid online only. Never send an unpaid
            // or payment-pending order to the kitchen queue.
            if ($order_type === 'counter_pickup' && !$order->is_paid()) {
                continue;
            }

            $items = [];
            foreach ($order->get_items() as $item) {
                $meta_display = [];
                foreach ($item->get_formatted_meta_data() as $meta) {
                    $meta_display[] = strip_tags($meta->display_key . ': ' . $meta->display_value);
                }

                $items[] = [
                    'name'     => $item->get_name(),
                    'quantity' => $item->get_quantity(),
                    'total'    => $item->get_total(),
                    'meta'     => $meta_display,
                ];
            }

            $data[] = [
                'id'            => $order->get_id(),
                'status'        => $order->get_status(),
                'status_name'   => wc_get_order_status_name($order->get_status()),
                'created_at'    => $order->get_date_created()->date_i18n('H:i - Y/m/d'),
                'customer_name' => $order->get_formatted_billing_full_name() ?: __('مشتری حضوری', 'fondogh-online-menu'),
                'phone'         => $order->get_billing_phone(),
                'table_number'  => $table_no,
                'order_type'    => $order_type,
                'total'         => $order->get_total(),
                'currency'      => get_woocommerce_currency_symbol(),
                'notes'         => $order->get_customer_note(),
                'items'         => $items,
            ];
        }

        return rest_ensure_response([
            'success' => true,
            'orders'  => $data,
        ]);
    }

    /**
     * Update order status
     */
    public function update_order_status(\WP_REST_Request $request) {
        $order_id   = absint($request->get_param('order_id'));
        $new_status = sanitize_key($request->get_param('status'));

        $allowed_statuses = ['pending', 'processing', 'on-hold', 'completed', 'cancelled'];
        if (function_exists('wc_get_order_statuses')) {
            $wc_statuses = array_map(function ($key) {
                return strpos($key, 'wc-') === 0 ? substr($key, 3) : $key;
            }, array_keys(wc_get_order_statuses()));
            $allowed_statuses = array_unique(array_merge($allowed_statuses, $wc_statuses));
        }

        if (!$order_id || !$new_status || !in_array($new_status, $allowed_statuses, true)) {
            return new \WP_Error('rmm_invalid_status', __('شناسه یا وضعیت سفارش نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $order = wc_get_order($order_id);
        $guard = $this->assert_order_branch($order);
        if (is_wp_error($guard)) {
            return $guard;
        }

        $current_user = wp_get_current_user();
        $is_kitchen_only = in_array('kitchen_staff', (array) $current_user->roles, true)
            && !user_can($current_user, 'manage_options')
            && !user_can($current_user, 'manage_woocommerce')
            && !user_can($current_user, 'manage_restaurant_menu');

        if ($is_kitchen_only && ($order->get_status() !== 'processing' || $new_status !== 'completed')) {
            return new \WP_Error(
                'rmm_forbidden_order_transition',
                __('پرسنل آشپزخانه فقط مجاز به تغییر وضعیت سفارش از «در حال انجام» به «تحویل‌شده» هستند.', 'fondogh-online-menu'),
                ['status' => 403]
            );
        }

        $order->update_status($new_status, sprintf(__('تغییر وضعیت از طریق پنل آشپزخانه رستوران به %s', 'fondogh-online-menu'), $new_status));

        return rest_ensure_response([
            'success'     => true,
            'order_id'    => $order_id,
            'status'      => $new_status,
            'status_name' => wc_get_order_status_name($new_status),
        ]);
    }

    /**
     * Toggle branch open status
     */
    public function toggle_branch_open_status(\WP_REST_Request $request) {
        $branch_id = $this->resolve_request_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }
        $is_open = sanitize_text_field($request->get_param('is_open')); // '1' or '0'

        update_term_meta($branch_id, '_rmm_is_open', $is_open);

        return rest_ensure_response([
            'success' => true,
            'branch_id' => $branch_id,
            'is_open' => ($is_open === '1'),
        ]);
    }

    /**
     * Get thermal receipt data
     */
    public function get_order_receipt_data(\WP_REST_Request $request) {
        $order_id = absint($request->get_param('order_id'));
        $order = wc_get_order($order_id);

        $guard = $this->assert_order_branch($order);
        if (is_wp_error($guard)) {
            return $guard;
        }

        $table_no = $order->get_meta('_rmm_table_number');
        $branch_id = $order->get_meta('_rmm_order_branch_id');
        $branch = get_term($branch_id, \RMM\Branches\BranchTaxonomy::TAXONOMY);

        $items = [];
        foreach ($order->get_items() as $item) {
            $modifiers = [];
            foreach ($item->get_formatted_meta_data() as $m) {
                $modifiers[] = strip_tags($m->display_key . ': ' . $m->display_value);
            }
            $items[] = [
                'name'      => $item->get_name(),
                'qty'       => $item->get_quantity(),
                'total'     => $item->get_total(),
                'modifiers' => $modifiers,
            ];
        }

        return rest_ensure_response([
            'order_id'      => $order->get_id(),
            'date'          => $order->get_date_created()->date_i18n('Y/m/d - H:i'),
            'restaurant'    => get_bloginfo('name'),
            'branch_name'   => ($branch && !is_wp_error($branch)) ? $branch->name : '',
            'branch_phone'  => $branch_id ? get_term_meta($branch_id, '_rmm_phone', true) : '',
            'table_number'  => $table_no,
            'order_type'    => $order->get_meta('_rmm_order_type') ?: ($table_no ? 'dine_in' : 'delivery'),
            'customer_name' => $order->get_formatted_billing_full_name() ?: __('مشتری حضوری', 'fondogh-online-menu'),
            'phone'         => $order->get_billing_phone(),
            'notes'         => $order->get_customer_note(),
            'total'         => $order->get_total(),
            'currency'      => get_woocommerce_currency_symbol(),
            'items'         => $items,
        ]);
    }

    /**
     * Get list of product categories (ordered by priority)
     */
    public function get_categories(\WP_REST_Request $request) {
        $branch_id = $this->resolve_category_order_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        return rest_ensure_response([
            'success'    => true,
            'categories' => $this->get_categories_data($branch_id),
        ]);
    }

    /**
     * Helper to retrieve all categories structured and sorted by priority
     */
    public function get_categories_data($branch_id = 0) {
        $branch_id = absint($branch_id);
        $terms = class_exists('\\RMM\\Menu\\CategoryOrder')
            ? \RMM\Menu\CategoryOrder::get_ordered_categories(['hide_empty' => false], $branch_id)
            : get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ]);

        $data = [];
        if (!empty($terms) && !is_wp_error($terms)) {
            $priority = 1;
            foreach ($terms as $t) {
                $thumb_id = absint(get_term_meta($t->term_id, 'thumbnail_id', true));
                $thumb_url = $thumb_id ? (wp_get_attachment_image_url($thumb_id, 'medium') ?: wp_get_attachment_url($thumb_id)) : '';
                $translations = get_term_meta($t->term_id, '_rmm_translations', true) ?: (object)[];
                $current_priority = $priority++;

                $data[] = [
                    'id'            => $t->term_id,
                    'name'          => html_entity_decode($t->name, ENT_QUOTES, 'UTF-8'),
                    'slug'          => $t->slug,
                    'description'   => $t->description,
                    'count'         => $t->count,
                    'thumbnail_id'  => $thumb_id,
                    'thumbnail_url' => $thumb_url,
                    'translations'  => $translations,
                    'priority'      => $current_priority,
                    'order'         => $current_priority,
                ];
            }
        }

        return $data;
    }

    /**
     * Get foods assigned to one category in their saved priority order.
     */
    public function get_category_foods(\WP_REST_Request $request) {
        $category_id = absint($request->get_param('category_id'));
        if (!$category_id || !term_exists($category_id, 'product_cat')) {
            return new \WP_Error('rmm_invalid_category', __('دسته‌بندی انتخاب‌شده معتبر نیست.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $product_ids = \RMM\Menu\FoodOrder::get_ordered_product_ids($category_id);
        $items = [];
        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);
            if (!$product) {
                continue;
            }
            $items[] = [
                'id'       => absint($product_id),
                'name'     => $product->get_name(),
                'image'    => wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') ?: wc_placeholder_img_src(),
                'priority' => absint(get_post_meta($product_id, \RMM\Menu\FoodOrder::meta_key($category_id), true)),
            ];
        }

        return rest_ensure_response([
            'success'     => true,
            'category_id' => $category_id,
            'products'    => $items,
        ]);
    }

    /**
     * Save the complete priority order for a single category.
     */
    public function reorder_foods(\WP_REST_Request $request) {
        $category_id = absint($request->get_param('category_id'));
        $product_ids = $request->get_param('product_ids');

        if (!$category_id || !term_exists($category_id, 'product_cat') || !is_array($product_ids)) {
            return new \WP_Error('rmm_invalid_food_order', __('اطلاعات اولویت‌بندی غذاها معتبر نیست.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $expected_ids = \RMM\Menu\FoodOrder::get_ordered_product_ids($category_id);
        $clean_ids = [];
        foreach ($product_ids as $product_id) {
            $product_id = absint($product_id);
            if ($product_id && !in_array($product_id, $clean_ids, true)) {
                $clean_ids[] = $product_id;
            }
        }

        $expected_sorted = $expected_ids;
        $submitted_sorted = $clean_ids;
        sort($expected_sorted);
        sort($submitted_sorted);
        if (empty($expected_ids) || $expected_sorted !== $submitted_sorted) {
            return new \WP_Error('rmm_food_order_mismatch', __('فهرست غذاهای این دسته تغییر کرده است. صفحه را تازه‌سازی و دوباره تلاش کنید.', 'fondogh-online-menu'), ['status' => 409]);
        }

        \RMM\Menu\FoodOrder::save_category_order($category_id, $clean_ids);
        $refresh_request = new \WP_REST_Request('GET', '/rmm/v1/portal/category-foods');
        $refresh_request->set_param('category_id', $category_id);
        $refresh_response = $this->get_category_foods($refresh_request);
        $refresh_data = ($refresh_response instanceof \WP_REST_Response) ? $refresh_response->get_data() : [];

        return rest_ensure_response([
            'success'  => true,
            'message'  => __('اولویت نمایش غذاهای این دسته ذخیره شد.', 'fondogh-online-menu'),
            'products' => $refresh_data['products'] ?? [],
        ]);
    }

    /**
     * Reorder Product Categories (Save Priority List)
     */
    public function reorder_categories(\WP_REST_Request $request) {
        $branch_id = $this->resolve_category_order_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $category_ids = $request->get_param('category_ids');
        if (!is_array($category_ids)) {
            return new \WP_Error('rmm_invalid_data', __('اطلاعات دسته‌بندی نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        if (class_exists('\\RMM\\Menu\\CategoryOrder')) {
            \RMM\Menu\CategoryOrder::save_category_order($category_ids, $branch_id);
        }

        return rest_ensure_response([
            'success'    => true,
            'message'    => __('ترتیب اولویت دسته‌بندی‌های این شعبه با موفقیت ذخیره شد.', 'fondogh-online-menu'),
            'categories' => $this->get_categories_data($branch_id),
        ]);
    }

    /**
     * Save Product Category (Create or Edit)
     */
    public function save_category(\WP_REST_Request $request) {
        $branch_id = $this->resolve_category_order_branch($request);
        if (is_wp_error($branch_id)) {
            return $branch_id;
        }

        $cat_id      = absint($request->get_param('id'));
        $is_new_category = ($cat_id === 0);
        $name        = sanitize_text_field($request->get_param('name'));
        $description = sanitize_textarea_field($request->get_param('description'));
        $thumb_id    = absint($request->get_param('thumbnail_id'));
        $translations= $request->get_param('translations');
        $order       = $request->get_param('order');
        $order_changed = in_array($request->get_param('order_changed'), [true, 1, '1'], true);

        if (empty($name)) {
            return new \WP_Error('rmm_invalid_name', __('نام دسته‌بندی الزامی است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $clean_thumb_id = $this->validate_image_attachment_id($thumb_id, 0);
        if (is_wp_error($clean_thumb_id)) {
            return $clean_thumb_id;
        }

        if ($cat_id > 0) {
            $updated = wp_update_term($cat_id, 'product_cat', [
                'name'        => $name,
                'description' => $description,
            ]);
            if (is_wp_error($updated)) {
                return new \WP_Error('rmm_update_error', $updated->get_error_message(), ['status' => 500]);
            }
        } else {
            $inserted = wp_insert_term($name, 'product_cat', [
                'description' => $description,
            ]);
            if (is_wp_error($inserted)) {
                return new \WP_Error('rmm_insert_error', $inserted->get_error_message(), ['status' => 500]);
            }
            $cat_id = $inserted['term_id'];
        }

        // Save thumbnail
        update_term_meta($cat_id, 'thumbnail_id', $clean_thumb_id);

        // Category content is shared, but its display priority belongs to the selected branch.
        if ($branch_id > 0 && $order_changed && class_exists('\\RMM\\Menu\\CategoryOrder')) {
            $ordered_terms = \RMM\Menu\CategoryOrder::get_ordered_categories(['hide_empty' => false], $branch_id);
            $branch_order = array_map(static function ($term) {
                return absint($term->term_id);
            }, $ordered_terms);
            $current_position = array_search($cat_id, $branch_order, true);

            $branch_order = array_values(array_filter(array_map('absint', $branch_order), static function ($id) use ($cat_id) {
                return $id > 0 && $id !== $cat_id && term_exists($id, 'product_cat');
            }));

            $target_position = ($order !== null && $order !== '')
                ? max(0, absint($order) - 1)
                : (($current_position !== false) ? $current_position : count($branch_order));
            $target_position = min($target_position, count($branch_order));
            array_splice($branch_order, $target_position, 0, [$cat_id]);

            \RMM\Menu\CategoryOrder::save_category_order($branch_order, $branch_id);
        } elseif ($branch_id > 0 && $is_new_category) {
            // New shared categories without a custom branch priority join the end of the global fallback order.
            $all_categories = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
            ]);
            $max_global_order = 0;
            if (!empty($all_categories) && !is_wp_error($all_categories)) {
                foreach ($all_categories as $existing_category) {
                    $max_global_order = max(
                        $max_global_order,
                        absint(get_term_meta($existing_category->term_id, 'order', true))
                    );
                }
            }
            update_term_meta($cat_id, 'order', $max_global_order + 1);
        } elseif ($branch_id === 0 && $order !== null && $order !== '') {
            // Preserve legacy/global numeric priority when older clients omit branch_id.
            update_term_meta($cat_id, 'order', absint($order));
        }

        // Multilingual translations
        if (is_array($translations)) {
            $clean_translations = [];
            foreach ($translations as $lang_code => $fields) {
                if (is_array($fields)) {
                    $clean_translations[sanitize_key($lang_code)] = [
                        'name' => sanitize_text_field($fields['name'] ?? ''),
                        'desc' => sanitize_textarea_field($fields['desc'] ?? ''),
                    ];
                }
            }
            update_term_meta($cat_id, '_rmm_translations', $clean_translations);
        }

        $term = get_term($cat_id, 'product_cat');
        $thumb_url = $thumb_id ? (wp_get_attachment_image_url($thumb_id, 'medium') ?: wp_get_attachment_url($thumb_id)) : '';
        $category_priority = ($branch_id > 0 && class_exists('\\RMM\\Menu\\CategoryOrder'))
            ? \RMM\Menu\CategoryOrder::get_category_priority($cat_id, $branch_id)
            : absint(get_term_meta($cat_id, 'order', true));

        return rest_ensure_response([
            'success'  => true,
            'category' => [
                'id'            => $cat_id,
                'name'          => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
                'slug'          => $term->slug,
                'description'   => $term->description,
                'count'         => $term->count,
                'thumbnail_id'  => $thumb_id,
                'thumbnail_url' => $thumb_url,
                'translations'  => get_term_meta($cat_id, '_rmm_translations', true) ?: (object)[],
                'priority'      => $category_priority,
                'order'         => $category_priority,
            ],
            'message'  => __('دسته‌بندی با موفقیت ذخیره شد.', 'fondogh-online-menu'),
        ]);
    }

    /**
     * Delete Product Category
     */
    public function delete_category(\WP_REST_Request $request) {
        $cat_id = absint($request->get_param('id'));
        if (!$cat_id) {
            return new \WP_Error('rmm_invalid_id', __('شناسه دسته‌بندی نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $res = wp_delete_term($cat_id, 'product_cat');
        if (is_wp_error($res) || !$res) {
            return new \WP_Error('rmm_delete_failed', __('خطا در حذف دسته‌بندی.', 'fondogh-online-menu'), ['status' => 500]);
        }

        return rest_ensure_response([
            'success' => true,
            'id'      => $cat_id,
            'message' => __('دسته‌بندی با موفقیت حذف شد.', 'fondogh-online-menu'),
        ]);
    }

    /**
     * Get Branches List for Portal
     */
    public function get_portal_branches() {
        $allowed = AuthController::get_user_branches();
        if (empty($allowed)) {
            return rest_ensure_response([
                'success'  => true,
                'branches' => [],
            ]);
        }
        $terms = get_terms([
            'taxonomy'   => \RMM\Branches\BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
            'orderby'    => 'term_id',
            'order'      => 'ASC',
            // Filter at query time: post-fetch filtering still leaks term data.
            'include'    => $allowed,
        ]);

        $branches = [];
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $b) {
                $is_open = get_term_meta($b->term_id, '_rmm_is_open', true) !== '0';
                $branches[] = [
                    'id'           => $b->term_id,
                    'name'         => html_entity_decode($b->name, ENT_QUOTES, 'UTF-8'),
                    'slug'         => $b->slug,
                    'phone'        => get_term_meta($b->term_id, '_rmm_phone', true) ?: '',
                    'address'      => get_term_meta($b->term_id, '_rmm_address', true) ?: '',
                    'hours'        => get_term_meta($b->term_id, '_rmm_hours', true) ?: '',
                    'branch_style' => get_term_meta($b->term_id, '_rmm_branch_style', true) ?: '',
                    'short_description' => get_term_meta($b->term_id, '_rmm_short_description', true) ?: '',
                    'mode'         => get_term_meta($b->term_id, '_rmm_mode', true) ?: 'global',
                    'is_open'      => $is_open,
                    'min_order'    => floatval(get_term_meta($b->term_id, '_rmm_min_order', true) ?: 0),
                    'tables_count' => absint(get_term_meta($b->term_id, '_rmm_tables_count', true) ?: 10),
                    'translations' => get_term_meta($b->term_id, '_rmm_translations', true) ?: [],
                    'page_id'      => absint(get_term_meta($b->term_id, '_rmm_branch_page_id', true)),
                    'page_url'     => \RMM\Branches\BranchContext::get_branch_page_url($b->term_id),
                ];
            }
        }

        return rest_ensure_response([
            'success'  => true,
            'branches' => $branches,
        ]);
    }

    /**
     * Save Branch (Create or Edit)
     */
    public function save_branch(\WP_REST_Request $request) {
        $branch_id    = absint($request->get_param('id'));
        $name         = sanitize_text_field($request->get_param('name'));
        $phone        = sanitize_text_field($request->get_param('phone'));
        $address      = sanitize_textarea_field($request->get_param('address'));
        $hours        = sanitize_textarea_field($request->get_param('hours'));
        $branch_style = sanitize_textarea_field($request->get_param('branch_style'));
        $short_description = sanitize_textarea_field($request->get_param('short_description'));
        $mode         = sanitize_key($request->get_param('mode') ?: 'global');
        $allowed_modes = ['global', 'online_delivery', 'dine_in', 'counter_pickup', 'view_only'];
        if (!in_array($mode, $allowed_modes, true)) {
            return new \WP_Error('rmm_invalid_branch_mode', __('حالت کاری انتخاب‌شده برای شعبه معتبر نیست.', 'fondogh-online-menu'), ['status' => 400]);
        }
        $is_open      = ($request->get_param('is_open') === '0' || $request->get_param('is_open') === false) ? '0' : '1';
        $min_order    = floatval($request->get_param('min_order') ?? 0);
        $tables_count = absint($request->get_param('tables_count') ?? 10);
        $page_param   = $request->get_param('page_id');
        $page_id      = ($page_param === null) ? absint(get_term_meta($branch_id, '_rmm_branch_page_id', true)) : absint($page_param);
        $translations_param = $request->get_param('translations');
        $translations = [];

        if (empty($name)) {
            return new \WP_Error('rmm_invalid_name', __('نام شعبه الزامی است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        if ($branch_id > 0 && !AuthController::user_can_access_branch($branch_id)) {
            return new \WP_Error('rmm_forbidden_branch', __('شما به این شعبه دسترسی ندارید.', 'fondogh-online-menu'), ['status' => 403]);
        }

        // Validate the selected page before creating or modifying the branch term.
        if ($page_id > 0) {
            $page = get_post($page_id);
            if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish') {
                return new \WP_Error('rmm_invalid_branch_page', __('برگه انتخاب‌شده معتبر یا منتشرشده نیست.', 'fondogh-online-menu'), ['status' => 400]);
            }

            $assigned_pages = get_terms([
                'taxonomy'   => \RMM\Branches\BranchTaxonomy::TAXONOMY,
                'hide_empty' => false,
                'fields'     => 'ids',
                'exclude'    => [$branch_id],
                'meta_query' => [[
                    'key'     => '_rmm_branch_page_id',
                    'value'   => $page_id,
                    'compare' => '=',
                ]],
            ]);
            if (!empty($assigned_pages) && !is_wp_error($assigned_pages)) {
                return new \WP_Error('rmm_branch_page_in_use', __('این برگه قبلاً به شعبه دیگری اختصاص داده شده است.', 'fondogh-online-menu'), ['status' => 409]);
            }
        }

        if ($branch_id > 0) {
            $updated = wp_update_term($branch_id, \RMM\Branches\BranchTaxonomy::TAXONOMY, [
                'name' => $name,
            ]);
            if (is_wp_error($updated)) {
                return new \WP_Error('rmm_update_error', $updated->get_error_message(), ['status' => 500]);
            }
        } else {
            $inserted = wp_insert_term($name, \RMM\Branches\BranchTaxonomy::TAXONOMY);
            if (is_wp_error($inserted)) {
                return new \WP_Error('rmm_insert_error', $inserted->get_error_message(), ['status' => 500]);
            }
            $branch_id = $inserted['term_id'];
        }

        update_term_meta($branch_id, '_rmm_phone', $phone);
        update_term_meta($branch_id, '_rmm_address', $address);
        update_term_meta($branch_id, '_rmm_hours', $hours);
        update_term_meta($branch_id, '_rmm_branch_style', $branch_style);
        update_term_meta($branch_id, '_rmm_short_description', $short_description);
        update_term_meta($branch_id, '_rmm_mode', $mode);
        update_term_meta($branch_id, '_rmm_is_open', $is_open);
        update_term_meta($branch_id, '_rmm_min_order', $min_order);
        update_term_meta($branch_id, '_rmm_tables_count', $tables_count);

        update_term_meta($branch_id, '_rmm_branch_page_id', $page_id);

        $enabled_languages = array_keys(\RMM\I18n\MultiLangManager::get_enabled_languages());
        if (is_array($translations_param)) {
            foreach ($enabled_languages as $language) {
                if ($language === 'fa' || empty($translations_param[$language]) || !is_array($translations_param[$language])) {
                    continue;
                }
                $row = $translations_param[$language];
                $translations[$language] = [
                    'name'    => sanitize_text_field($row['name'] ?? ''),
                    'address' => sanitize_textarea_field($row['address'] ?? ''),
                    'hours'             => sanitize_textarea_field($row['hours'] ?? ''),
                    'branch_style'      => sanitize_textarea_field($row['branch_style'] ?? ''),
                    'short_description' => sanitize_textarea_field($row['short_description'] ?? ''),
                ];
            }
        }
        if (is_array($translations_param)) {
            update_term_meta($branch_id, '_rmm_translations', $translations);
        } else {
            $translations = get_term_meta($branch_id, '_rmm_translations', true) ?: [];
        }

        $term = get_term($branch_id, \RMM\Branches\BranchTaxonomy::TAXONOMY);

        return rest_ensure_response([
            'success' => true,
            'branch'  => [
                'id'           => $branch_id,
                'name'         => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
                'phone'        => $phone,
                'address'      => $address,
                'hours'        => $hours,
                'branch_style' => $branch_style,
                'short_description' => $short_description,
                'mode'         => $mode,
                'is_open'      => ($is_open === '1'),
                'min_order'    => $min_order,
                'tables_count' => $tables_count,
                'translations' => $translations,
                'page_id'      => $page_id,
                'page_url'     => \RMM\Branches\BranchContext::get_branch_page_url($branch_id),
            ],
            'message' => __('اطلاعات شعبه با موفقیت ذخیره شد.', 'fondogh-online-menu'),
        ]);
    }

    /**
     * Save Product (Create or Edit)
     */
    public function save_product(\WP_REST_Request $request) {
        $product_id = absint($request->get_param('id'));
        $name       = sanitize_text_field($request->get_param('name'));

        if (empty($name)) {
            return new \WP_Error('rmm_invalid_name', __('نام غذا الزامی است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        // A branch assignment is also a claim: reject any branch the current
        // user is not allowed to manage before writing the product.
        $branches_param = $request->get_param('branches');
        $clean_branches = is_array($branches_param)
            ? array_values(array_filter(array_map('absint', $branches_param)))
            : [];
        $is_global_mgr = AuthController::is_global_manager();

        foreach ($clean_branches as $b_id) {
            if (!AuthController::user_can_access_branch($b_id)) {
                return new \WP_Error('rmm_forbidden_branch', __('شما به یکی از شعبات اختصاصدادهشده دسترسی ندارید.', 'fondogh-online-menu'), ['status' => 403]);
            }
        }

        if (!$is_global_mgr && (!is_array($branches_param) || empty($clean_branches))) {
            return new \WP_Error(
                'rmm_branch_assignment_required',
                __('برای ساخت یا ویرایش غذا، باید حداقل یک شعبهٔ مجاز انتخاب شده باشد.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        if ($product_id > 0) {
            $guard = $this->assert_product_branch_access($product_id);
            if (is_wp_error($guard)) {
                return $guard;
            }
            $product = wc_get_product($product_id);
            if (!$product) {
                return new \WP_Error('rmm_not_found', __('محصول مورد نظر یافت نشد.', 'fondogh-online-menu'), ['status' => 404]);
            }
        } else {
            $product = new \WC_Product_Simple();
        }

        $product->set_name($name);
        $product->set_status('publish');

        if ($request->has_param('description')) {
            $desc = sanitize_textarea_field($request->get_param('description'));
            $product->set_short_description($desc);
        }

        $raw_regular_price = $request->get_param('regular_price');
        $raw_sale = $request->get_param('sale_price');

        if (!is_numeric($raw_regular_price)) {
            return new \WP_Error('rmm_invalid_regular_price', __('قیمت عادی باید یک عدد معتبر باشد.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $regular_price = (float) $raw_regular_price;
        $max_price = 99999999.99;
        if ($regular_price < 0 || $regular_price > $max_price) {
            return new \WP_Error('rmm_invalid_regular_price', __('قیمت عادی نمی‌تواند منفی یا بیشتر از ۹۹٬۹۹۹٬۹۹۹٫۹۹ باشد.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $sale_price = null;
        if ($raw_sale !== null && $raw_sale !== '') {
            if (!is_numeric($raw_sale)) {
                return new \WP_Error('rmm_invalid_sale_price', __('قیمت فروش ویژه باید یک عدد معتبر باشد.', 'fondogh-online-menu'), ['status' => 400]);
            }

            $sale_price = (float) $raw_sale;
            if ($sale_price <= 0 || $sale_price >= $regular_price || $sale_price > $max_price) {
                return new \WP_Error('rmm_invalid_sale_price', __('قیمت فروش ویژه باید بیشتر از صفر و کمتر از قیمت عادی باشد.', 'fondogh-online-menu'), ['status' => 400]);
            }
        }

        $stock_status = sanitize_key($request->get_param('stock_status') ?: 'instock');
        if (!in_array($stock_status, ['instock', 'outofstock'], true)) {
            return new \WP_Error('rmm_invalid_stock_status', __('وضعیت موجودی نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        // Only global managers may write the shared WooCommerce price/stock.
        // Branch-scoped managers persist their values exclusively in branch inventory rows.
        if ($is_global_mgr) {
            $product->set_regular_price($regular_price);
            $product->set_price($sale_price !== null ? $sale_price : $regular_price);
            $product->set_sale_price($sale_price !== null ? $sale_price : '');
            $product->set_stock_status($stock_status);
        }

        // Featured Image (validated before persisting product)
        if ($request->has_param('image_id')) {
            $raw_image_id = $request->get_param('image_id');
            if ($raw_image_id !== null && $raw_image_id !== '' && !is_numeric($raw_image_id)) {
                return new \WP_Error('rmm_invalid_attachment', __('شناسه تصویر اصلی نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
            }
            $clean_image_id = $this->validate_image_attachment_id(absint($raw_image_id), $product_id);
            if (is_wp_error($clean_image_id)) {
                return $clean_image_id;
            }
            $product->set_image_id($clean_image_id);
        }

        // Product Gallery Album (all IDs validated before persisting product)
        if ($request->has_param('gallery_ids')) {
            $gallery_ids = $request->get_param('gallery_ids');
            if ($gallery_ids === null || $gallery_ids === '') {
                $product->set_gallery_image_ids([]);
            } elseif (!is_array($gallery_ids)) {
                return new \WP_Error('rmm_invalid_attachment', __('لیست تصاویر گالری باید آرایه معتبر باشد.', 'fondogh-online-menu'), ['status' => 400]);
            } else {
                $clean_gallery = [];
                foreach ($gallery_ids as $raw_gid) {
                    if ($raw_gid === null || $raw_gid === '' || $raw_gid === 0 || $raw_gid === '0') {
                        continue;
                    }
                    if (!is_numeric($raw_gid)) {
                        return new \WP_Error('rmm_invalid_attachment', __('شناسه تصویر گالری نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
                    }
                    $gid = absint($raw_gid);
                    $validated_gid = $this->validate_image_attachment_id($gid, $product_id);
                    if (is_wp_error($validated_gid)) {
                        return $validated_gid;
                    }
                    $clean_gallery[] = $validated_gid;
                }
                $clean_gallery = array_values(array_unique($clean_gallery));
                if (count($clean_gallery) > 20) {
                    return new \WP_Error('rmm_too_many_gallery_images', __('حداکثر ۲۰ تصویر در گالری محصول مجاز است.', 'fondogh-online-menu'), ['status' => 400]);
                }
                $product->set_gallery_image_ids($clean_gallery);
            }
        }

        $saved_id = $product->save();

        if (!$saved_id) {
            return new \WP_Error('rmm_save_failed', __('ذخیره‌سازی با خطا مواجه شد.', 'fondogh-online-menu'), ['status' => 500]);
        }

        // Category
        if ($request->has_param('category_id')) {
            $cat_id = absint($request->get_param('category_id'));
            if ($cat_id > 0 && term_exists($cat_id, 'product_cat')) {
                wp_set_object_terms($saved_id, [$cat_id], 'product_cat');
            } elseif ($cat_id === 0) {
                wp_set_object_terms($saved_id, [], 'product_cat');
            }
        }

        // Restaurant Meta Fields
        $name_en     = sanitize_text_field($request->get_param('name_en'));
        $calories    = sanitize_text_field($request->get_param('calories'));
        $prep_time          = absint($request->get_param('prep_time'));
        $ingredients        = sanitize_text_field($request->get_param('ingredients'));
        $badge              = sanitize_text_field($request->get_param('badge') ?: 'none');
        $badge_text         = sanitize_text_field($request->get_param('badge_text') ?: '');
        $badge_custom_icon  = sanitize_text_field($request->get_param('badge_custom_icon') ?: '');
        $badge_image        = esc_url_raw($request->get_param('badge_image') ?: '');

        update_post_meta($saved_id, '_rmm_title_en', $name_en);
        update_post_meta($saved_id, '_rmm_calories', $calories);
        update_post_meta($saved_id, '_rmm_prep_time', $prep_time);
        update_post_meta($saved_id, '_rmm_ingredients', $ingredients);
        update_post_meta($saved_id, '_rmm_badge_icon', $badge);
        update_post_meta($saved_id, '_rmm_badge_text', $badge_text);
        update_post_meta($saved_id, '_rmm_badge_custom_icon', $badge_custom_icon);
        update_post_meta($saved_id, '_rmm_badge_image', $badge_image);

        // Multilingual Translations array
        $translations = $request->get_param('translations');
        if (is_array($translations)) {
            $clean_translations = [];
            foreach ($translations as $lang_code => $fields) {
                if (is_array($fields)) {
                    $clean_translations[sanitize_key($lang_code)] = [
                        'name'        => sanitize_text_field($fields['name'] ?? ''),
                        'desc'        => sanitize_textarea_field($fields['desc'] ?? ''),
                        'ingredients' => sanitize_textarea_field($fields['ingredients'] ?? ''),
                    ];
                }
            }
            update_post_meta($saved_id, '_rmm_translations', $clean_translations);

            if (!empty($clean_translations['en']['name'])) {
                update_post_meta($saved_id, '_rmm_title_en', $clean_translations['en']['name']);
            }
            if (!empty($clean_translations['en']['desc'])) {
                update_post_meta($saved_id, '_rmm_desc_en', $clean_translations['en']['desc']);
            }
        }

        // Branches assignment (validated against the access matrix above)
        if (is_array($branches_param)) {
            update_post_meta($saved_id, '_rmm_branches', $clean_branches);

            // Also update inventory table for each assigned branch.
            $failed_inventory_branches = [];
            foreach ($clean_branches as $b_id) {
                if ($b_id > 0) {
                    $inventory_saved = \RMM\Branches\InventoryRepository::upsert([
                        'product_id'    => $saved_id,
                        'branch_id'     => $b_id,
                        'regular_price' => $regular_price,
                        'sale_price'    => $sale_price ? floatval($sale_price) : null,
                        'stock_status'  => $stock_status,
                        'is_available'  => ($stock_status === 'instock') ? 1 : 0,
                    ]);

                    if (!$inventory_saved) {
                        $failed_inventory_branches[] = $b_id;
                    }
                }
            }
        }

        do_action('rmm_branch_inventory_updated', $saved_id, 0);

        if (!empty($failed_inventory_branches)) {
            error_log(sprintf(
                'RMM product %d was saved but branch inventory failed for branch IDs: %s.',
                $saved_id,
                implode(',', $failed_inventory_branches)
            ));

            return new \WP_Error(
                'rmm_partial_inventory_save',
                __('محصول ذخیره شد، اما ثبت قیمت و موجودی در بعضی شعب با خطا مواجه شد. شناسه شعب ناموفق: ', 'fondogh-online-menu') . implode(', ', $failed_inventory_branches),
                ['status' => 500, 'product_id' => $saved_id, 'failed_branch_ids' => $failed_inventory_branches]
            );
        }

        return rest_ensure_response([
            'success'    => true,
            'product_id' => $saved_id,
            'message'    => __('اطلاعات غذا با موفقیت ذخیره شد.', 'fondogh-online-menu'),
        ]);
    }

    /**
     * Delete Product
     */
    public function delete_product(\WP_REST_Request $request) {
        $product_id = absint($request->get_param('product_id'));

        if (!$product_id) {
            return new \WP_Error('rmm_invalid_id', __('شناسه نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $guard = $this->assert_product_branch_access($product_id);
        if (is_wp_error($guard)) {
            return $guard;
        }

        $res = wp_trash_post($product_id);

        if (!$res) {
            return new \WP_Error('rmm_delete_failed', __('حذف با خطا مواجه شد.', 'fondogh-online-menu'), ['status' => 500]);
        }

        \RMM\Branches\InventoryRepository::delete_for_product($product_id);
        do_action('rmm_branch_inventory_updated', $product_id, 0);

        return rest_ensure_response([
            'success'    => true,
            'product_id' => $product_id,
            'message'    => __('غذا به سطل زباله منتقل شد.', 'fondogh-online-menu'),
        ]);
    }

    /**
     * AI Translation endpoint
     */
    public function handle_ai_translate(\WP_REST_Request $request) {
        $texts = $request->get_param('texts');
        $target_lang = sanitize_key($request->get_param('target_lang') ?: 'en');

        if (!is_array($texts) || empty($texts)) {
            return new \WP_Error('rmm_invalid_texts', __('متن‌های ورودی جهت ترجمه معتبر نیستند.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $clean_texts = [];
        foreach ($texts as $k => $v) {
            $clean_texts[sanitize_key($k)] = sanitize_textarea_field($v);
        }

        $translated = \RMM\I18n\AiTranslator::translate_batch($clean_texts, $target_lang);

        if (is_wp_error($translated)) {
            return rest_ensure_response([
                'success' => false,
                'message' => $translated->get_error_message(),
            ]);
        }

        // Check if anything actually translated for non-Persian target
        if ($target_lang !== 'fa') {
            $has_diff = false;
            foreach ($clean_texts as $k => $orig) {
                if (!empty($orig) && !empty($translated[$k]) && $translated[$k] !== $orig) {
                    $has_diff = true;
                    break;
                }
            }
            if (!$has_diff && !empty(array_filter($clean_texts))) {
                return rest_ensure_response([
                    'success' => false,
                    'message' => __('متن‌ها ترجمه نشدند. لطفاً ارتباط سرور با سرویس ترجمه یا کلید هوش مصنوعی را بررسی کنید.', 'fondogh-online-menu'),
                ]);
            }
        }

        return rest_ensure_response([
            'success'     => true,
            'target_lang' => $target_lang,
            'translated'  => $translated,
        ]);
    }

    /**
     * Allowed raster image extensions mapped to canonical MIME types.
     *
     * @return array<string, string>
     */
    private static function get_allowed_image_mimes() {
        return [
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'gif'          => 'image/gif',
            'webp'         => 'image/webp',
        ];
    }

    /**
     * Normalize non-standard alias MIME strings to canonical image MIME types.
     *
     * @param string $mime
     * @return string
     */
    private static function normalize_image_mime($mime) {
        $mime = strtolower(trim((string) $mime));
        $aliases = [
            'image/jpg'    => 'image/jpeg',
            'image/pjpeg'  => 'image/jpeg',
            'image/x-png'  => 'image/png',
            'image/x-webp' => 'image/webp',
        ];
        return $aliases[$mime] ?? $mime;
    }

    /**
     * Validate a WordPress attachment ID for product featured/gallery or category thumbnail assignment.
     *
     * @param int $attachment_id
     * @param int $current_product_id
     * @return int|\WP_Error
     */
    public function validate_image_attachment_id($attachment_id, $current_product_id = 0) {
        $attachment_id = absint($attachment_id);
        if ($attachment_id === 0) {
            return 0;
        }

        $attachment = function_exists('get_post') ? get_post($attachment_id) : null;
        if (
            !$attachment
            || ($attachment->post_type ?? '') !== 'attachment'
            || ($attachment->post_status ?? '') === 'trash'
        ) {
            return new \WP_Error(
                'rmm_invalid_attachment',
                __('تصویر انتخاب‌شده در کتابخانه رسانه یافت نشد یا معتبر نیست.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        $mime = function_exists('get_post_mime_type')
            ? self::normalize_image_mime((string) get_post_mime_type($attachment_id))
            : self::normalize_image_mime((string) ($attachment->post_mime_type ?? ''));

        $allowed_mimes = array_values(self::get_allowed_image_mimes());
        $is_image      = !function_exists('wp_attachment_is_image') || wp_attachment_is_image($attachment_id);

        if (!$is_image || !in_array($mime, $allowed_mimes, true)) {
            return new \WP_Error(
                'rmm_invalid_attachment_type',
                __('فایل انتخاب‌شده یک تصویر با فرمت مجاز نیست.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        if (!AuthController::is_global_manager()) {
            $parent_id            = absint($attachment->post_parent ?? 0);
            $current_product_id   = absint($current_product_id);
            $parent_is_accessible = ($parent_id > 0 && $parent_id === $current_product_id);

            if ($parent_id > 0 && !$parent_is_accessible) {
                $parent_post = get_post($parent_id);
                if ($parent_post && ($parent_post->post_type ?? '') === 'product') {
                    $access = $this->assert_product_branch_access($parent_id);
                    if (is_wp_error($access)) {
                        return new \WP_Error(
                            'rmm_forbidden_attachment',
                            __('شما به تصویر انتخاب‌شده دسترسی ندارید.', 'fondogh-online-menu'),
                            ['status' => 403]
                        );
                    }
                    $parent_is_accessible = true;
                }
            }

            // Unattached media is not globally shared: branch-scoped users may
            // reuse their own uploads or media attached to a product they can access.
            $attachment_author = absint($attachment->post_author ?? 0);
            $current_user_id   = function_exists('get_current_user_id') ? absint(get_current_user_id()) : 0;
            $is_owned_upload   = ($current_user_id > 0 && $attachment_author === $current_user_id);

            if (!$is_owned_upload && !$parent_is_accessible) {
                return new \WP_Error(
                    'rmm_forbidden_attachment',
                    __('شما به تصویر انتخاب‌شده دسترسی ندارید.', 'fondogh-online-menu'),
                    ['status' => 403]
                );
            }
        }

        return $attachment_id;
    }

    /**
     * Parse PHP memory_limit notation (e.g. '128M', '1G', '-1') to bytes.
     *
     * @param string|int $limit
     * @return int Bytes, or -1 when unlimited.
     */
    public static function parse_memory_limit_bytes($limit) {
        $raw = trim((string) $limit);
        if ($raw === '' || $raw === '-1' || (is_numeric($raw) && (int) $raw <= 0)) {
            return -1;
        }

        if (function_exists('wp_convert_hr_to_bytes')) {
            $bytes = (int) wp_convert_hr_to_bytes($raw);
            return $bytes > 0 ? $bytes : -1;
        }

        if (!preg_match('/^(\d+)\s*([kmg]?)$/i', $raw, $matches)) {
            return -1;
        }

        $value = (int) $matches[1];
        switch (strtolower($matches[2])) {
            case 'g':
                $value *= 1024 * 1024 * 1024;
                break;
            case 'm':
                $value *= 1024 * 1024;
                break;
            case 'k':
                $value *= 1024;
                break;
        }

        return $value > 0 ? $value : -1;
    }

    /**
     * Ensure available PHP runtime memory can safely accommodate GD decode + resize buffers.
     *
     * @param int      $orig_w
     * @param int      $orig_h
     * @param int      $dst_w
     * @param int      $dst_h
     * @param int      $file_size
     * @param int|null $memory_limit_bytes
     * @param int|null $memory_used_bytes
     * @return true|\WP_Error
     */
    public static function validate_gd_memory_budget(
        $orig_w,
        $orig_h,
        $dst_w,
        $dst_h,
        $file_size,
        $memory_limit_bytes = null,
        $memory_used_bytes = null
    ) {
        if ($memory_limit_bytes === null) {
            $memory_limit_bytes = self::parse_memory_limit_bytes(ini_get('memory_limit'));
        }

        if ($memory_limit_bytes <= 0) {
            return true;
        }

        if ($memory_used_bytes === null) {
            $memory_used_bytes = (int) memory_get_usage(true);
        }

        $available_bytes = max(0, (int) $memory_limit_bytes - max(0, (int) $memory_used_bytes));
        $reserve_bytes   = min(16 * 1024 * 1024, (int) floor((int) $memory_limit_bytes * 0.2));
        $usable_bytes    = max(0, $available_bytes - $reserve_bytes);

        // libgd truecolor allocates ~5 bytes/pixel + decoder overhead (~1.5x) for source + target canvases
        $estimated_bytes = (int) ceil((((int) $orig_w * (int) $orig_h * 5) + ((int) $dst_w * (int) $dst_h * 5)) * 1.5) + max(0, (int) $file_size);

        if ($estimated_bytes > $usable_bytes) {
            return new \WP_Error(
                'rmm_image_memory_limit',
                __('ابعاد تصویر برای ظرفیت حافظه در دسترس سرور بیش از حد بزرگ است. لطفاً تصویر کوچک‌تری انتخاب کنید.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        return true;
    }

    /**
     * Validate an uploaded image file's size, real MIME type, dimensions, pixel count,
     * and runtime memory budget before any GD processing runs.
     *
     * @param array    $file
     * @param int      $max_size_kb
     * @param int      $max_width
     * @param int      $max_height
     * @param int|null $memory_limit_bytes
     * @param int|null $memory_used_bytes
     * @return array|\WP_Error
     */
    public static function validate_uploaded_image_file(
        array $file,
        $max_size_kb = 3072,
        $max_width = 1200,
        $max_height = 1200,
        $memory_limit_bytes = null,
        $memory_used_bytes = null
    ) {
        if (!empty($file['error']) && (int) $file['error'] !== UPLOAD_ERR_OK) {
            return new \WP_Error('rmm_upload_failed', __('خطا در دریافت فایل آپلود شده.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $tmp_path = (isset($file['tmp_name']) && is_string($file['tmp_name'])) ? $file['tmp_name'] : '';
        if ($tmp_path === '' || !is_file($tmp_path)) {
            return new \WP_Error('rmm_upload_failed', __('فایل موقت آپلود در دسترس نیست.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $actual_size   = @filesize($tmp_path);
        $reported_size = (isset($file['size']) && is_numeric($file['size'])) ? (int) $file['size'] : 0;
        if ($actual_size === false || $actual_size <= 0) {
            return new \WP_Error('rmm_invalid_image', __('فایل ارسال‌شده خالی یا نامعتبر است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $max_size_kb = max(1, absint($max_size_kb));
        $max_bytes   = $max_size_kb * 1024;
        if ($actual_size > $max_bytes || $reported_size > $max_bytes) {
            return new \WP_Error(
                'rmm_file_too_large',
                sprintf(
                    __('حجم فایل (%s) بیشتر از سقف مجاز (%d کیلوبایت) است.', 'fondogh-online-menu'),
                    function_exists('size_format') ? size_format($actual_size) : ($actual_size . ' B'),
                    $max_size_kb
                ),
                ['status' => 400]
            );
        }

        $allowed_mimes = array_values(self::get_allowed_image_mimes());
        $detected_mime = '';
        if (class_exists('finfo')) {
            $finfo    = new \finfo(FILEINFO_MIME_TYPE);
            $raw_mime = @$finfo->file($tmp_path);
            if (is_string($raw_mime) && $raw_mime !== '') {
                $detected_mime = self::normalize_image_mime($raw_mime);
            }
        } elseif (function_exists('mime_content_type')) {
            $raw_mime = @mime_content_type($tmp_path);
            if (is_string($raw_mime) && $raw_mime !== '') {
                $detected_mime = self::normalize_image_mime($raw_mime);
            }
        }

        if ($detected_mime !== '' && !in_array($detected_mime, $allowed_mimes, true)) {
            return new \WP_Error(
                'rmm_invalid_image_type',
                __('فرمت واقعی فایل مجاز نیست. فرمت‌های مجاز: JPG، PNG، GIF و WEBP.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        $allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
        if (defined('IMAGETYPE_WEBP')) {
            $allowed_types[] = IMAGETYPE_WEBP;
        }

        $size_info  = @getimagesize($tmp_path);
        $width      = is_array($size_info) ? (int) ($size_info[0] ?? 0) : 0;
        $height     = is_array($size_info) ? (int) ($size_info[1] ?? 0) : 0;
        $image_type = is_array($size_info) ? (int) ($size_info[2] ?? 0) : 0;
        $header_mime = is_array($size_info) ? self::normalize_image_mime((string) ($size_info['mime'] ?? '')) : '';

        if ($width < 1 || $height < 1 || !in_array($image_type, $allowed_types, true) || !in_array($header_mime, $allowed_mimes, true)) {
            return new \WP_Error(
                'rmm_invalid_image',
                __('فایل ارسال‌شده یک تصویر معتبر با فرمت مجاز نیست.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        if ($detected_mime !== '' && $detected_mime !== $header_mime) {
            return new \WP_Error(
                'rmm_mime_mismatch',
                __('محتوای واقعی فایل با نوع تصویر گزارش‌شده مطابقت ندارد.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        $filename = (isset($file['name']) && is_string($file['name'])) ? $file['name'] : '';
        if ($filename !== '' && function_exists('wp_check_filetype_and_ext')) {
            $wp_filetype = wp_check_filetype_and_ext($tmp_path, $filename, self::get_allowed_image_mimes());
            $wp_mime     = self::normalize_image_mime((string) ($wp_filetype['type'] ?? ''));
            if (empty($wp_filetype['ext']) || !in_array($wp_mime, $allowed_mimes, true)) {
                return new \WP_Error(
                    'rmm_invalid_image_type',
                    __('پسوند یا نوع فایل تصویر با فرمت‌های مجاز مطابقت ندارد.', 'fondogh-online-menu'),
                    ['status' => 400]
                );
            }
        }

        if ($width > 8000 || $height > 8000 || ($width * $height) > 40000000) {
            return new \WP_Error(
                'rmm_image_too_large',
                __('ابعاد تصویر فراتر از حد مجاز (حداکثر ۸۰۰۰×۸۰۰۰ پیکسل یا ۴۰ مگاپیکسل) است.', 'fondogh-online-menu'),
                ['status' => 400]
            );
        }

        $new_w = $width;
        $new_h = $height;
        if ($max_width > 0 && $max_height > 0 && ($width > $max_width || $height > $max_height)) {
            $ratio = min($max_width / $width, $max_height / $height);
            $new_w = max(1, (int) round($width * $ratio));
            $new_h = max(1, (int) round($height * $ratio));
        }

        $memory_check = self::validate_gd_memory_budget(
            $width,
            $height,
            $new_w,
            $new_h,
            $actual_size,
            $memory_limit_bytes,
            $memory_used_bytes
        );
        if (is_wp_error($memory_check)) {
            return $memory_check;
        }

        return [
            'tmp_path'   => $tmp_path,
            'mime'       => $header_mime,
            'width'      => $width,
            'height'     => $height,
            'dst_width'  => $new_w,
            'dst_height' => $new_h,
            'size'       => $actual_size,
        ];
    }

    /**
     * Decode an already-validated image file into a GD handle without loading raw bytes twice.
     *
     * Returns null when WebP reading is unavailable on the server so caller may fall back
     * to WordPress Media Library handling, or false when the image stream is corrupt.
     *
     * @param string $tmp_path
     * @param string $mime
     * @return \GdImage|resource|false|null
     */
    private static function create_gd_image_from_file($tmp_path, $mime) {
        switch ($mime) {
            case 'image/jpeg':
                return function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($tmp_path) : null;
            case 'image/png':
                return function_exists('imagecreatefrompng') ? @imagecreatefrompng($tmp_path) : null;
            case 'image/gif':
                return function_exists('imagecreatefromgif') ? @imagecreatefromgif($tmp_path) : null;
            case 'image/webp':
                return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp_path) : null;
            default:
                return false;
        }
    }

    /**
     * Upload Image to WordPress Media Library (Featured or Gallery) with Auto-WebP & Resize
     */
    public function upload_image(\WP_REST_Request $request) {
        if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
            return new \WP_Error('rmm_no_file', __('هیچ فایلی برای آپلود ارسال نشده است.', 'fondogh-online-menu'), ['status' => 400]);
        }

        $file = $_FILES['file'];
        if (isset($file['name']) && is_string($file['name']) && function_exists('wp_unslash')) {
            $file['name'] = wp_unslash($file['name']);
        }

        $max_size_kb = absint(\RMM\Core\Settings::get('image_max_size_kb', 3072)) ?: 3072;
        $enable_webp = \RMM\Core\Settings::get('enable_webp_conversion', 'yes') === 'yes';
        $max_width   = absint(\RMM\Core\Settings::get('image_max_width', 1200)) ?: 1200;
        $max_height  = absint(\RMM\Core\Settings::get('image_max_height', 1200)) ?: 1200;
        $quality     = max(10, min(100, absint(\RMM\Core\Settings::get('webp_quality', 82)) ?: 82));

        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        $validated = self::validate_uploaded_image_file($file, $max_size_kb, $max_width, $max_height);
        if (is_wp_error($validated)) {
            return $validated;
        }

        $attachment_id = 0;

        // Perform WebP conversion and scaling if enabled and supported by PHP GD
        if ($enable_webp && function_exists('imagewebp')) {
            $src_img = self::create_gd_image_from_file($validated['tmp_path'], $validated['mime']);
            if ($src_img === false) {
                return new \WP_Error(
                    'rmm_invalid_image',
                    __('تصویر ارسال‌شده خراب یا قابل رمزگشایی نیست.', 'fondogh-online-menu'),
                    ['status' => 400]
                );
            }

            if ($src_img) {
                $orig_w = imagesx($src_img);
                $orig_h = imagesy($src_img);
                $new_w  = $validated['dst_width'];
                $new_h  = $validated['dst_height'];

                $dst_img = imagecreatetruecolor($new_w, $new_h);
                if (!$dst_img) {
                    imagedestroy($src_img);
                    return new \WP_Error('rmm_image_processing_failed', __('خطا در آماده‌سازی بوم پردازش تصویر.', 'fondogh-online-menu'), ['status' => 500]);
                }

                // Maintain alpha transparency for WebP / PNG
                imagealphablending($dst_img, false);
                imagesavealpha($dst_img, true);
                $transparent = imagecolorallocatealpha($dst_img, 255, 255, 255, 127);
                imagefilledrectangle($dst_img, 0, 0, $new_w, $new_h, $transparent);

                imagecopyresampled($dst_img, $src_img, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);

                $orig_filename = pathinfo((string) ($file['name'] ?? ''), PATHINFO_FILENAME);
                $clean_slug    = sanitize_file_name($orig_filename);
                if (empty($clean_slug)) {
                    $clean_slug = 'food-' . time();
                }

                $upload_dir = wp_upload_dir();
                if (empty($upload_dir['error']) && wp_mkdir_p($upload_dir['path'])) {
                    $candidate_name = $clean_slug . '-' . wp_generate_password(6, false) . '.webp';
                    $webp_filename  = function_exists('wp_unique_filename')
                        ? wp_unique_filename($upload_dir['path'], $candidate_name)
                        : $candidate_name;
                    $target_file    = trailingslashit($upload_dir['path']) . $webp_filename;

                    if (imagewebp($dst_img, $target_file, $quality)) {
                        imagedestroy($dst_img);
                        imagedestroy($src_img);

                        $attachment = [
                            'post_mime_type' => 'image/webp',
                            'post_title'     => sanitize_text_field(preg_replace('/\.[^.]+$/', '', (string) ($file['name'] ?? $clean_slug))),
                            'post_content'   => '',
                            'post_status'    => 'inherit',
                        ];

                        $attachment_id = wp_insert_attachment($attachment, $target_file);
                        if (!is_wp_error($attachment_id) && $attachment_id > 0) {
                            $attach_data = wp_generate_attachment_metadata($attachment_id, $target_file);
                            wp_update_attachment_metadata($attachment_id, $attach_data);
                        } else {
                            @unlink($target_file);
                            return new \WP_Error('rmm_upload_error', __('ثبت تصویر در کتابخانه رسانه ناموفق بود.', 'fondogh-online-menu'), ['status' => 500]);
                        }
                    } else {
                        imagedestroy($dst_img);
                        imagedestroy($src_img);
                    }
                } else {
                    imagedestroy($dst_img);
                    imagedestroy($src_img);
                }
            }
        }

        // Fallback to standard WP upload handler for pre-validated images when WebP isn't generated
        if (!$attachment_id) {
            $image_mimes_filter = function ($mimes) {
                return self::get_allowed_image_mimes();
            };
            add_filter('upload_mimes', $image_mimes_filter, 999);
            $attachment_id = media_handle_upload('file', 0);
            remove_filter('upload_mimes', $image_mimes_filter, 999);
            if (is_wp_error($attachment_id)) {
                return new \WP_Error('rmm_upload_error', $attachment_id->get_error_message(), ['status' => 500]);
            }
        }

        $url      = wp_get_attachment_image_url($attachment_id, 'medium') ?: wp_get_attachment_url($attachment_id);
        $full_url = wp_get_attachment_url($attachment_id);

        return rest_ensure_response([
            'success'  => true,
            'id'       => $attachment_id,
            'url'      => $url,
            'full_url' => $full_url,
            'is_webp'  => (get_post_mime_type($attachment_id) === 'image/webp'),
        ]);
    }
}
