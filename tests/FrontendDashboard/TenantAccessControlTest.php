<?php

use PHPUnit\Framework\TestCase;
use RMM\Branches\InventoryRepository;
use RMM\Core\Installer;
use RMM\Core\Settings;
use RMM\FrontendDashboard\RestApiController;

if (!class_exists('WP_Error')) {
    class WP_Error {
        public $code;
        public $message;
        public $data;
        public $errors = [];

        public function __construct($code = '', $message = '', $data = []) {
            $this->code    = $code;
            $this->message = $message;
            $this->data    = $data;
            if ($code !== '') {
                $this->errors[$code][] = $message;
            }
        }

        public function add($code, $message, $data = '') {
            if ($this->code === '') {
                $this->code    = $code;
                $this->message = $message;
                $this->data    = $data;
            }
            $this->errors[$code][] = $message;
        }

        public function get_error_code() {
            return $this->code;
        }

        public function get_error_message($code = '') {
            if ($code !== '' && !empty($this->errors[$code])) {
                return $this->errors[$code][0];
            }
            return $this->message;
        }

        public function get_error_messages($code = '') {
            if ($code !== '') {
                return $this->errors[$code] ?? [];
            }
            $all = [];
            foreach ($this->errors as $messages) {
                $all = array_merge($all, $messages);
            }
            return $all;
        }

        public function get_error_data() {
            return $this->data;
        }
    }
}

if (!class_exists('WP_REST_Request')) {
    class WP_REST_Request {
        private $params;
        private $headers;

        public function __construct(array $params = [], array $headers = []) {
            $this->params = $params;
            $this->headers = array_change_key_case($headers, CASE_LOWER);
        }

        public function get_header($name) {
            return $this->headers[strtolower($name)] ?? '';
        }

        public function get_param($key) {
            return $this->params[$key] ?? null;
        }

        public function has_param($key) {
            return array_key_exists($key, $this->params);
        }
    }
}

if (!class_exists('WC_Product_Simple')) {
    class WC_Product_Simple {
        public $id = 0;
        public $parent_id = 0;
        public $name = '';
        public $status = 'publish';
        public $short_description = '';
        public $regular_price = '';
        public $price = '';
        public $sale_price = '';
        public $stock_status = 'instock';
        public $manage_stock = false;
        public $stock_quantity = null;
        public $image_id = 0;
        public $gallery_ids = [];

        public function get_id() {
            return $this->id;
        }

        public function get_parent_id() {
            return $this->parent_id;
        }

        public function get_status() {
            return $this->status;
        }

        public function is_in_stock() {
            return $this->stock_status !== 'outofstock';
        }

        public function managing_stock() {
            return (bool) $this->manage_stock;
        }

        public function has_enough_stock($quantity) {
            if (!$this->managing_stock() || $this->stock_quantity === null) {
                return $this->is_in_stock();
            }
            return $this->is_in_stock() && ((int) $this->stock_quantity >= (int) $quantity);
        }

        public function set_name($name) {
            $this->name = $name;
        }

        public function set_status($status) {
            $this->status = $status;
        }

        public function set_short_description($desc) {
            $this->short_description = $desc;
        }

        public function set_regular_price($price) {
            $this->regular_price = $price;
        }

        public function get_regular_price() {
            return $this->regular_price;
        }

        public function set_price($price) {
            $this->price = $price;
        }

        public function set_sale_price($price) {
            $this->sale_price = $price;
        }

        public function get_sale_price() {
            return $this->sale_price;
        }

        public function set_stock_status($status) {
            $this->stock_status = $status;
        }

        public function get_stock_status() {
            return $this->stock_status;
        }

        public function set_image_id($id) {
            $this->image_id = $id;
        }

        public function get_image_id() {
            return $this->image_id;
        }

        public function set_gallery_image_ids($ids) {
            $this->gallery_ids = $ids;
        }

        public function get_gallery_image_ids() {
            return $this->gallery_ids;
        }

        public function save() {
            if (!$this->id) {
                $this->id = ++$GLOBALS['rmm_test_next_product_id'];
            }
            $GLOBALS['rmm_test_products'][$this->id] = $this;
            $GLOBALS['rmm_test_posts'][$this->id] = (object) [
                'ID'           => $this->id,
                'post_type'    => 'product',
                'post_status'  => $this->status,
                'post_title'   => $this->name,
                'post_excerpt' => $this->short_description,
                'post_content' => '',
            ];
            return $this->id;
        }
    }
}

