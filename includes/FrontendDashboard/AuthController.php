<?php
namespace RMM\FrontendDashboard;

if (!defined('ABSPATH')) {
    exit;
}

class AuthController {

    const LOGIN_MAX_ATTEMPTS = 5;
    const LOGIN_WINDOW_SECONDS = 900;

    public static function get_login_rate_limit_key($username, $ip = null) {
        if ($ip === null) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        $username = strtolower(trim((string) $username));
        $ip = filter_var((string) $ip, FILTER_VALIDATE_IP) ? (string) $ip : 'unknown';
        $secret = function_exists('wp_salt') ? wp_salt('auth') : (defined('AUTH_KEY') ? AUTH_KEY : __FILE__);
        return 'rmm_login_' . hash_hmac('sha256', $ip . '|' . $username, $secret);
    }

    public static function is_login_rate_limited($username, $ip = null) {
        $state = get_transient(self::get_login_rate_limit_key($username, $ip));
        return is_array($state) && (int) ($state['attempts'] ?? 0) >= self::LOGIN_MAX_ATTEMPTS;
    }

    public static function record_login_failure($username, $ip = null) {
        $key = self::get_login_rate_limit_key($username, $ip);
        $state = get_transient($key);
        $attempts = is_array($state) ? (int) ($state['attempts'] ?? 0) : 0;
        $attempts++;
        set_transient($key, ['attempts' => $attempts], self::LOGIN_WINDOW_SECONDS);
        return $attempts;
    }

    public static function clear_login_failures($username, $ip = null) {
        delete_transient(self::get_login_rate_limit_key($username, $ip));
    }

    public function __construct() {
        add_action('init', [$this, 'handle_auth_actions']);
    }

    /**
     * Check if user is logged in and belongs to allowed roles
     */
    public static function is_authorized($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }

        if (!$user || !$user->exists()) {
            return false;
        }

        // Administrators and managers always authorized
        if (user_can($user, 'manage_options') || 
            user_can($user, 'manage_woocommerce') || 
            user_can($user, 'manage_restaurant_menu') || 
            user_can($user, 'view_kitchen_orders')) {
            return true;
        }

