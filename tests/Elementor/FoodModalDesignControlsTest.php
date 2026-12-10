<?php

use PHPUnit\Framework\TestCase;

class FoodModalDesignControlsTest extends TestCase {

    public function test_food_modal_design_controls_target_existing_markup() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/FoodModalWidget.php');

        $this->assertNotFalse($widget);

        foreach ([
            'banner_height',
            'banner_image_fit',
            'banner_image_position',
            'close_button_size',
            'close_button_radius',
            'close_button_bg',
            'close_button_color',
            'close_button_hover_bg',
            'close_button_hover_color',
            'light_box_border',
            'dark_box_border',
            'light_box_shadow',
            'dark_box_shadow',
            'modal_title_typography',
            'modal_description_typography',
            'modal_price_typography',
            'modal_footer_gap',
            'quantity_button_size',
            'quantity_radius',
            'quantity_bg',
            'quantity_text_color',
            'quantity_border',
            'order_button_icon_size',
            'order_button_content_gap',
            'order_button_typography',
            'order_button_padding',
            'order_button_radius',
            'order_button_border',
            'order_button_shadow',
            'order_button_hover_bg',
            'order_button_hover_text',
            'order_button_focus_ring',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        foreach ([
            'rmm-modal-banner',
            'rmm-modal-image',
            'rmm-modal-close',
            'rmm-modal-content',
            'rmm-modal-title',
            'rmm-modal-desc',
            'rmm-modal-price',
            'rmm-modal-footer',
            'rmm-qty-stepper',
            'rmm-qty-btn',
            'rmm-modal-add-cart',
        ] as $selector) {
            $this->assertStringContainsString($selector, $widget);
        }

        $this->assertStringContainsString('protected function render()', $widget);
        $this->assertStringContainsString('rmm-modal-add-cart', $widget);
        $this->assertStringContainsString('rmm-qty-plus', $widget);
        $this->assertStringContainsString('rmm-qty-minus', $widget);
    }
}