if (!class_exists('RMM_Test_Role')) {
    class RMM_Test_Role {
        public $name;
        public $display_name;
        public $capabilities = [];

        public function __construct($name, $display_name = '', array $capabilities = []) {
            $this->name         = $name;
            $this->display_name = $display_name;
            $this->capabilities = $capabilities;
        }

        public function add_cap($cap, $grant = true) {
            $this->capabilities[$cap] = (bool) $grant;
        }

        public function remove_cap($cap) {
            unset($this->capabilities[$cap]);
        }
    }
}

if (!class_exists('RMM_Test_WpDie_Exception')) {
    class RMM_Test_WpDie_Exception extends \RuntimeException {
        public $status;

        public function __construct($message = '', $status = 500) {
            parent::__construct((string) $message);
            $this->status = $status;
        }
    }
}

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return $text;
    }
}

if (!function_exists('esc_html__')) {
    function esc_html__($text, $domain = 'default') {
        return $text;
    }
}

if (!function_exists('sanitize_key')) {
    function sanitize_key($key) {
        return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key));
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('sanitize_textarea_field')) {
    function sanitize_textarea_field($str) {
        return trim(strip_tags((string) $str));
    }
}

if (!function_exists('esc_url_raw')) {
    function esc_url_raw($url) {
        return (string) $url;
    }
}


if (!function_exists('is_user_logged_in')) {
    function is_user_logged_in() {
        return get_current_user_id() > 0;
    }
}
if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($nonce, $action = -1) {
        return ($nonce === 'valid-rest-nonce' && $action === 'wp_rest') ? 1 : false;
    }
}
if (!function_exists('wp_unslash')) {
    function wp_unslash($value) {
        return is_array($value) ? array_map('wp_unslash', $value) : stripslashes((string) $value);
    }
}

if (!function_exists('current_user_can')) {
    function current_user_can($capability) {
        return user_can(wp_get_current_user(), $capability);
    }
}

if (!function_exists('register_rest_route')) {
    function register_rest_route($namespace, $route, $args = []) {
        $GLOBALS['rmm_test_rest_routes'][$namespace . $route] = $args;
    }
}

if (!function_exists('rest_ensure_response')) {
    function rest_ensure_response($data) {
        return $data;
    }
}

if (!function_exists('term_exists')) {
    function term_exists($term, $taxonomy = '') {
        return !empty($GLOBALS['rmm_test_existing_terms'][$taxonomy][(int) $term]);
    }
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        return $GLOBALS['rmm_test_post_meta'][(int) $post_id][$key] ?? ($single ? '' : []);
    }
}

if (!function_exists('update_post_meta')) {
    function update_post_meta($post_id, $key, $value) {
        $GLOBALS['rmm_test_post_meta'][(int) $post_id][$key] = $value;
        return true;
    }
}

if (!function_exists('get_posts')) {
    function get_posts($args = []) {
        return array_values($GLOBALS['rmm_test_posts']);
    }
}

if (!function_exists('get_post_field')) {
    function get_post_field($field, $post_id) {
        $post = $GLOBALS['rmm_test_posts'][(int) $post_id] ?? null;
        return ($post && isset($post->{$field})) ? $post->{$field} : '';
    }
}

if (!function_exists('wc_get_product')) {
    function wc_get_product($product_id) {
        return $GLOBALS['rmm_test_products'][(int) $product_id] ?? false;
    }
}

if (!function_exists('wp_get_post_terms')) {
    function wp_get_post_terms($post_id, $taxonomy) {
        return $GLOBALS['rmm_test_post_terms'][(int) $post_id][$taxonomy] ?? [];
    }
}

if (!function_exists('wp_set_object_terms')) {
    function wp_set_object_terms($object_id, $terms, $taxonomy) {
        $GLOBALS['rmm_test_post_terms'][(int) $object_id][$taxonomy] = $terms;
        return $terms;
    }
}

if (!function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url($id, $size = 'thumbnail') {
        return $id ? 'https://example.com/img-' . (int) $id . '.webp' : false;
    }
}

if (!function_exists('wp_get_attachment_url')) {
    function wp_get_attachment_url($id) {
        return $id ? 'https://example.com/file-' . (int) $id : false;
    }
}

if (!function_exists('wc_placeholder_img_src')) {
    function wc_placeholder_img_src() {
        return 'https://example.com/placeholder.png';
    }
}

