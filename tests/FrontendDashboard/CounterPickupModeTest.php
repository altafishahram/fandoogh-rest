<?php

use PHPUnit\Framework\TestCase;

class CounterPickupModeTest extends TestCase {

    private function source($relative_path) {
        return file_get_contents(dirname(__DIR__, 2) . '/' . ltrim($relative_path, '/'));
    }

    public function test_counter_pickup_is_available_as_global_and_branch_mode() {
        $settings = $this->source('includes/Core/Settings.php');
        $branches = $this->source('includes/Branches/BranchTaxonomy.php');
        $portal = $this->source('includes/FrontendDashboard/Views/portal-app.php');
        $api = $this->source('includes/FrontendDashboard/RestApiController.php');

        $this->assertStringContainsString("'counter_pickup'", $settings);
        $this->assertStringContainsString("value=\"counter_pickup\"", $settings);
        $this->assertStringContainsString("'counter_pickup'", $branches);
        $this->assertStringContainsString("value=\"counter_pickup\"", $branches);
        $this->assertStringContainsString("value=\"counter_pickup\"", $portal);
        $this->assertStringContainsString("'counter_pickup'", $api);
        $this->assertStringContainsString("rmm_invalid_branch_mode", $api);
    }

    public function test_counter_pickup_requires_existing_customer_authentication_and_profile() {
        $source = $this->source('includes/OperationModes/CounterPickupMode.php');

        $this->assertStringContainsString("wc_get_page_permalink('myaccount')", $source);
        $this->assertStringContainsString("woocommerce_login_redirect", $source);
        $this->assertStringContainsString("get_user_meta(\$user_id, 'billing_phone', true)", $source);
        $this->assertStringContainsString("rmm_counter_pickup_login_required", $source);
        $this->assertStringContainsString("woocommerce_store_api_checkout_update_order_from_request", $source);
        $this->assertStringContainsString("private function is_checkout_page()", $source);
        $this->assertStringContainsString('!$this->is_checkout_page()', $source);
    }

    public function test_counter_pickup_excludes_standard_offline_gateways_without_allowlisting_online_gateways() {
        $source = $this->source('includes/OperationModes/CounterPickupMode.php');

        $this->assertStringContainsString("'cod'", $source);
        $this->assertStringContainsString("'bacs'", $source);
        $this->assertStringContainsString("'cheque'", $source);
        $this->assertStringContainsString("rmm_counter_pickup_excluded_payment_gateways", $source);
        $this->assertStringContainsString("unset(\$gateways[\$gateway_id])", $source);
    }

    public function test_counter_pickup_orders_are_explicit_and_unpaid_orders_do_not_reach_kitchen() {
        $mode = $this->source('includes/OperationModes/CounterPickupMode.php');
        $api = $this->source('includes/FrontendDashboard/RestApiController.php');
        $portal = $this->source('assets/js/portal-pwa.js');
        $receipt = $this->source('includes/FrontendDashboard/Views/thermal-receipt.php');

        $this->assertStringContainsString("update_meta_data('_rmm_order_type', self::ORDER_TYPE)", $mode);
        $this->assertStringContainsString("if (\$order_type === 'counter_pickup' && !\$order->is_paid())", $api);
        $this->assertStringContainsString("order.order_type === 'counter_pickup'", $portal);
        $this->assertStringContainsString("دریافت از کانتر - پرداخت آنلاین", $receipt);
    }
}