        $allowed_roles = ['administrator', 'shop_manager', 'restaurant_manager', 'kitchen_staff'];
        return (bool) array_intersect($allowed_roles, (array) $user->roles);
    }

    /**
     * Global managers (administrator / shop manager) may see every branch.
     * Branch-scoped roles are always restricted to their assigned branches,
     * even if a legacy installation left them with manage_woocommerce.
     *
     * @param int $user_id
     * @return bool
     */
    public static function is_global_manager($user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        $user_id = absint($user_id);
        if (!$user_id) {
            return false;
        }

        if (user_can($user_id, 'manage_options')) {
            return true;
        }

        $user = get_userdata($user_id);
        if (!$user || is_wp_error($user)) {
            return false;
        }

        $roles = (array) $user->roles;
        if (in_array('restaurant_manager', $roles, true) || in_array('kitchen_staff', $roles, true)) {
            return false;
        }

        return user_can($user_id, 'manage_woocommerce');
    }

    /**
     * Get branch IDs assigned to current user (or all if admin/shop_manager)
     *
     * @param int|null $user_id
     * @return int[]
     */
    public static function get_user_branches($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        if (!$user_id) {
            return [];
        }

        if (self::is_global_manager($user_id)) {
            // Only administrators & shop managers can access all branches.
            $terms = get_terms([
                'taxonomy'   => \RMM\Branches\BranchTaxonomy::TAXONOMY,
                'hide_empty' => false,
                'fields'     => 'ids',
            ]);
            return (!empty($terms) && !is_wp_error($terms)) ? array_map('absint', $terms) : [];
        }

        // Restaurant manager or kitchen staff: check branches where _rmm_manager_id matches
        $terms = get_terms([
            'taxonomy'   => \RMM\Branches\BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
            'fields'     => 'ids',
            'meta_query' => [
                [
                    'key'   => '_rmm_manager_id',
                    'value' => $user_id,
                ]
            ]
        ]);
        return (!empty($terms) && !is_wp_error($terms)) ? array_map('absint', $terms) : [];
    }

    /**
     * Check if user is allowed to view/operate on a given branch
     *
     * @param int $branch_id
     * @param int|null $user_id
     * @return bool
     */
    public static function user_can_access_branch($branch_id, $user_id = null) {
        $branch_id = absint($branch_id);
        if (!$branch_id) {
            return false;
        }

        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        if (!$user_id) {
            return false;
        }

        if (self::is_global_manager($user_id)) {
            return true;
        }

        $allowed = self::get_user_branches($user_id);
        return in_array($branch_id, $allowed, true);
    }

    /**
     * Check if user can view kitchen orders
     */
    public static function can_view_orders($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }
        return user_can($user, 'manage_options') || 
               user_can($user, 'manage_woocommerce') || 
               user_can($user, 'manage_restaurant_menu') || 
               user_can($user, 'view_kitchen_orders') ||
               in_array('kitchen_staff', (array) $user->roles, true);
    }

    /**
     * Check if user can update order status (Kitchen or Manager)
     */
    public static function can_update_order_status($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }

        // Managers may use the full order workflow. Kitchen staff may only
        // advance orders through the KDS-specific processing -> completed step.
        if (user_can($user, 'manage_options') ||
            user_can($user, 'manage_woocommerce') ||
            user_can($user, 'manage_restaurant_menu')) {
            return true;
        }

        return in_array('kitchen_staff', (array) $user->roles, true);
    }

    /**
     * Check if user can manage menu items and categories (Admin & Restaurant Manager only)
     * Kitchen staff is strictly forbidden.
     */
    public static function can_manage_menu($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }
        if (in_array('kitchen_staff', (array) $user->roles, true) && 
            !user_can($user, 'manage_options') && 
            !user_can($user, 'manage_restaurant_menu')) {
            return false;
        }
        return user_can($user, 'manage_options') || 
               user_can($user, 'manage_woocommerce') || 
               user_can($user, 'manage_restaurant_menu');
    }

    /**
     * Check if user can create, edit, delete, or reorder global product categories.
     * Product categories are shared across all branches, so only global managers
     * (administrator / shop_manager) may modify them.
     */
    public static function can_manage_categories($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }

        return self::is_global_manager($user->ID);
    }

    /**
     * Check if user can reorder categories within branches assigned to them.
     * This does not grant permission to edit or delete shared category records.
     */
    public static function can_manage_category_order($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }

        if (self::is_global_manager($user->ID)) {
            return true;
        }

        return in_array('restaurant_manager', (array) $user->roles, true)
            && self::can_manage_menu($user);
    }

    /**
     * Check if user can update branch inventory & pricing
     */
    public static function can_manage_inventory($user = null) {
        return self::can_manage_menu($user);
    }

    /**
     * Check if user can view the catalogue-level REST resources
     * (stats, products, categories, branches). Kitchen display users are
     * deliberately excluded from these read-only endpoints.
     */
    public static function can_view_catalog($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }

        $roles = (array) $user->roles;
        if (in_array('kitchen_staff', $roles, true) && !user_can($user, 'manage_options')) {
            return false;
        }

        return user_can($user, 'manage_options') ||
               user_can($user, 'manage_woocommerce') ||
               user_can($user, 'manage_restaurant_menu') ||
               user_can($user, 'view_kitchen_orders');
    }

    /**
     * Check if user can configure branch metadata
     */
    public static function can_manage_branches($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }

        $roles = (array) $user->roles;
        if (in_array('restaurant_manager', $roles, true) || in_array('kitchen_staff', $roles, true)) {
            // Branch-scoped roles cannot create/edit branch records globally.
            return false;
        }

        return user_can($user, 'manage_options') || user_can($user, 'manage_woocommerce');
    }

    /**
     * Check if user can upload media files
     */
    public static function can_upload_media($user = null) {
        if (!$user) {
            $user = wp_get_current_user();
        }
        if (!$user || !$user->exists()) {
            return false;
        }
        if (in_array('kitchen_staff', (array) $user->roles, true) && !user_can($user, 'manage_options')) {
            return false;
        }
        return user_can($user, 'upload_files') || user_can($user, 'manage_options') || user_can($user, 'manage_restaurant_menu');
    }

    /**
     * Handle login & logout POST requests on portal
     */
    public function handle_auth_actions() {
        // Handle Logout
        if (isset($_GET['rmm_action']) && $_GET['rmm_action'] === 'logout') {
            check_admin_referer('rmm_portal_logout');
            wp_logout();
            $slug = \RMM\Core\Settings::get('dashboard_slug', 'restaurant-portal');
            wp_safe_redirect(home_url('/' . $slug . '/'));
            exit;
        }

        // Handle Login
        if (isset($_POST['rmm_portal_login_submit'])) {
            if (!isset($_POST['rmm_login_nonce']) || !wp_verify_nonce($_POST['rmm_login_nonce'], 'rmm_portal_login')) {
                wp_die(__('اعتبارسنجی امنیتی ناموفق بود.', 'fondogh-online-menu'));
            }

            $login = sanitize_user(wp_unslash($_POST['log'] ?? ''), true);
            $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $slug = \RMM\Core\Settings::get('dashboard_slug', 'restaurant-portal');
            $redirect_url = home_url('/' . $slug . '/');
            $generic_error = __('نام کاربری یا رمز عبور نامعتبر است، یا ورود موقتاً محدود شده است. لطفاً بعداً دوباره تلاش کنید.', 'fondogh-online-menu');

            if (self::is_login_rate_limited($login, $client_ip)) {
                $redirect_url = add_query_arg('login_error', $generic_error, $redirect_url);
                wp_safe_redirect($redirect_url);
                exit;
            }

            $credentials = [
                'user_login'    => $login,
                'user_password' => wp_unslash($_POST['pwd'] ?? ''),
                'remember'      => !empty($_POST['rememberme']),
            ];

            $user = wp_signon($credentials, is_ssl());

            if (is_wp_error($user)) {
                self::record_login_failure($login, $client_ip);
                $redirect_url = add_query_arg('login_error', $generic_error, $redirect_url);
            } else {
                self::clear_login_failures($login, $client_ip);
                if (!self::is_authorized($user)) {
                    wp_logout();
                    $redirect_url = add_query_arg('login_error', __('حساب کاربری شما دسترسی به پنل مدیریت رستوران را ندارد.', 'fondogh-online-menu'), $redirect_url);
                }
            }

            wp_safe_redirect($redirect_url);
            exit;
        }
    }
}