if (!function_exists('get_woocommerce_currency_symbol')) {
    function get_woocommerce_currency_symbol() {
        return 'تومان';
    }
}

if (!function_exists('wp_trash_post')) {
    function wp_trash_post($post_id) {
        $post_id = (int) $post_id;
        if (!isset($GLOBALS['rmm_test_posts'][$post_id])) {
            return false;
        }
        $GLOBALS['rmm_test_trashed_posts'][] = $post_id;
        unset($GLOBALS['rmm_test_posts'][$post_id], $GLOBALS['rmm_test_products'][$post_id]);
        return true;
    }
}

if (!function_exists('add_role')) {
    function add_role($role, $display_name, $capabilities = []) {
        if (isset($GLOBALS['rmm_test_roles'][$role])) {
            return null;
        }
        $GLOBALS['rmm_test_roles'][$role] = new RMM_Test_Role($role, $display_name, $capabilities);
        return $GLOBALS['rmm_test_roles'][$role];
    }
}

if (!function_exists('get_role')) {
    function get_role($role) {
        return $GLOBALS['rmm_test_roles'][$role] ?? null;
    }
}

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return array_key_exists($key, $GLOBALS['rmm_test_options']) ? $GLOBALS['rmm_test_options'][$key] : $default;
    }
}

if (!function_exists('update_option')) {
    function update_option($key, $value, $autoload = null) {
        $GLOBALS['rmm_test_options'][$key] = $value;
        return true;
    }
}

if (!function_exists('get_transient')) {
    function get_transient($transient) {
        return $GLOBALS['rmm_test_transients'][$transient] ?? false;
    }
}

if (!function_exists('set_transient')) {
    function set_transient($transient, $value, $expiration = 0) {
        $GLOBALS['rmm_test_transients'][$transient] = $value;
        return true;
    }
}

if (!function_exists('delete_transient')) {
    function delete_transient($transient) {
        unset($GLOBALS['rmm_test_transients'][$transient]);
        return true;
    }
}

if (!function_exists('wp_die')) {
    function wp_die($message = '', $title = '', $args = []) {
        $status = is_int($title) ? $title : 500;
        throw new RMM_Test_WpDie_Exception($message, $status);
    }
}

require_once dirname(__DIR__, 2) . '/includes/FrontendDashboard/RestApiController.php';
require_once dirname(__DIR__, 2) . '/includes/Core/Installer.php';
require_once dirname(__DIR__, 2) . '/includes/Core/Settings.php';

class TenantAccessControlTest extends TestCase {

    protected function setUp(): void {
        global $wpdb;
        $wpdb = new RMM_Test_Wpdb();

        $cache = new ReflectionProperty(InventoryRepository::class, 'cache');
        $cache->setAccessible(true);
        $cache->setValue(null, []);

        $GLOBALS['rmm_test_users']          = [];
        $GLOBALS['rmm_test_current_user_id']= 0;
        $GLOBALS['rmm_test_terms']          = [];
        $GLOBALS['rmm_test_actions']        = [];
        $GLOBALS['rmm_test_rest_routes']    = [];
        $GLOBALS['rmm_test_existing_terms'] = [
            'rmm_branch' => [10 => true, 20 => true],
            'product_cat' => [5 => true],
        ];
        $GLOBALS['rmm_test_posts']          = [];
        $GLOBALS['rmm_test_products']       = [];
        $GLOBALS['rmm_test_post_meta']      = [];
        $GLOBALS['rmm_test_post_terms']     = [];
        $GLOBALS['rmm_test_trashed_posts']  = [];
        $GLOBALS['rmm_test_next_product_id']= 1000;
        $GLOBALS['rmm_test_roles']          = [
            'administrator' => new RMM_Test_Role('administrator', 'Administrator', [
                'manage_options'         => true,
                'manage_restaurant_menu' => true,
            ]),
            'shop_manager'  => new RMM_Test_Role('shop_manager', 'Shop Manager', [
                'manage_woocommerce'     => true,
                'manage_restaurant_menu' => true,
            ]),
        ];
        $GLOBALS['rmm_test_options']        = [];
        $GLOBALS['rmm_test_transients']     = [];
    }

    private function setCurrentUser($id, array $roles = [], array $caps = [], array $assignedBranches = []) {
        $GLOBALS['rmm_test_users'][$id]     = new RMM_Test_User($id, $roles, $caps);
        $GLOBALS['rmm_test_current_user_id']= (int) $id;
        $GLOBALS['rmm_test_terms']          = $assignedBranches;
    }

