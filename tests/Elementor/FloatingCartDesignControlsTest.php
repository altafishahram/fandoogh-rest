<?php

use PHPUnit\\Framework\\TestCase;

class FloatingCartDesignControlsTest extends TestCase {

    public function test_floating_cart_design_controls_target_existing_markup() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/FloatingCartWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'cart_max_width',
            'cart_bottom_offset',
            'cart_side_offset',
            'badge_typography',
            'badge_size',
            'badge_radius',
            'badge_border',
            'badge_shadow',
            'cart_content_gap',
            'cart_left_gap',
            'cart_right_gap',
            'cart_total_typography',
            'cart_hover_bg',
            'cart_hover_text',
            'cart_focus_ring',
            'cart_button_border',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        foreach ([
            'rmm-floating-cart-wrapper',
            'rmm-floating-cart-btn',
            'rmm-cart-left',
            'rmm-cart-right',
            'rmm-cart-badge-count',
            'rmm-cart-label',
            'rmm-cart-total',
        ] as $selector) {
            $this->assertStringContainsString($selector, $widget);
        }

        $this->assertStringContainsString('.rmm-floating-cart-wrapper', $styles);
        $this->assertStringContainsString('.rmm-floating-cart-btn', $styles);
        $this->assertStringContainsString('.rmm-cart-badge-count', $styles);
    }
}
