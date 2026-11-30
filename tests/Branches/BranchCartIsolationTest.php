<?php

use PHPUnit\Framework\TestCase;
use RMM\Branches\BranchContext;
use RMM\Branches\InventoryRepository;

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

        public function set_name($name) {
            $this->name = $name;
        }

        public function set_status($status) {
            $this->status = $status;
        }

        public function get_status() {
            return $this->status;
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

if (!class_exists('RMM_Test_WC_Cart')) {
    class RMM_Test_WC_Cart {
        public $items = [];

        public function is_empty() {
            return empty($this->items);
        }

        public function get_cart() {
            return $this->items;
        }
    }
}

if (!class_exists('RMM_Test_WC')) {
    class RMM_Test_WC {
        public $cart;

        public function __construct() {
            $this->cart = new RMM_Test_WC_Cart();
        }
    }
}

if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return $text;
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) {
        $GLOBALS['rmm_test_filters'][$hook][] = [$callback, $priority, $accepted_args];
        return true;
    }
}

if (!function_exists('taxonomy_exists')) {
    function taxonomy_exists($taxonomy) {
        return $GLOBALS['rmm_test_taxonomies'][$taxonomy] ?? true;
    }
}

if (!function_exists('term_exists')) {
    function term_exists($term, $taxonomy = '') {
        return !empty($GLOBALS['rmm_test_existing_terms'][$taxonomy][(int) $term]);
    }
}

if (!function_exists('get_term_meta')) {
    function get_term_meta($term_id, $key = '', $single = false) {
        return $GLOBALS['rmm_test_term_meta'][(int) $term_id][$key] ?? ($single ? '' : []);
    }
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) {
        return $GLOBALS['rmm_test_post_meta'][(int) $post_id][$key] ?? ($single ? '' : []);
    }
}

if (!function_exists('wp_get_post_terms')) {
    function wp_get_post_terms($post_id, $taxonomy) {
        return $GLOBALS['rmm_test_post_terms'][(int) $post_id][$taxonomy] ?? [];
    }
}

if (!function_exists('wp_get_post_parent_id')) {
    function wp_get_post_parent_id($post_id) {
        $post = $GLOBALS['rmm_test_posts'][(int) $post_id] ?? null;
        return ($post && isset($post->post_parent)) ? (int) $post->post_parent : 0;
    }
}

if (!function_exists('get_post_status')) {
    function get_post_status($post_id) {
        $post = $GLOBALS['rmm_test_posts'][(int) $post_id] ?? null;
        return ($post && isset($post->post_status)) ? $post->post_status : '';
    }
}

if (!function_exists('get_option')) {
    function get_option($key, $default = false) {
        return array_key_exists($key, $GLOBALS['rmm_test_options']) ? $GLOBALS['rmm_test_options'][$key] : $default;
    }
}

if (!function_exists('wc_get_product')) {
    function wc_get_product($product_id) {
        return $GLOBALS['rmm_test_products'][(int) $product_id] ?? false;
    }
}

if (!function_exists('wc_add_notice')) {
    function wc_add_notice($message, $notice_type = 'success') {
        $GLOBALS['rmm_test_notices'][$notice_type][] = (string) $message;
    }
}

if (!function_exists('wc_has_notice')) {
    function wc_has_notice($message, $notice_type = 'success') {
        return in_array((string) $message, $GLOBALS['rmm_test_notices'][$notice_type] ?? [], true);
    }
}

if (!function_exists('WC')) {
    function WC() {
        return $GLOBALS['rmm_test_wc'];
    }
}

require_once dirname(__DIR__, 2) . '/includes/Core/Settings.php';
require_once dirname(__DIR__, 2) . '/includes/Branches/BranchContext.php';

class BranchCartIsolationTest extends TestCase {

