<?php

use PHPUnit\\Framework\\TestCase;

class SearchBarDesignControlsTest extends TestCase {

    public function test_search_bar_design_controls_target_existing_markup_and_styles() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/SearchBarWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'search_input_height',
            'search_icon_offset',
            'input_hover_border_color',
            'input_focus_border_color',
            'input_focus_ring_color',
            'clear_button_size',
            'clear_button_icon_size',
            'clear_button_bg',
            'clear_button_color',
            'clear_button_hover_bg',
            'clear_button_hover_color',
            'clear_button_focus_ring',
            'clear_button_radius',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        foreach ([
            'rmm-standalone-search-wrap',
            'rmm-search-icon',
            'rmm-menu-search-field',
            'rmm-search-clear-btn',
            'rmm-standalone-search-input',
        ] as $selector) {
            $this->assertStringContainsString($selector, $widget);
        }

        $this->assertStringContainsString('.rmm-search-clear-btn', $styles);
        $this->assertStringContainsString('.rmm-search-clear-btn:focus-visible', $styles);
    }
}
