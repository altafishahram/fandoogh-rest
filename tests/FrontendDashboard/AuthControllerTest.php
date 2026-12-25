<?php

use PHPUnit\Framework\TestCase;
use RMM\FrontendDashboard\AuthController;

class AuthControllerTest extends TestCase {

    protected function setUp(): void {
        $GLOBALS['rmm_test_users'] = [];
        $GLOBALS['rmm_test_current_user_id'] = 0;
        $GLOBALS['rmm_test_terms'] = [];
        $GLOBALS['rmm_test_transients'] = [];
    }

    private function addUser($id, array $roles = [], array $caps = []) {
        $user = new RMM_Test_User($id, $roles, $caps);
        $GLOBALS['rmm_test_users'][$id] = $user;
        return $user;
    }

    public function test_login_throttle_blocks_after_five_failures_and_is_scoped_to_user_and_ip() {
        $username = 'Manager@Example.com';
        $ip = '192.0.2.10';

        $this->assertFalse(AuthController::is_login_rate_limited($username, $ip));
        for ($i = 1; $i <= AuthController::LOGIN_MAX_ATTEMPTS; $i++) {
            $this->assertSame($i, AuthController::record_login_failure($username, $ip));
        }

        $this->assertTrue(AuthController::is_login_rate_limited($username, $ip));
        $this->assertFalse(AuthController::is_login_rate_limited($username, '192.0.2.11'));
        $this->assertFalse(AuthController::is_login_rate_limited('another-user', $ip));

        AuthController::clear_login_failures($username, $ip);
        $this->assertFalse(AuthController::is_login_rate_limited($username, $ip));
    }

    public function test_login_throttle_key_does_not_expose_username_or_ip() {
        $key = AuthController::get_login_rate_limit_key('manager@example.com', '192.0.2.12');

        $this->assertStringStartsWith('rmm_login_', $key);
        $this->assertStringNotContainsString('manager', $key);
        $this->assertStringNotContainsString('192.0.2.12', $key);
    }

    public function test_kitchen_staff_can_update_kitchen_orders_but_not_manage_menu() {
        $kitchen = $this->addUser(10, ['kitchen_staff']);

        $this->assertTrue(AuthController::is_authorized($kitchen));
        $this->assertTrue(AuthController::can_view_orders($kitchen));
        $this->assertTrue(AuthController::can_update_order_status($kitchen));
        $this->assertFalse(AuthController::can_manage_menu($kitchen));
        $this->assertFalse(AuthController::can_manage_branches($kitchen));
        $this->assertFalse(AuthController::can_view_catalog($kitchen));
    }

    public function test_restaurant_manager_can_manage_menu_but_not_global_branch_records() {
        $manager = $this->addUser(11, ['restaurant_manager'], ['manage_restaurant_menu']);

        $this->assertTrue(AuthController::can_manage_menu($manager));
        $this->assertTrue(AuthController::can_manage_inventory($manager));
        $this->assertTrue(AuthController::can_update_order_status($manager));
        $this->assertFalse(AuthController::can_manage_branches($manager));
        $this->assertFalse(AuthController::is_global_manager(11));
    }

    public function test_branch_scoped_roles_remain_restricted_even_with_legacy_woocommerce_capability() {
        $manager = $this->addUser(12, ['restaurant_manager'], ['manage_woocommerce']);

        $this->assertFalse(AuthController::is_global_manager(12));
        $this->assertFalse(AuthController::user_can_access_branch(99, 12));
    }

    public function test_shop_manager_is_global_and_can_access_all_branches() {
        $this->addUser(13, ['shop_manager'], ['manage_woocommerce']);
        $GLOBALS['rmm_test_terms'] = [4, 9];

        $this->assertTrue(AuthController::is_global_manager(13));
        $this->assertSame([4, 9], AuthController::get_user_branches(13));
        $this->assertTrue(AuthController::user_can_access_branch(9, 13));
    }

    public function test_administrator_capability_is_global_even_without_role_metadata() {
        $this->addUser(14, [], ['manage_options']);

        $this->assertTrue(AuthController::is_global_manager(14));
        $this->assertTrue(AuthController::user_can_access_branch(123, 14));
    }

    public function test_unknown_user_cannot_access_branch() {
        $this->assertFalse(AuthController::user_can_access_branch(4, 404));
        $this->assertFalse(AuthController::is_global_manager(404));
    }

    public function test_branch_managers_can_reorder_categories_but_not_manage_shared_category_records() {
        $admin = $this->addUser(30, ['administrator'], ['manage_options']);
        $branchManager = $this->addUser(31, ['restaurant_manager'], ['manage_restaurant_menu']);
        $kitchen = $this->addUser(32, ['kitchen_staff'], ['view_kitchen_orders']);
        $customer = $this->addUser(33, ['customer'], ['read']);

        $this->assertTrue(AuthController::can_manage_category_order($admin));
        $this->assertTrue(AuthController::can_manage_category_order($branchManager));
        $this->assertFalse(AuthController::can_manage_categories($branchManager));
        $this->assertFalse(AuthController::can_manage_category_order($kitchen));
        $this->assertFalse(AuthController::can_manage_category_order($customer));
    }

    public function test_only_global_managers_can_manage_shared_categories() {
        $admin = $this->addUser(20, ['administrator'], ['manage_options']);
        $shopManager = $this->addUser(21, ['shop_manager'], ['manage_woocommerce']);
        $branchManager = $this->addUser(22, ['restaurant_manager'], ['manage_restaurant_menu', 'manage_woocommerce']);
        $kitchen = $this->addUser(23, ['kitchen_staff'], ['view_kitchen_orders']);
        $customer = $this->addUser(24, ['customer'], ['read']);

        $this->assertTrue(AuthController::can_manage_categories($admin));
        $this->assertTrue(AuthController::can_manage_categories($shopManager));
        $this->assertFalse(AuthController::can_manage_categories($branchManager));
        $this->assertFalse(AuthController::can_manage_categories($kitchen));
        $this->assertFalse(AuthController::can_manage_categories($customer));
    }
}
