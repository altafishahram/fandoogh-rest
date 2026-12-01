<?php

use PHPUnit\Framework\TestCase;

class BranchSelectorDesignControlsTest extends TestCase {

    public function test_branch_selector_design_controls_target_existing_markup() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/BranchSelectorWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'header_content_gap',
            'header_justify_content',
            'picker_padding',
            'picker_content_gap',
            'branch_icon_size',
            'picker_hover_bg',
            'picker_focus_border',
            'picker_shadow',
            'picker_focus_ring',
            'table_typography',
            'table_badge_padding',
            'table_badge_radius',
            'table_badge_border',
            'table_badge_shadow',
            'status_closed_bg',
            'status_closed_color',
            'status_typography',
            'status_padding',
            'status_radius',
            'status_dot_size',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        foreach ([
            'rmm-branch-header-bar',
            'rmm-branch-bar-inner',
            'rmm-branch-picker',
            'rmm-branch-icon',
            'rmm-branch-dropdown',
            'rmm-table-indicator',
            'rmm-status-pill.open',
            'rmm-status-pill.closed',
            'rmm-status-pill .rmm-dot',
        ] as $selector) {
            $this->assertStringContainsString($selector, $widget);
        }

        $this->assertStringContainsString('.rmm-branch-dropdown:focus-visible', $styles);
        $this->assertStringContainsString('.rmm-branch-header-bar', $styles);
        $this->assertStringContainsString('.rmm-branch-picker', $styles);
        $this->assertStringContainsString('.rmm-status-pill', $styles);
    }
}