    protected function setUp(): void {
        global $wpdb;
        $wpdb = new RMM_Test_Wpdb();

        InventoryRepository::clear_cache();
        BranchContext::reset_active_branch_cache();

        unset($_GET['branch'], $_COOKIE[BranchContext::COOKIE_NAME]);

        $GLOBALS['rmm_test_actions']        = [];
        $GLOBALS['rmm_test_filters']        = [];
        $GLOBALS['rmm_test_notices']        = [];
        $GLOBALS['rmm_test_options']        = ['rmm_settings' => ['operation_mode' => 'online_delivery']];
        $GLOBALS['rmm_test_taxonomies']     = ['rmm_branch' => true];
        $GLOBALS['rmm_test_terms']          = [
            (object) ['term_id' => 10, 'name' => 'Branch Alpha'],
            (object) ['term_id' => 20, 'name' => 'Branch Beta'],
        ];
        $GLOBALS['rmm_test_existing_terms'] = [
            'rmm_branch' => [10 => true, 20 => true],
        ];
        $GLOBALS['rmm_test_term_meta']      = [
            10 => ['_rmm_is_open' => '1', '_rmm_mode' => 'online_delivery'],
            20 => ['_rmm_is_open' => '1', '_rmm_mode' => 'online_delivery'],
        ];
        $GLOBALS['rmm_test_posts']          = [];
        $GLOBALS['rmm_test_products']       = [];
        $GLOBALS['rmm_test_post_meta']      = [];
        $GLOBALS['rmm_test_post_terms']     = [];
        $GLOBALS['rmm_test_next_product_id']= 500;
        $GLOBALS['rmm_test_wc']             = new RMM_Test_WC();
    }

    protected function tearDown(): void {
        unset($_GET['branch'], $_COOKIE[BranchContext::COOKIE_NAME]);
        BranchContext::reset_active_branch_cache();
    }

    private function seedProduct($id, $name, array $metaBranches = [], array $termBranches = [], $status = 'publish', $stockStatus = 'instock') {
        $product               = new WC_Product_Simple();
        $product->id           = (int) $id;
        $product->name         = $name;
        $product->status       = $status;
        $product->stock_status = $stockStatus;

        $GLOBALS['rmm_test_products'][$id] = $product;
        $GLOBALS['rmm_test_posts'][$id]    = (object) [
            'ID'          => (int) $id,
            'post_type'   => 'product',
            'post_status' => $status,
            'post_title'  => $name,
            'post_parent' => 0,
        ];
        $GLOBALS['rmm_test_post_meta'][$id]['_rmm_branches'] = $metaBranches;
        $GLOBALS['rmm_test_post_terms'][$id]['rmm_branch']   = $termBranches;

        return $product;
    }

    public function test_blocks_adding_exclusive_product_of_another_branch_via_meta_or_taxonomy() {
        $this->seedProduct(101, 'Branch 20 Exclusive Meta', [20]);
        $this->seedProduct(102, 'Branch 20 Exclusive Taxonomy', [], [20]);
        $this->seedProduct(103, 'Branch 10 Exclusive', [10]);
        $this->seedProduct(104, 'Shared Dish', []);

        // Variation 201 whose parent 101 belongs exclusively to branch 20
        $variation     = $this->seedProduct(201, 'Branch 20 Variation');
        $GLOBALS['rmm_test_posts'][201]->post_type   = 'product_variation';
        $GLOBALS['rmm_test_posts'][201]->post_parent = 101;

        $_GET['branch'] = 10;
        BranchContext::reset_active_branch_cache();

        $context = new BranchContext();

        $this->assertFalse($context->validate_add_to_cart(true, 101, 1));
        $this->assertFalse($context->validate_add_to_cart(true, 102, 1));
        $this->assertFalse($context->validate_add_to_cart(true, 101, 1, 201));
        $this->assertNotEmpty($GLOBALS['rmm_test_notices']['error']);

        $this->assertTrue($context->validate_add_to_cart(true, 103, 1));
        $this->assertTrue($context->validate_add_to_cart(true, 104, 1));

        // Direct WC_Cart::add_to_cart() & Store API add-to-cart must enforce the same boundary.
        $directBlocked = false;
        try {
            $context->attach_branch_to_cart_item([], 101, 0, 1);
        } catch (\Exception $e) {
            $directBlocked = true;
        }
        $this->assertTrue($directBlocked, 'attach_branch_to_cart_item must reject exclusive other-branch products.');

        $attachedData = $context->attach_branch_to_cart_item([], 103, 0, 1);
        $this->assertSame(10, $attachedData['_rmm_branch_id']);

        $storeApiBlocked = false;
        try {
            $context->validate_store_api_add_to_cart($GLOBALS['rmm_test_products'][101], ['quantity' => 1]);
        } catch (\Exception $e) {
            $storeApiBlocked = true;
        }
        $this->assertTrue($storeApiBlocked, 'Store API add-to-cart must reject exclusive other-branch products.');
    }

