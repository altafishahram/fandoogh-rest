<?php

use PHPUnit\Framework\TestCase;

class CategoryBarDesignControlsTest extends TestCase {

    public function test_category_bar_design_controls_target_existing_markup() {
        $root = dirname(__DIR__, 2);
        $widget = file_get_contents($root . '/includes/Elementor/Widgets/CategoryBarWidget.php');
        $styles = file_get_contents($root . '/assets/css/frontend-menu-base.css');

        $this->assertNotFalse($widget);
        $this->assertNotFalse($styles);

        foreach ([
            'container_border',
            'container_shadow',
            'pill_content_gap',
            'icon_image_fit',
            'icon_image_radius',
            'pill_border',
            'pill_shadow',
            'pill_focus_bg',
            'pill_focus_text',
        ] as $control) {
            $this->assertStringContainsString("'" . $control . "'", $widget);
        }

        $this->assertStringContainsString("class=\"rmm-category-nav-wrapper", $widget);
        $this->assertStringContainsString("class=\"rmm-cat-scroll-container\"", $widget);
        $this->assertStringContainsString("class=\"rmm-cat-pill", $widget);
        $this->assertStringContainsString("class=\"rmm-cat-icon\"", $widget);
        $this->assertStringContainsString('.rmm-cat-icon img', $styles);
        $this->assertStringContainsString('display: inline-flex;', $styles);
        $this->assertStringContainsString('overflow: hidden;', $styles);
        $this->assertStringContainsString('object-fit: cover;', $styles);
    }
}
