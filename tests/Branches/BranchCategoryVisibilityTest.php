<?php

use PHPUnit\\Framework\\TestCase;

class BranchCategoryVisibilityTest extends TestCase {

    public function test_category_widgets_request_categories_for_the_active_branch() {
        $root = dirname(__DIR__, 2);
        $categoryBar = file_get_contents($root . '/includes/Elementor/Widgets/CategoryBarWidget.php');
        $categorySheet = file_get_contents($root . '/includes/Elementor/Widgets/CategorySheetWidget.php');

        $this->assertNotFalse($categoryBar);
        $this->assertNotFalse($categorySheet);
        $this->assertStringContainsString('get_ordered_categories_for_active_branch', $categoryBar);
        $this->assertStringContainsString('get_ordered_categories_for_active_branch', $categorySheet);
    }

    public function test_branch_category_lookup_uses_the_same_shared_and_assigned_product_rules_as_the_menu() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Menu/CategoryOrder.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('get_active_branch_category_ids', $source);
        $this->assertStringContainsString("rmm_cat_tt.taxonomy = %s", $source);
        $this->assertStringContainsString("rmm_cat_branch_pm_assigned.meta_key = %s", $source);
        $this->assertStringContainsString("rmm_cat_branch_pm_match.meta_value LIKE %s", $source);
        $this->assertStringContainsString("rmm_cat_branch_tt_match.term_id = %d", $source);
        $this->assertStringContainsString("'product_cat'", $source);
        $this->assertStringContainsString("'product'", $source);
        $this->assertStringContainsString("'publish'", $source);
        $this->assertStringContainsString("$args['hide_empty'] = false;", $source);
    }

    public function test_frontend_assets_use_file_modification_time_for_cache_busting() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Core/Assets.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString('private static function get_asset_version', $source);
        $this->assertStringContainsString('filemtime($asset_path)', $source);
        $this->assertStringContainsString("self::get_asset_version('assets/js/frontend-menu.js')", $source);
        $this->assertStringContainsString("self::get_asset_version('assets/css/frontend-menu-modern.css')", $source);
        $this->assertStringContainsString('return (string) RMM_VERSION;', $source);
    }
}