    public function test_blocks_add_to_cart_on_view_only_closed_outofstock_or_branch_mixing() {
        $this->seedProduct(103, 'Branch 10 Exclusive', [10]);
        $this->seedProduct(104, 'Shared Dish', []);

        $_GET['branch'] = 10;
        BranchContext::reset_active_branch_cache();
        $context = new BranchContext();

        // 1. Branch in view_only mode
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_mode'] = 'view_only';
        $this->assertFalse($context->validate_add_to_cart(true, 103, 1));

        // 2. Branch inherits global view_only mode
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_mode'] = 'global';
        $GLOBALS['rmm_test_options']['rmm_settings']['operation_mode'] = 'view_only';
        $this->assertFalse($context->validate_add_to_cart(true, 104, 1));

        // 3. Branch is closed
        $GLOBALS['rmm_test_options']['rmm_settings']['operation_mode'] = 'online_delivery';
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_mode']    = 'online_delivery';
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_is_open'] = '0';
        $this->assertFalse($context->validate_add_to_cart(true, 103, 1));

        // 4. Branch inventory out of stock
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_is_open'] = '1';
        InventoryRepository::toggle_stock(103, 10, 'outofstock');
        $this->assertFalse($context->validate_add_to_cart(true, 103, 1));

        // 5. Existing cart contains item from branch 20 -> block adding branch 10 item
        InventoryRepository::toggle_stock(103, 10, 'instock');
        WC()->cart->items['item_from_b20'] = [
            'product_id'     => 104,
            'quantity'       => 1,
            '_rmm_branch_id' => 20,
            'data'           => $GLOBALS['rmm_test_products'][104],
        ];
        $this->assertFalse($context->validate_add_to_cart(true, 103, 1));
    }

    public function test_checkout_revalidation_blocks_branch_state_changes_after_add_to_cart() {
        $prod103 = $this->seedProduct(103, 'Branch 10 Kebab', [10]);
        $prod104 = $this->seedProduct(104, 'Shared Soup', []);

        $_GET['branch'] = 10;
        BranchContext::reset_active_branch_cache();

        WC()->cart->items = [
            'line_1' => [
                'product_id'     => 103,
                'quantity'       => 2,
                '_rmm_branch_id' => 10,
                'data'           => $prod103,
            ],
        ];

        $this->assertTrue(BranchContext::validate_cart_items());

        // Branch closes after customer added product to cart
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_is_open'] = '0';
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_branch_closed', $res->get_error_code());

        // Branch reopens but switches to view_only mode
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_is_open'] = '1';
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_mode']    = 'view_only';
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_view_only_mode', $res->get_error_code());

        // Branch mode restored, but item goes out of stock in branch inventory
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_mode'] = 'online_delivery';
        InventoryRepository::toggle_stock(103, 10, 'outofstock');
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_out_of_stock', $res->get_error_code());

        // Stock restored, but product reassigned exclusively to branch 20
        InventoryRepository::toggle_stock(103, 10, 'instock');
        $GLOBALS['rmm_test_post_meta'][103]['_rmm_branches'] = [20];
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_product_not_in_branch', $res->get_error_code());

        // Assignment restored, but active branch switched to branch 20
        $GLOBALS['rmm_test_post_meta'][103]['_rmm_branches'] = [10];
        $_GET['branch'] = 20;
        BranchContext::reset_active_branch_cache();
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_branch_mismatch', $res->get_error_code());

        // Switch back to branch 10, simulate mixed-branch cart
        $_GET['branch'] = 10;
        BranchContext::reset_active_branch_cache();
        WC()->cart->items['line_2'] = [
            'product_id'     => 104,
            'quantity'       => 1,
            '_rmm_branch_id' => 20,
            'data'           => $prod104,
        ];
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_mixed_branch_cart', $res->get_error_code());

        // Stale item missing _rmm_branch_id while branches exist
        unset(WC()->cart->items['line_2']);
        WC()->cart->items['line_1']['_rmm_branch_id'] = 0;
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_stale_cart_item', $res->get_error_code());

        // Deleted branch term
        WC()->cart->items['line_1']['_rmm_branch_id'] = 10;
        unset($GLOBALS['rmm_test_existing_terms']['rmm_branch'][10]);
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_invalid_branch', $res->get_error_code());
    }