    private function seedProduct($id, $name, array $branches = [], $regularPrice = '150000') {
        $product = new WC_Product_Simple();
        $product->id = (int) $id;
        $product->name = $name;
        $product->regular_price = $regularPrice;
        $product->price = $regularPrice;
        $product->stock_status = 'instock';

        $GLOBALS['rmm_test_products'][$id] = $product;
        $GLOBALS['rmm_test_posts'][$id] = (object) [
            'ID'           => (int) $id,
            'post_type'    => 'product',
            'post_status'  => 'publish',
            'post_title'   => $name,
            'post_excerpt' => '',
            'post_content' => '',
        ];
        $GLOBALS['rmm_test_post_meta'][$id]['_rmm_branches'] = $branches;
    }

    public function test_category_write_routes_require_global_manager_permission_callback() {
        $controller = new RestApiController();
        $controller->register_routes();

        foreach ([
            'rmm/v1/portal/save-category',
            'rmm/v1/portal/delete-category',
        ] as $route) {
            $this->assertArrayHasKey($route, $GLOBALS['rmm_test_rest_routes']);
            $callback = $GLOBALS['rmm_test_rest_routes'][$route]['permission_callback'];

            $validRequest = new WP_REST_Request([], ['X-WP-Nonce' => 'valid-rest-nonce']);

            $this->setCurrentUser(11, ['restaurant_manager'], ['manage_restaurant_menu', 'manage_woocommerce'], [10]);
            $this->assertFalse(call_user_func($callback, $validRequest), "Branch manager must be denied on {$route}");

            $this->setCurrentUser(12, ['kitchen_staff'], ['view_kitchen_orders'], [10]);
            $this->assertFalse(call_user_func($callback, $validRequest), "Kitchen staff must be denied on {$route}");

            $this->setCurrentUser(13, ['shop_manager'], ['manage_woocommerce'], [10, 20]);
            $this->assertFalse(call_user_func($callback, new WP_REST_Request()), "Missing nonce must be denied on {$route}");
            $this->assertFalse(call_user_func($callback, new WP_REST_Request([], ['X-WP-Nonce' => 'invalid'])), "Invalid nonce must be denied on {$route}");
            $this->assertTrue(call_user_func($callback, $validRequest), "Shop manager must be allowed on {$route}");

            $this->setCurrentUser(14, ['administrator'], ['manage_options'], [10, 20]);
            $this->assertTrue(call_user_func($callback, $validRequest), "Administrator must be allowed on {$route}");
        }

        // Branch managers still retain menu item & branch inventory callbacks.
        $this->setCurrentUser(11, ['restaurant_manager'], ['manage_restaurant_menu'], [10]);
        $validRequest = new WP_REST_Request([], ['X-WP-Nonce' => 'valid-rest-nonce']);
        $this->assertTrue(call_user_func($GLOBALS['rmm_test_rest_routes']['rmm/v1/portal/save-product']['permission_callback'], $validRequest));
        $this->assertTrue(call_user_func($GLOBALS['rmm_test_rest_routes']['rmm/v1/portal/toggle-stock']['permission_callback'], $validRequest));
        $this->assertTrue(call_user_func($GLOBALS['rmm_test_rest_routes']['rmm/v1/portal/update-price']['permission_callback'], $validRequest));
        $this->assertTrue(call_user_func($GLOBALS['rmm_test_rest_routes']['rmm/v1/portal/categories']['permission_callback'], $validRequest));
    }

