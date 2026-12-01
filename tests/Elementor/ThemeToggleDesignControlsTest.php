<?php

use PHPUnit\\Framework\\TestCase;

class ThemeToggleDesignControlsTest extends TestCase {

    public function test_theme_toggle_design_controls_target_existing_markup_and_styles() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/ThemeToggleWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-modern.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'button_content_gap',
            'light_hover_bg',
            'light_hover_icon_color',
            'light_hover_label_color',
            'dark_hover_bg',
            'dark_hover_icon_color',
            'dark_hover_label_color',
            'button_focus_ring',
            'floating_horizontal_offset',
            'floating_vertical_offset',
            'floating_z_index',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        foreach ([
            'rmm-theme-toggle-widget-btn',
            'rmm-theme-icon',
            'rmm-theme-label',
            'rmm-floating-pos-bottom_left',
            'rmm-floating-pos-bottom_right',
            'rmm-floating-pos-top_left',
            'rmm-floating-pos-top_right',
        ] as $selector) {
            $this->assertStringContainsString($selector, $widget);
        }

        $this->assertStringContainsString('.rmm-theme-toggle-widget-btn:focus-visible', $styles);
        $this->assertStringContainsString('.rmm-toggle-style-floating_corner', $styles);
    }
}