    public function test_checkout_validation_hooks_and_order_guard_block_invalid_orders() {
        $prod103 = $this->seedProduct(103, 'Branch 10 Kebab', [10]);
        $_GET['branch'] = 10;
        BranchContext::reset_active_branch_cache();

        WC()->cart->items = [
            'line_1' => [
                'product_id'     => 103,
                'quantity'       => 2,
                '_rmm_branch_id' => 10,
                'data'           => $prod103,
            ],
        ];

        $context = new BranchContext();

        // Update cart validation passes while branch is valid
        $this->assertTrue($context->validate_update_cart_item(true, 'line_1', WC()->cart->items['line_1'], 3));

        // Simulate branch close before checkout / quantity update
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_is_open'] = '0';
        $this->assertFalse($context->validate_update_cart_item(true, 'line_1', WC()->cart->items['line_1'], 3));

        $errors = new WP_Error();
        $context->validate_checkout_after_validation([], $errors);
        $this->assertNotEmpty($errors->get_error_messages());

        $threwClassicGuard = false;
        try {
            $context->guard_order_creation_branch_isolation(new stdClass(), []);
        } catch (\Exception $e) {
            $threwClassicGuard = true;
        }
        $this->assertTrue($threwClassicGuard, 'Classic checkout order creation guard must throw on invalid cart.');

        $threwStoreApiGuard = false;
        try {
            $context->validate_store_api_checkout(new stdClass(), new stdClass());
        } catch (\Exception $e) {
            $threwStoreApiGuard = true;
        }
        $this->assertTrue($threwStoreApiGuard, 'Store API checkout guard must throw on invalid cart.');

        // Exceeding managed product stock at checkout
        $GLOBALS['rmm_test_term_meta'][10]['_rmm_is_open'] = '1';
        $prod103->manage_stock   = true;
        $prod103->stock_quantity = 1;
        $res = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $res);
        $this->assertSame('rmm_insufficient_stock', $res->get_error_code());
    }

    public function test_shared_parent_with_branch_exclusive_variation_is_isolated_across_cart_and_checkout() {
        // Parent product 300 is shared across all branches
        $this->seedProduct(300, 'Shared Pizza Parent', []);

        // Variation 301 is restricted to branch 20 via meta; 302 via taxonomy; 303 is unrestricted
        $var301              = $this->seedProduct(301, 'Branch 20 Special Crust', [20]);
        $var301->parent_id   = 300;
        $GLOBALS['rmm_test_posts'][301]->post_type   = 'product_variation';
        $GLOBALS['rmm_test_posts'][301]->post_parent = 300;

        $var302              = $this->seedProduct(302, 'Branch 20 Special Taxonomy Crust', [], [20]);
        $var302->parent_id   = 300;
        $GLOBALS['rmm_test_posts'][302]->post_type   = 'product_variation';
        $GLOBALS['rmm_test_posts'][302]->post_parent = 300;

        $var303              = $this->seedProduct(303, 'Shared Crust Variation', []);
        $var303->parent_id   = 300;
        $GLOBALS['rmm_test_posts'][303]->post_type   = 'product_variation';
        $GLOBALS['rmm_test_posts'][303]->post_parent = 300;

        // Parent restricted to [10, 20], variation restricted further to [20] -> allowed ONLY on 20
        $this->seedProduct(310, 'Multi-Branch Burger Parent', [10, 20]);
        $var311              = $this->seedProduct(311, 'Branch 20 Exclusive Topping', [20]);
        $var311->parent_id   = 310;
        $GLOBALS['rmm_test_posts'][311]->post_type   = 'product_variation';
        $GLOBALS['rmm_test_posts'][311]->post_parent = 310;

        $context = new BranchContext();

        // Active branch 10: must reject variations restricted to branch 20 across every path
        $_GET['branch'] = 10;
        BranchContext::reset_active_branch_cache();

        $this->assertFalse($context->validate_add_to_cart(true, 300, 1, 301));
        $this->assertFalse($context->validate_add_to_cart(true, 300, 1, 302));
        $this->assertFalse($context->validate_add_to_cart(true, 310, 1, 311));
        $this->assertTrue($context->validate_add_to_cart(true, 300, 1, 303));

        foreach ([$var301, $var302, $var311] as $restrictedVar) {
            $storeBlocked = false;
            try {
                $context->validate_store_api_add_to_cart($restrictedVar, ['quantity' => 1]);
            } catch (\Exception $e) {
                $storeBlocked = true;
            }
            $this->assertTrue($storeBlocked, 'Store API must reject exclusive branch 20 variation on branch 10.');
        }

        $directBlocked = false;
        try {
            $context->attach_branch_to_cart_item([], 300, 301, 1);
        } catch (\Exception $e) {
            $directBlocked = true;
        }
        $this->assertTrue($directBlocked, 'Direct cart item attach must reject exclusive branch 20 variation on branch 10.');

        // Stale cart containing branch 20 variation under branch 10 -> rejected on update, cart check, and checkout
        WC()->cart->items = [
            'var_line' => [
                'product_id'     => 300,
                'variation_id'   => 301,
                'quantity'       => 1,
                '_rmm_branch_id' => 10,
                'data'           => $var301,
            ],
        ];
        $this->assertFalse($context->validate_update_cart_item(true, 'var_line', WC()->cart->items['var_line'], 2));
        $cartCheck = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $cartCheck);
        $this->assertSame('rmm_product_not_in_branch', $cartCheck->get_error_code());

        $errors = new WP_Error();
        $context->validate_checkout_after_validation([], $errors);
        $this->assertNotEmpty($errors->get_error_messages());

        // Active branch 20: variations assigned to branch 20 must succeed end-to-end
        $_GET['branch'] = 20;
        BranchContext::reset_active_branch_cache();
        WC()->cart->items = [];

        $this->assertTrue($context->validate_add_to_cart(true, 300, 1, 301));
        $this->assertTrue($context->validate_add_to_cart(true, 300, 1, 302));
        $this->assertTrue($context->validate_add_to_cart(true, 310, 1, 311));
        $context->validate_store_api_add_to_cart($var301, ['quantity' => 1]);
        $attached = $context->attach_branch_to_cart_item([], 300, 301, 1);
        $this->assertSame(20, $attached['_rmm_branch_id']);

        WC()->cart->items = [
            'var_line' => [
                'product_id'     => 300,
                'variation_id'   => 301,
                'quantity'       => 1,
                '_rmm_branch_id' => 20,
                'data'           => $var301,
            ],
        ];
        $this->assertTrue($context->validate_update_cart_item(true, 'var_line', WC()->cart->items['var_line'], 2));
        $this->assertTrue(BranchContext::validate_cart_items());

        // Variation-level out-of-stock in branch 20 inventory blocks checkout cleanly
        InventoryRepository::toggle_stock(301, 20, 'outofstock');
        $invCheck = BranchContext::validate_cart_items();
        $this->assertInstanceOf(WP_Error::class, $invCheck);
        $this->assertSame('rmm_out_of_stock', $invCheck->get_error_code());
    }
}