    public function test_shared_products_are_visible_and_inventory_manageable_per_branch_but_not_globally_editable() {
        $this->seedProduct(101, 'Shared Pizza', []);
        $this->seedProduct(102, 'Multi-Branch Burger', [10, 20]);
        $this->seedProduct(103, 'Branch 10 Kebab', [10]);
        $this->seedProduct(104, 'Branch 20 Pasta', [20]);

        // Even if a stale inventory row exists for product 104 in branch 10,
        // exclusive ownership by branch 20 must still block branch 10 access.
        InventoryRepository::upsert([
            'product_id'    => 104,
            'branch_id'     => 10,
            'regular_price' => 99000,
            'stock_status'  => 'instock',
        ]);

        $this->setCurrentUser(11, ['restaurant_manager'], ['manage_restaurant_menu'], [10]);
        $controller = new RestApiController();

        $listResponse = $controller->get_products(new WP_REST_Request(['branch_id' => 10]));
        $this->assertTrue($listResponse['success']);

        $byId = [];
        foreach ($listResponse['products'] as $item) {
            $byId[$item['id']] = $item;
        }

        $this->assertArrayHasKey(101, $byId);
        $this->assertArrayHasKey(102, $byId);
        $this->assertArrayHasKey(103, $byId);
        $this->assertArrayNotHasKey(104, $byId);

        $this->assertFalse($byId[101]['can_edit']);
        $this->assertFalse($byId[102]['can_edit']);
        $this->assertTrue($byId[103]['can_edit']);

        // Shared product (101) without prior inventory row must allow branch-scoped stock & price updates.
        $stockRes = $controller->toggle_stock(new WP_REST_Request([
            'product_id' => 101,
            'branch_id'  => 10,
            'status'     => 'outofstock',
        ]));
        $this->assertIsArray($stockRes);
        $this->assertTrue($stockRes['success']);
        $this->assertFalse($stockRes['is_available']);

        $priceRes = $controller->update_price(new WP_REST_Request([
            'product_id'    => 101,
            'branch_id'     => 10,
            'regular_price' => 210000,
            'sale_price'    => 185000,
        ]));
        $this->assertIsArray($priceRes);
        $this->assertTrue($priceRes['success']);

        // Shared product (101) and multi-branch product (102) cannot be globally edited/deleted by branch 10 manager.
        $editShared = $controller->save_product(new WP_REST_Request([
            'id'            => 101,
            'name'          => 'Hijacked Shared Pizza',
            'regular_price' => 200000,
            'branches'      => [10],
        ]));
        $this->assertInstanceOf(WP_Error::class, $editShared);
        $this->assertSame(403, $editShared->get_error_data()['status']);

        $deleteMulti = $controller->delete_product(new WP_REST_Request(['product_id' => 102]));
        $this->assertInstanceOf(WP_Error::class, $deleteMulti);
        $this->assertSame(403, $deleteMulti->get_error_data()['status']);

        // Product 104 (exclusively assigned to branch 20) must be blocked for branch 10 inventory updates.
        $forbiddenStock = $controller->toggle_stock(new WP_REST_Request([
            'product_id' => 104,
            'branch_id'  => 10,
            'status'     => 'outofstock',
        ]));
        $this->assertInstanceOf(WP_Error::class, $forbiddenStock);
        $this->assertSame(403, $forbiddenStock->get_error_data()['status']);

        $forbiddenPrice = $controller->update_price(new WP_REST_Request([
            'product_id'    => 104,
            'branch_id'     => 10,
            'regular_price' => 120000,
        ]));
        $this->assertInstanceOf(WP_Error::class, $forbiddenPrice);
        $this->assertSame(403, $forbiddenPrice->get_error_data()['status']);
    }

    public function test_branch_manager_can_create_edit_and_delete_own_branch_product_only() {
        $this->seedProduct(103, 'Branch 10 Kebab', [10]);
        $this->setCurrentUser(11, ['restaurant_manager'], ['manage_restaurant_menu'], [10]);
        $controller = new RestApiController();

        // Can create a product assigned to own branch 10.
        $created = $controller->save_product(new WP_REST_Request([
            'id'            => 0,
            'name'          => 'Branch 10 Salad',
            'regular_price' => 95000,
            'category_id'   => 5,
            'branches'      => [10],
        ]));
        $this->assertIsArray($created);
        $this->assertTrue($created['success']);
        $newId = $created['product_id'];
        $this->assertSame([10], $GLOBALS['rmm_test_post_meta'][$newId]['_rmm_branches']);

        // Cannot reassign own product to branch 20.
        $crossAssign = $controller->save_product(new WP_REST_Request([
            'id'            => 103,
            'name'          => 'Branch 10 Kebab',
            'regular_price' => 150000,
            'branches'      => [10, 20],
        ]));
        $this->assertInstanceOf(WP_Error::class, $crossAssign);
        $this->assertSame(403, $crossAssign->get_error_data()['status']);

        // Can delete own branch product, but non-product post IDs are rejected with 404.
        $GLOBALS['rmm_test_posts'][999] = (object) ['ID' => 999, 'post_type' => 'page'];
        $nonProductDelete = $controller->delete_product(new WP_REST_Request(['product_id' => 999]));
        $this->assertInstanceOf(WP_Error::class, $nonProductDelete);
        $this->assertSame(404, $nonProductDelete->get_error_data()['status']);
        $this->assertArrayHasKey(999, $GLOBALS['rmm_test_posts']);

        $deleted = $controller->delete_product(new WP_REST_Request(['product_id' => 103]));
        $this->assertIsArray($deleted);
        $this->assertTrue($deleted['success']);
        $this->assertContains(103, $GLOBALS['rmm_test_trashed_posts']);
    }

