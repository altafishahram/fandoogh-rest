<?php

use PHPUnit\Framework\TestCase;

class FoodCardLoopWidgetControlsTest extends TestCase {

    public function test_food_card_exposes_independent_image_and_button_design_controls() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodCardWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString("'card_max_width'", $source);
        $this->assertStringContainsString("'card_visual_preset'", $source);
        $this->assertStringContainsString('rmm-card-preset-modern', $source);
        $this->assertStringContainsString("'image_object_fit'", $source);
        $this->assertStringContainsString("'image_object_position'", $source);
        $this->assertStringContainsString("'image_border_radius'", $source);
        $this->assertStringContainsString("'order_button_padding'", $source);
        $this->assertStringContainsString("'order_button_radius'", $source);
        $this->assertStringContainsString("'order_button_hover_bg'", $source);
        $this->assertStringContainsString("'order_button_hover_text'", $source);
        $this->assertStringContainsString("'order_button_border'", $source);
        $this->assertStringContainsString("'order_button_shadow'", $source);
    }

    public function test_food_loop_exposes_responsive_image_and_button_design_controls() {
        $source = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodLoopWidget.php');

        $this->assertNotFalse($source);
        $this->assertStringContainsString("'loop_image_height'", $source);
        $this->assertStringContainsString("'card_visual_preset'", $source);
        $this->assertStringContainsString('rmm-card-preset-modern', $source);
        $this->assertStringContainsString("'loop_image_object_fit'", $source);
        $this->assertStringContainsString("'loop_image_object_position'", $source);
        $this->assertStringContainsString("'loop_image_border_radius'", $source);
        $this->assertStringContainsString("'loop_order_actions_gap'", $source);
        $this->assertStringContainsString("'loop_order_button_padding'", $source);
        $this->assertStringContainsString("'loop_order_button_radius'", $source);
        $this->assertStringContainsString("'loop_order_button_hover_bg'", $source);
        $this->assertStringContainsString("'loop_order_button_hover_text'", $source);
        $this->assertStringContainsString("'loop_order_button_border'", $source);
        $this->assertStringContainsString("'loop_order_button_shadow'", $source);
    }

    public function test_new_style_controls_target_existing_food_card_markup_classes() {
        $card = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodCardWidget.php');
        $loop = file_get_contents(dirname(__DIR__, 2) . '/includes/Elementor/Widgets/FoodLoopWidget.php');

        $this->assertStringContainsString('rmm-food-card rmm-food-card-standalone', $card);
        $this->assertStringContainsString('class="rmm-food-image-wrap', $card);
        $this->assertStringContainsString('class="rmm-food-img"', $card);
        $this->assertStringContainsString('rmm-food-grid rmm-food-loop-grid', $loop);
        $this->assertStringContainsString('class="rmm-food-image-wrap', $loop);
        $this->assertStringContainsString('class="rmm-food-img"', $loop);
        $this->assertStringContainsString('class="rmm-btn-order', $loop);
    }
}


