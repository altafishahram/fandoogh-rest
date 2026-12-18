<?php

use PHPUnit\Framework\TestCase;

class StandaloneViewSwitcherWidgetTest extends TestCase {

    public function test_food_menu_no_longer_contains_search_or_view_switcher_controls() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodMenuWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringNotContainsString('show_search', $source);
        $this->assertStringNotContainsString('section_style_search', $source);
        $this->assertStringNotContainsString('rmm-menu-search-field', $source);
        $this->assertStringNotContainsString('enable_view_switcher', $source);
        $this->assertStringNotContainsString('rmm-view-switcher', $source);
        $this->assertStringContainsString('show_category_headers', $source);
    }

    public function test_view_switcher_is_a_registered_standalone_elementor_widget() {
        $widget = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/ViewSwitcherWidget.php');
        $integration = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/ElementorIntegration.php');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($integration);
        $this->assertStringContainsString("return 'rmm_view_switcher';", $widget);
        $this->assertStringContainsString('target_selector', $widget);
        $this->assertStringContainsString('section_style_switcher', $widget);
        $this->assertStringContainsString('section_style_buttons', $widget);
        $this->assertStringContainsString('rmm-view-icon', $widget);
        $this->assertStringContainsString('rmm-view-text', $widget);
        $this->assertStringNotContainsString('rmm-view-count', $widget);
        $this->assertStringContainsString('rmm-view-btn > span:not(.rmm-view-icon):not(.rmm-view-text)', file_get_contents(dirname(__DIR__, 2) . '/assets/css/tastymenu-grid-theme.css'));
        $this->assertStringContainsString('Widgets\\ViewSwitcherWidget', $integration);
    }

    public function test_view_switcher_strips_stray_one_after_custom_svg_icons() {
        $widget = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/ViewSwitcherWidget.php');

        $this->assertNotFalse($widget);
        $this->assertStringContainsString('get_clean_icon_markup($grid_icon)', $widget);
        $this->assertStringContainsString('get_clean_icon_markup($list_icon)', $widget);
        $this->assertStringContainsString("preg_replace('/(<\\\\/svg>)\\\\s*1\\\\s*$/', '$1', trim($markup))", $widget);
    }

    public function test_view_switcher_targets_menu_containers_without_changing_order_logic() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/assets/js/frontend-menu.js');

        $this->assertNotFalse($source);
        $this->assertStringContainsString("attr('data-target')", $source);
        $this->assertStringContainsString('$targets.find(\'.rmm-menu-container\')', $source);
        $this->assertStringContainsString('.rmm-standalone-view-switcher', $source);
    }
}