    public function test_installer_limits_restaurant_manager_role_and_strips_legacy_admin_caps() {
        Installer::register_roles();

        $role = get_role('restaurant_manager');
        $this->assertNotNull($role);
        $this->assertSame([
            'read'                   => true,
            'upload_files'           => true,
            'manage_restaurant_menu' => true,
        ], $role->capabilities);

        // Simulate legacy upgrade where restaurant_manager previously held global caps.
        foreach ([
            'manage_woocommerce',
            'edit_posts',
            'view_woocommerce_reports',
            'edit_products',
            'publish_products',
            'read_private_products',
        ] as $legacyCap) {
            $role->add_cap($legacyCap, true);
        }

        Installer::migrate_role_capabilities();

        foreach ([
            'manage_woocommerce',
            'edit_posts',
            'view_woocommerce_reports',
            'edit_products',
            'publish_products',
            'read_private_products',
        ] as $removedCap) {
            $this->assertArrayNotHasKey($removedCap, $role->capabilities);
        }
        $this->assertTrue($role->capabilities['manage_restaurant_menu']);
        $this->assertTrue($role->capabilities['upload_files']);
    }

    public function test_upgrade_path_runs_role_migration_without_admin_login_or_db_table_success() {
        $pluginSource = file_get_contents(dirname(__DIR__, 2) . '/includes/Plugin.php');
        $this->assertNotFalse($pluginSource);
        $this->assertStringContainsString("add_action('init', ['\\\\RMM\\\\Core\\\\Installer', 'maybe_migrate_roles']", $pluginSource);
        $this->assertStringContainsString("add_action('upgrader_process_complete', ['\\\\RMM\\\\Core\\\\Installer', 'on_upgrader_process_complete']", $pluginSource);

        // Seed legacy restaurant_manager role, other roles, and a direct user capability.
        $legacyCaps = [
            'read'                     => true,
            'upload_files'             => true,
            'manage_restaurant_menu'   => true,
            'manage_woocommerce'       => true,
            'edit_posts'               => true,
            'view_woocommerce_reports' => true,
            'edit_products'            => true,
            'publish_products'         => true,
            'read_private_products'    => true,
        ];
        $GLOBALS['rmm_test_roles']['restaurant_manager'] = new RMM_Test_Role('restaurant_manager', 'Manager', $legacyCaps);
        $GLOBALS['rmm_test_roles']['kitchen_staff']      = new RMM_Test_Role('kitchen_staff', 'Kitchen', [
            'read'                => true,
            'view_kitchen_orders' => true,
        ]);

        $directCapUser = new RMM_Test_User(55, ['restaurant_manager'], ['edit_posts', 'custom_direct_cap']);
        $GLOBALS['rmm_test_users'][55] = $directCapUser;

        // Simulate a failed DB upgrade transient: security role migration must still run.
        $GLOBALS['rmm_test_options']['rmm_db_version'] = '1.0.2';
        $GLOBALS['rmm_test_transients']['rmm_db_upgrade_failed'] = 1;

        Installer::maybe_upgrade();

        $managerRole = get_role('restaurant_manager');
        foreach ([
            'manage_woocommerce',
            'edit_posts',
            'view_woocommerce_reports',
            'edit_products',
            'publish_products',
            'read_private_products',
        ] as $removedCap) {
            $this->assertArrayNotHasKey($removedCap, $managerRole->capabilities);
        }
        $this->assertTrue($managerRole->capabilities['read']);
        $this->assertTrue($managerRole->capabilities['upload_files']);
        $this->assertTrue($managerRole->capabilities['manage_restaurant_menu']);
        $this->assertSame(Installer::ROLE_MIGRATION_VERSION, get_option(Installer::ROLE_MIGRATION_OPTION));

        // Other roles and direct user capabilities must remain untouched.
        $this->assertTrue(get_role('shop_manager')->capabilities['manage_woocommerce']);
        $this->assertTrue(get_role('administrator')->capabilities['manage_options']);
        $this->assertTrue(get_role('kitchen_staff')->capabilities['view_kitchen_orders']);
        $this->assertTrue($directCapUser->caps['edit_posts']);
        $this->assertTrue($directCapUser->caps['custom_direct_cap']);

        // Simulate non-admin init migration path when role migration option was not yet stored.
        foreach (['manage_woocommerce', 'edit_products', 'publish_products'] as $cap) {
            $managerRole->add_cap($cap, true);
        }
        unset($GLOBALS['rmm_test_options'][Installer::ROLE_MIGRATION_OPTION]);
        $this->assertTrue(Installer::maybe_migrate_roles());
        $this->assertArrayNotHasKey('manage_woocommerce', $managerRole->capabilities);
        $this->assertArrayNotHasKey('edit_products', $managerRole->capabilities);
        $this->assertArrayNotHasKey('publish_products', $managerRole->capabilities);

        // Verify upgrader_process_complete triggers only for this plugin.
        $managerRole->add_cap('edit_products', true);
        Installer::on_upgrader_process_complete(new \stdClass(), [
            'type'    => 'plugin',
            'plugins' => ['other-plugin/other-plugin.php'],
        ]);
        $this->assertTrue($managerRole->capabilities['edit_products']);

        Installer::on_upgrader_process_complete(new \stdClass(), [
            'type'    => 'plugin',
            'plugins' => ['fondogh-online-menu/fondogh-online-menu.php'],
        ]);
        $this->assertArrayNotHasKey('edit_products', $managerRole->capabilities);
    }

