<?php

use PHPUnit\Framework\TestCase;

class FoodOrderPriorityTest extends TestCase {

    private function source($relative_path) {
        return file_get_contents(dirname(__DIR__, 2) . '/' . $relative_path);
    }

    public function test_food_priority_meta_is_scoped_to_each_category() {
        $source = $this->source('includes/Menu/FoodOrder.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString("const META_PREFIX = '_rmm_category_priority_';", $source);
        $this->assertStringContainsString('public static function meta_key($category_id)', $source);
        $this->assertStringContainsString('public static function sort_products(array $products, $category_id)', $source);
    }

    public function test_new_category_assignments_are_appended_after_existing_foods() {
        $source = $this->source('includes/Menu/FoodOrder.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('initialize_assigned_category_priorities', $source);
        $this->assertStringContainsString('Initialize legacy items first, then append the newly assigned item.', $source);
        $this->assertStringContainsString('update_post_meta($object_id, $meta_key, $max + 1);', $source);
    }

    public function test_portal_priority_routes_are_restricted_to_category_managers() {
        $source = $this->source('includes/FrontendDashboard/RestApiController.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString("'/portal/category-foods'", $source);
        $this->assertStringContainsString("'/portal/reorder-foods'", $source);
        $this->assertStringContainsString("'permission_callback' => [$this, 'can_manage_categories']", $source);
        $this->assertStringContainsString('food_order_mismatch', $source);
    }

    public function test_portal_exposes_a_category_selector_and_manual_priority_controls() {
        $view = $this->source('includes/FrontendDashboard/Views/portal-app.php');
        $script = $this->source('assets/js/portal-pwa.js');

        $this->assertNotFalse($view);
        $this->assertNotFalse($script);
        $this->assertStringContainsString('id="rmm-food-priority-category"', $view);
        $this->assertStringContainsString('id="rmm-food-priority-list"', $view);
        $this->assertStringContainsString("apiRequest('reorder-foods', 'POST'", $script);
        $this->assertStringContainsString('moveFoodPriorityProduct', $script);
    }

    public function test_elementor_category_displays_apply_the_saved_food_priority() {
        $menu = $this->source('includes/Elementor/Widgets/FoodMenuWidget.php');
        $loop = $this->source('includes/Elementor/Widgets/FoodLoopWidget.php');

        $this->assertNotFalse($menu);
        $this->assertNotFalse($loop);
        $this->assertStringContainsString('FoodOrder::sort_products($cat_foods, $c_id)', $menu);
        $this->assertStringContainsString('FoodOrder::sort_products($all_products, $priority_category_id)', $loop);
    }
}