    public function test_wp_admin_settings_and_branch_taxonomy_require_privileged_capabilities() {
        $this->setCurrentUser(11, ['restaurant_manager'], ['manage_restaurant_menu'], [10]);
        $settings = new Settings();

        $caught = false;
        try {
            $settings->render_settings_page();
        } catch (RMM_Test_WpDie_Exception $e) {
            $caught = true;
            $this->assertSame(403, $e->status);
        }
        $this->assertTrue($caught, 'Branch manager must not render wp-admin plugin settings.');

        $taxonomySource = file_get_contents(dirname(__DIR__, 2) . '/includes/Branches/BranchTaxonomy.php');
        $this->assertNotFalse($taxonomySource);
        $this->assertStringContainsString("'assign_terms' => 'manage_woocommerce'", $taxonomySource);
        $this->assertStringContainsString("current_user_can('manage_woocommerce')", $taxonomySource);
    }

    public function test_category_reorder_permission_allows_branch_managers_but_not_kitchen_staff() {
        $controller = new RestApiController();
        $controller->register_routes();
        $route = $GLOBALS['rmm_test_rest_routes']['rmm/v1/portal/reorder-categories'];
        $callback = $route['permission_callback'];
        $validRequest = new WP_REST_Request([], ['X-WP-Nonce' => 'valid-rest-nonce']);

        $this->setCurrentUser(11, ['restaurant_manager'], ['manage_restaurant_menu'], [10]);
        $this->assertTrue(call_user_func($callback, $validRequest));

        $this->setCurrentUser(12, ['kitchen_staff'], ['view_kitchen_orders'], [10]);
        $this->assertFalse(call_user_func($callback, $validRequest));

        $this->setCurrentUser(13, ['shop_manager'], ['manage_woocommerce'], [10, 20]);
        $this->assertTrue(call_user_func($callback, $validRequest));
    }

    public function test_portal_ui_gates_global_category_controls_away_from_branch_managers() {
        $root = dirname(__DIR__, 2);
        $portalApp = file_get_contents($root . '/includes/FrontendDashboard/Views/portal-app.php');
        $portalJs  = file_get_contents($root . '/assets/js/portal-pwa.js');

        $this->assertNotFalse($portalApp);
        $this->assertNotFalse($portalJs);

        $this->assertStringContainsString('$can_manage_categories = $is_auth && AuthController::can_manage_categories($user);', $portalApp);
        $this->assertStringContainsString('can_manage_categories:', $portalApp);
        $this->assertStringContainsString("if (tab === 'categories' && !config.can_manage_category_order) return;", $portalJs);
        $this->assertStringContainsString('can_manage_category_order:', $portalApp);
        $this->assertStringContainsString('p.can_edit !== false', $portalJs);
    }
}
